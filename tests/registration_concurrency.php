<?php
declare(strict_types=1);

/**
 * php tests/registration_concurrency.php helphive_qa_<suffix>
 * Requires an existing migrated MySQL scratch database, proc_open and visibility
 * into information_schema.innodb_trx (PROCESS privilege). No schema/file changes.
 * Child PHP processes use this same file and load credentials locally from .env.
 */
$workerMode = ($argv[2] ?? '') === '--worker';
if (PHP_SAPI !== 'cli' || ($argc !== 2 && !($argc === 3 && $workerMode))
    || !preg_match('/\Ahelphive_qa_[a-zA-Z0-9_]{1,52}\z/', $argv[1] ?? '')) {
    fwrite(STDERR, "Usage: php tests/registration_concurrency.php helphive_qa_<suffix>\n");
    exit(2);
}
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/env.php';
loadEnv(BASE_PATH . '/.env');
if (strcasecmp($argv[1], (string) env('DB_NAME', 'helphive_mvc')) === 0) {
    fwrite(STDERR, "Refusing the application's configured database.\n");
    exit(2);
}
$_ENV['DB_NAME'] = $argv[1];
$config = require BASE_PATH . '/config/database.php';
require BASE_PATH . '/app/models/RegistrationModel.php';
require BASE_PATH . '/app/models/OpportunityModel.php';
require BASE_PATH . '/app/models/HourModel.php';

function sendPacket($stream, array $packet): void
{
    $line = json_encode($packet, JSON_THROW_ON_ERROR) . "\n";
    if (fwrite($stream, $line) !== strlen($line)) throw new RuntimeException('Worker pipe write failed');
    fflush($stream);
}

function readPacket($stream): array
{
    $line = fgets($stream);
    if ($line === false) throw new RuntimeException('Worker pipe closed unexpectedly');
    $packet = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($packet) || isset($packet['error'])) throw new RuntimeException('Worker operation failed');
    return $packet;
}

/** Only pauses a real registration immediately before its real PDO commit. */
final class RegistrationBarrierPDO extends PDO
{
    public bool $holdCommit = false;

    public function commit(): bool
    {
        if ($this->holdCommit) {
            $this->holdCommit = false;
            sendPacket(STDOUT, ['phase' => 'before_commit']);
            if ((readPacket(STDIN)['command'] ?? '') !== 'commit') {
                throw new RuntimeException('Expected commit release');
            }
        }
        return parent::commit();
    }
}

function connectScratch(array $config): RegistrationBarrierPDO
{
    $db = new RegistrationBarrierPDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'], $config['port'], $config['database']), $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== $config['database']) {
        throw new RuntimeException('Scratch database mismatch');
    }
    $db->exec('SET SESSION innodb_lock_wait_timeout = 15');
    return $db;
}

if ($workerMode) {
    try {
        $db = connectScratch($config);
        sendPacket(STDOUT, ['phase' => 'ready', 'connection' => (int) $db->query('SELECT CONNECTION_ID()')->fetchColumn()]);
        $job = readPacket(STDIN);
        $db->holdCommit = $job['hold_commit'] ?? false;
        $result = match ($job['action'] ?? '') {
            'register' => (new RegistrationModel($db))->register($job['event'], $job['volunteer'], $job['details']),
            'update' => (new OpportunityModel($db))->update($job['event'], $job['org'], $job['data']),
            default => throw new RuntimeException('Unknown worker action'),
        };
        sendPacket(STDOUT, ['phase' => 'result', 'result' => $result, 'in_transaction' => $db->inTransaction()]);
        exit(0);
    } catch (Throwable $error) {
        // Do not expose connection credentials or job data in child output.
        sendPacket(STDOUT, ['error' => get_class($error)]);
        exit(1);
    }
}

$assertions = 0;
function check(bool $condition, string $message): void
{
    global $assertions;
    if (!$condition) throw new RuntimeException($message);
    $assertions++;
}

function queryRows(PDO $db, string $sql, array $params = []): array
{
    $st = $db->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function fixture(PDO $db, string $table, array $data): int
{
    // Identifiers below come only from fixed test code.
    $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', array_keys($data)) . ') VALUES ('
        . implode(', ', array_fill(0, count($data), '?')) . ')';
    $db->prepare($sql)->execute(array_values($data));
    return (int) $db->lastInsertId();
}

function snapshot(PDO $db): array
{
    $state = [];
    foreach (['users', 'organizations', 'opportunities', 'registrations', 'attendance_and_hours', 'notifications'] as $table) {
        $state[$table] = queryRows($db, "SELECT * FROM $table ORDER BY id");
    }
    $state['registration_details'] = queryRows($db, 'SELECT * FROM registration_details ORDER BY registration_id');
    return $state;
}

function integrity(PDO $db): void
{
    foreach (explode(';', (string) file_get_contents(BASE_PATH . '/tests/integrity_check.sql')) as $index => $sql) {
        if (trim($sql) !== '') check(queryRows($db, $sql) === [], 'Integrity query ' . ($index + 1) . ' has violations');
    }
}

function startWorker(array &$workers, array $job): int
{
    $process = proc_open([PHP_BINARY, __FILE__, $_ENV['DB_NAME'], '--worker'],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, BASE_PATH, null, ['bypass_shell' => true]);
    if (!is_resource($process)) throw new RuntimeException('Could not start PHP worker');
    $index = count($workers);
    $workers[$index] = ['process' => $process, 'pipes' => $pipes];
    $ready = readPacket($pipes[1]);
    check(($ready['phase'] ?? '') === 'ready', 'Worker did not connect');
    $workers[$index]['connection'] = $ready['connection'];
    sendPacket($pipes[0], $job);
    return $index;
}

function workerResult(array &$worker): mixed
{
    $packet = readPacket($worker['pipes'][1]);
    check(($packet['phase'] ?? '') === 'result', 'Worker did not finish its model operation');
    check($packet['in_transaction'] === false, 'Worker leaked a transaction');
    foreach ($worker['pipes'] as $pipe) fclose($pipe);
    check(proc_close($worker['process']) === 0, 'Worker exited unsuccessfully');
    $worker['process'] = null;
    return $packet['result'];
}

/** Observe locking queries while a separate connection holds the conflicting row lock. */
function awaitOpportunityWaits(PDO $observer, array $connectionIds): void
{
    $deadline = microtime(true) + 8;
    do {
        $waiting = queryRows($observer, 'SELECT ID AS connection_id, INFO AS trx_query
            FROM information_schema.PROCESSLIST WHERE ID IN (' . implode(',', array_map('intval', $connectionIds)) . ') AND COMMAND <> \'Sleep\'');
        $observed = [];
        foreach ($waiting as $row) {
            if (str_contains(strtolower((string) $row['trx_query']), 'from opportunities')
                && str_contains(strtolower((string) $row['trx_query']), 'for update')) {
                $observed[] = (int) $row['connection_id'];
            }
        }
        if (array_diff($connectionIds, $observed) === []) {
            check(true, count($connectionIds) . ' independent workers blocked on opportunity locks');
            return;
        }
        usleep(50000);
    } while (microtime(true) < $deadline);
    $processes = queryRows($observer, 'SELECT ID, STATE, INFO FROM information_schema.PROCESSLIST WHERE ID IN (' . implode(',', array_map('intval', $connectionIds)) . ')');
    throw new RuntimeException('Did not observe every worker waiting on the opportunity lock: ' . json_encode(['expected' => $connectionIds, 'waiting' => $waiting, 'processes' => $processes]));
}

$db = null;
$workers = [];
$userIds = [];
$baseline = null;
$exitCode = 0;
try {
    $db = connectScratch($config);
    $observer = connectScratch($config);
    $parentConnection = (int) $db->query('SELECT CONNECTION_ID()')->fetchColumn();
    integrity($db);
    $baseline = snapshot($db);
    $hours = new HourModel($db);
    $platformBaseline = $hours->platformTotalVerified();
    $token = bin2hex(random_bytes(8));
    $newUser = function (string $name, string $role = 'volunteer') use ($db, $token, &$userIds): int {
        $id = fixture($db, 'users', ['full_name' => $name, 'email' => "$token-" . count($userIds) . '@example.invalid',
            'password_hash' => 'disposable-fixture-no-login', 'role' => $role]);
        $userIds[] = $id;
        return $id;
    };
    $owner = $newUser('Concurrency owner', 'organization');
    $org = fixture($db, 'organizations', ['user_id' => $owner, 'name' => "Concurrency $token", 'is_approved' => 1]);
    $a = $newUser('Applicant A');
    $b = $newUser('Applicant B');
    $c = $newUser('Applicant C');
    $details = ['phone' => '+1 202 555 0136', 'reason' => 'Disposable concurrency test',
        'notes' => 'Test fixture', 'agree_attendance' => '1', 'agree_guidelines' => '1'];
    $newEvent = fn (string $title, int $capacity): int => fixture($db, 'opportunities', [
        'organization_id' => $org, 'title' => $title, 'description' => 'Disposable concurrency fixture',
        'cause_area' => 'Community', 'location' => 'Scratch DB', 'start_at' => '2099-01-02 09:00:00',
        'end_at' => '2099-01-02 17:00:00', 'registration_deadline' => '2099-01-01 09:00:00',
        'capacity' => $capacity, 'status' => 'published',
    ]);
    $registerJob = fn (int $event, int $volunteer): array => [
        'action' => 'register', 'event' => $event, 'volunteer' => $volunteer, 'details' => $details,
    ];
    $model = new RegistrationModel($db);
    $opportunities = new OpportunityModel($db);

    $lastSlot = $newEvent('Real last-slot competition', 2);
    check($model->register($lastSlot, $c, $details) === 'ok', 'Could not occupy the first slot');
    $db->beginTransaction();
    queryRows($db, 'SELECT id FROM opportunities WHERE id = ? FOR UPDATE', [$lastSlot]);
    $first = startWorker($workers, $registerJob($lastSlot, $a));
    $second = startWorker($workers, $registerJob($lastSlot, $b));
    check(count(array_unique([$parentConnection, $workers[$first]['connection'], $workers[$second]['connection']])) === 3,
        'Competing registrations did not use independent PDO connections');
    awaitOpportunityWaits($observer, [$workers[$first]['connection'], $workers[$second]['connection']]);
    $db->commit();
    $results = [workerResult($workers[$first]), workerResult($workers[$second])];
    $sorted = $results;
    sort($sorted);
    check($sorted === ['full', 'ok'], 'Expected exactly one ok and one full from the last-slot competition');
    check($model->countRegisteredForOpportunity($lastSlot) === 2, 'Last-slot competition overbooked or lost a slot');
    $winner = $results[0] === 'ok' ? $a : $b;
    $loser = $winner === $a ? $b : $a;
    check(queryRows($db, 'SELECT id FROM registrations WHERE opportunity_id = ? AND volunteer_id = ?', [$lastSlot, $loser]) === [],
        'Losing applicant left a registration');
    check($model->register($lastSlot, $winner, $details) === 'duplicate', 'Winner retry did not return duplicate at full capacity');
    check($model->register($lastSlot, $loser, $details) === 'full', 'Loser retry did not return full');
    $saved = queryRows($db, 'SELECT d.* FROM registration_details d JOIN registrations r ON r.id = d.registration_id WHERE r.opportunity_id = ?', [$lastSlot]);
    check(count($saved) === 2, 'Successful registrations did not save details atomically');
    foreach ($saved as $row) {
        check($row['phone'] === $details['phone'] && $row['reason'] === $details['reason']
            && $row['notes'] === $details['notes'] && $row['terms_version'] === RegistrationModel::TERMS_VERSION
            && $row['consented_at'] !== null, 'Saved registration details or consent differ');
    }
    echo 'PASS: independent connections competed for the last slot; results: ' . implode(', ', $results) . ".\n";

    $stateEvent = $newEvent('Attendance state guards', 2);
    check($model->register($stateEvent, $a, $details) === 'ok', 'State fixture registration failed');
    $stateRegistration = (int) queryRows($db, 'SELECT id FROM registrations WHERE opportunity_id = ? AND volunteer_id = ?', [$stateEvent, $a])[0]['id'];
    check(!$hours->markAttendance($stateRegistration, $org, 'present'), 'Future attendance was accepted');
    $db->prepare("UPDATE attendance_and_hours SET attendance_status='present' WHERE registration_id=?")->execute([$stateRegistration]);
    check(!$hours->verify($stateRegistration, $org, $owner, 2), 'Future hours were verified');
    check(!$hours->reject($stateRegistration, $org), 'Future hours were rejected');
    check($model->cancel($stateRegistration, $a), 'State fixture cancellation failed');
    $db->prepare("UPDATE opportunities SET start_at='2000-01-02 09:00:00', registration_deadline='2000-01-01 09:00:00' WHERE id=?")->execute([$stateEvent]);
    check(!$hours->markAttendance($stateRegistration, $org, 'present'), 'Cancelled attendance was accepted');
    check(!$hours->verify($stateRegistration, $org, $owner, 2), 'Cancelled hours were verified');
    check(!$hours->reject($stateRegistration, $org), 'Cancelled hours were rejected');
    echo "PASS: future and cancelled registrations reject legacy attendance and verification.\n";

    foreach (['capacity', 'draft'] as $scenario) {
        $event = $newEvent("Stale $scenario edit", 2);
        if ($scenario === 'capacity') check($model->register($event, $a, $details) === 'ok', 'Initial capacity fixture failed');
        $stale = $opportunities->find($event);
        check($model->countRegisteredForOpportunity($event) === ($scenario === 'capacity' ? 1 : 0), 'Stale form precondition differs');
        $edit = $stale;
        $edit['title'] = 'This stale edit must not persist';
        if ($scenario === 'capacity') $edit['capacity'] = 1;
        else $edit['status'] = 'draft';
        $registrar = startWorker($workers, $registerJob($event, $b) + ['hold_commit' => true]);
        check((readPacket($workers[$registrar]['pipes'][1])['phase'] ?? '') === 'before_commit', 'Registration did not reach commit barrier');
        $editor = startWorker($workers, ['action' => 'update', 'event' => $event, 'org' => $org, 'data' => $edit]);
        check($workers[$registrar]['connection'] !== $workers[$editor]['connection'], 'Registration and edit share a connection');
        awaitOpportunityWaits($observer, [$workers[$editor]['connection']]);
        sendPacket($workers[$registrar]['pipes'][0], ['command' => 'commit']);
        check(workerResult($workers[$registrar]) === 'ok', 'Competing registration failed');
        check(workerResult($workers[$editor]) === false, "Stale $scenario update was accepted");
        check($opportunities->find($event) === $stale, "Rejected $scenario update changed opportunity data");
        check($model->countRegisteredForOpportunity($event) === ($scenario === 'capacity' ? 2 : 1), 'Competing registration not preserved');
        check($opportunities->update($event, $org, $stale), 'Unchanged valid edit failed');
        check(!$db->inTransaction(), 'Update leaked a transaction');
        echo "PASS: stale $scenario edit waited for a real registration commit and was rejected without changes.\n";
    }
    $empty = $newEvent('Valid draft transition', 2);
    $validDraft = $opportunities->find($empty);
    $validDraft['status'] = 'draft';
    check($opportunities->update($empty, $org, $validDraft), 'Empty event could not become draft');
    check($opportunities->find($empty)['status'] === 'draft', 'Valid draft edit was not saved');

    // Nonzero claimed amounts must never inflate official verified totals.
    $totalsEvent = $newEvent('Mixed official totals', 4);
    foreach (['unverified', 'pending', 'rejected', 'verified'] as $status) {
        $volunteer = $newUser("Totals $status");
        check($model->register($totalsEvent, $volunteer, $details) === 'ok', 'Totals registration failed');
        $registration = queryRows($db, 'SELECT id FROM registrations WHERE opportunity_id = ? AND volunteer_id = ?', [$totalsEvent, $volunteer])[0]['id'];
        $verified = $status === 'verified';
        $db->prepare('UPDATE attendance_and_hours SET hours_claimed = 9, attendance_status = ?, verification_status = ?,
            hours_verified = ?, verified_by = ?, verified_at = ? WHERE registration_id = ?')->execute([
                $verified ? 'present' : 'pending', $status, $verified ? 2.75 : null,
                $verified ? $owner : null, $verified ? '2020-01-03 09:00:00' : null, $registration,
            ]);
        check($hours->verifiedTotalForVolunteer($volunteer) === ($verified ? 2.75 : 0.0), "$status volunteer official total is wrong");
        check($hours->pendingTotalForVolunteer($volunteer) === (in_array($status, ['unverified', 'pending'], true) ? 9.0 : 0.0),
            "$status pending total is wrong");
    }
    check($hours->verifiedTotalForOrg($org) === 2.75, 'Organization official total included unverified hours');
    check($hours->platformTotalVerified() === $platformBaseline + 2.75, 'Platform official total included unverified hours');
    $report = $hours->reportRows($org);
    check(count($report) === 1 && (float) $report[0]['hours_verified'] === 2.75 && $report[0]['volunteer'] === 'Totals verified',
        'Official report included nonverified rows');
    integrity($db);
    echo "PASS: official volunteer/org/platform totals and reportRows exclude unverified, pending and rejected claims; all 5 integrity queries returned zero.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: ' . $error->getMessage() . "\n");
    $exitCode = 1;
} finally {
    // Stop only this run's children before deleting only this run's fixture users.
    if ($db !== null && $db->inTransaction()) $db->rollBack();
    foreach ($workers as $worker) {
        if (is_resource($worker['process'])) {
            proc_terminate($worker['process']);
            foreach ($worker['pipes'] as $pipe) if (is_resource($pipe)) fclose($pipe);
            proc_close($worker['process']);
        }
    }
    if ($db !== null && $baseline !== null) {
        try {
            foreach (array_reverse($userIds) as $userId) $db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
            check(snapshot($db) === $baseline, 'Cleanup changed or failed to restore pre-existing scratch rows');
            integrity($db);
            echo "PASS: fixtures cleaned up; pre-existing scratch rows preserved; no temporary files created or deleted.\n";
        } catch (Throwable $error) {
            fwrite(STDERR, 'FAIL cleanup: ' . $error->getMessage() . "\n");
            $exitCode = 1;
        }
    }
}
echo "$assertions assertions; database: {$argv[1]}\n";
exit($exitCode);

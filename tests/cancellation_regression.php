<?php
declare(strict_types=1);

/**
 * Run against an existing, schema-loaded scratch database only:
 * php tests/cancellation_regression.php helphive_qa_<suffix>
 * Loads .env credentials, overrides DB_NAME, and deletes only its own fixtures.
 */
if (PHP_SAPI !== 'cli' || $argc !== 2
    || !preg_match('/\Ahelphive_qa_[a-zA-Z0-9_]{1,52}\z/', $argv[1] ?? '')) {
    fwrite(STDERR, "Usage: php tests/cancellation_regression.php helphive_qa_<suffix>\n");
    exit(2);
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/env.php';
loadEnv(BASE_PATH . '/.env');
if ($argv[1] === env('DB_NAME', 'helphive_mvc')) {
    fwrite(STDERR, "Refusing the application's configured database. Use a separate scratch database.\n");
    exit(2);
}
$_ENV['DB_NAME'] = $argv[1];
$config = require BASE_PATH . '/config/database.php';
require BASE_PATH . '/app/models/OpportunityModel.php';
require BASE_PATH . '/app/models/HourModel.php';

/** Inject a failure after the opportunity update to prove transaction rollback. */
final class CancellationTestPDO extends PDO
{
    public bool $failCancellation = false;

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if ($this->failCancellation && str_starts_with(trim($query), 'UPDATE registrations r')) {
            $this->failCancellation = false;
            throw new RuntimeException('Injected cancellation failure');
        }
        return parent::prepare($query, $options);
    }
}

$checks = 0;
function check(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) throw new RuntimeException($message);
    $checks++;
}

function rows(PDO $db, string $sql, array $params = []): array
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function insertRow(PDO $db, string $table, array $data): int
{
    // Table and column names are fixed by this test, never supplied by CLI input.
    $columns = implode(', ', array_keys($data));
    $placeholders = implode(', ', array_fill(0, count($data), '?'));
    $db->prepare("INSERT INTO $table ($columns) VALUES ($placeholders)")->execute(array_values($data));
    return (int) $db->lastInsertId();
}

function snapshot(PDO $db): array
{
    $state = [];
    foreach (['users', 'organizations', 'opportunities', 'registrations', 'attendance_and_hours', 'notifications'] as $table) {
        $state[$table] = rows($db, "SELECT * FROM $table ORDER BY id");
    }
    return $state;
}

function integrity(PDO $db): void
{
    $queries = explode(';', (string) file_get_contents(BASE_PATH . '/tests/integrity_check.sql'));
    foreach ($queries as $index => $query) {
        if (trim($query) === '') continue;
        $violations = count(rows($db, $query));
        check($violations === 0, 'Integrity query ' . ($index + 1) . " returned $violations violations");
    }
}

$db = null;
$userIds = [];
$baseline = null;
$exitCode = 0;
try {
    // No server-only connection or schema import: every query targets the explicit scratch DB.
    $db = new CancellationTestPDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'], $config['port'], $config['database']), $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    check($db->query('SELECT DATABASE()')->fetchColumn() === $argv[1], 'Scratch database mismatch');
    integrity($db);
    $baseline = snapshot($db);
    $opportunities = new OpportunityModel($db);
    $hours = new HourModel($db);
    $platformBaseline = $hours->platformTotalVerified();
    $token = bin2hex(random_bytes(8));
    $newUser = function (string $name, string $role = 'volunteer') use ($db, $token, &$userIds): int {
        $id = insertRow($db, 'users', [
            'full_name' => $name, 'email' => "$token-" . count($userIds) . '@example.invalid',
            'password_hash' => 'disposable-fixture-no-login', 'role' => $role,
        ]);
        $userIds[] = $id;
        return $id;
    };
    $owner = $newUser('Cancellation owner', 'organization');
    $otherOwner = $newUser('Other owner', 'organization');
    $org = insertRow($db, 'organizations', ['user_id' => $owner, 'name' => "Cancellation $token", 'is_approved' => 1]);
    $otherOrg = insertRow($db, 'organizations', ['user_id' => $otherOwner, 'name' => "Control $token", 'is_approved' => 1]);
    $newOpportunity = fn (int $organization, string $title, string $status = 'published'): int => insertRow($db, 'opportunities', [
        'organization_id' => $organization, 'title' => $title, 'description' => 'Disposable cancellation regression fixture',
        'cause_area' => 'Community', 'location' => 'Scratch DB', 'start_at' => '2020-01-02 09:00:00',
        'end_at' => '2020-01-02 17:00:00', 'registration_deadline' => '2020-01-01 09:00:00',
        'capacity' => 20, 'status' => $status,
    ]);
    $mixed = $newOpportunity($org, 'Mixed event');
    $control = $newOpportunity($org, 'Same organization control');
    $otherEvent = $newOpportunity($otherOrg, 'Other organization control');
    $verifiedOnly = $newOpportunity($org, 'Verified only');
    $empty = $newOpportunity($org, 'Empty event');
    $draft = $newOpportunity($org, 'Draft', 'draft');
    $completed = $newOpportunity($org, 'Completed', 'completed');
    $expectedRecipients = [];
    $expectedStatuses = [];
    $volunteerTotals = [];
    $newRegistration = function (int $event, int $volunteer, string $registrationStatus, ?string $verification, ?float $verified = null)
        use ($db, $owner): int {
        $id = insertRow($db, 'registrations', [
            'opportunity_id' => $event, 'volunteer_id' => $volunteer, 'status' => $registrationStatus,
        ]);
        if ($verification !== null) {
            insertRow($db, 'attendance_and_hours', [
                'registration_id' => $id, 'attendance_status' => $verified === null ? 'pending' : 'present',
                'hours_claimed' => 8, 'hours_verified' => $verified, 'verification_status' => $verification,
                'verified_by' => $verified === null ? null : $owner,
                'verified_at' => $verified === null ? null : '2020-01-03 09:00:00',
                'organizer_notes' => 'Preserve this attendance record',
            ]);
        }
        return $id;
    };
    foreach ([
        ['registered', 'verified', 2.5], ['registered', 'verified', 1.25],
        ['registered', 'unverified', null], ['registered', 'pending', null],
        ['registered', 'rejected', null], ['registered', null, null],
        ['cancelled', 'pending', null], ['waitlisted', 'unverified', null],
    ] as $index => [$status, $verification, $verified]) {
        $volunteer = $newUser("Mixed volunteer $index");
        $registration = $newRegistration($mixed, $volunteer, $status, $verification, $verified);
        $affected = $status === 'registered' && $verification !== 'verified';
        $expectedStatuses[$registration] = $affected ? 'cancelled' : $status;
        if ($affected) $expectedRecipients[] = $volunteer;
        $volunteerTotals[$volunteer] = $verified ?? 0.0;
    }
    // Shared volunteer across events proves cancellation cannot remove unrelated hours.
    $sharedVolunteer = (int) array_key_first($volunteerTotals);
    $newRegistration($control, $sharedVolunteer, 'registered', 'verified', 3.0);
    $newRegistration($otherEvent, $sharedVolunteer, 'registered', 'verified', 4.0);
    $newRegistration($verifiedOnly, $sharedVolunteer, 'registered', 'verified', 0.5);
    $volunteerTotals[$sharedVolunteer] += 7.5;
    $reportsBefore = [$hours->reportRows($org), $hours->reportRows($otherOrg), $hours->reportRows($org, null, null, $mixed)];
    check(count($reportsBefore[0]) === 4 && count($reportsBefore[2]) === 2, 'Verified report fixtures missing');
    check($hours->verifiedTotalForOrg($org) === 7.25, 'Incorrect initial organization total');
    check($hours->platformTotalVerified() === $platformBaseline + 11.25, 'Incorrect initial platform total');
    foreach ($volunteerTotals as $volunteer => $expected) {
        check($hours->verifiedTotalForVolunteer($volunteer) === $expected, 'Incorrect initial volunteer total');
    }
    $before = snapshot($db);
    check($opportunities->cancelOpportunity($mixed, $otherOrg) === null, 'Foreign owner cancellation accepted');
    check($opportunities->cancelOpportunity($draft, $org) === null, 'Draft cancellation accepted');
    check($opportunities->cancelOpportunity($completed, $org) === null, 'Completed cancellation accepted');
    check($opportunities->cancelOpportunity(0, $org) === null, 'Missing event cancellation accepted');
    check(!$db->inTransaction() && snapshot($db) === $before, 'Rejected cancellation changed data or leaked transaction');

    $db->failCancellation = true;
    try {
        $opportunities->cancelOpportunity($mixed, $org);
        throw new RuntimeException('Injected failure was not raised');
    } catch (RuntimeException $error) {
        check($error->getMessage() === 'Injected cancellation failure', 'Unexpected rollback error');
    }
    check(!$db->inTransaction() && snapshot($db) === $before, 'Failed cancellation was not fully rolled back');

    $returned = $opportunities->cancelOpportunity($mixed, $org);
    check(is_array($returned), 'Cancellation did not succeed');
    $recipients = array_map('intval', array_column($returned, 'volunteer_id'));
    sort($recipients);
    sort($expectedRecipients);
    check($recipients === $expectedRecipients && count($returned) === 4, 'Notification rows differ from affected volunteers');
    foreach ($returned as $row) check($row['title'] === 'Mixed event', 'Notification title changed');
    foreach (rows($db, 'SELECT id, status FROM registrations WHERE opportunity_id = ?', [$mixed]) as $row) {
        check($row['status'] === $expectedStatuses[(int) $row['id']], 'Registration status does not match cancellation policy');
    }
    $after = snapshot($db);
    check($after['attendance_and_hours'] === $before['attendance_and_hours'], 'Attendance or hours changed');
    check($after['notifications'] === $before['notifications'], 'Model sent notifications directly');
    foreach ($before['registrations'] as $index => $row) {
        if (isset($expectedStatuses[(int) $row['id']])) $row['status'] = $expectedStatuses[(int) $row['id']];
        check($after['registrations'][$index] === $row, 'Unrelated registration or registration metadata changed');
    }
    foreach ($before['opportunities'] as $index => $row) {
        $actual = $after['opportunities'][$index];
        if ((int) $row['id'] === $mixed) {
            $row['status'] = 'cancelled';
            $row['updated_at'] = $actual['updated_at'];
        }
        check($actual === $row, 'Opportunity changed outside the cancellation');
    }
    foreach ($volunteerTotals as $volunteer => $expected) {
        check($hours->verifiedTotalForVolunteer($volunteer) === $expected, 'Volunteer verified total changed');
    }
    check($hours->verifiedTotalForOrg($org) === 7.25 && $hours->verifiedTotalForOrg($otherOrg) === 4.0, 'Organization totals changed');
    check($hours->platformTotalVerified() === $platformBaseline + 11.25, 'Platform total changed');
    check([$hours->reportRows($org), $hours->reportRows($otherOrg), $hours->reportRows($org, null, null, $mixed)] === $reportsBefore,
        'Official reportRows changed');
    check($opportunities->cancelOpportunity($mixed, $org) === null && snapshot($db) === $after, 'Repeat cancellation changed data or returned recipients');
    check($opportunities->cancelOpportunity($verifiedOnly, $org) === [], 'Verified-only event returned recipients');
    check($opportunities->cancelOpportunity($empty, $org) === [], 'Empty event did not return an empty success');
    check(!$db->inTransaction(), 'Successful cancellation leaked a transaction');
    check($hours->verifiedTotalForOrg($org) === 7.25 && $hours->platformTotalVerified() === $platformBaseline + 11.25,
        'Verified-only cancellation changed totals');
    check($hours->reportRows($org) === $reportsBefore[0], 'Verified-only cancellation changed reports');
    integrity($db);
    echo "PASS: mixed cancellation, exact notification recipients, ownership/status guards, rollback, repeat/empty/verified-only cases.\n";
    echo "PASS: volunteer/org/platform verified totals and reportRows unchanged; all 5 integrity queries returned zero.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: ' . $error->getMessage() . "\n");
    $exitCode = 1;
} finally {
    if ($db !== null) {
        try {
            if ($db->inTransaction()) $db->rollBack();
            // User deletion cascades only through the fixtures created by this run.
            foreach (array_reverse($userIds) as $userId) {
                $db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
            }
            if ($baseline !== null) {
                check(snapshot($db) === $baseline, 'Cleanup did not restore pre-existing scratch rows');
                integrity($db);
                echo "PASS: disposable fixtures cleaned up; pre-existing scratch rows preserved.\n";
            }
        } catch (Throwable $error) {
            fwrite(STDERR, 'FAIL cleanup: ' . $error->getMessage() . "\n");
            $exitCode = 1;
        }
    }
}
echo "$checks assertions; database: {$argv[1]}\n";
exit($exitCode);

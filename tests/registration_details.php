<?php
declare(strict_types=1);

// CLI only. This suite never connects to the production database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if ($argc !== 2 || !preg_match('/^helphive_qa_[A-Za-z0-9_]+$/D', $argv[1] ?? '')) {
    fwrite(STDERR, "Usage: php tests/registration_details.php helphive_qa_<suffix>\n");
    exit(2);
}
ob_start(); // Keep CLI progress output from sending headers before controller assertions.
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/env.php';
loadEnv(BASE_PATH . '/.env');
if ($argv[1] === env('DB_NAME', 'helphive_mvc')) {
    throw new RuntimeException('Refusing the application configured database.');
}
$_ENV['DB_NAME'] = $argv[1];
require BASE_PATH . '/app/utils/Database.php';
require BASE_PATH . '/app/utils/helpers.php';
spl_autoload_register(static function (string $class): void {
    foreach (['models', 'controllers', 'utils'] as $dir) {
        $path = BASE_PATH . "/app/$dir/$class.php";
        if (is_file($path)) { require $path; return; }
    }
});
$db = Database::connection();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== $argv[1]) {
    throw new RuntimeException('Refusing to test outside the approved QA database.');
}
function check(bool $ok, string $message): void {
    if (!$ok) { throw new RuntimeException($message); }
    echo "PASS $message\n";
}
function snapshot(PDO $db): string {
    return hash('sha256', serialize([
        $db->query('SELECT * FROM registrations ORDER BY id')->fetchAll(),
        $db->query('SELECT * FROM attendance_and_hours ORDER BY id')->fetchAll(),
    ]));
}
$before = snapshot($db);
$tableExists = (bool) $db->query("SHOW TABLES LIKE 'registration_details'")->fetchColumn();
if (!$tableExists) {
    check((int) $db->query('SELECT COUNT(*) FROM registrations')->fetchColumn() > 0, 'migration starts with existing registrations');
    $db->exec(file_get_contents(BASE_PATH . '/database/migrations/009_registration_details.sql'));
    check(snapshot($db) === $before, 'migration preserves existing registrations and hours exactly');
    check((int) $db->query('SELECT COUNT(*) FROM registration_details')->fetchColumn() === 0, 'migration fabricates no historical details or consent');
} else {
    echo "INFO migration already applied; existing-row migration check is not repeated\n";
}
$users = [];
$trigger = false;
$model = new RegistrationModel($db);
$details = ['phone' => '+63 912 345 6789', 'reason' => '<script>private-marker</script>', 'notes' => 'private-notes-marker',
    'agree_attendance' => '1', 'agree_guidelines' => '1'];
try {
    foreach (['organization', 'organization', 'volunteer', 'volunteer', 'admin'] as $i => $role) {
        $st = $db->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (:name,:email,:hash,:role)');
        $st->execute(['name' => 'Registration details QA', 'email' => 'reg-details-' . bin2hex(random_bytes(8)) . '@example.test',
            'hash' => password_hash('Disposable-QA-only', PASSWORD_DEFAULT), 'role' => $role]);
        $users[] = (int) $db->lastInsertId();
    }
    $db->prepare('INSERT INTO organizations (user_id,name,is_approved) VALUES (?, ?, 1)')->execute([$users[0], 'Details QA']);
    $org = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO opportunities (organization_id,title,description,cause_area,location,start_at,end_at,registration_deadline,capacity,status)
        VALUES (?, 'Private details QA', 'Disposable fixture', 'Environment', 'QA', DATE_ADD(NOW(), INTERVAL 3 DAY), DATE_ADD(NOW(), INTERVAL 4 DAY), DATE_ADD(NOW(), INTERVAL 2 DAY), 1, 'published')")
        ->execute([$org]);
    $opp = (int) $db->lastInsertId();
    foreach ([['phone' => []], ['phone' => '123'], ['phone' => str_repeat('1', 26)], ['phone' => '1234567<script>'],
        ['reason' => str_repeat('x', 2001)], ['notes' => []], ['notes' => "bad\0text"], ['agree_attendance' => ''],
        ['agree_guidelines' => ['1']]] as $bad) {
        [, $errors] = RegistrationModel::validateDetails(array_replace($details, $bad));
        check(isset($errors[array_key_first($bad)]), 'reject invalid ' . array_key_first($bad));
    }
    [, $errors] = RegistrationModel::validateDetails(array_replace($details, ['reason' => '', 'notes' => '']));
    check(!$errors, 'optional reason and notes may be empty');
    check($model->register($opp, $users[2], $details) === 'ok', 'register and save private details');
    $reg = (int) $db->query("SELECT id FROM registrations WHERE opportunity_id = $opp")->fetchColumn();
    $saved = $model->privateDetailsForViewer($users[2])[$reg];
    check($saved['reason'] === $details['reason'] && $saved['phone'] === $details['phone']
        && $saved['terms_version'] === RegistrationModel::TERMS_VERSION && !empty($saved['consented_at']), 'private values and server consent metadata persist');
    check(isset($model->privateDetailsForViewer($users[0], $opp)[$reg]), 'owning organization can read details');
    foreach ([$users[1], $users[3], $users[4], 0] as $viewer) {
        check(!isset($model->privateDetailsForViewer($viewer, $opp)[$reg]), 'unrelated viewer or administrator cannot read details');
    }
    check(!isset($model->privateDetailsForViewer($users[0], $opp + 1)[$reg]), 'opportunity scope enforced');
    check($model->register($opp, $users[2], array_replace($details, ['notes' => 'must not overwrite'])) === 'duplicate', 'Q7 duplicate wins over full capacity');
    check($model->privateDetailsForViewer($users[2])[$reg]['notes'] === $details['notes'], 'duplicate does not overwrite private details');
    check($model->register($opp, $users[3], $details) === 'full', 'capacity still blocks another volunteer');
    check($model->register($opp, $users[0], $details) === 'closed', 'own organization registration blocked');
    $general = $model->forVolunteer($users[2]);
    check(!array_intersect(['phone', 'reason', 'notes', 'consented_at', 'terms_version'], array_keys($general[0])), 'general and account export rows exclude private details');
    $_SESSION['user'] = ['id' => $users[2], 'name' => 'QA Volunteer', 'role' => 'volunteer'];
    ob_start(); render('volunteer/registrations', ['registrations' => $general]); $html = ob_get_clean();
    check(str_contains($html, '&lt;script&gt;private-marker&lt;/script&gt;') && !str_contains($html, '<script>private-marker'), 'submitter page escapes private text');
    $attendees = (new OpportunityModel($db))->registrationsWithAttendance($opp, $org);
    $_SESSION['user'] = ['id' => $users[0], 'name' => 'QA Owner', 'role' => 'organization'];
    ob_start(); render('org/attendance', ['opportunity' => (new OpportunityModel($db))->find($opp), 'registrations' => $attendees]); $html = ob_get_clean();
    check(str_contains($html, 'private-notes-marker') && !str_contains($html, '<script>private-marker'), 'owner page renders escaped private details');
    $_SESSION['user'] = ['id' => $users[2], 'name' => 'QA Volunteer', 'role' => 'volunteer'];
    $_POST = array_replace($details, ['phone' => 'bad', 'agree_guidelines' => '']);
    ob_start(); (new RegistrationController())->store($opp); $html = ob_get_clean();
    check(http_response_code() === 422, 'invalid POST returns 422 (actual: ' . var_export(http_response_code(), true) . ')');
    check(str_contains($html, 'value="bad"'), 'invalid POST retains phone');
    check(str_contains($html, 'private-notes-marker'), 'invalid POST retains notes');
    check(str_contains($html, 'Please confirm this agreement.') && str_contains($html, 'reg-phone-error'), 'invalid POST shows field errors');
    check($model->cancel($reg, $users[2]), 'cancel registration');
    $db->prepare("UPDATE attendance_and_hours SET attendance_status='present', hours_claimed=2, verification_status='pending' WHERE registration_id=?")->execute([$reg]);
    $updated = array_replace($details, ['notes' => 'updated-private-notes']);
    check($model->register($opp, $users[2], $updated) === 'ok', 'cancelled re-registration succeeds');
    check((int) $db->query("SELECT COUNT(*) FROM registrations WHERE opportunity_id=$opp")->fetchColumn() === 1
        && $model->privateDetailsForViewer($users[2])[$reg]['notes'] === 'updated-private-notes', 're-registration upserts same registration details');
    $hours = $db->query("SELECT * FROM attendance_and_hours WHERE registration_id=$reg")->fetch();
    check($hours['attendance_status'] === 'pending' && (float) $hours['hours_claimed'] === 0.0
        && $hours['hours_verified'] === null && $hours['verification_status'] === 'unverified', 're-registration preserves hours reset behavior');
    // Deliberate insert failure verifies atomic rollback for new and existing registration paths.
    $db->exec("CREATE TRIGGER qa_registration_details_failure BEFORE INSERT ON registration_details FOR EACH ROW
        BEGIN IF NEW.phone = '0000000' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'QA forced details failure'; END IF; END");
    $trigger = true;
    check($model->cancel($reg, $users[2]), 'cancel before rollback test');
    $cancelledSnapshot = snapshot($db);
    try { $model->register($opp, $users[2], array_replace($details, ['phone' => '0000000'])); throw new LogicException('Expected failure'); }
    catch (PDOException $e) { check($e->getCode() === '45000', 'forced private write failure propagates'); }
    check(snapshot($db) === $cancelledSnapshot && $model->privateDetailsForViewer($users[2])[$reg]['notes'] === 'updated-private-notes', 'failed re-registration rolls back status hours and details');
    try { $model->register($opp, $users[3], array_replace($details, ['phone' => '0000000'])); throw new LogicException('Expected failure'); }
    catch (PDOException $e) { check($e->getCode() === '45000', 'new-registration private write failure propagates'); }
    check(snapshot($db) === $cancelledSnapshot, 'failed new registration rolls back registration and hours');
    $db->exec('DROP TRIGGER qa_registration_details_failure'); $trigger = false;
    $db->prepare('DELETE FROM registrations WHERE id=?')->execute([$reg]);
    check(!isset($model->privateDetailsForViewer($users[2])[$reg]), 'registration delete cascades private details');
} finally {
    if ($trigger) { $db->exec('DROP TRIGGER qa_registration_details_failure'); }
    foreach (array_reverse($users) as $user) { $db->prepare('DELETE FROM users WHERE id=?')->execute([$user]); }
}
check(snapshot($db) === $before, 'all pre-existing registrations and hours preserved after fixture cleanup');
echo "QA database only; fixture rows removed.\n";

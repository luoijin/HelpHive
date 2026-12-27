<?php
declare(strict_types=1);

/** Account preferences and credentials for the signed-in owner. */
final class AccountController
{
    /** GET /profile — A concise account overview. */
    public function showProfile(): void
    {
        $user = Auth::requireLogin();
        $db = Database::connection();
        $owner = (int) $user['id'];
        view('account/profile', [
            'title' => 'My Profile — HelpHive',
            'account' => (new UserModel($db))->findById($owner),
            'verifiedHours' => (new HourModel($db))->verifiedTotalForVolunteer($owner),
            'history' => (new RegistrationModel($db))->attendanceHistoryForVolunteer($owner),
        ]);
    }

    /** POST /profile — update the account owner's volunteer details. */
    public function updateProfile(): void
    {
        $user = Auth::requireLogin();
        $phone = trim(is_string($_POST['phone_number'] ?? null) ? $_POST['phone_number'] : '');
        $about = trim(is_string($_POST['about_me'] ?? null) ? $_POST['about_me'] : '');
        $causes = $_POST['causes'] ?? [];
        $skills = $_POST['skills'] ?? [];
        $allowedCauses = ['Environment', 'Education', 'Community Support', 'Animal Welfare'];
        $allowedSkills = ['Teaching', 'Communication', 'First Aid', 'Gardening', 'Event Planning', 'Writing', 'Technology'];
        if (mb_strlen($phone) > 25 || ($phone !== '' && !preg_match('/^[+0-9() .-]{7,25}$/', $phone)) ||
            mb_strlen($about) > 2000 || !is_array($causes) || !is_array($skills) ||
            count(array_filter($causes, 'is_string')) !== count($causes) || count(array_filter($skills, 'is_string')) !== count($skills) ||
            array_diff($causes, $allowedCauses) || array_diff($skills, $allowedSkills) ||
            count($causes) > count($allowedCauses) || count($skills) > count($allowedSkills)) {
            Flash::error('Check your phone, bio, causes and skills.');
            redirect('/profile');
        }
        (new UserModel(Database::connection()))->updateVolunteerProfile((int) $user['id'], $phone, $about, array_values(array_unique($causes)), array_values(array_unique($skills)));
        Flash::success('Profile updated.');
        redirect('/profile');
    }

    /** GET /account/settings. */
    public function index(): void
    {
        $user = Auth::requireLogin();
        view('account/settings', [
            'title' => 'Account Settings — HelpHive',
            'account' => (new UserModel(Database::connection()))->findById((int) $user['id']),
        ]);
    }

    /** POST /account/settings/profile. */
    public function profile(): void
    {
        $user = Auth::requireLogin();
        $field = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        $first = $field('first_name');
        $last = $field('last_name');
        $email = strtolower($field('email'));
        $location = $field('location');
        $language = $field('language');
        if ($first === '' || $last === '' || mb_strlen($first . ' ' . $last) > 120 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 ||
            mb_strlen($location) > 160 || !in_array($language, ['English', 'Español'], true)) {
            Flash::error('Check your name, email, location and language.');
            redirect('/account/settings');
        }
        try {
            (new UserModel(Database::connection()))->updateSettings(
                (int) $user['id'], $first . ' ' . $last, $email, $location, $language,
                isset($_POST['volunteer_interest']), isset($_POST['organization_interest'])
            );
        } catch (PDOException $error) {
            error_log('Account update failed: ' . $error->getMessage());
            Flash::error('Account details could not be saved. Check whether the email is already used.');
            redirect('/account/settings');
        }
        $_SESSION['user']['name'] = $first . ' ' . $last;
        Flash::success('Account details updated.');
        redirect('/account/settings');
    }

    /** POST /account/settings/password. */
    public function password(): void
    {
        $user = Auth::requireLogin();
        $current = $_POST['current_password'] ?? null;
        $new = $_POST['new_password'] ?? null;
        $confirmation = $_POST['password_confirmation'] ?? null;
        $model = new UserModel(Database::connection());
        $row = $model->findById((int) $user['id']);
        if (!is_string($current) || !password_verify($current, $row['password_hash'] ?? '') ||
            !is_string($new) || strlen($new) < 10 || strlen($new) > 255 ||
            $new !== $confirmation) {
            Flash::error('Enter your current password and a matching new password of at least 10 characters.');
            redirect('/account/settings#password');
        }
        $model->updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
        Flash::success('Password updated.');
        redirect('/account/settings#password');
    }

    /** GET /account/settings/export. */
    public function export(): void
    {
        $user = Auth::requireLogin();
        $owner = (int) $user['id'];
        $db = Database::connection();
        $row = (new UserModel($db))->findById($owner);
        unset($row['password_hash']);
        $data = [
            'account' => $row,
            'registrations' => (new RegistrationModel($db))->forVolunteer($owner),
            'saved_opportunities' => $user['role'] === Auth::VOLUNTEER
                ? (new SavedOpportunityModel($db))->listForUser($owner) : [],
            'hours' => (new HourModel($db))->exportForVolunteer($owner),
            'notifications' => (new NotificationModel($db))->forUser($owner),
            'contact_messages' => (new ContactMessageModel($db))->forUser($owner),
        ];
        if ($user['role'] === Auth::ORGANIZATION) {
            $data['organization'] = (new OrganizationModel($db))->findByUserId($owner);
            if ($data['organization']) {
                $data['organization_opportunities'] = (new OpportunityModel($db))->forOrganization((int) $data['organization']['id']);
            }
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="helphive-account.json"');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** POST /account/settings/delete. */
    public function delete(): void
    {
        $user = Auth::requireLogin();
        $row = (new UserModel(Database::connection()))->findById((int) $user['id']);
        $password = $_POST['password'] ?? null;
        if ($user['role'] === Auth::ADMIN || !is_string($password) || !password_verify($password, $row['password_hash'] ?? '')) {
            Flash::error('Account deletion requires your current password and a non-administrator account.');
            redirect('/account/settings#delete');
        }
        (new UserModel(Database::connection()))->deleteOwnAccount((int) $user['id']);
        Auth::logout();
        redirect('/');
    }
}

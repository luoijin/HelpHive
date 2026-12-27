<?php
declare(strict_types=1);

/** Signup, organization onboarding and session actions. */
final class AuthController
{
    /** GET /register */
    public function showRegister(): void
    {
        $role = $_GET['role'] ?? '';
        $currentUser = Auth::user();

        if ($role === 'organization') {
            if ($currentUser && $currentUser['role'] === Auth::ADMIN) {
                redirect('/admin/dashboard');
            }
            if ($currentUser === null) {
                // Guest side: Show guest organization landing page
                view('org/guest', ['title' => 'Register Your Organization — HelpHive']);
                return;
            }

            // User side: User is authenticated
            $orgModel = new OrganizationModel(Database::connection());
            $existingOrg = $orgModel->findByUserId((int) $currentUser['id']);
            if ($existingOrg !== null) {
                Flash::info('Your organization is already registered.');
                redirect('/org/dashboard');
            }

            view('org/register', [
                'title' => 'Register Your Organization — HelpHive',
                'user' => $currentUser,
            ]);
            return;
        }

        if ($currentUser !== null) {
            redirect('/');
        }

        // Standard volunteer signup is modal-based; redirect to home with signup modal opened
        redirect('/?modal=signup');
    }

    /** GET /org/register */
    public function showRegisterOrg(): void
    {
        $_GET['role'] = 'organization';
        $this->showRegister();
    }

    /** POST /org/register */
    public function registerOrg(): void
    {
        $_POST['role'] = 'organization';
        $this->register();
    }

    /**
     * Resolve a safe return URL from POST or fallback to home.
     */
    private function resolveReturnUrl(string $default = '/'): string
    {
        $raw = is_string($_POST['return_to'] ?? null) ? trim($_POST['return_to']) : $default;
        if ($raw === '' || !str_starts_with($raw, '/') || str_starts_with($raw, '//') || preg_match('/[\\\\\x00-\x1f\x7f]/', $raw)) {
            $raw = $default;
        }
        // Strip any existing modal query parameter
        $clean = preg_replace('/([?&])modal=[^&]*(&|$)/', '$1', $raw);
        $clean = rtrim((string) $clean, '?&');
        return $clean !== '' ? $clean : '/';
    }

    /** POST /register */
    public function register(): void
    {
        $role = $_POST['role'] ?? 'volunteer';
        if (Auth::user() && $role !== 'organization') {
            Flash::error('Log out before registering another account.');
            redirect('/');
        }
        if (!in_array($role, ['volunteer', 'organization'], true)) {
            $role = 'volunteer';
        }

        $returnTo = $this->resolveReturnUrl('/');
        $signupModalUrl = $returnTo . (str_contains($returnTo, '?') ? '&' : '?') . 'modal=signup';
        $loginModalUrl = $returnTo . (str_contains($returnTo, '?') ? '&' : '?') . 'modal=login';

        // Organization registration (User side validation)
        if ($role === 'organization') {
            $currentUser = Auth::requireRole(Auth::VOLUNTEER, Auth::ORGANIZATION);
            $_SESSION['org_old'] = array_filter($_POST, 'is_string');
            if (is_array($_POST['cause_areas'] ?? null)) {
                $_SESSION['org_old']['cause_areas'] = array_values(array_filter($_POST['cause_areas'], 'is_string'));
            }

            $field = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
            $orgName = $field('organization_name');
            $orgType = $field('organization_type');
            $causes = $_POST['cause_areas'] ?? ($field('cause_area') !== '' ? [$field('cause_area')] : []);
            $validCauses = ['Environment', 'Education', 'Community Support', 'Animal Welfare'];
            $location = $field('location');
            $streetAddress = $field('street_address');
            $description = $field('description');
            $contactPerson = $field('contact_person');
            $position = $field('position');
            $contactNumber = $field('contact_number');
            $website = $field('website');
            if ($website !== '' && strlen($website) > 2048) {
                Flash::error('Website URL is too long.');
                redirect('/org/register');
            }
            $contactEmail = strtolower($field('email'));
            $userId = (int) $currentUser['id'];
            $db = Database::connection();
            $userModel = new UserModel($db);

            if (in_array('', [$orgName, $location, $streetAddress, $description, $contactPerson, $position, $contactNumber, $website], true)
                || !in_array($orgType, ['Nonprofit Organization', 'Community Group', 'School / Educational Institution', 'Government Organization', 'Other'], true)
                || !is_array($causes) || !$causes || count($causes) > 4
                || count(array_filter($causes, static fn(mixed $cause): bool => is_string($cause) && in_array($cause, $validCauses, true))) !== count($causes)
                || count(array_unique($causes)) !== count($causes)
                || mb_strlen($streetAddress) > 160 || mb_strlen($contactPerson) > 120 || mb_strlen($position) > 120) {
                Flash::error('Complete the required organization and representative details.');
                redirect('/org/register');
            }
            if (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL) || strlen($contactEmail) > 190
                || !preg_match('/^[+0-9 ().-]{7,25}$/D', $contactNumber)
                || ($website !== '' && (!filter_var($website, FILTER_VALIDATE_URL)
                    || !in_array(parse_url($website, PHP_URL_SCHEME), ['http', 'https'], true)))) {
                Flash::error('Enter a valid email, phone number and website address.');
                redirect('/org/register');
            }

            $orgModel = new OrganizationModel(Database::connection());
            if ($orgModel->findByUserId((int) $currentUser['id']) !== null) {
                Flash::info('You have already registered an organization.');
                redirect('/org/dashboard');
            }

            if (mb_strlen($orgName) > 160 || mb_strlen($location) > 160 || strlen($description) > 65535) {
                Flash::error('Limit the name and combined address to 160 characters each and shorten the description.');
                redirect('/org/register');
            }
            $logo = null;
            try {
                $logo = OrgLogo::save($_FILES['logo'] ?? []);
                if ($logo === null) {
                    throw new DomainException('Upload an organization logo.');
                }
                $db->beginTransaction();
                $lock = $db->prepare("SELECT id FROM users WHERE id = ? AND role = 'volunteer' AND is_active = 1 FOR UPDATE");
                $lock->execute([$userId]);
                $history = $db->prepare('SELECT 1 FROM registrations WHERE volunteer_id = ? LIMIT 1 FOR UPDATE');
                $history->execute([$userId]);
                if (!$lock->fetchColumn() || $history->fetchColumn()) {
                    $db->rollBack();
                    Flash::error('Only volunteers without registrations can apply. Please create a separate account.');
                    redirect('/');
                }
                $orgId = $orgModel->create($userId, $orgName, $description, $contactEmail, $location);
                $orgModel->updateDetails($orgId, $userId, [
                    'type' => $orgType, 'causes' => $causes, 'street' => $streetAddress,
                    'phone' => $contactNumber, 'website' => $website, 'person' => $contactPerson,
                    'position' => $position, 'logo' => $logo,
                ]);
                if (!$userModel->updateRole($userId, Auth::ORGANIZATION)) {
                    throw new RuntimeException('Role update failed.');
                }
                $freshUser = $userModel->findById($userId);
                if (!$freshUser) {
                    throw new RuntimeException('Account unavailable.');
                }
                $db->commit();
            } catch (Throwable $error) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                OrgLogo::discard($logo);
                error_log('Organization application: ' . $error->getMessage());
                Flash::error($error instanceof DomainException ? $error->getMessage() : 'Unable to save your application. Please try again.');
                redirect('/org/register');
            }
            Auth::login($freshUser);
            unset($_SESSION['org_old']);

            Flash::success('Organization submitted successfully! Awaiting administrator approval.');
            redirect('/org/dashboard');
        }

        // Standard account registration (Guest modal)
        $field = static fn(string $name): string => is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
        $email = strtolower(trim($field('email')));
        $password = $field('password');
        $passwordConfirmation = $field('password_confirmation') ?: $field('confirm_password');
        $firstName = trim($field('first_name'));
        $lastName = trim($field('last_name'));
        $fullName = trim($firstName . ' ' . $lastName);
        $location = trim($field('location'));

        if ($email === '' || $fullName === '' || $password === '' || $firstName === '' || $lastName === '' || $location === '') {
            Flash::error('Please fill in all required fields including your city location.');
            redirect($signupModalUrl);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || mb_strlen($fullName) > 120 || mb_strlen($location) > 160) {
            Flash::error('Please enter a valid email address.');
            redirect($signupModalUrl);
        }

        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            Flash::error('Password must be at least 8 characters long and contain both letters and numbers.');
            redirect($signupModalUrl);
        }

        if ($passwordConfirmation === '' || $password !== $passwordConfirmation) {
            Flash::error('Passwords do not match. Please verify your password confirmation.');
            redirect($signupModalUrl);
        }

        try {
            $userModel = new UserModel(Database::connection());
            if ($userModel->findByEmail($email) !== null) {
                Flash::error('An account with this email address already exists. Please log in.');
                redirect($loginModalUrl);
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $userId = $userModel->create($fullName, $email, $hash, 'volunteer', $location);
            $user = $userModel->findById($userId);
            if ($user === null) {
                throw new RuntimeException('Newly created user could not be loaded.');
            }
            Auth::login($user);
        } catch (PDOException $e) {
            error_log('Signup database error: ' . $e->getMessage());
            $message = 'We could not create your account right now. Please try again.';
            if (strtolower((string) env('APP_ENV', 'local')) === 'local') {
                $message .= ' Database: ' . $e->getMessage();
            }
            Flash::error($message);
            redirect($signupModalUrl);
        } catch (RuntimeException $e) {
            error_log('Signup session error: ' . $e->getMessage());
            Flash::error('We could not complete signup right now. Please try again.');
            redirect($signupModalUrl);
        }

        Flash::success('Account created successfully! Welcome to HelpHive.');
        $successDestination = ($returnTo !== '/' && $returnTo !== '/register') ? $returnTo : '/opportunities';
        redirect($successDestination);
    }

    /** GET /login */
    public function showLogin(): void
    {
        if (Auth::user()) {
            redirect('/');
        }
        // Login is modal-based; redirect to home with login modal opened
        redirect('/?modal=login');
    }

    /** POST /login */
    public function login(): void
    {
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        $returnTo = $this->resolveReturnUrl('/');
        $loginModalUrl = $returnTo . (str_contains($returnTo, '?') ? '&' : '?') . 'modal=login';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flash::error('Please enter a valid email address.');
            redirect($loginModalUrl);
        }

        // Rate-limiting / lockout check (G-21)
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $lockKey = 'login_lock_' . md5($ip . '_' . $email);
        $attempts = $_SESSION[$lockKey] ?? ['count' => 0, 'locked_until' => 0];

        if (!empty($attempts['locked_until']) && $attempts['locked_until'] > time()) {
            $remainingMinutes = (int) ceil(($attempts['locked_until'] - time()) / 60);
            Flash::error("Too many failed login attempts. Your account is temporarily locked. Please try again in {$remainingMinutes} minute(s).");
            redirect($loginModalUrl);
        }

        $userModel = new UserModel(Database::connection());
        try {
            if ($userModel->recentLoginAttempts($email, $ip) >= 5) {
                Flash::error('Too many failed login attempts. Please try again later.');
                redirect($loginModalUrl);
            }
        } catch (PDOException $e) { error_log('Login throttle unavailable: ' . $e->getMessage()); }
        try {
            $user = $userModel->findByEmail($email);
        } catch (PDOException $e) {
            error_log('Login database error: ' . $e->getMessage());
            Flash::error('Login is temporarily unavailable. Please try again.');
            redirect($loginModalUrl);
        }

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            try { $userModel->recordLoginAttempt($email, $ip); } catch (PDOException $e) { error_log('Login attempt record failed: ' . $e->getMessage()); }
            $attempts['count'] = ($attempts['count'] ?? 0) + 1;
            if ($attempts['count'] >= 5) {
                $attempts['locked_until'] = time() + 900; // 15-minute lockout
                $_SESSION[$lockKey] = $attempts;
                Flash::error('Too many failed login attempts. Your account is temporarily locked for 15 minutes.');
            } else {
                $_SESSION[$lockKey] = $attempts;
                $remaining = 5 - $attempts['count'];
                Flash::error("Invalid email or password. ({$remaining} attempts remaining before temporary lockout).");
            }
            redirect($loginModalUrl);
        }

        // Clear failed attempts counter on success
        unset($_SESSION[$lockKey]);

        if (empty($user['is_active'])) {
            Flash::error('Your account has been deactivated. Please contact support.');
            redirect($loginModalUrl);
        }

        Auth::login($user);
        if ($user['role'] !== Auth::ADMIN) {
            Flash::success('Welcome back, ' . $user['full_name'] . '!');
        }

        if ($user['role'] === Auth::ORGANIZATION) {
            redirect('/org/dashboard');
        } elseif ($user['role'] === Auth::ADMIN) {
            redirect('/admin/dashboard');
        } else {
            // Volunteer: return to previous page if meaningful, otherwise volunteer dashboard
            $dest = ($returnTo !== '/' && !str_starts_with($returnTo, '/org') && !str_starts_with($returnTo, '/admin'))
                ? $returnTo
                : '/volunteer/dashboard';
            redirect($dest);
        }
    }

    /** POST /logout */
    public function logout(): void
    {
        Auth::logout();
        redirect('/');
    }
}

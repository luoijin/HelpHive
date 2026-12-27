<?php
declare(strict_types=1);

/** Administrator dashboard, account directory and partner review. */
final class AdminController
{
    /** GET /admin/dashboard */
    public function dashboard(): void
    {
        Auth::requireRole(Auth::ADMIN);
        $userModel = new UserModel(Database::connection());
        $orgModel = new OrganizationModel(Database::connection());
        $hourModel = new HourModel(Database::connection());
        $contactMessages = (new ContactMessageModel(Database::connection()))->latest(5);

        $organizations = $orgModel->all();
        $roles = $userModel->roleCounts();
        $today = new DateTimeImmutable('today');
        $date = is_string($_GET['date'] ?? null) ? $_GET['date'] : '';
        $selected = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$selected || $selected->format('Y-m-d') !== $date || abs($today->diff($selected)->days) > 3650) {
            $selected = $today;
        }
        $week = $selected->modify('monday this week');
        $events = (new OpportunityModel(Database::connection()))->allPublished(
            dateFrom: $week->format('Y-m-d'),
            dateTo: $week->modify('+6 days')->format('Y-m-d'),
            includeClosed: true
        );
        $activity = [];
        foreach ($events as $event) {
            $activity[substr($event['start_at'], 0, 10)][] = [
                'time' => $event['start_at'], 'name' => $event['title'], 'detail' => $event['org_name'],
                'icon' => 'calendar-days', 'url' => '/opportunities/' . (int) $event['id'], 'action' => 'View',
            ];
        }
        foreach ($organizations as $org) {
            $activity[substr($org['created_at'], 0, 10)][] = [
                'time' => $org['created_at'], 'name' => $org['name'], 'detail' => 'Organization application',
                'icon' => 'building-2', 'url' => '/admin/organizations#org-' . (int) $org['id'], 'action' => 'Review',
            ];
        }
        foreach ($userModel->signupsForWeek($week) as $account) {
            $activity[substr($account['created_at'], 0, 10)][] = [
                'time' => $account['created_at'], 'name' => $account['full_name'], 'detail' => 'Account created',
                'icon' => 'user-plus', 'url' => '/admin/users?' . http_build_query(['q' => $account['email']]), 'action' => 'View',
            ];
        }
        view('admin/dashboard', [
            'selected' => $selected,
            'week' => $week,
            'today' => $today,
            'activity' => $activity,
            'organizations' => $organizations,
            'queue' => array_filter($organizations, static fn(array $org): bool => $org['review_status'] === 'pending'),
            'recent' => $userModel->recentSignups(),
            'contactMessages' => $contactMessages,
            'roles' => $roles,
            'title' => 'Admin Dashboard — HelpHive',
            'stats' => [
                'users_count' => array_sum($roles),
                'total_verified_hours' => $hourModel->platformTotalVerified(),
            ],
        ], 'layouts/admin');
    }

    /** GET /admin/messages — Contact requests for administrators. */
    public function messages(): void
    {
        Auth::requireRole(Auth::ADMIN);
        view('admin/messages', [
            'title' => 'Contact Messages — HelpHive',
            'messages' => (new ContactMessageModel(Database::connection()))->latest(),
        ], 'layouts/admin');
    }

    /** GET /admin/users */
    public function users(): void
    {
        Auth::requireRole(Auth::ADMIN);
        $userModel = new UserModel(Database::connection());
        $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        if (mb_strlen($search) > 190) {
            Flash::error('Search must be at most 190 characters.');
            redirect('/admin/users');
        }
        $role = $_GET['role'] ?? '';
        if (!in_array($role, [Auth::VOLUNTEER, Auth::ORGANIZATION, Auth::ADMIN], true)) {
            $role = '';
        }
        $users = $userModel->all($search, $role);

        view('admin/users', [
            'title' => 'Manage Users — HelpHive',
            'users' => $users,
            'search' => $search,
            'role' => $role,
        ], 'layouts/admin');
    }

    /** POST /admin/users/{id}/toggle */
    public function toggleUser(int $id): void
    {
        Auth::requireRole(Auth::ADMIN);
        $params = [];
        if (is_string($_POST['q'] ?? null) && trim($_POST['q']) !== '' && mb_strlen($_POST['q']) <= 190) {
            $params['q'] = trim($_POST['q']);
        }
        if (in_array($_POST['role'] ?? null, [Auth::VOLUNTEER, Auth::ORGANIZATION, Auth::ADMIN], true)) {
            $params['role'] = $_POST['role'];
        }
        $back = '/admin/users' . ($params ? '?' . http_build_query($params) : '');

        if ($id === (int) Auth::id()) {
            Flash::error('You cannot deactivate your own administrator account.');
            redirect($back);
        }

        $active = $_POST['active'] ?? null;
        if (!in_array($active, ['0', '1'], true) || $id < 1) {
            Flash::error('Choose Activate or Deactivate for a valid account.');
            redirect($back);
        }
        $userModel = new UserModel(Database::connection());
        $account = $userModel->findById($id);
        if (!$account || (int) $account['is_active'] === (int) $active) {
            Flash::error('Account missing or already in the requested state.');
            redirect($back);
        }
        if (!$userModel->setActive($id, (int) Auth::id(), (int) $active)) {
            Flash::error('Account missing or already in the requested state.');
            redirect($back);
        }

        Flash::success($active === '1' ? 'Account activated.' : 'Account deactivated.');
        redirect($back);
    }

    /** GET /admin/organizations */
    public function organizations(): void
    {
        Auth::requireRole(Auth::ADMIN);
        $orgModel = new OrganizationModel(Database::connection());
        $organizations = $orgModel->all();

        $status = $_GET['status'] ?? 'all';
        if (!in_array($status, ['all', 'approved', 'pending', 'rejected'], true)) {
            $status = 'all';
        }
        view('admin/organizations', [
            'status' => $status,
            'title' => 'Organizations — HelpHive',
            'organizations' => $organizations,
        ], 'layouts/admin');
    }

    /** POST /admin/organizations/{id}/approve */
    public function approveOrg(int $id): void
    {
        Auth::requireRole(Auth::ADMIN);
        $this->review($id, true);
    }

    /** Reject an application or withdraw approval. */
    public function rejectOrg(int $id): void
    {
        Auth::requireRole(Auth::ADMIN);
        $this->review($id, false);
    }

    /** Notify the owner once per successful review transition. */
    private function review(int $id, bool $approve): void
    {
        $expected = $_POST['expected'] ?? '';
        $snapshot = $_POST['application'] ?? '';
        $back = ($_POST['from'] ?? '') === 'dashboard' ? '/admin/dashboard' : '/admin/organizations';
        if ($id < 1 || !is_string($snapshot) || !preg_match('/^[a-f0-9]{64}$/D', $snapshot)
            || !in_array($expected, ['pending', 'approved', 'rejected'], true)) {
            Flash::error('Invalid review request. Refresh the page and try again.');
            redirect($back);
        }
        try {
            $org = (new OrganizationModel(Database::connection()))->review($id, $expected, $snapshot, $approve);
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            redirect($back);
        } catch (PDOException $e) {
            error_log('Organization review: ' . $e->getMessage());
            Flash::error('Unable to save this review. Please try again.');
            redirect($back);
        }

        $decision = $approve ? 'approved' : 'rejected';
        Notify::send((int) $org['user_id'], 'organization',
            "Your organization '{$org['name']}' was {$decision}.", '/org/dashboard');
        Flash::success("{$org['name']} was {$decision}.");
        redirect($back);
    }
}

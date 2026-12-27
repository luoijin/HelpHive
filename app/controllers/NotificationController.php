<?php
declare(strict_types=1);

/** Role-specific inbox and owner-scoped read actions. */
final class NotificationController
{
    /** GET /notifications — keep administrators in the admin workspace. */
    public function index(): void
    {
        $user = Auth::requireLogin();
        if ($user['role'] === Auth::ADMIN) {
            redirect('/admin/notifications');
        }
        $this->inbox($user);
    }

    /** GET /admin/notifications */
    public function adminInbox(): void
    {
        $this->inbox(Auth::requireRole(Auth::ADMIN));
    }

    /** Display the current user's own notices in their account layout. */
    private function inbox(array $user): void
    {
        $isAdmin = $user['role'] === Auth::ADMIN;
        $notices = (new NotificationModel(Database::connection()))->forUser((int) $user['id']);
        foreach ($notices as $index => $notice) {
            $notices[$index]['link'] = self::destinationForRole($notice['link'] ?? '', $user['role']);
        }
        view($isAdmin ? 'admin/notifications' : 'notifications/index', [
            'title' => 'Notifications',
            'notifications' => $notices,
        ], $isAdmin ? 'layouts/admin' : 'layouts/main');
    }

    /** POST /notifications/{id}/read */
    public function read(int $id): void
    {
        $user = Auth::requireLogin();
        $notifModel = new NotificationModel(Database::connection());
        $notifModel->markAsRead($id, (int) $user['id']);

        redirect($user['role'] === Auth::ADMIN ? '/admin/notifications' : '/notifications');
    }

    /** POST /notifications/read-all */
    public function readAll(): void
    {
        $user = Auth::requireLogin();
        $notifModel = new NotificationModel(Database::connection());
        $notifModel->markAllAsRead((int) $user['id']);

        Flash::success('All notifications marked as read.');
        redirect($user['role'] === Auth::ADMIN ? '/admin/notifications' : '/notifications');
    }
    /** Only link to detail pages accessible to the current account role. */
    public static function destinationForRole(string $link, string $role): ?string
    {
        if ($link === '') {
            return null;
        }
        if ($role === Auth::ADMIN) {
            return preg_match('~^/admin/(dashboard|users|organizations|messages|notifications)(?:[?#][a-zA-Z0-9%=_&.+-]+)?$~D', $link)
                ? $link : '/admin/dashboard';
        }
        if (preg_match('~^/(?:volunteer/(dashboard|registrations|hours|saved)|opportunities/[0-9]+)$~D', $link)) {
            return $link;
        }
        if ($role === Auth::ORGANIZATION && preg_match('~^/org/(?:dashboard|opportunities(?:/[0-9]+/attendance)?|profile)$~D', $link)) {
            return $link;
        }
        return $role === Auth::ORGANIZATION ? '/org/dashboard' : '/volunteer/dashboard';
    }
}

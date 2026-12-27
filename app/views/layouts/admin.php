<?php
declare(strict_types=1);

$admin = Auth::user();
$adminInitials = implode('', array_map(static fn(string $part): string => mb_strtoupper(mb_substr($part, 0, 1)), array_slice(preg_split('/\s+/', trim($admin['name'])) ?: [], 0, 2)));
$adminNotices = array_slice((new NotificationModel(Database::connection()))->forUser((int) $admin['id']), 0, 5);
$section = basename($view);
$links = ['dashboard' => ['Dashboard', 'house'], 'organizations' => ['Organizations', 'building-2'], 'users' => ['Users', 'users']];
$links['notifications'] = ['Notifications', 'bell'];
$links['messages'] = ['Messages', 'message-circle'];
$menuItems = [
    'organizations' => ['?status=pending' => 'Pending reviews', '?status=approved' => 'Approved', '?status=rejected' => 'Rejected'],
    'users' => ['?role=volunteer' => 'Volunteers', '?role=organization' => 'Organizations', '?role=admin' => 'Administrators'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>?v=<?= filemtime(BASE_PATH . '/public/assets/css/admin.css') ?>">
  <script async src="https://unpkg.com/lucide@latest" onload="window.lucide?.createIcons()"></script>
  <script defer src="<?= e(asset('assets/js/admin.js')) ?>?v=<?= filemtime(BASE_PATH . '/public/assets/js/admin.js') ?>"></script>
</head>
<body>
<aside aria-label="HelpHive admin">
  <button type="button" class="rail-toggle" aria-haspopup="dialog" aria-controls="admin-drawer" aria-label="Open navigation"><i data-lucide="menu"></i></button>
  <nav id="admin-nav" aria-label="Administration">
    <?php foreach ($links as $key => [$label, $icon]): ?>
      <a href="/admin/<?= e($key) ?>" aria-label="<?= e($label) ?>" title="<?= e($label) ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>><i data-lucide="<?= e($icon) ?>"></i><span><?= e($label) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="bottom">
    <form action="/logout" method="post"><?= Csrf::field() ?><button title="Log out" aria-label="Log out"><i data-lucide="log-out"></i><span>Log out</span></button></form>
  </div>
</aside>
<dialog id="admin-drawer" aria-labelledby="drawer-title">
  <div class="drawer-head">
    <b id="drawer-title"><span><i data-lucide="hexagon"></i></span>HelpHive</b>
    <form method="dialog"><button aria-label="Close navigation" autofocus><i data-lucide="x"></i></button></form>
  </div>
  <nav aria-label="Admin menu">
    <?php foreach ($links as $key => [$label, $icon]): ?>
      <div>
        <a class="destination" href="/admin/<?= e($key) ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>>
          <i data-lucide="<?= e($icon) ?>"></i><?= e($label) ?>
        </a>
        <?php foreach ($menuItems[$key] ?? [] as $query => $caption): ?>
          <a class="sub-link" href="/admin/<?= e($key . $query) ?>"><?= e($caption) ?></a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </nav>
  <form action="/logout" method="post"><?= Csrf::field() ?><button class="destination"><i data-lucide="log-out"></i>Log out</button></form>
</dialog>
<div class="workspace">
  <header>
    <button type="button" class="rail-toggle mobile-menu" aria-haspopup="dialog" aria-controls="admin-drawer" aria-label="Open navigation"><i data-lucide="menu"></i></button>
    <h1><?= e($links[$section][0]) ?></h1>
    <form class="quick-search" action="/admin/users" method="get" role="search">
      <i data-lucide="search"></i>
      <input type="search" name="q" placeholder="Search users" value="<?= e($search ?? '') ?>" maxlength="190" aria-label="Search users by name or email">
      <kbd>Ctrl K</kbd>
    </form>
    <div class="identity">
      <a class="primary shortcut" href="/admin/organizations?status=pending" title="Review applications" aria-label="Review applications"><i data-lucide="clipboard-check"></i></a>
      <details class="admin-notifications">
        <summary class="admin-bell" title="Notifications" aria-label="Notifications"><i data-lucide="bell"></i></summary>
        <div class="admin-notification-list">
          <strong>Notifications</strong>
          <?php if (!$adminNotices): ?><p>No notifications yet.</p><?php endif; ?>
          <?php foreach ($adminNotices as $notice): ?>
            <a href="<?= e(NotificationController::destinationForRole($notice['link'] ?? '', Auth::ADMIN) ?: '/admin/notifications') ?>"><?= e($notice['message']) ?><small><?= e(date('M j, g:i A', strtotime($notice['created_at']))) ?></small></a>
          <?php endforeach; ?>
          <a href="/admin/notifications">View all notifications</a>
        </div>
      </details>
      <button type="button" id="appearance" title="Toggle theme" aria-label="Dark mode" aria-pressed="false"><i data-lucide="sun"></i></button>
      <details class="profile">
        <summary aria-label="Administrator menu">
          <b class="avatar"><?= e($adminInitials) ?></b>
          <span class="sr-only"><?= e($admin['name']) ?> account menu</span>
        </summary>
        <div class="profile-menu" aria-label="Administrator account actions">
          <a href="/admin/users?role=admin"><i data-lucide="shield"></i>Administrators</a>
          <a href="/admin/notifications"><i data-lucide="inbox"></i>Notifications</a>
          <a href="/admin/messages"><i data-lucide="message-circle"></i>Contact messages</a>
          <a href="/account/settings"><i data-lucide="settings"></i>Account Settings</a>
          <form method="post" action="/logout"><?= Csrf::field() ?><button type="submit"><i data-lucide="log-out"></i>Log out</button></form>
        </div>
      </details>
    </div>
  </header>
  <main>
    <?php foreach (Flash::all() as $type => $messages): foreach ($messages as $message): ?>
      <p class="notice <?= e($type) ?>" role="alert"><?= e($message) ?></p>
    <?php endforeach; endforeach; ?>
    <?= $content ?>
  </main>
</div>
<dialog id="confirm" aria-labelledby="question">
  <h2 id="question"></h2>
  <p id="effect"></p>
  <form method="dialog" class="actions">
    <button value="cancel" autofocus>Cancel</button>
    <button value="yes" class="primary" id="proceed">Confirm</button>
  </form>
</dialog>
</body>
</html>

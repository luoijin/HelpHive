<?php
declare(strict_types=1);

$currentUser = Auth::user();
$isLoggedIn = $currentUser !== null;
$userRole = $currentUser['role'] ?? 'guest';
$userName = $currentUser['name'] ?? 'Volunteer';
$initials = implode('', array_map(static fn(string $part): string => mb_strtoupper(mb_substr($part, 0, 1)), array_slice(preg_split('/\s+/', trim($userName)) ?: [], 0, 2)));
$recentNotifications = $isLoggedIn ? array_slice((new NotificationModel(Database::connection()))->forUser((int) Auth::id()), 0, 5) : [];
$bookmarkCount = 0;
if ($userRole === Auth::VOLUNTEER) {
    $bookmarkCount = (new SavedOpportunityModel(Database::connection()))->countForUser((int) Auth::id());
}
?>
<!-- ================= HEADER / NAVBAR ================= -->
<header class="main-header">
  <div class="nav-container">
    <!-- Left Section: Logo + Navigation Links Beside It -->
    <div class="nav-left">
      <!-- Brand Logo: HelpHive -->
      <a href="<?= $userRole === Auth::ADMIN ? '/admin/dashboard' : '/' ?>" class="brand-logo" aria-label="HelpHive Home">
        <img src="<?= asset('assets/images/designs/logo-text.png') ?>" alt="HelpHive" class="logo-img">
      </a>

      <!-- Navigation Links (directly beside the logo on the left) -->
      <?php $currentPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH); ?>
      <nav class="nav-links">
        <?php if ($userRole !== Auth::ADMIN): ?>
        <a href="/" class="nav-item <?= ($currentPath === '/') ? 'active' : '' ?>" id="nav-link-home">Home</a>
        <a href="/opportunities" class="nav-item <?= str_starts_with($currentPath, '/opportunities') ? 'active' : '' ?>" id="nav-link-search">Search Opportunities</a>
        <?php endif; ?>
        <?php if (!$isLoggedIn || $userRole === Auth::VOLUNTEER): ?>
          <a href="/register?role=organization" class="nav-item <?= (str_contains($_SERVER['REQUEST_URI'] ?? '', 'role=organization') || str_starts_with($currentPath, '/org/register')) ? 'active' : '' ?>" id="nav-link-register-org">Register Organization</a>
        <?php elseif ($userRole === Auth::ADMIN): ?>
          <a href="/admin/dashboard" class="nav-item">Admin Dashboard</a>
        <?php elseif ($userRole === Auth::ORGANIZATION): ?>
          <a href="/org/opportunities/create" class="nav-item">Post Opportunity</a>
        <?php endif; ?>
      </nav>
    </div>

    <!-- Right Section: Actions -->
    <div class="nav-right">
      <?php if (!$isLoggedIn): ?>
        <!-- Guest Actions -->
        <div class="nav-actions guest-only" style="display: flex;">
          <button type="button" class="btn btn-ghost" onclick="openModal('login-modal')">Log In</button>
          <button type="button" class="btn btn-primary" onclick="openModal('signup-modal')">Sign Up</button>
        </div>
      <?php else: ?>
        <!-- Logged-in Actions -->
        <div class="nav-actions user-only" style="display: flex;">
          <details class="header-notifications">
            <summary aria-label="Notifications" title="Notifications"><i data-lucide="bell"></i><?php if (count(array_filter($recentNotifications, static fn(array $notice): bool => !$notice['is_read']))): ?><span class="notification-dot"></span><?php endif; ?></summary>
            <div class="notification-popover">
              <strong>Notifications</strong>
              <?php if (!$recentNotifications): ?><p>No notifications yet.</p><?php endif; ?>
              <?php foreach ($recentNotifications as $notice): ?>
                <a href="<?= e(NotificationController::destinationForRole($notice['link'] ?? '', $userRole) ?: ($userRole === Auth::ADMIN ? '/admin/notifications' : '/notifications')) ?>"><span><?= e($notice['message']) ?></span><small><?= e(date('M j, g:i A', strtotime($notice['created_at']))) ?></small></a>
              <?php endforeach; ?>
              <a href="/notifications">View all notifications</a>
            </div>
          </details>
          <div class="profile-trigger-wrapper">
            <button type="button" class="profile-trigger-btn" id="profile-dropdown-btn" onclick="toggleProfileMenu()">
              <span class="profile-initials" aria-hidden="true"><?= e($initials) ?></span>
              <span class="sr-only">Open account menu</span>
            </button>

            <!-- Profile / Options Dropdown Menu -->
            <div class="profile-dropdown-menu" id="profile-dropdown">
              <?php if ($userRole === Auth::VOLUNTEER): ?>
                <!-- MY ACTIVITIES -->
                <div class="menu-section-header">MY ACTIVITIES</div>
                <a href="/volunteer/saved" class="dropdown-link">
                  <i data-lucide="bookmark" class="menu-icon"></i>
                  <span>Saved Opportunities <b data-saved-count><?= (int) $bookmarkCount ?></b></span>
                </a>
                <a href="/volunteer/registrations" class="dropdown-link">
                  <i data-lucide="clipboard-list" class="menu-icon"></i>
                  <span>My Applications</span>
                </a>
                <a href="/volunteer/hours" class="dropdown-link">
                  <i data-lucide="clock" class="menu-icon"></i>
                  <span>My Service Hours</span>
                </a>
                <div class="menu-section-header">ORGANIZATION</div>
                <a href="/org/register" class="dropdown-link"><i data-lucide="building-2" class="menu-icon"></i><span>My Organization</span></a>
                <a href="/org/register" class="dropdown-link"><i data-lucide="calendar-plus" class="menu-icon"></i><span>Post an Opportunity</span></a>
                <a href="/org/register" class="dropdown-link"><i data-lucide="users" class="menu-icon"></i><span>Manage Volunteers &amp; Hours</span></a>
                <a href="/org/register" class="dropdown-link"><i data-lucide="chart-no-axes-combined" class="menu-icon"></i><span>Participation Reports</span></a>
              <?php endif; ?>

              <?php if ($userRole === Auth::ORGANIZATION): ?>
                <!-- ORGANIZATION -->
                <div class="menu-section-header">ORGANIZATION</div>
                <a href="/org/dashboard" class="dropdown-link">
                  <i data-lucide="building-2" class="menu-icon"></i>
                  <span>My Organization</span>
                </a>
                <a href="/org/opportunities/create" class="dropdown-link">
                  <i data-lucide="calendar-plus" class="menu-icon"></i>
                  <span>Post an Opportunity</span>
                </a>
                <a href="/org/opportunities" class="dropdown-link">
                  <i data-lucide="clipboard-check" class="menu-icon"></i>
                  <span>Manage Volunteers &amp; Hours</span>
                </a>
                <a href="/org/reports" class="dropdown-link">
                  <i data-lucide="trending-up" class="menu-icon"></i>
                  <span>Participation Reports</span>
                </a>

                <!-- MY VOLUNTEERING (Dual Capacity) -->
                <div class="menu-section-header">MY VOLUNTEERING</div>
                <a href="/volunteer/dashboard" class="dropdown-link">
                  <i data-lucide="layout-dashboard" class="menu-icon"></i>
                  <span>Volunteer Dashboard</span>
                </a>

                <a href="/volunteer/registrations" class="dropdown-link">
                  <i data-lucide="clipboard-list" class="menu-icon"></i>
                  <span>My Applications</span>
                </a>
                <a href="/volunteer/hours" class="dropdown-link">
                  <i data-lucide="clock" class="menu-icon"></i>
                  <span>My Service Hours</span>
                </a>
              <?php endif; ?>

              <?php if ($userRole === Auth::ADMIN): ?>
                <!-- ADMIN -->
                <div class="menu-section-header">ADMINISTRATION</div>
                <a href="/admin/dashboard" class="dropdown-link">
                  <i data-lucide="shield" class="menu-icon"></i>
                  <span>Admin Dashboard</span>
                </a>
                <a href="/admin/users" class="dropdown-link">
                  <i data-lucide="users" class="menu-icon"></i>
                  <span>Manage Users</span>
                </a>
                <a href="/admin/organizations" class="dropdown-link">
                  <i data-lucide="check-square" class="menu-icon"></i>
                  <span>Approve Organizations</span>
                </a>
              <?php endif; ?>

              <!-- ACCOUNT -->
              <div class="menu-section-header">ACCOUNT</div>
              <a href="/profile" class="dropdown-link"><i data-lucide="user-round" class="menu-icon"></i><span>My Profile</span></a>
              <a href="/notifications" class="dropdown-link">
                <i data-lucide="bell" class="menu-icon"></i>
                <span>Notifications</span>
              </a>
              <a href="/account/settings" class="dropdown-link"><i data-lucide="settings" class="menu-icon"></i><span>Account Settings</span></a>
              <div class="menu-divider"></div>
              <form action="/logout" method="POST" style="margin: 0;">
                <?= Csrf::field() ?>
                <button type="submit" class="dropdown-link logout-btn" style="width: 100%; text-align: left; background: none; border: none; cursor: pointer;">
                  <i data-lucide="log-out" class="menu-icon"></i>
                  <span>Log Out</span>
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</header>

<?php
declare(strict_types=1);
$sidebarPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$hasOrganization = (Auth::user()['role'] ?? '') === Auth::ORGANIZATION;
?>
<aside class="user-sidebar" aria-label="Account navigation">
  <div class="menu-section-header">MY ACTIVITIES</div>
  <?php if ((Auth::user()['role'] ?? '') === Auth::VOLUNTEER): ?>
    <a href="/volunteer/saved" <?= $sidebarPath === '/volunteer/saved' ? 'aria-current="page"' : '' ?>><i data-lucide="bookmark"></i>Saved Opportunities</a>
  <?php endif; ?>
  <a href="/volunteer/registrations" <?= $sidebarPath === '/volunteer/registrations' ? 'aria-current="page"' : '' ?>><i data-lucide="clipboard-list"></i>My Applications</a>
    <div class="menu-section-header">ORGANIZATION</div>
    <a href="<?= $hasOrganization ? '/org/dashboard' : '/org/register' ?>" <?= $sidebarPath === '/org/dashboard' ? 'aria-current="page"' : '' ?>><i data-lucide="building-2"></i>My Organization</a>
    <a href="<?= $hasOrganization ? '/org/opportunities/create' : '/org/register' ?>" <?= $sidebarPath === '/org/opportunities/create' ? 'aria-current="page"' : '' ?>><i data-lucide="calendar-plus"></i>Post an Opportunity</a>
    <a href="<?= $hasOrganization ? '/org/opportunities' : '/org/register' ?>" <?= $sidebarPath === '/org/opportunities' ? 'aria-current="page"' : '' ?>><i data-lucide="users"></i>Manage Volunteers &amp; Hours</a>
    <a href="<?= $hasOrganization ? '/org/reports' : '/org/register' ?>" <?= $sidebarPath === '/org/reports' ? 'aria-current="page"' : '' ?>><i data-lucide="chart-no-axes-combined"></i>Participation Reports</a>
  <div class="menu-section-header">ACCOUNT</div>
  <a href="/profile" <?= $sidebarPath === '/profile' ? 'aria-current="page"' : '' ?>><i data-lucide="user-round"></i>My Profile</a>
  <a href="/notifications" <?= $sidebarPath === '/notifications' ? 'aria-current="page"' : '' ?>><i data-lucide="bell"></i>Notifications</a>
  <a href="/account/settings" <?= $sidebarPath === '/account/settings' ? 'aria-current="page"' : '' ?>><i data-lucide="settings"></i>Account Settings</a>
  <form action="/logout" method="post"><?= Csrf::field() ?><button type="submit"><i data-lucide="log-out"></i>Log Out</button></form>
</aside>

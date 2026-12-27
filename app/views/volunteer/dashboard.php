<?php
declare(strict_types=1);
$user = Auth::user();
?>
<section id="view-volunteer-dashboard" class="account-page section-container">
  <header class="account-page-heading"><p class="dashboard-eyebrow">YOUR DASHBOARD</p><h1>Welcome back, <?= e($user['name'] ?? 'Volunteer') ?>!</h1><p>Here is a quick snapshot of your community volunteering journey.</p></header>
  <div class="dashboard-stat-grid">
    <a href="/volunteer/hours" class="dashboard-stat"><span class="dashboard-stat-icon"><i data-lucide="badge-check"></i></span><span>Verified Service Hours</span><strong><?= e(number_format((float) ($verifiedHours ?? 0), 2)) ?> <small>hrs</small></strong><p>Confirmed by organizations</p></a>
    <a href="/volunteer/hours" class="dashboard-stat"><span class="dashboard-stat-icon"><i data-lucide="hourglass"></i></span><span>Pending Verification</span><strong><?= e(number_format((float) ($pendingHours ?? 0), 2)) ?> <small>hrs</small></strong><p>Waiting for organizer review</p></a>
    <a href="/volunteer/registrations" class="dashboard-stat"><span class="dashboard-stat-icon"><i data-lucide="calendar-days"></i></span><span>Your Applications</span><strong><?= (int) ($registrationsCount ?? 0) ?></strong><p>Registrations and upcoming events</p></a>
  </div>
  <div class="dashboard-next"><div><p class="dashboard-eyebrow">MAKE AN IMPACT</p><h2>Find your next opportunity</h2><p>Explore open volunteer activities that match your interests and schedule.</p></div><a href="/opportunities" class="btn btn-primary">Browse opportunities <i data-lucide="arrow-up-right"></i></a></div>
  <div class="dashboard-links"><a href="<?= $user['role'] === Auth::VOLUNTEER ? '/volunteer/saved' : '/volunteer/registrations' ?>"><i data-lucide="bookmark"></i><span><?= $user['role'] === Auth::VOLUNTEER ? 'Saved opportunities' : 'My applications' ?></span><i data-lucide="arrow-right"></i></a><a href="/profile"><i data-lucide="user-round"></i><span>Complete your profile</span><i data-lucide="arrow-right"></i></a></div>
</section>

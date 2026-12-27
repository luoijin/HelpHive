<?php
declare(strict_types=1);
$registrationsList = $registrations ?? [];
$privateDetails = (new RegistrationModel(Database::connection()))->privateDetailsForViewer((int) Auth::id());
$approved = array_filter($registrationsList, static fn(array $r): bool => in_array($r['status'], ['registered','approved'], true));
$pending = array_filter($registrationsList, static fn(array $r): bool => in_array($r['status'], ['pending','waitlisted'], true));
?>
<section id="view-applications" class="account-page section-container">
  <header class="account-page-heading"><h1>My Applications</h1><p>Keep track of your volunteer registrations and upcoming activities.</p></header>
  <div class="application-stats"><div><span>Total</span><strong><?= count($registrationsList) ?></strong><small>Applications</small></div><div><span>Pending</span><strong><?= count($pending) ?></strong><small>Awaiting review</small></div><div><span>Approved</span><strong><?= count($approved) ?></strong><small>Confirmed</small></div></div>
  <div class="applications-heading"><h2>Your Applications</h2><span><?= count($registrationsList) ?> <?= count($registrationsList) === 1 ? 'application' : 'applications' ?></span></div>
  <nav class="application-filters" aria-label="Application status filters"><button type="button" class="active" data-app-filter="all" aria-pressed="true">All</button><button type="button" data-app-filter="pending" aria-pressed="false">Pending</button><button type="button" data-app-filter="approved" aria-pressed="false">Approved</button><button type="button" data-app-filter="declined" aria-pressed="false">Declined</button><button type="button" data-app-filter="cancelled" aria-pressed="false">Cancelled</button></nav>
  <div class="application-list">
  <?php foreach ($registrationsList as $reg): ?>
    <?php $status = $reg['status'] === 'registered' ? 'approved' : ($reg['status'] === 'waitlisted' ? 'pending' : $reg['status']); $photo = match ($reg['cause_area'] ?? '') { 'Animal Welfare' => 'listing-animal-shelter-assistant.jpg', 'Education' => 'listing-weekend-reading-uddies.jpg', 'Environment' => 'listing-coastal-cleanup-drive.png', default => 'listing-community-care- companion.jpg' }; ?>
<article class="application-item" data-app-status="<?= e($status) ?>"><div class="application-image"><img src="<?= e(asset('assets/images/designs/' . $photo)) ?>" alt="" loading="lazy"></div><div class="application-body"><h3><?= e($reg['title']) ?></h3><p class="application-org"><?= e($reg['org_name']) ?></p><div class="application-status <?= e($status) ?>"><i data-lucide="<?= $status === 'approved' ? 'circle-check' : 'clock-3' ?>"></i><strong><?= e(ucfirst($status)) ?></strong><span><?= $status === 'approved' ? 'Your registration is confirmed.' : ($status === 'pending' ? 'Your application is waiting for review.' : 'Your registration status has been updated.') ?></span></div><div class="application-bottom"><div><span><i data-lucide="calendar-days"></i><?= e(date('D, M j, Y · g:i A', strtotime($reg['start_at']))) ?></span><span><i data-lucide="map-pin"></i><?= e($reg['location']) ?></span></div><a href="/opportunities/<?= (int) $reg['opportunity_id'] ?>" class="btn btn-primary">View Opportunity</a></div><?php if ($reg['status'] === 'registered'): ?><form action="/registrations/<?= (int) $reg['id'] ?>/cancel" method="post" onsubmit="return confirm('Cancel this registration?')"><?= Csrf::field() ?><button class="application-cancel">Cancel registration</button></form><?php endif; ?>
    <?php if (isset($privateDetails[$reg['id']])): $details = $privateDetails[$reg['id']]; ?>
      <details><summary>Your private registration details</summary>
        <p>Contact number: <?= e($details['phone']) ?></p>
        <p>Reason: <?= nl2br(e($details['reason'] ?? 'Not provided')) ?></p>
        <p>Notes: <?= nl2br(e($details['notes'] ?? 'Not provided')) ?></p>
        <p>Attendance and guidelines confirmed: <?= e($details['consented_at']) ?> (<?= e($details['terms_version']) ?>)</p>
      </details>
    <?php endif; ?>
    </div></article>
  <?php endforeach; ?>
  <div class="account-empty" id="application-empty" <?= $registrationsList ? 'hidden' : '' ?>><h3>No applications here</h3><p>Browse volunteer opportunities and apply to an activity that interests you.</p><a href="/opportunities">Browse opportunities</a></div>
  </div>
</section>
<script>document.querySelectorAll('[data-app-filter]').forEach(button=>button.addEventListener('click',()=>{const choice=button.dataset.appFilter;let visible=0;document.querySelectorAll('.application-item').forEach(item=>{item.hidden=choice!=='all'&&item.dataset.appStatus!==choice;if(!item.hidden)visible++});document.getElementById('application-empty').hidden=visible!==0;document.querySelectorAll('[data-app-filter]').forEach(tab=>{tab.classList.toggle('active',tab===button);tab.setAttribute('aria-pressed',tab===button?'true':'false')})}));</script>

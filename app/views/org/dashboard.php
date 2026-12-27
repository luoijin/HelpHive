<?php
declare(strict_types=1);
$org = $organization ?? null;
$opps = $opportunities ?? [];
?>
<section class="org-workspace section-container">
  <header class="account-page-heading"><h1>My Organization</h1><p>Manage your organization, volunteer opportunities, and participation records.</p></header>
  <?php if (!$org): ?>
    <div class="org-panel org-empty"><h2>No organization yet</h2><p>Register an organization to start posting opportunities and managing volunteers.</p><a class="org-yellow-button" href="/org/register">Register your organization</a></div>
  <?php else: ?>
    <div class="org-panel">
      <div class="org-panel-heading"><div class="org-identity">
        <?php if (!empty($org['logo_path'])): ?><img src="<?= e(asset($org['logo_path'])) ?>" alt="<?= e($org['name']) ?> logo"><?php else: ?><span class="org-icon"><i data-lucide="building-2"></i></span><?php endif; ?>
        <div><h2><?= e($org['name']) ?></h2><span class="org-status <?= $org['is_approved'] ? 'approved' : ($org['rejected_at'] ? 'rejected' : '') ?>"><?= $org['is_approved'] ? 'Approved' : ($org['rejected_at'] ? 'Rejected' : 'Pending review') ?></span></div>
      </div><a class="org-outline-button" href="/org/profile">Edit organization</a></div>
      <?php if (!$org['is_approved']): ?><p><?= $org['rejected_at'] ? 'Update your profile and resubmit it for review.' : 'Your registration is awaiting administrator approval. You can save opportunity drafts.' ?></p><?php endif; ?>
      <div class="org-panel-grid"><dl class="org-info"><div><dt>Organization type</dt><dd><?= e($org['organization_type'] ?? '—') ?></dd></div><div><dt>Cause areas</dt><dd><?= e(implode(', ', json_decode($org['cause_areas'] ?? '[]', true) ?: [])) ?></dd></div><div><dt>About</dt><dd><?= e($org['description'] ?? '—') ?></dd></div></dl><dl class="org-info"><div><dt>Location</dt><dd><?= e($org['location'] ?? '—') ?></dd></div><div><dt>Email</dt><dd><?= e($org['contact_email'] ?? '—') ?></dd></div><div><dt>Contact person</dt><dd><?= e($org['contact_person'] ?? '—') ?></dd></div></dl></div>
    </div>
    <div class="org-stat-grid"><div class="org-stat"><i data-lucide="calendar-days"></i><strong><?= count($opps) ?></strong><span>Opportunities</span></div><div class="org-stat"><i data-lucide="users"></i><strong><?= (int) ($stats['volunteers_count'] ?? 0) ?></strong><span>Volunteer registrations</span></div><div class="org-stat"><i data-lucide="hourglass"></i><strong><?= number_format((float) ($stats['verified_hours'] ?? 0), 1) ?> hrs</strong><span>Verified hours</span></div><div class="org-stat"><i data-lucide="circle-check"></i><strong><?= count(array_filter($opps, static fn($row) => $row['status'] === 'published')) ?></strong><span>Published</span></div></div>
    <div class="org-panel"><div class="org-panel-heading"><div><h2>Your opportunities</h2><p>Review drafts, published activities, and attendance.</p></div><div class="org-actions"><a class="org-outline-button" href="/org/opportunities">Manage volunteers &amp; hours</a><a class="org-yellow-button" href="/org/opportunities/create">Post an Opportunity</a></div></div>
      <?php if (!$opps): ?><p class="org-empty">No opportunities yet. Start with a draft or post your first activity.</p><?php else: ?><div class="org-table-wrap"><table class="org-table"><thead><tr><th>Opportunity</th><th>Date</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($opps as $opp): ?><tr><td><?= e($opp['title']) ?></td><td><?= e(date('M j, Y', strtotime($opp['start_at']))) ?></td><td><span class="org-status <?= $opp['status'] === 'published' ? 'approved' : ($opp['status'] === 'cancelled' ? 'rejected' : '') ?>"><?= e(ucfirst($opp['status'])) ?></span></td><td><a href="/org/opportunities/<?= (int) $opp['id'] ?>/<?= in_array($opp['status'], ['draft','published'], true) ? 'edit' : 'attendance' ?>">Manage</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </div>
  <?php endif; ?>
</section>

<?php
declare(strict_types=1);
$opps = $opportunities ?? [];
$rows = $roster ?? [];
$allRows = $allRoster ?? [];
$selected = $selectedOpportunityId ?? null;
$tab = $rosterTab ?? 'all';
$verifiedHours = array_reduce($allRows, static fn(float $sum, array $row): float => $sum + ($row['verification_status'] === 'verified' ? (float) ($row['hours_verified'] ?? 0) : 0), 0.0);
$tabUrl = static fn(string $t): string => '/org/opportunities?' . http_build_query(array_filter(['opportunity' => $selected, 'tab' => $t]));
?>
<section class="org-workspace section-container">
  <?php if (isset($_SESSION['posting_result'])):
    [$savedId, $savedStatus] = $_SESSION['posting_result'];
    unset($_SESSION['posting_result']);
    if ($savedStatus === 'draft'): ?>
    <dialog id="draft-confirmation" class="org-modal">
      <h2>Draft saved successfully!</h2>
      <p>Your draft will stay private until you publish it.</p>
      <a class="org-yellow-button" href="/org/opportunities/<?= (int) $savedId ?>/edit">Continue editing</a>
      <a class="org-outline-button" href="/org/dashboard">Back to My Organization</a>
    </dialog>
    <script>document.getElementById('draft-confirmation').showModal()</script>
    <?php else: ?><div role="status" class="org-panel">Published opportunity saved successfully.</div><?php endif; endif; ?>
  <header class="account-page-heading"><h1>Manage Volunteers &amp; Hours</h1><p>Review registrations, record attendance, and confirm completed service hours.</p></header>
  <div class="org-stat-grid">
    <div class="org-stat"><i data-lucide="users"></i><strong><?= count($allRows) ?></strong><span>Total registrations</span></div>
    <div class="org-stat"><i data-lucide="hourglass"></i><strong><?= count(array_filter($allRows, static fn($r) => $r['verification_status'] === 'pending')) ?></strong><span>Pending verification</span></div>
    <div class="org-stat"><i data-lucide="badge-check"></i><strong><?= number_format($verifiedHours, 1) ?> hrs</strong><span>Verified hours</span></div>
    <div class="org-stat"><i data-lucide="clipboard-list"></i><strong><?= count(array_filter($allRows, static fn($r) => $r['verification_status'] === 'rejected')) ?></strong><span>Rejected hour claims</span></div>
  </div>
  <div class="org-panel">
    <form action="/org/opportunities" method="get" class="org-field"><label for="roster-opportunity">Choose Opportunity</label><select id="roster-opportunity" name="opportunity" onchange="this.form.submit()"><option value="">All opportunities</option><?php foreach ($opps as $opp): ?><option value="<?= (int) $opp['id'] ?>" <?= $selected === (int) $opp['id'] ? 'selected' : '' ?>><?= e($opp['title']) ?></option><?php endforeach; ?></select></form>
    <nav class="org-filter-tabs" aria-label="Volunteer status"><?php foreach (['all' => 'All Volunteers', 'registered' => 'Registered', 'pending' => 'Pending', 'verified' => 'Verified'] as $key => $label): ?><a href="<?= e($tabUrl($key)) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?><?= $key === 'all' ? ' (' . count($allRows) . ')' : '' ?></a><?php endforeach; ?></nav>
    <h2>Volunteer Records</h2>
    <?php if (!$rows): ?><p class="org-empty">No volunteer records match this selection.</p><?php else: ?>
      <?php foreach ($rows as $row): ?>
        <?php $id = (int) $row['registration_id']; ?>
        <article class="org-record"><div class="org-record-top"><div><h3><?= e($row['volunteer_name']) ?></h3><p><?= e($row['email']) ?> · <?= e($row['title']) ?></p></div><span class="org-status <?= $row['verification_status'] === 'verified' ? 'verified' : '' ?>"><?= e(ucfirst($row['verification_status'])) ?></span></div>
          <div class="org-record-meta"><span>Attendance<strong><?= e(ucfirst($row['attendance_status'] ?? 'pending')) ?></strong></span><span>Expected duration<strong><?= number_format(max(0, (strtotime($row['end_at']) - strtotime($row['start_at'])) / 3600), 1) ?> hrs</strong></span><span>Hours claimed<strong><?= number_format((float) ($row['hours_claimed'] ?? 0), 1) ?> hrs</strong></span></div>
          <?php if ($row['verification_status'] === 'verified'): ?><div class="org-yellow-button" aria-label="Confirmed hours">Confirmed · <?= number_format((float) $row['hours_verified'], 1) ?> hrs</div>
          <?php else: ?><button type="button" class="org-yellow-button" <?= strtotime($row['start_at']) > time() ? 'disabled title="Available once the activity starts"' : '' ?> onclick="document.getElementById('verify-<?= $id ?>').showModal()">Verify attendance &amp; hours</button>
          <dialog class="org-modal" id="verify-<?= $id ?>"><form method="post" action="/org/hours/<?= $id ?>/confirm"><?= Csrf::field() ?><h2>Verify Volunteer Hours</h2><p><?= e($row['volunteer_name']) ?> · <?= e($row['title']) ?></p><fieldset class="org-field org-radio-list"><legend>Attendance</legend><label><input type="radio" name="attendance_status" value="present" checked>Present</label><label><input type="radio" name="attendance_status" value="absent">Absent</label><label><input type="radio" name="attendance_status" value="excused">Excused</label></fieldset><div class="org-field"><label>Confirmed Hours</label><input type="number" aria-label="Confirmed hours" name="hours_verified" min="0.01" max="24" step="0.01" value="<?= e((string) ((float) (min(24, round((float)$row['hours_claimed'] ?: (strtotime($row['end_at']) - strtotime($row['start_at'])) / 3600, 2))))) ?>"></div><div class="org-field"><label>Organizer Notes (optional)</label><textarea aria-label="Organizer notes" name="organizer_notes" maxlength="2000" rows="3" placeholder="Add a note if the confirmed hours differ."></textarea></div><div class="org-actions"><button type="button" class="org-outline-button" onclick="this.closest('dialog').close()">Cancel</button><button type="submit" class="org-yellow-button">Confirm &amp; Verify Hours</button></div></form></dialog><?php endif; ?>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <div class="org-panel"><div class="org-panel-heading"><div><h2>Opportunity management</h2><p>Edit drafts, review attendance, and manage publication.</p></div><a href="/org/opportunities/create" class="org-yellow-button">Post an Opportunity</a></div>
    <?php if (!$opps): ?><p class="org-empty">No opportunities yet.</p><?php else: ?><div class="org-table-wrap"><table class="org-table"><thead><tr><th>Opportunity</th><th>Date</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach ($opps as $opp): ?><tr><td><?= e($opp['title']) ?></td><td><?= e(date('M j, Y', strtotime($opp['start_at']))) ?></td><td><?= (int) $opp['capacity'] ?></td><td><span class="org-status <?= $opp['status'] === 'published' ? 'approved' : ($opp['status'] === 'cancelled' ? 'rejected' : '') ?>"><?= e(ucfirst($opp['status'])) ?></span></td><td><div class="org-actions"><a href="/org/opportunities/<?= (int) $opp['id'] ?>/attendance">Attendance</a><?php if (in_array($opp['status'], ['draft','published'], true)): ?><a href="/org/opportunities/<?= (int) $opp['id'] ?>/edit">Edit</a><?php endif; ?><?php if ($opp['status'] === 'draft' && $canPublish): ?><form method="post" action="/org/opportunities/<?= (int) $opp['id'] ?>/publish"><?= Csrf::field() ?><button>Publish</button></form><?php endif; ?><?php if (in_array($opp['status'], ['draft','published'], true)): ?><form method="post" action="/org/opportunities/<?= (int) $opp['id'] ?>/<?= $opp['status'] === 'draft' ? 'delete' : 'cancel' ?>" onsubmit="return confirm('Are you sure?')"><?= Csrf::field() ?><button><?= $opp['status'] === 'draft' ? 'Delete draft' : 'Cancel event' ?></button></form><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</section>

<script>
document.querySelectorAll('.org-modal form').forEach(form => {
  form.addEventListener('change', () => {
    const present = form.elements.attendance_status.value === 'present';
    form.elements.hours_verified.disabled = !present;
    form.querySelector('[type=submit]').textContent = present ? 'Confirm & Verify Hours' : 'Record attendance';
  });
});
</script>

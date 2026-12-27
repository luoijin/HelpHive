<?php
declare(strict_types=1);

$sectionName = 'dashboard';
$labels = ['volunteer' => 'Volunteers', 'organization' => 'Organizations', 'admin' => 'Admins'];
$role = is_string($_GET['role'] ?? null) && isset($labels[$_GET['role']]) ? $_GET['role'] : 'volunteer';
$total = (int) $stats['users_count'];
$amount = (int) ($roles[$role] ?? 0);
$percent = $total ? (int) round($amount * 100 / $total) : 0;
$approved = count(array_filter($organizations, static fn(array $org): bool => (bool) $org['is_approved']));
$dateKey = $selected->format('Y-m-d');
$items = $activity[$dateKey] ?? [];
usort($items, static fn(array $a, array $b): int => strcmp($a['time'], $b['time']));
$dayLabel = $selected == $today ? 'Today' : $selected->format('D, M j');
?>
<div class="columns">
  <section class="accounts soft">
    <div><h2>Accounts by role</h2><p><?= $total ?> registered users</p></div>
    <div class="switches">
      <?php foreach ($labels as $key => $label): ?>
        <a href="?role=<?= e($key) ?>&amp;date=<?= e($dateKey) ?>" <?= $key === $role ? 'aria-current="true"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="dial <?= e($role) ?>" aria-label="<?= e($labels[$role]) ?>: <?= $percent ?>%">
      <?php for ($tick = 0; $tick < 60; ++$tick): ?>
        <i aria-hidden="true" class="<?= $tick < round($percent * .6) ? 'filled' : '' ?>" style="--angle:<?= $tick * 6 ?>deg"></i>
      <?php endfor; ?>
      <strong><?= $percent ?><small>%</small></strong>
    </div>
    <div class="role-caption"><span><?= e($labels[$role]) ?> &middot; <?= $amount ?> of <?= $total ?></span>
      <a href="/admin/users?role=<?= e($role) ?>">View users <i data-lucide="arrow-up-right"></i></a>
    </div>
    <div class="track"><span class="<?= e($role) ?>" style="width:<?= $percent ?>%"></span></div>
    <div class="totals">
      <?php foreach ($labels as $key => $label): ?>
        <a class="<?= e($key) ?>" href="/admin/users?role=<?= e($key) ?>"><?= e($label) ?><strong><?= (int) ($roles[$key] ?? 0) ?></strong></a>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="week">
    <div class="bar">
      <div><h2>Your week</h2><p><?= e($selected->format('F Y')) ?></p></div>
      <div class="actions">
        <?php foreach (['-7 days' => 'left', '+7 days' => 'right'] as $offset => $arrow): ?>
          <a class="circle" href="?date=<?= e($selected->modify($offset)->format('Y-m-d')) ?>&amp;role=<?= e($role) ?>" aria-label="<?= $arrow === 'left' ? 'Previous' : 'Next' ?> week"><i data-lucide="chevron-<?= e($arrow) ?>"></i></a>
        <?php endforeach; ?>
        <a class="primary" href="?role=<?= e($role) ?>">Today</a>
      </div>
    </div>
    <div class="days">
      <?php for ($i = 0; $i < 7; ++$i): ?>
        <?php $day = $week->modify("+{$i} days"); $key = $day->format('Y-m-d'); ?>
        <a href="?date=<?= e($key) ?>&amp;role=<?= e($role) ?>" <?= $key === $dateKey ? 'aria-current="date"' : '' ?> aria-label="<?= e($day->format('l, M j') . ', ' . count($activity[$key] ?? []) . ' activities') ?>">
          <b><?= e($day->format('j')) ?></b>
          <?php if (!empty($activity[$key])): ?><span class="marker"></span><?php endif; ?>
          <span><?= e($day->format('M')) ?></span><span><?= e($day->format('l')) ?></span>
        </a>
      <?php endfor; ?>
    </div>
    <div class="summary"><h3><?= e($dayLabel) ?></h3><span><?= count($items) ?> <?= count($items) === 1 ? 'activity' : 'activities' ?></span></div>
    <div class="agenda" tabindex="0" role="region" aria-label="Daily activity">
      <?php foreach ($items as $item): ?>
        <div class="event">
          <time><?= e(date('g:i A', strtotime($item['time']))) ?></time>
          <span class="avatar"><i data-lucide="<?= e($item['icon']) ?>"></i></span>
          <div class="grow"><h3><?= e($item['name']) ?></h3><?= e($item['detail']) ?></div>
          <a class="primary" href="<?= e($item['url']) ?>"><?= e($item['action']) ?></a>
        </div>
      <?php endforeach; ?>
      <?php if (!$items): ?>
        <div class="empty"><i data-lucide="calendar-days"></i>No signups, applications or opportunities on this day.</div>
      <?php endif; ?>
    </div>
  </section>
</div>
<div class="lower">
  <?php if ($contactMessages): ?>
  <section class="inbox admin-contact-preview">
    <div class="bar"><h2>Contact messages</h2><a href="/admin/messages">View all <i data-lucide="arrow-right"></i></a></div>
    <?php foreach ($contactMessages as $message): ?>
      <article class="row">
        <div class="grow"><h3><?= e($message['subject']) ?></h3><p><?= e($message['name']) ?> · <?= e($message['email']) ?></p><p><?= e($message['message']) ?></p></div>
      </article>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>
  <section class="reviews">
    <div class="bar"><h2>Approval queue <span class="count"><?= count($queue) ?></span></h2><a href="/admin/organizations">View all <i data-lucide="arrow-right"></i></a></div>
    <?php if (!$queue): ?>
      <div class="reviewed">
        <?php foreach (array_slice($organizations, 0, 4) as $partner): ?>
          <div class="row"><span class="avatar org-<?= e($partner['review_status']) ?>" aria-hidden="true"><i data-lucide="building-2"></i></span><div class="grow"><?= e($partner['name']) ?></div>
            <span class="badge org-<?= e($partner['review_status']) ?> <?= e($partner['review_status']) ?>"><?= e(ucfirst($partner['review_status'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php foreach (array_slice($queue, 0, 4) as $org): ?>
      <article class="application">
        <div class="row">
          <span class="avatar org-pending" title="Pending"><i data-lucide="building-2"></i></span>
          <div class="grow"><h3><?= e($org['name']) ?></h3><?= e($org['location']) ?></div>
          <span class="badge pending">Pending</span>
        </div>
        <p><?= e($org['description']) ?></p>
        <div class="muted"><?= e($org['full_name']) ?> &middot; <?= e($org['contact_email']) ?></div>
        <div class="row decision"><span class="muted">Submitted <?= e(date('M j, Y', strtotime($org['created_at']))) ?></span>
          <?php require __DIR__ . '/review.php'; ?>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (count($queue) > 4): ?><a class="empty" href="/admin/organizations?status=pending">See all pending applications</a><?php endif; ?>

  </section>
  <section class="soft latest">
    <div class="bar"><h2>Recent signups</h2><a href="/admin/users">All <i data-lucide="arrow-right"></i></a></div>
    <?php foreach ($recent as $user): ?>
      <a class="person" href="/admin/users?<?= e(http_build_query(['q' => $user['email']])) ?>">
        <b class="avatar <?= $user['is_active'] ? 'active-user' : 'inactive-user' ?>" title="<?= $user['is_active'] ? 'Active' : 'Deactivated' ?>"><?= e(strtoupper(substr($user['full_name'],0,1))) ?></b>
        <div class="grow"><h3><?= e($user['full_name']) ?></h3><?= e(ucfirst($user['role'])) ?></div>
        <span><?= e(date('M j', strtotime($user['created_at']))) ?></span>
      </a>
    <?php endforeach; ?>
  </section>
  <section class="soft impact">
    <div class="bar"><h2>Community impact</h2></div>
    <strong><?= number_format((float) $stats['total_verified_hours'], 2) ?></strong>
    <p>Verified volunteer hours</p>
    <a href="/admin/organizations?status=approved"><i data-lucide="building-2"></i><?= $approved ?> approved organizations <i data-lucide="arrow-up-right"></i></a>
  </section>
</div>

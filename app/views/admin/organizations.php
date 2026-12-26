<?php
declare(strict_types=1);

$sectionName = 'organizations';
$counts = array_count_values(array_column($organizations, 'review_status'));
$counts['all'] = count($organizations);
$rows = array_filter($organizations, static fn(array $row): bool => $status === 'all' || $row['review_status'] === $status);
?>
<section>
  <div class="bar tabs">
    <?php foreach (['all', 'pending', 'approved', 'rejected'] as $tab): ?>
      <a href="/admin/organizations?status=<?= e($tab) ?>" <?= $tab === $status ? 'aria-current="page"' : '' ?>>
        <?= e(ucfirst($tab)) ?> <span class="count"><?= (int) ($counts[$tab] ?? 0) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$rows): ?><p class="empty">No applications in this view.</p><?php endif; ?>
  <?php foreach ($rows as $org): ?>
    <article class="application" id="org-<?= (int) $org['id'] ?>">
      <div class="row">
        <span class="avatar org-<?= e($org['review_status']) ?>" title="<?= e(ucfirst($org['review_status'])) ?>"><i data-lucide="building-2"></i></span>
        <div class="grow"><h3><?= e($org['name']) ?></h3><?= e($org['location']) ?></div>
        <span class="badge org-<?= e($org['review_status']) ?> <?= e($org['review_status']) ?>"><?= e(ucfirst($org['review_status'])) ?></span>
      </div>
      <p><?= nl2br(e($org['description'])) ?></p>
      <div class="row contacts">
        <span><i data-lucide="mail"></i><?= e($org['contact_email']) ?></span>
        <span><i data-lucide="user"></i><?= e($org['full_name']) ?><?= $org['is_active'] ? '' : ' (disabled)' ?></span>
      </div>
      <div class="row decision">
        <span class="muted">Submitted <?= e(date('M j, Y', strtotime($org['created_at']))) ?></span>
        <?php require __DIR__ . '/review.php'; ?>
      </div>
    </article>
  <?php endforeach; ?>
</section>

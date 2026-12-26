<?php
declare(strict_types=1);

$availability = $opp['availability'] ?? 'Open';
$visible = $availability !== 'Unavailable';
$opportunityId = (int) $opp['id'];
$detailUrl = '/opportunities/' . $opportunityId;
?>
<article class="opportunity-card" data-opportunity-id="<?= $opportunityId ?>" <?= $visible ? 'onclick="window.location.href=\'' . e($detailUrl) . '\'"' : '' ?>>
  <div class="opp-thumbnail">
    <img src="<?= e(asset('assets/images/3f7a0de487a85a9f0d684274dbdcef0b89a3b92d.png')) ?>" alt="" loading="lazy">
  </div>
  <div class="opp-content">
    <div class="opp-header-row">
      <div>
        <h3 class="opp-title">
          <?php if ($visible): ?><a href="<?= e($detailUrl) ?>" class="card-title-link" onclick="event.stopPropagation()"><?= e($opp['title']) ?></a>
          <?php else: ?><?= e($opp['title']) ?><?php endif; ?>
        </h3>
        <span class="opp-org"><?= e($opp['org_name'] ?? '') ?></span>
      </div>
      <?php require __DIR__ . '/bookmark.php'; ?>
    </div>
    <?php if ($visible): ?>
      <p class="opp-desc"><?= e($opp['description']) ?></p>
      <div class="opp-tags-row">
        <span class="tag-badge cause"><?= e($opp['cause_area']) ?></span>
        <span class="tag-meta"><i data-lucide="map-pin"></i><?= e($opp['location']) ?></span>
        <span class="tag-meta"><i data-lucide="calendar"></i><?= e(date('M d, Y', strtotime($opp['start_at']))) ?></span>
        <span class="tag-badge">Capacity: <?= (int) $opp['capacity'] ?></span>
      </div>
    <?php endif; ?>
    <?php if (isset($savedPage) && $savedPage): ?>
      <div class="opp-tags-row">
        <?php if ($availability === 'Open'): ?>
          <a class="btn btn-primary" href="<?= e($detailUrl) ?>/register" onclick="event.stopPropagation()">Register</a>
        <?php else: ?>
          <span class="tag-badge"><?= e($availability) ?></span>
          <button type="button" class="btn btn-primary" disabled onclick="event.stopPropagation()">Registration unavailable</button>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</article>

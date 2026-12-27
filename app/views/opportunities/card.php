<?php
declare(strict_types=1);

$causes = json_decode($opp['cause_areas'] ?? '[]', true) ?: [$opp['cause_area'] ?? ''];
$groups = json_decode($opp['good_for'] ?? '[]', true) ?: [];
$availability = $opp['availability'] ?? 'Open';
$visible = $availability !== 'Unavailable';
$opportunityId = (int) $opp['id'];
$detailUrl = '/opportunities/' . $opportunityId;
?>
<article class="opportunity-card" data-opportunity-id="<?= $opportunityId ?>" <?= $visible ? 'onclick="window.location.href=\'' . e($detailUrl) . '\'"' : '' ?>>
  <div class="opp-thumbnail">
    <img src="<?= e(asset(!empty($opp['image_path']) ? $opp['image_path'] : opportunityCover($opp))) ?>" alt="" loading="lazy">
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
      <p class="opp-desc"><?= e(($opp['short_description'] ?? '') ?: $opp['description']) ?></p>
      <div class="opp-tags-row">
        <span class="tag-badge"><?= e($opp['location_type'] ?? 'On-site') ?></span>
        <?php foreach ($causes as $cause): ?><span class="tag-badge cause" data-cause="<?= e($cause) ?>"><?= e($cause) ?></span><?php endforeach; ?>
        <?php if ($groups): ?><span class="tag-meta">Good for <?= e(implode(', ', $groups)) ?></span><?php endif; ?>
        <span class="tag-meta"><i data-lucide="map-pin"></i><?= e($opp['location']) ?></span>
        <span class="tag-meta"><i data-lucide="calendar"></i><?= e(date('D, M j, Y · g:i A', strtotime($opp['start_at']))) ?></span>
        <?php if (!empty($opp['duration'])): ?><span class="tag-meta"><i data-lucide="hourglass"></i><?= e($opp['duration']) ?></span><?php endif; ?>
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

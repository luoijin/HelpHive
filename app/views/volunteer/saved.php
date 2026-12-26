<?php
declare(strict_types=1);

$savedList = $savedOpportunities ?? [];
$savedPage = true;
$isSaved = true;
?>
<!-- 7. SAVED OPPORTUNITIES VIEW (Figma 381:9517) -->
<section id="view-saved" class="page-view active" style="display: block;">
  <div class="section-container">
    <div class="section-heading">
      <h2 class="section-title">Saved Opportunities <span data-saved-count><?= count($savedList) ?></span></h2>
      <a href="/opportunities" class="btn btn-ghost"><i data-lucide="search"></i>Browse opportunities</a>
      <p class="section-subtitle">Activities you have bookmarked for later review and participation.</p>
    </div>

    <div class="opportunities-list" id="saved-opportunities-container">
      <?php foreach ($savedList as $opp): ?>
        <?php require __DIR__ . '/../opportunities/card.php'; ?>
      <?php endforeach; ?>
    </div>
    <div class="empty-state" id="saved-empty" role="status" <?= $savedList ? 'hidden' : '' ?>>
      <p>You haven't saved any opportunities yet.</p>
      <a href="/opportunities" class="btn btn-primary">Browse Opportunities</a>
    </div>
    <script>window.SAVED_OPPORTUNITY_IDS = <?= json_encode(array_map('intval', $savedOpportunityIds ?? [])) ?>;</script>
  </div>
</section>

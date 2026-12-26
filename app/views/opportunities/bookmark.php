<?php
declare(strict_types=1);

$role = Auth::user()['role'] ?? 'guest';
if (!in_array($role, ['guest', Auth::VOLUNTEER], true)) {
    return;
}
$label = $isSaved ? 'Remove bookmark' : 'Save opportunity';
?>
<button type="button" class="bookmark-btn <?= $isSaved ? 'saved' : '' ?>"
        data-bookmark="<?= (int) $opp['id'] ?>" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>"
        aria-label="<?= e($label) ?>" title="<?= e($label) ?>"
        onclick="toggleSaveOpportunity(event, this.dataset.bookmark)">
  <i data-lucide="bookmark"></i>
</button>

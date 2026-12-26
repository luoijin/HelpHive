<?php
declare(strict_types=1);

$id = (int) $org['id'];
$state = $org['review_status'];
$eligible = $org['is_active'] && $org['role'] === Auth::ORGANIZATION;
?>
<form method="post" class="actions" action="/admin/organizations/<?= $id ?>/<?= $state === 'approved' ? 'reject' : 'approve' ?>">
  <?= Csrf::field() ?>
  <input type="hidden" name="application" value="<?= e(OrganizationModel::snapshot($org)) ?>">
  <input type="hidden" name="expected" value="<?= e($state) ?>">
  <input type="hidden" name="from" value="<?= e($sectionName) ?>">
  <?php if ($state !== 'rejected'): ?>
    <button class="danger" formaction="/admin/organizations/<?= $id ?>/reject"
      data-confirm="<?= $state === 'approved' ? 'Withdraw approval for' : 'Reject' ?> <?= e($org['name']) ?>?"
      data-effect="The owner will be notified. Publishing and new registrations will be blocked."
      ><?= $state === 'approved' ? 'Withdraw approval' : 'Reject' ?></button>
  <?php endif; ?>
  <?php if ($state !== 'approved'): ?>
    <?php if ($eligible): ?>
      <button class="primary" formaction="/admin/organizations/<?= $id ?>/approve"
        data-confirm="Approve <?= e($org['name']) ?>?" data-effect="The owner will be notified and can publish opportunities.">
        <i data-lucide="check"></i>Approve
      </button>
    <?php else: ?>
      <a href="/admin/users?<?= e(http_build_query(['q' => $org['email']])) ?>">Check owner account</a>
    <?php endif; ?>
  <?php endif; ?>
</form>

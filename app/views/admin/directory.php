<?php
declare(strict_types=1);

$directory = $view === 'admin/users';
?>
<?php if (!$userList): ?>
  <p class="empty">No matching accounts. Try a different name or role.</p>
<?php else: ?>
<div class="scroll">
<table>
  <thead><tr><th>Account</th><th>Role</th><th>Status</th><th>Joined</th><?php if ($directory): ?><th>Access</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($userList as $u): ?>
    <tr>
      <td><div class="row">
        <b class="avatar <?= $u['is_active'] ? 'active-user' : 'inactive-user' ?>" title="<?= $u['is_active'] ? 'Active' : 'Deactivated' ?>"><?= e(strtoupper(substr($u['full_name'], 0, 1))) ?></b>
        <div><strong><?= e($u['full_name']) ?></strong><span><?= e($u['email']) ?></span></div>
      </div></td>
      <td><?= e(ucfirst($u['role'])) ?></td>
      <td><span class="badge <?= $u['is_active'] ? 'approved' : 'rejected' ?>"><?= $u['is_active'] ? 'Active' : 'Deactivated' ?></span></td>
      <td><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
      <?php if ($directory): ?>
        <td>
          <?php if ((int) $u['id'] === Auth::id()): ?>
            <span class="muted">Your account</span>
          <?php else: ?>
            <form action="/admin/users/<?= (int) $u['id'] ?>/toggle" method="post">
              <?= Csrf::field() ?>
              <input type="hidden" name="active" value="<?= $u['is_active'] ? '0' : '1' ?>">
              <input type="hidden" name="q" value="<?= e($search ?? '') ?>">
              <input type="hidden" name="role" value="<?= e($role ?? '') ?>">
              <button type="submit" class="<?= $u['is_active'] ? 'danger' : 'primary' ?>"
                data-confirm="<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?> <?= e($u['full_name']) ?>?"
                data-effect="<?= e($u['email']) ?> <?= $u['is_active'] ? 'will lose access on the next request.' : 'will be able to sign in again.' ?>">
                <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
              </button>
            </form>
          <?php endif; ?>
        </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>

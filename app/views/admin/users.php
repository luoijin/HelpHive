<?php
declare(strict_types=1);

$userList = $users;
?>
<section>
  <form action="/admin/users" method="get" class="bar filters">
    <input type="search" name="q" aria-label="Search by name or email" placeholder="Search by name or email" maxlength="190" value="<?= e($search) ?>">
    <select class="admin-select" name="role" aria-label="Role">
      <option value="">All roles</option>
      <?php foreach ([Auth::VOLUNTEER, Auth::ORGANIZATION, Auth::ADMIN] as $option): ?>
        <option value="<?= e($option) ?>" <?= $role === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="primary" type="submit">Search</button>
    <a href="/admin/users">Clear</a>
  </form>
  <?php require __DIR__ . '/directory.php'; ?>
</section>

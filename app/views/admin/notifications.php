<?php
declare(strict_types=1);

$unread = count(array_filter($notifications, static fn(array $notice): bool => !$notice['is_read']));
?>
<section class="inbox" aria-label="Administrator notifications">
  <div class="bar">
    <h2>Inbox <span class="count"><?= $unread ?> unread</span></h2>
    <?php if ($unread): ?>
      <form method="post" action="/notifications/read-all">
        <?= Csrf::field() ?>
        <button class="primary" type="submit">Mark all as read</button>
      </form>
    <?php endif; ?>
  </div>
  <?php if (!$notifications): ?>
    <p class="empty"><i data-lucide="bell-off"></i>No notifications yet.</p>
  <?php endif; ?>
  <?php foreach ($notifications as $notice): ?>
    <article class="row <?= $notice['is_read'] ? 'read' : 'unread' ?>">
      <span class="avatar"><i data-lucide="bell"></i></span>
      <div class="grow">
        <h3><?= e($notice['message']) ?></h3>
        <time datetime="<?= e(date('c', strtotime($notice['created_at']))) ?>"><?= e(date('M j, Y, g:i A', strtotime($notice['created_at']))) ?></time>
      </div>
      <?php if ($notice['link']): ?><a href="<?= e($notice['link']) ?>">View details</a><?php endif; ?>
      <?php if (!$notice['is_read']): ?>
        <form action="/notifications/<?= (int) $notice['id'] ?>/read" method="post">
          <?= Csrf::field() ?>
          <button type="submit">Mark as read</button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>

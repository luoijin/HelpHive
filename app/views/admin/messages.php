<?php
declare(strict_types=1);
?>
<section class="inbox">
  <div class="bar"><h2>Contact messages</h2><span class="count"><?= count($messages) ?></span></div>
  <?php if (!$messages): ?><p class="empty">No contact messages yet.</p><?php endif; ?>
  <?php foreach ($messages as $message): ?>
    <article class="row">
      <span class="avatar"><i data-lucide="message-circle"></i></span>
      <div class="grow">
        <h3><?= e($message['subject']) ?></h3>
        <p><?= e($message['name']) ?> · <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a></p>
        <p><?= nl2br(e($message['message'])) ?></p>
        <time datetime="<?= e(date('c', strtotime($message['created_at']))) ?>"><?= e(date('M j, Y, g:i A', strtotime($message['created_at']))) ?></time>
      </div>
    </article>
  <?php endforeach; ?>
</section>

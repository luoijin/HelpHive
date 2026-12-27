<?php
declare(strict_types=1);
$notificationsList = $notifications ?? [];
$unreadCount = count(array_filter($notificationsList, static fn(array $notice): bool => !$notice['is_read']));
?>
<section id="view-notifications" class="account-page section-container">
  <header class="account-page-heading"><h1>Notifications</h1><p>Stay updated on your volunteering activities and organization.</p></header>
  <div class="account-panel notifications-panel">
    <div class="notifications-toolbar"><div class="application-filters" aria-label="Notification filters"><button type="button" class="active" data-notice-filter="all" aria-pressed="true">All</button><button type="button" data-notice-filter="unread" aria-pressed="false">Unread (<?= $unreadCount ?>)</button></div><?php if ($unreadCount): ?><form action="/notifications/read-all" method="post"><?= Csrf::field() ?><button class="btn btn-outline-profile">Mark all as read</button></form><?php endif; ?></div>
    <div class="notification-list">
      <?php foreach ($notificationsList as $notice): ?>
        <article class="notification-item <?= $notice['is_read'] ? '' : 'unread' ?>" data-notice-read="<?= $notice['is_read'] ? '1' : '0' ?>"><span class="notification-item-icon"><i data-lucide="bell"></i></span><div class="notification-item-body"><p><?= e($notice['message']) ?></p><time datetime="<?= e(date('c', strtotime($notice['created_at']))) ?>"><?= e(date('M j, Y · g:i A', strtotime($notice['created_at']))) ?></time><?php if ($notice['link']): ?><a href="<?= e($notice['link']) ?>">View details</a><?php endif; ?></div><?php if (!$notice['is_read']): ?><form action="/notifications/<?= (int) $notice['id'] ?>/read" method="post"><?= Csrf::field() ?><button type="submit" class="notice-read-btn" title="Mark as read" aria-label="Mark notification as read"><i data-lucide="check"></i></button></form><?php endif; ?></article>
      <?php endforeach; ?>
      <div class="account-empty" id="notifications-empty" <?= $notificationsList ? 'hidden' : '' ?>><i data-lucide="bell-off" aria-hidden="true"></i><h2>No notifications yet</h2><p>Updates about your registrations, volunteer hours, and organization will show up here.</p></div>
    </div>
  </div>
</section>
<script>document.querySelectorAll('[data-notice-filter]').forEach(button=>button.addEventListener('click',()=>{const unread=button.dataset.noticeFilter==='unread';let visible=0;document.querySelectorAll('.notification-item').forEach(item=>{item.hidden=unread&&item.dataset.noticeRead==='1';if(!item.hidden)visible++});const empty=document.getElementById('notifications-empty');empty.hidden=visible!==0;empty.querySelector('h2').textContent=unread?'No unread notifications':'No notifications yet';document.querySelectorAll('[data-notice-filter]').forEach(tab=>{tab.classList.toggle('active',tab===button);tab.setAttribute('aria-pressed',tab===button?'true':'false')})}));</script>

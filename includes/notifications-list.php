<?php

declare(strict_types=1);

/** @var array $notifications */
/** @var int $unreadCount */
?>
<div class="section-title">
    <h1><?= e(t('nav.notifications')) ?></h1>
    <?php if ($unreadCount > 0): ?>
        <form method="post" style="margin:0;">
            <button type="submit" name="mark_all_read" value="1" class="btn btn-outline btn-sm">
                <?= e(t('notif.mark_all')) ?>
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (!$notifications): ?>
    <div class="panel-card empty-state"><?= e(t('notif.empty')) ?></div>
<?php else: ?>
    <div class="notification-list">
        <?php foreach ($notifications as $n): ?>
            <article class="notification-item<?= $n['is_read'] ? '' : ' notification-item--unread' ?>">
                <div class="notification-item__head">
                    <span class="badge badge-accent"><?= e(notification_type_label($n['type'])) ?></span>
                    <?php if (!$n['is_read']): ?>
                        <span class="badge badge-primary"><?= e(t('notif.new_badge')) ?></span>
                    <?php endif; ?>
                    <time class="footer-meta"><?= e(date('d.m.Y H:i', strtotime($n['created_at']))) ?></time>
                </div>
                <h3><?= e(tr_fix_unicode_literals($n['title'])) ?></h3>
                <?php if (!empty($n['body'])): ?>
                    <p class="notification-item__body"><?= nl2br(e(tr_fix_unicode_literals($n['body']))) ?></p>
                <?php endif; ?>
                <div class="notification-item__actions">
                    <?php if (!empty($n['link'])): ?>
                        <a href="<?= e(url($n['link'])) ?>" class="btn btn-primary btn-sm"><?= e(t('notif.detail')) ?></a>
                    <?php endif; ?>
                    <?php if (!$n['is_read']): ?>
                        <a href="<?= e(url(notifications_path_for_role(current_user()['role']) . '?read=' . (int) $n['id'])) ?>"
                           class="btn btn-outline btn-sm"><?= e(t('notif.read')) ?></a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

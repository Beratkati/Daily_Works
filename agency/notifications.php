<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('agency');

$pageTitle = 'Bildirimler';
$userId = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    mark_all_notifications_read($userId);
    flash('success', t('notif.marked_all'));
    redirect('agency/notifications.php');
}

$readId = isset($_GET['read']) ? (int) $_GET['read'] : 0;
if ($readId > 0) {
    mark_notification_read($readId, $userId);
    redirect('agency/notifications.php');
}

$notifications = get_user_notifications($userId);
$unreadCount = unread_notification_count($userId);

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <?php require __DIR__ . '/../includes/notifications-list.php'; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

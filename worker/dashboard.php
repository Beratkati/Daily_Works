<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('worker');

$pageTitle = 'Çalışan Paneli';
$userId = current_user()['id'];

$stats = db()->prepare(
    'SELECT
        (SELECT COUNT(*) FROM applications WHERE worker_id = ?) AS total,
        (SELECT COUNT(*) FROM applications WHERE worker_id = ? AND status = "pending") AS pending,
        (SELECT COUNT(*) FROM applications WHERE worker_id = ? AND status = "accepted") AS accepted'
);
$stats->execute(array($userId, $userId, $userId));
$counts = $stats->fetch();

$stmt = db()->prepare(
    'SELECT a.*, j.title, j.location, j.daily_wage, j.work_date
     FROM applications a
     JOIN jobs j ON j.id = a.job_id
     WHERE a.worker_id = ?
     ORDER BY a.created_at DESC
     LIMIT 5'
);
$stmt->execute(array($userId));
$applications = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="section-title">
        <h1>Çalışan Paneli</h1>
        <div class="actions-row">
            <a href="<?= e(url('worker/profile.php')) ?>" class="btn btn-outline">Kişisel Bilgilerim</a>
            <a href="<?= e(url('worker/notifications.php')) ?>" class="btn btn-outline">Bildirimler</a>
            <a href="<?= e(url('worker/jobs.php')) ?>" class="btn btn-primary">İş Ara</a>
        </div>
    </div>

    <p>Merhaba <strong><?= e(current_user()['full_name']) ?></strong>, günlük iş başvurularınızı buradan takip edebilirsiniz.</p>

    <div class="stats-grid" style="margin:1.5rem 0;">
        <div class="stat-card"><strong><?= (int) $counts['total'] ?></strong><span>Toplam başvuru</span></div>
        <div class="stat-card"><strong><?= (int) $counts['pending'] ?></strong><span>Bekleyen</span></div>
        <div class="stat-card"><strong><?= (int) $counts['accepted'] ?></strong><span>Kabul edilen</span></div>
    </div>

    <div class="panel-card">
        <div class="section-title">
            <h2>Son Başvurularım</h2>
            <a href="<?= e(url('worker/applications.php')) ?>">Tümünü gör</a>
        </div>

        <?php if (!$applications): ?>
            <p class="empty-state">Henüz başvuru yapmadınız.</p>
        <?php else: ?>
            <div class="grid-2">
                <?php foreach ($applications as $app): ?>
                    <article class="job-card">
                        <h3><?= e($app['title']) ?></h3>
                        <p><?= e($app['location']) ?> &middot; <?= e(format_date($app['work_date'])) ?></p>
                        <span class="badge badge-primary"><?= e(format_money($app['daily_wage'])) ?></span>
                        <span class="badge <?= e(status_badge_class($app['status'])) ?>"><?= e(status_label($app['status'])) ?></span>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

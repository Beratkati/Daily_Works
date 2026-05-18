<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('worker');

$pageTitle = 'Başvurularım';
$userId = current_user()['id'];

$stmt = db()->prepare(
    'SELECT a.*, j.title, j.location, j.daily_wage, j.work_date, u.company_name
     FROM applications a
     JOIN jobs j ON j.id = a.job_id
     JOIN users u ON u.id = j.agency_id
     WHERE a.worker_id = ?
     ORDER BY a.created_at DESC'
);
$stmt->execute(array($userId));
$applications = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Başvurularım</h1>

    <?php if (!$applications): ?>
        <div class="panel-card empty-state">
            Henüz başvuru yok. <a href="<?= e(url('worker/jobs.php')) ?>">İlanlara göz atın</a>.
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($applications as $app): ?>
                <article class="job-card">
                    <h3><?= e($app['title']) ?></h3>
                    <p><?= e($app['company_name'] ?? 'Ajans') ?> &middot; <?= e($app['location']) ?></p>
                    <div class="job-meta">
                        <span class="badge badge-primary"><?= e(format_money($app['daily_wage'])) ?></span>
                        <span class="badge badge-muted"><?= e(format_date($app['work_date'])) ?></span>
                        <span class="badge <?= $app['status'] === 'accepted' ? 'badge-success' : ($app['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>">
                            <?= e(status_label($app['status'])) ?>
                        </span>
                    </div>
                    <?php if ($app['message']): ?>
                        <p><em><?= e($app['message']) ?></em></p>
                    <?php endif; ?>
                    <small>Başvuru: <?= e(date('d.m.Y H:i', strtotime($app['created_at']))) ?></small>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

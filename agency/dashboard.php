<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('agency');

$pageTitle = 'Ajans Paneli';
$userId = current_user()['id'];

$stats = db()->prepare(
    'SELECT
        (SELECT COUNT(*) FROM jobs WHERE agency_id = ?) AS total_jobs,
        (SELECT COUNT(*) FROM jobs WHERE agency_id = ? AND status = "active") AS active_jobs,
        (SELECT COUNT(*) FROM applications a JOIN jobs j ON j.id = a.job_id WHERE j.agency_id = ?) AS total_applications,
        (SELECT COUNT(*) FROM applications a JOIN jobs j ON j.id = a.job_id WHERE j.agency_id = ? AND a.status = "pending") AS pending_applications'
);
$stats->execute(array($userId, $userId, $userId, $userId));
$counts = $stats->fetch();

$recentApps = db()->prepare(
    'SELECT a.*, j.title AS job_title, u.full_name AS worker_name, u.phone AS worker_phone
     FROM applications a
     JOIN jobs j ON j.id = a.job_id
     JOIN users u ON u.id = a.worker_id
     WHERE j.agency_id = ?
     ORDER BY a.created_at DESC
     LIMIT 5'
);
$recentApps->execute(array($userId));
$applications = $recentApps->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="section-title">
        <h1>Ajans Paneli</h1>
        <div class="actions-row">
            <a href="<?= e(url('agency/profile.php')) ?>" class="btn btn-outline">Şirket Bilgilerim</a>
            <a href="<?= e(url('agency/notifications.php')) ?>" class="btn btn-outline">Bildirimler</a>
            <a href="<?= e(url('agency/job-form.php')) ?>" class="btn btn-primary">İlan Ver</a>
        </div>
    </div>

    <p>Hoş geldiniz, <strong><?= e(current_user()['company_name'] ?? current_user()['full_name']) ?></strong></p>

    <div class="stats-grid" style="margin:1.5rem 0;">
        <div class="stat-card"><strong><?= (int) $counts['total_jobs'] ?></strong><span>Toplam ilan</span></div>
        <div class="stat-card"><strong><?= (int) $counts['active_jobs'] ?></strong><span>Aktif ilan</span></div>
        <div class="stat-card"><strong><?= (int) $counts['pending_applications'] ?></strong><span>Bekleyen başvuru</span></div>
    </div>

    <div class="panel-card">
        <div class="section-title">
            <h2>Son Başvurular</h2>
            <a href="<?= e(url('agency/applications.php')) ?>">Tüm başvurular</a>
        </div>

        <?php if (!$applications): ?>
            <p class="empty-state">Henüz başvuru yok.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>İlan</th>
                            <th>Çalışan</th>
                            <th>Telefon</th>
                            <th>Durum</th>
                            <th>Tarih</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td><?= e($app['job_title']) ?></td>
                                <td><?= e($app['worker_name']) ?></td>
                                <td><?= e($app['worker_phone'] ?? '-') ?></td>
                                <td><span class="badge <?= e(status_badge_class($app['status'])) ?>"><?= e(status_label($app['status'])) ?></span></td>
                                <td><?= e(date('d.m.Y H:i', strtotime($app['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

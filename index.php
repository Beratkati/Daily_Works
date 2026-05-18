<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Ana Sayfa';

$stmt = db()->query(
    "SELECT j.*, u.company_name, u.full_name AS agency_name
     FROM jobs j
     JOIN users u ON u.id = j.agency_id
     WHERE j.status = 'active' AND j.work_date >= CURDATE()
     ORDER BY j.work_date ASC
     LIMIT 6"
);
$jobs = $stmt->fetchAll();

$stats = db()->query(
    "SELECT
        (SELECT COUNT(*) FROM jobs WHERE status = 'active') AS active_jobs,
        (SELECT COUNT(*) FROM users WHERE role = 'agency') AS agencies,
        (SELECT COUNT(*) FROM applications) AS applications"
)->fetch();

require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <section class="hero">
        <div>
            <div class="hero-card">
                <h1>Günlük işler için dijital buluşma noktası</h1>
                <p>
                    Daily Works; ajansların günlük iş ilanlarını yayınlamasını,
                    öğrenci ve çalışanların işe tek tıkla başvurmasını sağlar.
                </p>
                <div class="hero-actions">
                    <a href="<?= e(url('register.php?role=worker')) ?>" class="btn btn-primary">İş Ara</a>
                    <a href="<?= e(url('register.php?role=agency')) ?>" class="btn btn-outline">İlan Ver</a>
                </div>
            </div>
        </div>
        <div class="stats-grid">
            <div class="stat-card">
                <strong><?= (int) $stats['active_jobs'] ?></strong>
                <span>Aktif ilan</span>
            </div>
            <div class="stat-card">
                <strong><?= (int) $stats['agencies'] ?></strong>
                <span>Kayıtlı ajans</span>
            </div>
            <div class="stat-card">
                <strong><?= (int) $stats['applications'] ?></strong>
                <span>Toplam başvuru</span>
            </div>
        </div>
    </section>

    <section>
        <div class="section-title">
            <h2>Son Günlük İş İlanları</h2>
            <?php if (is_logged_in() && current_user()['role'] === 'worker'): ?>
                <a href="<?= e(url('worker/jobs.php')) ?>">Tümünü gör</a>
            <?php endif; ?>
        </div>

        <?php if (!$jobs): ?>
            <div class="panel-card empty-state">Henüz aktif ilan bulunmuyor. Ajans olarak ilk ilanı siz ekleyin.</div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($jobs as $job): ?>
                    <article class="job-card">
                        <h3><?= e($job['title']) ?></h3>
                        <p><?= e(mb_strimwidth($job['description'], 0, 120, '...')) ?></p>
                        <div class="job-meta">
                            <span class="badge badge-primary"><?= e(format_money($job['daily_wage'])) ?> / gün</span>
                            <span class="badge badge-muted"><?= e(format_date($job['work_date'])) ?></span>
                            <span class="badge badge-muted"><?= e($job['location']) ?></span>
                        </div>
                        <small>Ajans: <?= e($job['company_name'] ?: $job['agency_name']) ?></small>
                        <?php if (is_logged_in() && current_user()['role'] === 'worker'): ?>
                            <a href="<?= e(url('worker/jobs.php')) ?>" class="btn btn-primary btn-sm">Başvur</a>
                        <?php else: ?>
                            <a href="<?= e(url('login.php')) ?>" class="btn btn-primary btn-sm">Başvurmak için giriş yap</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

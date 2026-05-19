<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Ana Sayfa';

$search = trim($_GET['q'] ?? '');
$filterDistrict = trim($_GET['district'] ?? '');
$filterProfession = trim($_GET['profession'] ?? '');

if ($filterDistrict !== '' && !in_array($filterDistrict, istanbul_districts(), true)) {
    $filterDistrict = '';
}
if ($filterProfession !== '' && !in_array($filterProfession, profession_groups(), true)) {
    $filterProfession = '';
}

$sql = 'SELECT j.*, u.company_name, u.full_name AS agency_name,' . job_list_stats_sql('j') . '
     FROM jobs j
     JOIN users u ON u.id = j.agency_id
     WHERE j.status = \'active\' AND j.work_date >= CURDATE()
     AND ' . istanbul_jobs_where_sql('j');
$params = array();

if ($filterDistrict !== '') {
    $sql .= ' AND (j.district = ? OR j.location LIKE ?)';
    $params[] = $filterDistrict;
    $params[] = '%' . $filterDistrict . '%';
}
if ($filterProfession !== '') {
    $sql .= ' AND j.profession_group = ?';
    $params[] = $filterProfession;
}
if ($search !== '') {
    $sql .= ' AND (j.title LIKE ? OR j.description LIKE ? OR j.profession_group LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY j.work_date ASC LIMIT 12';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$stats = db()->query(
    "SELECT
        (SELECT COUNT(*) FROM jobs j WHERE j.status = 'active' AND " . istanbul_jobs_where_sql('j') . ") AS active_jobs,
        (SELECT COUNT(*) FROM users WHERE role = 'agency') AS agencies,
        (SELECT COUNT(*) FROM applications) AS applications"
)->fetch();

$filterAction = url('index.php');

require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <section class="hero">
        <div class="hero-card">
            <p class="hero-eyebrow">İstanbul · Günlük iş</p>
            <h1>Günlük işler için dijital buluşma noktası</h1>
            <p>
                Daily Works; ajansların İstanbul genelindeki günlük iş ilanlarını yayınlamasını,
                öğrenci ve çalışanların ilçe ve mesleğe göre filtreleyerek başvurmasını sağlar.
            </p>
            <div class="hero-actions">
                <?php if (is_logged_in() && current_user()['role'] === 'worker'): ?>
                    <a href="<?= e(url('worker/jobs.php')) ?>" class="btn btn-primary btn-glow">İş Ara</a>
                <?php elseif (is_logged_in() && current_user()['role'] === 'agency'): ?>
                    <a href="<?= e(url('agency/job-form.php')) ?>" class="btn btn-primary btn-glow">İlan Ver</a>
                <?php else: ?>
                    <a href="<?= e(url('register.php?role=worker')) ?>" class="btn btn-primary btn-glow">İş Ara</a>
                    <a href="<?= e(url('register.php?role=agency')) ?>" class="btn btn-outline">İlan Ver</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="stats-grid">
            <div class="stat-card stat-card--vivid">
                <strong><?= (int) $stats['active_jobs'] ?></strong>
                <span>İstanbul aktif ilan</span>
            </div>
            <div class="stat-card stat-card--vivid">
                <strong><?= (int) $stats['agencies'] ?></strong>
                <span>Kayıtlı ajans</span>
            </div>
            <div class="stat-card stat-card--vivid">
                <strong><?= (int) $stats['applications'] ?></strong>
                <span>Toplam başvuru</span>
            </div>
        </div>
    </section>

    <section class="home-jobs">
        <?php require __DIR__ . '/includes/job-filters.php'; ?>

        <div class="section-title">
            <h2>İstanbul İş İlanları</h2>
            <?php if (is_logged_in() && current_user()['role'] === 'worker'): ?>
                <a href="<?= e(url('worker/jobs.php')) ?>">Tümünü gör</a>
            <?php endif; ?>
        </div>

        <?php if (!$jobs): ?>
            <div class="panel-card empty-state">Seçtiğiniz filtrelere uygun aktif ilan bulunmuyor.</div>
        <?php else: ?>
            <p class="results-count"><?= count($jobs) ?> ilan gösteriliyor</p>
            <div class="grid-3">
                <?php foreach ($jobs as $job): ?>
                    <article class="job-card job-card--rich">
                        <?php if (!empty($job['profession_group'])): ?>
                            <span class="badge badge-accent"><?= e($job['profession_group']) ?></span>
                        <?php endif; ?>
                        <h3><?= e($job['title']) ?></h3>
                        <p><?= e(mb_strimwidth($job['description'], 0, 120, '...')) ?></p>
                        <div class="job-meta">
                            <span class="badge badge-primary"><?= e(format_salary_range($job)) ?></span>
                            <span class="badge badge-muted"><?= e(format_date($job['work_date'])) ?></span>
                            <span class="badge badge-muted"><?= e(format_job_location($job)) ?></span>
                        </div>
                        <small>Ajans: <?= e($job['company_name'] ?: $job['agency_name']) ?></small>
                        <span class="badge badge-info"><?= e(job_quota_summary(job_application_stats($job))) ?></span>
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

<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('worker');

$pageTitle = 'İş İlanları';
$userId = current_user()['id'];
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jobId = (int) ($_POST['job_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');

    $jobStmt = db()->prepare(
        "SELECT j.id, j.quota,
                (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id AND a.status = 'accepted') AS accepted_count
         FROM jobs j WHERE j.id = ? AND j.status = 'active' AND j.work_date >= CURDATE()"
    );
    $jobStmt->execute(array($jobId));
    $jobRow = $jobStmt->fetch();
    if (!$jobRow) {
        $errors[] = 'İlan bulunamadı veya süresi dolmuş.';
    } elseif (job_application_stats($jobRow)['is_full']) {
        $errors[] = 'Bu ilanın kontenjanı dolmuş.';
    } else {
        try {
            $insert = db()->prepare('INSERT INTO applications (job_id, worker_id, message) VALUES (?, ?, ?)');
            $insert->execute(array($jobId, $userId, $message ?: null));
            $applicationId = (int) db()->lastInsertId();
            notify_agency_new_application($applicationId, $jobId, $userId);
            flash('success', 'Başvurunuz alındı.');
            redirect('worker/applications.php');
        } catch (PDOException $e) {
            $errors[] = 'Bu ilana zaten başvurdunuz.';
        }
    }
}

$search = trim($_GET['q'] ?? '');
$filterDistrict = trim($_GET['district'] ?? '');
$filterProfession = trim($_GET['profession'] ?? '');

if ($filterDistrict !== '' && !in_array($filterDistrict, istanbul_districts(), true)) {
    $filterDistrict = '';
}
if ($filterProfession !== '' && !in_array($filterProfession, profession_groups(), true)) {
    $filterProfession = '';
}

$sql = "SELECT j.*, u.company_name, u.full_name AS agency_name,
        (SELECT status FROM applications a WHERE a.job_id = j.id AND a.worker_id = ?) AS my_status,"
    . job_list_stats_sql('j') . "
        FROM jobs j
        JOIN users u ON u.id = j.agency_id
        WHERE j.status = 'active' AND j.work_date >= CURDATE()
        AND " . istanbul_jobs_where_sql('j');
$params = array($userId);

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
    $sql .= ' AND (j.title LIKE ? OR j.location LIKE ? OR j.description LIKE ? OR j.profession_group LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY j.work_date ASC, j.district ASC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$filterAction = url('worker/jobs.php');

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Günlük İş İlanları</h1>
    <p class="page-intro">İstanbul genelinde yayınlanan günlük iş fırsatlarını ilçe ve meslek grubuna göre filtreleyin.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <?php require __DIR__ . '/../includes/job-filters.php'; ?>

    <?php if (!$jobs): ?>
        <div class="panel-card empty-state">Seçtiğiniz filtrelere uygun aktif ilan bulunamadı.</div>
    <?php else: ?>
        <p class="results-count"><?= count($jobs) ?> ilan listeleniyor</p>
        <div class="grid-2">
            <?php foreach ($jobs as $job): ?>
                <article class="job-card job-card--rich">
                    <div class="job-card__head">
                        <?php if (!empty($job['profession_group'])): ?>
                            <span class="badge badge-accent"><?= e($job['profession_group']) ?></span>
                        <?php endif; ?>
                        <h3><?= e($job['title']) ?></h3>
                    </div>
                    <p><?= e($job['description']) ?></p>
                    <div class="job-meta">
                        <span class="badge badge-primary"><?= e(format_salary_range($job)) ?></span>
                        <span class="badge badge-muted"><?= e(format_date($job['work_date'])) ?></span>
                        <span class="badge badge-muted"><?= e(format_job_location($job)) ?></span>
                    </div>
                    <?php $reqSummary = job_requirements_summary($job); ?>
                    <?php if ($reqSummary): ?>
                        <small class="job-requirements"><strong>Şartlar:</strong> <?= e($reqSummary) ?></small>
                    <?php endif; ?>
                    <?php if ($job['requirements']): ?>
                        <small><strong>Ek not:</strong> <?= e($job['requirements']) ?></small>
                    <?php endif; ?>
                    <small>Ajans: <?= e($job['company_name'] ?: $job['agency_name']) ?></small>

                    <?php $jobStats = job_application_stats($job); ?>
                    <span class="badge badge-info"><?= e(job_quota_summary($jobStats)) ?></span>
                    <?php if ($jobStats['is_full']): ?>
                        <span class="badge badge-danger">Kontenjan dolu</span>
                    <?php endif; ?>

                    <?php if ($job['my_status']): ?>
                        <span class="badge <?= e(status_badge_class($job['my_status'])) ?>">Başvuru: <?= e(status_label($job['my_status'])) ?></span>
                    <?php elseif ($jobStats['is_full']): ?>
                        <p class="footer-meta">Yeni başvuru alınmıyor; tüm kontenjan kabul edilenlerle dolu.</p>
                    <?php else: ?>
                        <form method="post" class="form-grid">
                            <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                            <div>
                                <label for="message-<?= (int) $job['id'] ?>">Başvuru mesajı (isteğe bağlı)</label>
                                <textarea id="message-<?= (int) $job['id'] ?>" name="message" rows="2"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Başvur</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

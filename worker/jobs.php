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

    $jobStmt = db()->prepare("SELECT id FROM jobs WHERE id = ? AND status = 'active' AND work_date >= CURDATE()");
    $jobStmt->execute(array($jobId));
    if (!$jobStmt->fetch()) {
        $errors[] = 'İlan bulunamadı veya süresi dolmuş.';
    } else {
        try {
            $insert = db()->prepare('INSERT INTO applications (job_id, worker_id, message) VALUES (?, ?, ?)');
            $insert->execute(array($jobId, $userId, $message ?: null));
            flash('success', 'Başvurunuz alındı.');
            redirect('worker/applications.php');
        } catch (PDOException $e) {
            $errors[] = 'Bu ilana zaten başvurdunuz.';
        }
    }
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT j.*, u.company_name, u.full_name AS agency_name,
        (SELECT status FROM applications a WHERE a.job_id = j.id AND a.worker_id = ?) AS my_status
        FROM jobs j
        JOIN users u ON u.id = j.agency_id
        WHERE j.status = 'active' AND j.work_date >= CURDATE()";
$params = array($userId);

if ($search !== '') {
    $sql .= ' AND (j.title LIKE ? OR j.location LIKE ? OR j.description LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY j.work_date ASC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Günlük İş İlanları</h1>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="get" class="form-card" style="margin-bottom:1.5rem;display:flex;gap:.75rem;align-items:end;">
        <div style="flex:1;">
            <label for="q">İlan ara</label>
            <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Başlık, konum...">
        </div>
        <button type="submit" class="btn btn-primary">Ara</button>
    </form>

    <?php if (!$jobs): ?>
        <div class="panel-card empty-state">Uygun aktif ilan bulunamadı.</div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($jobs as $job): ?>
                <article class="job-card">
                    <h3><?= e($job['title']) ?></h3>
                    <p><?= e($job['description']) ?></p>
                    <div class="job-meta">
                        <span class="badge badge-primary"><?= e(format_money($job['daily_wage'])) ?></span>
                        <span class="badge badge-muted"><?= e(format_date($job['work_date'])) ?></span>
                        <span class="badge badge-muted"><?= e($job['location']) ?></span>
                    </div>
                    <?php if ($job['requirements']): ?>
                        <small><strong>Aranan:</strong> <?= e($job['requirements']) ?></small>
                    <?php endif; ?>
                    <small>Ajans: <?= e($job['company_name'] ?: $job['agency_name']) ?></small>

                    <?php if ($job['my_status']): ?>
                        <span class="badge badge-warning">Başvuru: <?= e(status_label($job['my_status'])) ?></span>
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

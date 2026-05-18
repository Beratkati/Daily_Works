<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('agency');

$pageTitle = 'İlan Formu';
$userId = current_user()['id'];
$jobId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$errors = array();
$job = array(
    'title' => '',
    'description' => '',
    'location' => '',
    'daily_wage' => '',
    'work_date' => '',
    'requirements' => '',
    'status' => 'active',
);

if ($jobId > 0) {
    $stmt = db()->prepare('SELECT * FROM jobs WHERE id = ? AND agency_id = ?');
    $stmt->execute(array($jobId, $userId));
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('error', 'İlan bulunamadı.');
        redirect('agency/jobs.php');
    }
    $job = $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jobId = (int) ($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $dailyWage = (float) ($_POST['daily_wage'] ?? 0);
    $workDate = trim($_POST['work_date'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');
    $status = ($_POST['status'] ?? 'active') === 'closed' ? 'closed' : 'active';

    if ($title === '' || $description === '' || $location === '' || $workDate === '') {
        $errors[] = 'Zorunlu alanları doldurun.';
    }
    if ($dailyWage <= 0) {
        $errors[] = 'Günlük ücret geçerli olmalıdır.';
    }

    if (!$errors) {
        if ($jobId > 0) {
            $update = db()->prepare(
                'UPDATE jobs SET title=?, description=?, location=?, daily_wage=?, work_date=?, requirements=?, status=?
                 WHERE id=? AND agency_id=?'
            );
            $update->execute(array($title, $description, $location, $dailyWage, $workDate, $requirements, $status, $jobId, $userId));
            flash('success', 'İlan güncellendi.');
        } else {
            $insert = db()->prepare(
                'INSERT INTO jobs (agency_id, title, description, location, daily_wage, work_date, requirements, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute(array($userId, $title, $description, $location, $dailyWage, $workDate, $requirements, $status));
            flash('success', 'İlan oluşturuldu.');
        }
        redirect('agency/jobs.php');
    }

    $job = array(
        'title' => $title,
        'description' => $description,
        'location' => $location,
        'daily_wage' => $dailyWage,
        'work_date' => $workDate,
        'requirements' => $requirements,
        'status' => $status,
    );
}

require __DIR__ . '/../includes/header.php';
?>

<div class="container" style="max-width:720px;">
    <h1><?= $jobId > 0 ? 'İlanı Düzenle' : 'Yeni İlan Ekle' ?></h1>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" class="form-card form-grid">
        <input type="hidden" name="id" value="<?= $jobId ?>">
        <div>
            <label for="title">İlan başlığı</label>
            <input type="text" id="title" name="title" required value="<?= e($job['title']) ?>">
        </div>
        <div>
            <label for="description">İş tanımı</label>
            <textarea id="description" name="description" required><?= e($job['description']) ?></textarea>
        </div>
        <div class="form-row-2">
            <div>
                <label for="location">Konum</label>
                <input type="text" id="location" name="location" required value="<?= e($job['location']) ?>">
            </div>
            <div>
                <label for="daily_wage">Günlük ücret (TL)</label>
                <input type="number" step="0.01" min="0" id="daily_wage" name="daily_wage" required value="<?= e((string) $job['daily_wage']) ?>">
            </div>
        </div>
        <div class="form-row-2">
            <div>
                <label for="work_date">Çalışma tarihi</label>
                <input type="date" id="work_date" name="work_date" required value="<?= e($job['work_date']) ?>">
            </div>
            <div>
                <label for="status">Durum</label>
                <select id="status" name="status">
                    <option value="active" <?= ($job['status'] ?? '') === 'active' ? 'selected' : '' ?>>Aktif</option>
                    <option value="closed" <?= ($job['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Kapalı</option>
                </select>
            </div>
        </div>
        <div>
            <label for="requirements">Aranan özellikler</label>
            <textarea id="requirements" name="requirements"><?= e($job['requirements'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Kaydet</button>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

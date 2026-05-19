<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('agency');

$pageTitle = 'Başvurular';
$userId = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appId = (int) ($_POST['application_id'] ?? 0);
    $status = $_POST['status'] ?? 'pending';
    if (!in_array($status, array('pending', 'accepted', 'rejected'), true)) {
        $status = 'pending';
    }

    $check = db()->prepare(
        'SELECT a.status AS current_status, j.quota,
                (SELECT COUNT(*) FROM applications a2 WHERE a2.job_id = j.id AND a2.status = "accepted") AS accepted_count
         FROM applications a
         JOIN jobs j ON j.id = a.job_id
         WHERE a.id = ? AND j.agency_id = ?'
    );
    $check->execute(array($appId, $userId));
    $row = $check->fetch();

    if (!$row) {
        flash('error', 'Başvuru bulunamadı.');
        redirect('agency/applications.php');
    }

    if ($status === 'accepted' && $row['current_status'] !== 'accepted') {
        $stats = job_application_stats($row);
        if ($stats['is_full']) {
            flash('error', 'Kontenjan dolu. Yeni kabul için önce bir başvuruyu reddedin veya kontenjanı artırın.');
            redirect('agency/applications.php');
        }
    }

    $update = db()->prepare(
        'UPDATE applications a
         JOIN jobs j ON j.id = a.job_id
         SET a.status = ?
         WHERE a.id = ? AND j.agency_id = ?'
    );
    $update->execute(array($status, $appId, $userId));
    if ($status !== $row['current_status'] && in_array($status, array('accepted', 'rejected'), true)) {
        notify_worker_application_status($appId, $status);
    }
    flash('success', 'Başvuru durumu güncellendi.');
    redirect('agency/applications.php');
}

$stmt = db()->prepare(
    'SELECT a.*, j.title AS job_title, j.quota, j.id AS job_id,
            u.full_name AS worker_name, u.email AS worker_email, u.phone AS worker_phone,
            u.bio AS worker_bio, u.age AS worker_age, u.height_cm AS worker_height_cm, u.weight_kg AS worker_weight_kg,
            u.gender AS worker_gender,
            (SELECT COUNT(*) FROM applications a2 WHERE a2.job_id = j.id) AS application_count,
            (SELECT COUNT(*) FROM applications a2 WHERE a2.job_id = j.id AND a2.status = "accepted") AS accepted_count
     FROM applications a
     JOIN jobs j ON j.id = a.job_id
     JOIN users u ON u.id = a.worker_id
     WHERE j.agency_id = ?
     ORDER BY a.created_at DESC'
);
$stmt->execute(array($userId));
$applications = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Başvurular</h1>
    <p>İlanlarınıza gelen çalışan başvurularını buradan yönetin.</p>

    <?php if (!$applications): ?>
        <div class="panel-card empty-state">Başvuru bulunmuyor.</div>
    <?php else: ?>
        <div class="table-wrap panel-card">
            <table>
                <thead>
                    <tr>
                        <th>İlan</th>
                        <th>Çalışan</th>
                        <th>İletişim</th>
                        <th>Mesaj</th>
                        <th>Durum</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                        <tr>
                            <td>
                                <?= e($app['job_title']) ?>
                                <?php $jobStats = job_application_stats($app); ?>
                                <span class="quota-summary"><?= e(job_quota_summary($jobStats)) ?></span>
                            </td>
                            <td>
                                <?= e($app['worker_name']) ?>
                                <?php
                                $physical = worker_physical_summary(array(
                                    'age' => $app['worker_age'] ?? null,
                                    'height_cm' => $app['worker_height_cm'] ?? null,
                                    'weight_kg' => $app['worker_weight_kg'] ?? null,
                                    'gender' => $app['worker_gender'] ?? null,
                                ));
                                ?>
                                <?php if ($physical): ?>
                                    <br><small><?= e($physical) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= e($app['worker_email']) ?><br>
                                <?= e($app['worker_phone'] ?? '-') ?>
                            </td>
                            <td>
                                <?= e($app['message'] ?: '-') ?>
                                <?php if (!empty($app['worker_bio'])): ?>
                                    <br><small><strong>Özellikler:</strong> <?= e($app['worker_bio']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= e(status_badge_class($app['status'])) ?>"><?= e(status_label($app['status'])) ?></span></td>
                            <td>
                                <?php
                                $appStatus = $app['status'];
                                $jobStats = job_application_stats($app);
                                $acceptDisabled = $appStatus === 'accepted'
                                    || ($jobStats['is_full'] && $appStatus !== 'accepted');
                                ?>
                                <form method="post" class="actions-row">
                                    <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
                                    <button type="submit" name="status" value="accepted"
                                            class="btn btn-success btn-sm"
                                            <?= $acceptDisabled ? 'disabled' : '' ?>
                                            title="<?= $jobStats['is_full'] && $appStatus !== 'accepted' ? 'Kontenjan dolu' : '' ?>">Kabul</button>
                                    <button type="submit" name="status" value="rejected"
                                            class="btn btn-danger btn-sm"
                                            <?= $appStatus === 'rejected' ? 'disabled' : '' ?>>Red</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

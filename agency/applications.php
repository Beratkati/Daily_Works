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

    $update = db()->prepare(
        'UPDATE applications a
         JOIN jobs j ON j.id = a.job_id
         SET a.status = ?
         WHERE a.id = ? AND j.agency_id = ?'
    );
    $update->execute(array($status, $appId, $userId));
    flash('success', 'Başvuru durumu güncellendi.');
    redirect('agency/applications.php');
}

$stmt = db()->prepare(
    'SELECT a.*, j.title AS job_title, u.full_name AS worker_name, u.email AS worker_email, u.phone AS worker_phone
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
                            <td><?= e($app['job_title']) ?></td>
                            <td><?= e($app['worker_name']) ?></td>
                            <td>
                                <?= e($app['worker_email']) ?><br>
                                <?= e($app['worker_phone'] ?? '-') ?>
                            </td>
                            <td><?= e($app['message'] ?: '-') ?></td>
                            <td><span class="badge badge-muted"><?= e(status_label($app['status'])) ?></span></td>
                            <td>
                                <form method="post" class="actions-row">
                                    <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
                                    <button name="status" value="accepted" class="btn btn-success btn-sm">Kabul</button>
                                    <button name="status" value="rejected" class="btn btn-danger btn-sm">Red</button>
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

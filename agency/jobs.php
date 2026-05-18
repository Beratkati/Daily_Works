<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('agency');

$pageTitle = 'İlanlarım';
$userId = current_user()['id'];

$stmt = db()->prepare('SELECT * FROM jobs WHERE agency_id = ? ORDER BY created_at DESC');
$stmt->execute(array($userId));
$jobs = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="section-title">
        <h1>Günlük İş İlanlarım</h1>
        <a href="<?= e(url('agency/job-form.php')) ?>" class="btn btn-primary">Yeni İlan</a>
    </div>

    <?php if (!$jobs): ?>
        <div class="panel-card empty-state">Henüz ilan eklemediniz.</div>
    <?php else: ?>
        <div class="table-wrap panel-card">
            <table>
                <thead>
                    <tr>
                        <th>Başlık</th>
                        <th>Konum</th>
                        <th>Ücret</th>
                        <th>Tarih</th>
                        <th>Durum</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $job): ?>
                        <tr>
                            <td><?= e($job['title']) ?></td>
                            <td><?= e($job['location']) ?></td>
                            <td><?= e(format_money($job['daily_wage'])) ?></td>
                            <td><?= e(format_date($job['work_date'])) ?></td>
                            <td>
                                <span class="badge <?= $job['status'] === 'active' ? 'badge-success' : 'badge-muted' ?>">
                                    <?= e(status_label($job['status'])) ?>
                                </span>
                            </td>
                            <td class="actions-row">
                                <a class="btn btn-outline btn-sm" href="<?= e(url('agency/job-form.php?id=' . $job['id'])) ?>">Düzenle</a>
                                <?php if ($job['status'] === 'active'): ?>
                                    <a class="btn btn-outline btn-sm" href="<?= e(url('agency/job-toggle.php?id=' . $job['id'])) ?>">Kapat</a>
                                <?php endif; ?>
                                <a class="btn btn-danger btn-sm" data-confirm="İlanı silmek istediğinize emin misiniz?"
                                   href="<?= e(url('agency/job-delete.php?id=' . $job['id'])) ?>">Sil</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('agency');

$pageTitle = 'İlanlarım';
$userId = current_user()['id'];

$stmt = db()->prepare(
    'SELECT j.*,' . job_list_stats_sql('j') . '
     FROM jobs j WHERE j.agency_id = ? ORDER BY j.created_at DESC'
);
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
                        <th>İlçe</th>
                        <th>Meslek</th>
                        <th>Ücret</th>
                        <th>Tarih</th>
                        <th>Kontenjan</th>
                        <th>Durum</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $job): ?>
                        <?php $jobStats = job_application_stats($job); ?>
                        <tr>
                            <td><?= e($job['title']) ?></td>
                            <td><?= e($job['district'] ?: format_job_location($job)) ?></td>
                            <td><?= e($job['profession_group'] ?? '—') ?></td>
                            <td><?= e(format_money($job['daily_wage'])) ?></td>
                            <td><?= e(format_date($job['work_date'])) ?></td>
                            <td>
                                <span class="badge badge-info"><?= (int) $jobStats['quota'] ?> kişi</span>
                                <span class="quota-summary"><?= e(job_quota_summary($jobStats)) ?></span>
                            </td>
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

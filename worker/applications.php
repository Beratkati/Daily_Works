<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('worker');

$pageTitle = 'Başvurularım';
$userId = current_user()['id'];

$stmt = db()->prepare(
    'SELECT a.*, j.title, j.description, j.location, j.district, j.daily_wage, j.salary_min, j.salary_max,
            j.work_date, j.job_duration, j.profession_group, j.requirements,
            u.company_name, u.full_name AS agency_contact, u.phone AS agency_phone, u.company_address
     FROM applications a
     JOIN jobs j ON j.id = a.job_id
     JOIN users u ON u.id = j.agency_id
     WHERE a.worker_id = ?
     ORDER BY a.created_at DESC'
);
$stmt->execute(array($userId));
$applications = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Başvurularım</h1>

    <?php if (!$applications): ?>
        <div class="panel-card empty-state">
            Henüz başvuru yok. <a href="<?= e(url('worker/jobs.php')) ?>">İlanlara göz atın</a>.
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($applications as $app): ?>
                <article class="job-card job-card--rich">
                    <h3><?= e($app['title']) ?></h3>
                    <p><?= e($app['company_name'] ?? $app['agency_contact'] ?? 'Ajans') ?></p>
                    <div class="job-meta">
                        <span class="badge badge-primary"><?= e(format_salary_range($app)) ?></span>
                        <span class="badge badge-muted"><?= e(format_date($app['work_date'])) ?></span>
                        <span class="badge badge-muted"><?= e(format_job_location($app)) ?></span>
                        <span class="badge <?= e(status_badge_class($app['status'])) ?>">
                            <?= e(status_label($app['status'])) ?>
                        </span>
                    </div>
                    <?php if (!empty($app['profession_group'])): ?>
                        <span class="badge badge-accent"><?= e($app['profession_group']) ?></span>
                    <?php endif; ?>

                    <?php if ($app['status'] === 'accepted'): ?>
                        <div class="contact-panel">
                            <h4><?= e(t('app.contact_heading')) ?></h4>
                            <ul class="contact-panel__list">
                                <li><strong><?= e(t('app.agency_phone')) ?>:</strong>
                                    <?php if (!empty($app['agency_phone'])): ?>
                                        <a href="tel:<?= e(preg_replace('/\s+/', '', $app['agency_phone'])) ?>"><?= e($app['agency_phone']) ?></a>
                                    <?php else: ?>
                                        <span class="footer-meta">—</span>
                                    <?php endif; ?>
                                </li>
                                <?php if (!empty($app['company_address'])): ?>
                                    <li><strong><?= e(t('app.agency_address')) ?>:</strong> <?= e($app['company_address']) ?></li>
                                <?php endif; ?>
                                <li><strong><?= e(t('app.job_location')) ?>:</strong> <?= e(format_job_location($app)) ?></li>
                                <li><strong><?= e(t('app.work_date')) ?>:</strong> <?= e(format_date($app['work_date'])) ?></li>
                                <li><strong><?= e(t('app.salary')) ?>:</strong> <?= e(format_salary_range($app)) ?></li>
                                <?php if (!empty($app['job_duration'])): ?>
                                    <li><strong><?= e(t('app.duration')) ?>:</strong> <?= e($app['job_duration']) ?></li>
                                <?php endif; ?>
                            </ul>
                            <?php if (!empty($app['description'])): ?>
                                <p class="footer-meta"><strong><?= e(t('app.job_desc')) ?>:</strong> <?= e($app['description']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($app['requirements'])): ?>
                                <p class="footer-meta"><strong><?= e(t('app.note')) ?>:</strong> <?= e($app['requirements']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($app['message']): ?>
                        <p><em><?= e(t('app.your_message')) ?>: <?= e($app['message']) ?></em></p>
                    <?php endif; ?>
                    <small>Başvuru: <?= e(date('d.m.Y H:i', strtotime($app['created_at']))) ?></small>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

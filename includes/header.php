<?php

declare(strict_types=1);

$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Daily Works') ?> | Daily Works</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= e(url('index.php')) ?>" class="logo">
            <span class="logo-icon">DW</span>
            <span class="logo-text">Daily Works</span>
        </a>
        <nav class="main-nav">
            <a href="<?= e(url('index.php')) ?>">Ana Sayfa</a>
            <?php if ($user): ?>
                <?php if ($user['role'] === 'agency'): ?>
                    <a href="<?= e(url('agency/dashboard.php')) ?>">Ajans Paneli</a>
                    <a href="<?= e(url('agency/jobs.php')) ?>">İlanlarım</a>
                <?php else: ?>
                    <a href="<?= e(url('worker/dashboard.php')) ?>">Çalışan Paneli</a>
                    <a href="<?= e(url('worker/jobs.php')) ?>">İş İlanları</a>
                <?php endif; ?>
                <span class="nav-user"><?= e($user['full_name']) ?></span>
                <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline btn-sm">Çıkış</a>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>">Giriş</a>
                <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Kayıt Ol</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($flash): ?>
    <div class="container">
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    </div>
<?php endif; ?>

<main class="main-content">

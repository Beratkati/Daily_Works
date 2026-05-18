<?php

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

$messages = [];
$errors = [];

function run_install()
{
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
    );

    $pdo->exec(
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    $pdo->exec('USE `' . DB_NAME . '`');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(120) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM("agency", "worker") NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            company_name VARCHAR(150) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS jobs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            agency_id INT UNSIGNED NOT NULL,
            title VARCHAR(150) NOT NULL,
            description TEXT NOT NULL,
            location VARCHAR(120) NOT NULL,
            daily_wage DECIMAL(10,2) NOT NULL,
            work_date DATE NOT NULL,
            requirements TEXT DEFAULT NULL,
            status ENUM("active", "closed") NOT NULL DEFAULT "active",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (agency_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_status_date (status, work_date)
        ) ENGINE=InnoDB'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS applications (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            job_id INT UNSIGNED NOT NULL,
            worker_id INT UNSIGNED NOT NULL,
            message TEXT DEFAULT NULL,
            status ENUM("pending", "accepted", "rejected") NOT NULL DEFAULT "pending",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
            FOREIGN KEY (worker_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_application (job_id, worker_id)
        ) ENGINE=InnoDB'
    );

    return db();
}

function seed_demo_data($pdo)
{
    $pdo->exec('DELETE FROM users WHERE email IN ("ajans@demo.com", "calisan@demo.com")');

    $hash = password_hash('demo123', PASSWORD_DEFAULT);
    $insert = $pdo->prepare(
        'INSERT INTO users (email, password_hash, role, full_name, phone, company_name) VALUES (?, ?, ?, ?, ?, ?)'
    );

    $insert->execute(array('ajans@demo.com', $hash, 'agency', 'Demo Ajans', '0212 000 00 00', 'Daily Works Ajans'));
    $insert->execute(array('calisan@demo.com', $hash, 'worker', 'Demo Calisan', '0500 000 00 00', null));

    $agencyId = (int) $pdo->query("SELECT id FROM users WHERE email='ajans@demo.com'")->fetchColumn();

    $count = (int) $pdo->query('SELECT COUNT(*) FROM jobs WHERE agency_id = ' . (int) $agencyId)->fetchColumn();
    if ($count === 0) {
        $jobInsert = $pdo->prepare(
            'INSERT INTO jobs (agency_id, title, description, location, daily_wage, work_date, requirements, status)
             VALUES (?, ?, ?, ?, ?, DATE_ADD(CURDATE(), INTERVAL ? DAY), ?, "active")'
        );
        $jobInsert->execute(array(
            $agencyId,
            'Etkinlik Hostesi',
            'Kongre merkezinde karsilama ve yonlendirme gorevi.',
            'Istanbul - Bakirkoy',
            850,
            3,
            'Iletisim becerisi',
        ));
        $jobInsert->execute(array(
            $agencyId,
            'Depo Yardimcisi',
            'Urun sayimi ve paketleme destegi.',
            'Istanbul - Tuzla',
            700,
            5,
            'Fiziksel dayaniklilik',
        ));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = run_install();
        seed_demo_data($pdo);

        $messages[] = 'Kurulum tamamlandı. Tablolar hazır, demo hesaplar yüklendi.';
        $messages[] = 'Demo giriş: ajans@demo.com veya calisan@demo.com / şifre: demo123';
        $messages[] = 'Ana sayfa: ' . url('index.php');
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }
}

$alreadyInstalled = false;
try {
    $pdo = db();
    $pdo->query('SELECT 1 FROM users LIMIT 1');
    $alreadyInstalled = true;
} catch (Exception $e) {
    $alreadyInstalled = false;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Daily Works Kurulum</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="container" style="padding:3rem 0;max-width:640px;">
    <h1>Daily Works Kurulum</h1>
    <p>MySQL çalışıyor olmalı. config/database.php bilgilerini kontrol edin.</p>

    <?php if ($alreadyInstalled && empty($messages)): ?>
        <div class="alert alert-info">Veritabanı zaten kurulu. Aşağıdaki butona tıklayarak demo hesapları yenileyebilirsiniz.</div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endforeach; ?>

    <?php foreach ($messages as $message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <button type="submit" class="btn btn-primary">
            <?= $alreadyInstalled ? 'Demo Verileri Yenile' : 'Veritabanını Kur' ?>
        </button>
    </form>

    <p style="margin-top:1.5rem;"><a href="<?= htmlspecialchars(url('index.php')) ?>">Ana sayfaya git</a></p>
</div>
</body>
</html>

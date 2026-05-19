<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/encoding.php';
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
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
        )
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
            bio TEXT DEFAULT NULL,
            company_description TEXT DEFAULT NULL,
            age TINYINT UNSIGNED DEFAULT NULL,
            height_cm SMALLINT UNSIGNED DEFAULT NULL,
            weight_kg DECIMAL(5,2) DEFAULT NULL,
            founded_date DATE DEFAULT NULL,
            founder_name VARCHAR(150) DEFAULT NULL,
            company_address VARCHAR(255) DEFAULT NULL,
            gender ENUM("female", "male", "other") DEFAULT NULL,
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
            city VARCHAR(50) NOT NULL DEFAULT "İstanbul",
            district VARCHAR(80) DEFAULT NULL,
            profession_group VARCHAR(100) DEFAULT NULL,
            daily_wage DECIMAL(10,2) NOT NULL,
            work_date DATE NOT NULL,
            requirements TEXT DEFAULT NULL,
            quota INT UNSIGNED NOT NULL DEFAULT 1,
            req_gender ENUM("any","female","male") NOT NULL DEFAULT "any",
            req_age_min TINYINT UNSIGNED DEFAULT NULL,
            req_age_max TINYINT UNSIGNED DEFAULT NULL,
            req_height_min SMALLINT UNSIGNED DEFAULT NULL,
            req_height_max SMALLINT UNSIGNED DEFAULT NULL,
            req_weight_min DECIMAL(5,2) DEFAULT NULL,
            req_weight_max DECIMAL(5,2) DEFAULT NULL,
            experience_required ENUM("not_required","required","preferred") NOT NULL DEFAULT "not_required",
            salary_min DECIMAL(10,2) DEFAULT NULL,
            salary_max DECIMAL(10,2) DEFAULT NULL,
            meal_travel ENUM("yes","meal_only","travel_only","no") NOT NULL DEFAULT "no",
            job_duration VARCHAR(80) DEFAULT NULL,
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

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS notifications (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            type VARCHAR(40) NOT NULL,
            title VARCHAR(200) NOT NULL,
            body TEXT DEFAULT NULL,
            link VARCHAR(255) DEFAULT NULL,
            application_id INT UNSIGNED DEFAULT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_read (user_id, is_read, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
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
            'INSERT INTO jobs (agency_id, title, description, location, city, district, profession_group,
             daily_wage, work_date, requirements, quota, salary_max, meal_travel, job_duration, status)
             VALUES (?, ?, ?, ?, "İstanbul", ?, ?, ?, DATE_ADD(CURDATE(), INTERVAL ? DAY), ?, ?, ?, "yes", ?, "active")'
        );
        $jobInsert->execute(array(
            $agencyId,
            'Etkinlik Hostesi',
            'Kongre merkezinde karşılama ve yönlendirme görevi.',
            'İstanbul - Bakırköy',
            'Bakırköy',
            'Host / Hostes',
            850,
            3,
            'İletişim becerisi',
            15,
            850,
            'Tam gün (8 saat)',
        ));
        $jobInsert->execute(array(
            $agencyId,
            'Depo Yardımcısı',
            'Ürün sayımı ve paketleme desteği.',
            'İstanbul - Tuzla',
            'Tuzla',
            'Depo & Lojistik',
            700,
            5,
            'Fiziksel dayanıklılık',
            10,
            700,
            '4-6 saat',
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

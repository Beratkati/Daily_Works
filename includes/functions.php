<?php

declare(strict_types=1);

function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    if (strpos($path, 'http') !== 0) {
        $path = url($path);
    }
    header('Location: ' . $path);
    exit;
}

function flash($type, $message)
{
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}

function get_flash()
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function format_date($date)
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);

    return $dt ? $dt->format('d.m.Y') : $date;
}

function format_money($amount)
{
    return number_format((float) $amount, 2, ',', '.') . ' ₺';
}

function status_label($status)
{
    $labels = array(
        'pending' => 'Beklemede',
        'accepted' => 'Kabul Edildi',
        'rejected' => 'Reddedildi',
        'active' => 'Aktif',
        'closed' => 'Kapalı',
    );

    return isset($labels[$status]) ? $labels[$status] : $status;
}

function status_badge_class($status)
{
    $classes = array(
        'pending' => 'badge-warning',
        'accepted' => 'badge-success',
        'rejected' => 'badge-danger',
        'active' => 'badge-success',
        'closed' => 'badge-muted',
    );

    return isset($classes[$status]) ? $classes[$status] : 'badge-muted';
}

function ensure_job_columns()
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $columns = array(
        'quota' => 'ALTER TABLE jobs ADD COLUMN quota INT UNSIGNED NOT NULL DEFAULT 1 AFTER requirements',
        'city' => 'ALTER TABLE jobs ADD COLUMN city VARCHAR(50) NOT NULL DEFAULT ' . db()->quote(city_istanbul()) . ' AFTER location',
        'district' => 'ALTER TABLE jobs ADD COLUMN district VARCHAR(80) DEFAULT NULL AFTER city',
        'profession_group' => 'ALTER TABLE jobs ADD COLUMN profession_group VARCHAR(100) DEFAULT NULL AFTER district',
        'req_gender' => "ALTER TABLE jobs ADD COLUMN req_gender ENUM('any','female','male') NOT NULL DEFAULT 'any' AFTER profession_group",
        'req_age_min' => 'ALTER TABLE jobs ADD COLUMN req_age_min TINYINT UNSIGNED DEFAULT NULL AFTER req_gender',
        'req_age_max' => 'ALTER TABLE jobs ADD COLUMN req_age_max TINYINT UNSIGNED DEFAULT NULL AFTER req_age_min',
        'req_height_min' => 'ALTER TABLE jobs ADD COLUMN req_height_min SMALLINT UNSIGNED DEFAULT NULL AFTER req_age_max',
        'req_height_max' => 'ALTER TABLE jobs ADD COLUMN req_height_max SMALLINT UNSIGNED DEFAULT NULL AFTER req_height_min',
        'req_weight_min' => 'ALTER TABLE jobs ADD COLUMN req_weight_min DECIMAL(5,2) DEFAULT NULL AFTER req_height_max',
        'req_weight_max' => 'ALTER TABLE jobs ADD COLUMN req_weight_max DECIMAL(5,2) DEFAULT NULL AFTER req_weight_min',
        'experience_required' => "ALTER TABLE jobs ADD COLUMN experience_required ENUM('not_required','required','preferred') NOT NULL DEFAULT 'not_required' AFTER req_weight_max",
        'salary_min' => 'ALTER TABLE jobs ADD COLUMN salary_min DECIMAL(10,2) DEFAULT NULL AFTER experience_required',
        'salary_max' => 'ALTER TABLE jobs ADD COLUMN salary_max DECIMAL(10,2) DEFAULT NULL AFTER salary_min',
        'meal_travel' => "ALTER TABLE jobs ADD COLUMN meal_travel ENUM('yes','meal_only','travel_only','no') NOT NULL DEFAULT 'no' AFTER salary_max",
        'job_duration' => 'ALTER TABLE jobs ADD COLUMN job_duration VARCHAR(80) DEFAULT NULL AFTER meal_travel',
    );

    try {
        $pdo = db();
        foreach ($columns as $name => $sql) {
            $check = $pdo->prepare('SHOW COLUMNS FROM jobs LIKE ?');
            $check->execute(array($name));
            if (!$check->fetch()) {
                $pdo->exec($sql);
            }
        }

        $city = city_istanbul();
        $fixCity = $pdo->prepare(
            'UPDATE jobs SET city = ?
             WHERE (city IS NULL OR city = "")
             AND (location LIKE "%stanbul%" OR location LIKE "%Istanbul%" OR location = "")'
        );
        $fixCity->execute(array($city));
        $fixDistrict = $pdo->prepare(
            'UPDATE jobs SET district = TRIM(SUBSTRING_INDEX(location, " - ", -1))
             WHERE (district IS NULL OR district = "")
             AND location LIKE ?'
        );
        $fixDistrict->execute(array($city . ' - %'));
        $pdo->exec(
            "UPDATE jobs j SET district = TRIM(SUBSTRING_INDEX(location, ' - ', -1))
             WHERE (j.district IS NULL OR j.district = '')
             AND j.location LIKE 'Istanbul - %'"
        );
    } catch (Exception $e) {
        // Veritabanı henüz kurulmamış olabilir.
    }
}

function job_list_stats_sql($jobAlias = 'j')
{
    return '
        (SELECT COUNT(*) FROM applications a WHERE a.job_id = ' . $jobAlias . '.id) AS application_count,
        (SELECT COUNT(*) FROM applications a WHERE a.job_id = ' . $jobAlias . '.id AND a.status = "accepted") AS accepted_count';
}

function job_application_stats(array $row)
{
    $quota = max(1, (int) ($row['quota'] ?? 1));
    $applicationCount = (int) ($row['application_count'] ?? 0);
    $acceptedCount = (int) ($row['accepted_count'] ?? 0);
    $remaining = max(0, $quota - $acceptedCount);

    return array(
        'quota' => $quota,
        'application_count' => $applicationCount,
        'accepted_count' => $acceptedCount,
        'remaining' => $remaining,
        'is_full' => $remaining <= 0,
    );
}

function job_quota_summary(array $stats)
{
    return $stats['application_count'] . ' başvuru · '
        . $stats['accepted_count'] . '/' . $stats['quota'] . ' kabul · '
        . $stats['remaining'] . ' yer kaldı';
}

function ensure_user_profile_columns()
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $columns = array(
        'bio' => 'ALTER TABLE users ADD COLUMN bio TEXT DEFAULT NULL AFTER company_name',
        'company_description' => 'ALTER TABLE users ADD COLUMN company_description TEXT DEFAULT NULL AFTER bio',
        'company_address' => 'ALTER TABLE users ADD COLUMN company_address VARCHAR(255) DEFAULT NULL AFTER company_description',
        'age' => 'ALTER TABLE users ADD COLUMN age TINYINT UNSIGNED DEFAULT NULL AFTER company_address',
        'height_cm' => 'ALTER TABLE users ADD COLUMN height_cm SMALLINT UNSIGNED DEFAULT NULL AFTER age',
        'weight_kg' => 'ALTER TABLE users ADD COLUMN weight_kg DECIMAL(5,2) DEFAULT NULL AFTER height_cm',
        'gender' => "ALTER TABLE users ADD COLUMN gender ENUM('female','male','other') DEFAULT NULL AFTER weight_kg",
        'founded_date' => 'ALTER TABLE users ADD COLUMN founded_date DATE DEFAULT NULL AFTER gender',
        'founder_name' => 'ALTER TABLE users ADD COLUMN founder_name VARCHAR(150) DEFAULT NULL AFTER founded_date',
    );

    try {
        $pdo = db();
        foreach ($columns as $name => $sql) {
            $check = $pdo->prepare('SHOW COLUMNS FROM users LIKE ?');
            $check->execute(array($name));
            if (!$check->fetch()) {
                $pdo->exec($sql);
            }
        }
    } catch (Exception $e) {
        // Veritabanı henüz kurulmamış olabilir.
    }
}

function worker_physical_summary(array $worker)
{
    $parts = array();

    if (!empty($worker['age'])) {
        $parts[] = 'Yaş: ' . (int) $worker['age'];
    }
    if (!empty($worker['height_cm'])) {
        $parts[] = 'Boy: ' . (int) $worker['height_cm'] . ' cm';
    }
    if (!empty($worker['weight_kg'])) {
        $parts[] = 'Kilo: ' . number_format((float) $worker['weight_kg'], 1, ',', '.') . ' kg';
    }
    if (!empty($worker['gender'])) {
        $parts[] = gender_label($worker['gender']);
    }

    return $parts ? implode(' · ', $parts) : '';
}

function istanbul_jobs_where_sql($jobAlias = 'j')
{
    $city = city_istanbul();

    return '(' . $jobAlias . '.city IN (' . db()->quote($city) . ", 'Istanbul')
        OR " . $jobAlias . ".location LIKE '%stanbul%'
        OR " . $jobAlias . ".location LIKE '%Istanbul%')";
}

function profile_path_for_role($role)
{
    return $role === 'agency' ? 'agency/profile.php' : 'worker/profile.php';
}

function worker_profile_labels()
{
    return array(
        'title' => 'Kişisel Bilgilerim',
        'intro' => 'İşverenlerin sizi tanıması için iletişim, fiziksel bilgiler ve yeteneklerinizi güncelleyin.',
        'saved' => 'Kişisel bilgileriniz güncellendi.',
        'bio_label' => 'Özelliklerim / Yeteneklerim',
        'bio_placeholder' => 'Örn: İngilizce konuşabilirim, etkinlik deneyimim var, hafta sonu çalışabilirim...',
        'email_note' => 'E-posta değişikliği için destek ile iletişime geçin.',
        'physical_heading' => 'Fiziksel Bilgiler',
        'age_label' => 'Yaş',
        'height_label' => 'Boy (cm)',
        'weight_label' => 'Kilo (kg)',
        'err_age' => 'Yaş 16–80 arasında olmalıdır.',
        'err_height' => 'Boy 100–250 cm arasında olmalıdır.',
        'err_weight' => 'Kilo 30–300 kg arasında olmalıdır.',
        'gender_label' => 'Cinsiyet',
        'gender_placeholder' => 'Seçiniz',
    );
}

function agency_profile_labels()
{
    return array(
        'title' => 'Şirket Bilgilerim',
        'intro' => 'Şirket kimliği, kuruluş bilgileri ve iletişim detaylarınızı güncelleyin.',
        'saved' => 'Şirket bilgileriniz güncellendi.',
        'company_required' => 'Yetkili adı ve şirket adı zorunludur.',
        'company_label' => 'Şirket / Ajans Adı',
        'about_label' => 'Şirket Hakkında',
        'about_placeholder' => 'Faaliyet alanınız, çalışma bölgeleriniz, sunduğunuz iş türleri...',
        'company_heading' => 'Şirket Bilgileri',
        'founded_label' => 'Kuruluş Tarihi',
        'founder_label' => 'Kurucu Adı',
        'err_founded_date' => 'Geçerli bir kuruluş tarihi girin.',
        'address_label' => 'Ajans Adresi',
        'address_placeholder' => 'Mahalle, cadde, ilçe — tam adres',
    );
}

function gender_label($value)
{
    $options = gender_options();
    return isset($options[$value]) ? $options[$value] : '—';
}

function parse_optional_int($value, $min, $max)
{
    if ($value === '' || $value === null) {
        return null;
    }

    if (!is_numeric($value)) {
        return false;
    }

    $int = (int) $value;
    if ($int < $min || $int > $max) {
        return false;
    }

    return $int;
}

function parse_optional_weight($value)
{
    if ($value === '' || $value === null) {
        return null;
    }

    $normalized = str_replace(',', '.', (string) $value);
    if (!is_numeric($normalized)) {
        return false;
    }

    $weight = (float) $normalized;
    if ($weight < 30 || $weight > 300) {
        return false;
    }

    return round($weight, 1);
}

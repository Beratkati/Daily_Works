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
    'city' => '',
    'district' => '',
    'profession_group' => '',
    'daily_wage' => '',
    'salary_min' => '',
    'salary_max' => '',
    'work_date' => '',
    'requirements' => '',
    'quota' => 1,
    'status' => 'active',
    'req_gender' => 'any',
    'req_age_min' => '',
    'req_age_max' => '',
    'req_height_min' => '',
    'req_height_max' => '',
    'req_weight_min' => '',
    'req_weight_max' => '',
    'experience_required' => 'not_required',
    'meal_travel' => 'no',
    'job_duration' => '',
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
    $district = trim($_POST['district'] ?? '');
    $professionGroup = trim($_POST['profession_group'] ?? '');
    $city = city_istanbul();
    $location = format_job_location(array('district' => $district));
    $salaryMin = $_POST['salary_min'] !== '' ? (float) $_POST['salary_min'] : null;
    $salaryMax = (float) ($_POST['salary_max'] ?? 0);
    $dailyWage = $salaryMax > 0 ? $salaryMax : (float) ($_POST['daily_wage'] ?? 0);
    $workDate = trim($_POST['work_date'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');
    $quota = (int) ($_POST['quota'] ?? 0);
    $status = ($_POST['status'] ?? 'active') === 'closed' ? 'closed' : 'active';
    $reqGender = $_POST['req_gender'] ?? 'any';
    $reqAgeMin = parse_optional_int($_POST['req_age_min'] ?? '', 16, 80);
    $reqAgeMax = parse_optional_int($_POST['req_age_max'] ?? '', 16, 80);
    $reqHeightMin = parse_optional_int($_POST['req_height_min'] ?? '', 100, 250);
    $reqHeightMax = parse_optional_int($_POST['req_height_max'] ?? '', 100, 250);
    $reqWeightMin = parse_optional_weight($_POST['req_weight_min'] ?? '');
    $reqWeightMax = parse_optional_weight($_POST['req_weight_max'] ?? '');
    $experienceRequired = $_POST['experience_required'] ?? 'not_required';
    $mealTravel = $_POST['meal_travel'] ?? 'no';
    $jobDuration = trim($_POST['job_duration'] ?? '');
    if ($jobDuration === '__custom__') {
        $jobDuration = trim($_POST['job_duration_custom'] ?? '');
    }

    if ($title === '' || $description === '' || $workDate === '') {
        $errors[] = 'Zorunlu alanları doldurun.';
    }
    if ($district === '' || !in_array($district, istanbul_districts(), true)) {
        $errors[] = 'Geçerli bir İstanbul ilçesi seçin.';
    }
    if ($professionGroup === '' || !in_array($professionGroup, profession_groups(), true)) {
        $errors[] = 'Meslek grubu seçin.';
    }
    if ($salaryMax <= 0) {
        $errors[] = 'Ücret aralığı için en az maksimum günlük ücret girin.';
    }
    if ($salaryMin !== null && $salaryMin > $salaryMax) {
        $errors[] = 'Minimum ücret, maksimum ücretten büyük olamaz.';
    }
    if ($quota < 1 || $quota > 500) {
        $errors[] = 'Kontenjan 1 ile 500 arasında olmalıdır.';
    }
    if (!isset(job_gender_requirement_options()[$reqGender])) {
        $reqGender = 'any';
    }
    if (!isset(experience_requirement_options()[$experienceRequired])) {
        $experienceRequired = 'not_required';
    }
    if (!isset(meal_travel_options()[$mealTravel])) {
        $mealTravel = 'no';
    }
    if ($reqAgeMin === false || $reqAgeMax === false) {
        $errors[] = 'Yaş aralığı 16–80 arasında olmalıdır.';
    }
    if ($reqHeightMin === false || $reqHeightMax === false) {
        $errors[] = 'Boy aralığı 100–250 cm arasında olmalıdır.';
    }
    if ($reqWeightMin === false || $reqWeightMax === false) {
        $errors[] = 'Kilo aralığı 30–300 kg arasında olmalıdır.';
    }
    if ($reqAgeMin !== null && $reqAgeMax !== null && $reqAgeMin > $reqAgeMax) {
        $errors[] = 'Minimum yaş, maksimum yaştan büyük olamaz.';
    }
    if ($reqHeightMin !== null && $reqHeightMax !== null && $reqHeightMin > $reqHeightMax) {
        $errors[] = 'Minimum boy, maksimum boydan büyük olamaz.';
    }
    if ($reqWeightMin !== null && $reqWeightMax !== null && $reqWeightMin > $reqWeightMax) {
        $errors[] = 'Minimum kilo, maksimum kilodan büyük olamaz.';
    }
    if ($jobDuration === '') {
        $errors[] = 'İş süresi seçin veya yazın.';
    }

    if (!$errors && $jobId > 0) {
        $acceptedStmt = db()->prepare(
            'SELECT COUNT(*) FROM applications WHERE job_id = ? AND status = "accepted"'
        );
        $acceptedStmt->execute(array($jobId));
        $acceptedCount = (int) $acceptedStmt->fetchColumn();
        if ($quota < $acceptedCount) {
            $errors[] = 'Kontenjan, kabul edilen başvuru sayısından (' . $acceptedCount . ') az olamaz.';
        }
    }

    if (!$errors) {
        $fields = array(
            $title, $description, $location, $city, $district, $professionGroup,
            $dailyWage, $workDate, $requirements, $quota, $status,
            $reqGender, $reqAgeMin, $reqAgeMax, $reqHeightMin, $reqHeightMax,
            $reqWeightMin, $reqWeightMax, $experienceRequired, $salaryMin, $salaryMax,
            $mealTravel, $jobDuration,
        );

        if ($jobId > 0) {
            $update = db()->prepare(
                'UPDATE jobs SET title=?, description=?, location=?, city=?, district=?, profession_group=?,
                 daily_wage=?, work_date=?, requirements=?, quota=?, status=?,
                 req_gender=?, req_age_min=?, req_age_max=?, req_height_min=?, req_height_max=?,
                 req_weight_min=?, req_weight_max=?, experience_required=?, salary_min=?, salary_max=?,
                 meal_travel=?, job_duration=?
                 WHERE id=? AND agency_id=?'
            );
            $update->execute(array_merge($fields, array($jobId, $userId)));
            flash('success', 'İlan güncellendi.');
        } else {
            $insert = db()->prepare(
                'INSERT INTO jobs (agency_id, title, description, location, city, district, profession_group,
                 daily_wage, work_date, requirements, quota, status,
                 req_gender, req_age_min, req_age_max, req_height_min, req_height_max,
                 req_weight_min, req_weight_max, experience_required, salary_min, salary_max,
                 meal_travel, job_duration)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute(array_merge(array($userId), $fields));
            flash('success', 'İlan oluşturuldu.');
        }
        redirect('agency/jobs.php');
    }

    $job = array_merge($job, array(
        'title' => $title,
        'description' => $description,
        'location' => $location,
        'city' => $city,
        'district' => $district,
        'profession_group' => $professionGroup,
        'daily_wage' => $dailyWage,
        'salary_min' => $salaryMin,
        'salary_max' => $salaryMax,
        'work_date' => $workDate,
        'requirements' => $requirements,
        'quota' => $quota,
        'status' => $status,
        'req_gender' => $reqGender,
        'req_age_min' => $reqAgeMin,
        'req_age_max' => $reqAgeMax,
        'req_height_min' => $reqHeightMin,
        'req_height_max' => $reqHeightMax,
        'req_weight_min' => $reqWeightMin,
        'req_weight_max' => $reqWeightMax,
        'experience_required' => $experienceRequired,
        'meal_travel' => $mealTravel,
        'job_duration' => $jobDuration,
    ));
}

$durationPresets = job_duration_presets();
$durationIsPreset = in_array($job['job_duration'] ?? '', $durationPresets, true);

require __DIR__ . '/../includes/header.php';
$d = 'div';
?>

<div class="container container--form">
    <h1><?= $jobId > 0 ? 'İlanı Düzenle' : 'Yeni İlan Ekle' ?></h1>
    <p class="page-intro">İlanlar yalnızca İstanbul için yayınlanır. Aday şartlarını ve ücret detaylarını eksiksiz girin.</p>

    <?php foreach ($errors as $error): ?>
        <<?= $d ?> class="alert alert-error"><?= e($error) ?></<?= $d ?>>
    <?php endforeach; ?>

    <form method="post" class="form-card form-grid job-form">
        <input type="hidden" name="id" value="<?= $jobId ?>">
        <input type="hidden" name="city" value="<?= e(city_istanbul()) ?>">

        <h2 class="form-section-title">Konum ve meslek</h2>
        <<?= $d ?> class="form-row-2">
            <<?= $d ?>>
                <label for="city_display">Şehir</label>
                <input type="text" id="city_display" value="<?= e(city_istanbul()) ?>" disabled>
            </<?= $d ?>>
            <<?= $d ?>>
                <label for="district">İlçe *</label>
                <select id="district" name="district" required>
                    <option value="">İlçe seçin</option>
                    <?php foreach (istanbul_districts() as $district): ?>
                        <option value="<?= e($district) ?>" <?= ($job['district'] ?? '') === $district ? 'selected' : '' ?>>
                            <?= e($district) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </<?= $d ?>>
        </<?= $d ?>>

        <<?= $d ?>>
            <label for="profession_group">Meslek grubu *</label>
            <select id="profession_group" name="profession_group" required>
                <option value="">Meslek seçin</option>
                <?php foreach (profession_groups() as $group): ?>
                    <option value="<?= e($group) ?>" <?= ($job['profession_group'] ?? '') === $group ? 'selected' : '' ?>>
                        <?= e($group) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </<?= $d ?>>

        <<?= $d ?>>
            <label for="title">İlan başlığı *</label>
            <input type="text" id="title" name="title" required value="<?= e($job['title']) ?>">
        </<?= $d ?>>

        <<?= $d ?>>
            <label for="description">İş tanımı *</label>
            <textarea id="description" name="description" required><?= e($job['description']) ?></textarea>
        </<?= $d ?>>

        <h2 class="form-section-title">Ücret ve çalışma</h2>
        <<?= $d ?> class="form-row-2">
            <<?= $d ?>>
                <label for="salary_min">Minimum günlük ücret (TL)</label>
                <input type="number" step="0.01" min="0" id="salary_min" name="salary_min"
                       value="<?= e((string) ($job['salary_min'] ?? '')) ?>" placeholder="Opsiyonel">
            </<?= $d ?>>
            <<?= $d ?>>
                <label for="salary_max">Maksimum günlük ücret (TL) *</label>
                <input type="number" step="0.01" min="0" id="salary_max" name="salary_max" required
                       value="<?= e((string) ($job['salary_max'] ?? $job['daily_wage'] ?? '')) ?>">
            </<?= $d ?>>
        </<?= $d ?>>

        <<?= $d ?> class="form-row-2">
            <<?= $d ?>>
                <label for="work_date">Çalışma tarihi *</label>
                <input type="date" id="work_date" name="work_date" required value="<?= e($job['work_date']) ?>">
            </<?= $d ?>>
            <<?= $d ?>>
                <label for="job_duration">İş süresi *</label>
                <select id="job_duration" name="job_duration" required>
                    <option value="">Süre seçin</option>
                    <?php foreach ($durationPresets as $preset): ?>
                        <option value="<?= e($preset) ?>" <?= ($job['job_duration'] ?? '') === $preset ? 'selected' : '' ?>>
                            <?= e($preset) ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="__custom__" <?= !$durationIsPreset && ($job['job_duration'] ?? '') !== '' ? 'selected' : '' ?>>Diğer (yaz)</option>
                </select>
                <input type="text" id="job_duration_custom" name="job_duration_custom" class="mt-sm"
                       placeholder="Örn: 5 saat, 2 hafta"
                       value="<?= !$durationIsPreset ? e($job['job_duration'] ?? '') : '' ?>">
            </<?= $d ?>>
        </<?= $d ?>>

        <<?= $d ?> class="form-row-2">
            <<?= $d ?>>
                <label for="meal_travel">Yol / yemek</label>
                <select id="meal_travel" name="meal_travel">
                    <?php foreach (meal_travel_options() as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= ($job['meal_travel'] ?? 'no') === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </<?= $d ?>>
            <<?= $d ?>>
                <label for="quota">Kontenjan (kişi) *</label>
                <input type="number" id="quota" name="quota" min="1" max="500" required
                       value="<?= e((string) ($job['quota'] ?? 1)) ?>">
            </<?= $d ?>>
        </<?= $d ?>>

        <h2 class="form-section-title">Aday şartları</h2>
        <<?= $d ?> class="form-row-2">
            <<?= $d ?>>
                <label for="req_gender">Cinsiyet</label>
                <select id="req_gender" name="req_gender">
                    <?php foreach (job_gender_requirement_options() as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= ($job['req_gender'] ?? 'any') === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </<?= $d ?>>
            <<?= $d ?>>
                <label for="experience_required">Tecrübe</label>
                <select id="experience_required" name="experience_required">
                    <?php foreach (experience_requirement_options() as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= ($job['experience_required'] ?? 'not_required') === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </<?= $d ?>>
        </<?= $d ?>>

        <<?= $d ?> class="form-row-3">
            <<?= $d ?>>
                <label for="req_age_min">Yaş (min)</label>
                <input type="number" id="req_age_min" name="req_age_min" min="16" max="80"
                       value="<?= e((string) ($job['req_age_min'] ?? '')) ?>">
            </<?= $d ?>>
            <<?= $d ?>>
                <label for="req_age_max">Yaş (max)</label>
                <input type="number" id="req_age_max" name="req_age_max" min="16" max="80"
                       value="<?= e((string) ($job['req_age_max'] ?? '')) ?>">
            </<?= $d ?>>
            <<?= $d ?>>
                <label for="status">Durum</label>
                <select id="status" name="status">
                    <option value="active" <?= ($job['status'] ?? '') === 'active' ? 'selected' : '' ?>>Aktif</option>
                    <option value="closed" <?= ($job['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Kapalı</option>
                </select>
            </<?= $d ?>>
        </<?= $d ?>>

        <<?= $d ?> class="form-row-2">
            <<?= $d ?>>
                <label for="req_height_min">Boy min (cm)</label>
                <input type="number" id="req_height_min" name="req_height_min" min="100" max="250"
                       value="<?= e((string) ($job['req_height_min'] ?? '')) ?>">
            </<?= $d ?>>
            <<?= $d ?>>
                <label for="req_height_max">Boy max (cm)</label>
                <input type="number" id="req_height_max" name="req_height_max" min="100" max="250"
                       value="<?= e((string) ($job['req_height_max'] ?? '')) ?>">
            </<?= $d ?>>
        </<?= $d ?>>

        <<?= $d ?> class="form-row-2">
            <<?= $d ?>>
                <label for="req_weight_min">Kilo min (kg)</label>
                <input type="number" id="req_weight_min" name="req_weight_min" min="30" max="300" step="0.1"
                       value="<?= e((string) ($job['req_weight_min'] ?? '')) ?>">
            </<?= $d ?>>
            <<?= $d ?>>
                <label for="req_weight_max">Kilo max (kg)</label>
                <input type="number" id="req_weight_max" name="req_weight_max" min="30" max="300" step="0.1"
                       value="<?= e((string) ($job['req_weight_max'] ?? '')) ?>">
            </<?= $d ?>>
        </<?= $d ?>>

        <<?= $d ?>>
            <label for="requirements">Ek aranan özellikler</label>
            <textarea id="requirements" name="requirements" placeholder="Dil, kıyafet, belgeler..."><?= e($job['requirements'] ?? '') ?></textarea>
        </<?= $d ?>>

        <button type="submit" class="btn btn-primary btn-lg">Kaydet</button>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

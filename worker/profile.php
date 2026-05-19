<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('worker');

$labels = worker_profile_labels();
$pageTitle = $labels['title'];
$userId = current_user()['id'];
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $age = parse_optional_int($_POST['age'] ?? '', 16, 80);
    $heightCm = parse_optional_int($_POST['height_cm'] ?? '', 100, 250);
    $weightKg = parse_optional_weight($_POST['weight_kg'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    if ($gender !== '' && !isset(gender_options()[$gender])) {
        $gender = '';
    }

    if ($fullName === '') {
        $errors[] = 'Ad soyad zorunludur.';
    }
    if ($age === false) {
        $errors[] = $labels['err_age'];
    }
    if ($heightCm === false) {
        $errors[] = $labels['err_height'];
    }
    if ($weightKg === false) {
        $errors[] = $labels['err_weight'];
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'UPDATE users SET full_name = ?, phone = ?, bio = ?, age = ?, height_cm = ?, weight_kg = ?, gender = ?
             WHERE id = ? AND role = "worker"'
        );
        $stmt->execute(array(
            $fullName,
            $phone ?: null,
            $bio ?: null,
            $age,
            $heightCm,
            $weightKg,
            $gender !== '' ? $gender : null,
            $userId,
        ));
        refresh_user_session($userId);
        flash('success', $labels['saved']);
        redirect('worker/profile.php');
    }
}

$stmt = db()->prepare(
    'SELECT full_name, email, phone, bio, age, height_cm, weight_kg, gender FROM users WHERE id = ?'
);
$stmt->execute(array($userId));
$profile = $stmt->fetch();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1><?= e($labels['title']) ?></h1>
    <p><?= e($labels['intro']) ?></p>

    <?php foreach ($errors as $error): ?>
        <?php echo '<'.'div'; ?> class="alert alert-error"><?= e($error) ?><?php echo '</'.'div'.'>'; ?>
    <?php endforeach; ?>

    <form method="post" class="form-card panel-card form-grid" style="max-width:640px;">
        <?php echo '<'.'div'; ?>>
            <label for="full_name">Ad Soyad</label>
            <input type="text" id="full_name" name="full_name" required
                   value="<?= e($_POST['full_name'] ?? $profile['full_name']) ?>">
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<'.'div'; ?>>
            <label for="email">E-posta</label>
            <input type="email" id="email" value="<?= e($profile['email']) ?>" disabled>
            <small class="footer-meta"><?= e($labels['email_note']) ?></small>
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<'.'div'; ?>>
            <label for="phone">Telefon</label>
            <input type="text" id="phone" name="phone" value="<?= e($_POST['phone'] ?? $profile['phone'] ?? '') ?>">
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<'.'div'; ?>>
            <label for="gender"><?= e($labels['gender_label']) ?></label>
            <select id="gender" name="gender">
                <option value=""><?= e($labels['gender_placeholder']) ?></option>
                <?php foreach (gender_options() as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= ($_POST['gender'] ?? $profile['gender'] ?? '') === $key ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php echo '</'.'div'.'>'; ?>

        <h2 class="form-section-title"><?= e($labels['physical_heading']) ?></h2>

        <?php echo '<'.'div'; ?> class="form-row-2">
            <?php echo '<'.'div'; ?>>
                <label for="age"><?= e($labels['age_label']) ?></label>
                <input type="number" id="age" name="age" min="16" max="80"
                       value="<?= e($_POST['age'] ?? $profile['age'] ?? '') ?>">
            <?php echo '</'.'div'.'>'; ?>
            <?php echo '<'.'div'; ?>>
                <label for="height_cm"><?= e($labels['height_label']) ?></label>
                <input type="number" id="height_cm" name="height_cm" min="100" max="250"
                       value="<?= e($_POST['height_cm'] ?? $profile['height_cm'] ?? '') ?>">
            <?php echo '</'.'div'.'>'; ?>
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<'.'div'; ?>>
            <label for="weight_kg"><?= e($labels['weight_label']) ?></label>
            <input type="number" id="weight_kg" name="weight_kg" min="30" max="300" step="0.1"
                   value="<?= e($_POST['weight_kg'] ?? $profile['weight_kg'] ?? '') ?>">
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<'.'div'; ?>>
            <label for="bio"><?= e($labels['bio_label']) ?></label>
            <textarea id="bio" name="bio" rows="6" placeholder="<?= e($labels['bio_placeholder']) ?>"><?= e($_POST['bio'] ?? $profile['bio'] ?? '') ?></textarea>
        <?php echo '</'.'div'.'>'; ?>

        <button type="submit" class="btn btn-primary">Kaydet</button>
    </form>
<?php echo '</'.'div'.'>'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

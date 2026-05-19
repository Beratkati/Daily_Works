<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('agency');

$labels = agency_profile_labels();
$pageTitle = $labels['title'];
$userId = current_user()['id'];
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $companyName = trim($_POST['company_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $companyDescription = trim($_POST['company_description'] ?? '');
    $founderName = trim($_POST['founder_name'] ?? '');
    $foundedDate = trim($_POST['founded_date'] ?? '');
    $companyAddress = trim($_POST['company_address'] ?? '');

    if ($fullName === '' || $companyName === '') {
        $errors[] = $labels['company_required'];
    }

    if ($foundedDate !== '') {
        $foundedDt = DateTime::createFromFormat('Y-m-d', $foundedDate);
        if (!$foundedDt || $foundedDt->format('Y-m-d') !== $foundedDate) {
            $errors[] = $labels['err_founded_date'];
        }
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'UPDATE users SET full_name = ?, company_name = ?, phone = ?, company_description = ?,
             company_address = ?, founder_name = ?, founded_date = ?
             WHERE id = ? AND role = "agency"'
        );
        $stmt->execute(array(
            $fullName,
            $companyName,
            $phone ?: null,
            $companyDescription ?: null,
            $companyAddress ?: null,
            $founderName ?: null,
            $foundedDate !== '' ? $foundedDate : null,
            $userId,
        ));
        refresh_user_session($userId);
        flash('success', $labels['saved']);
        redirect('agency/profile.php');
    }
}

$stmt = db()->prepare(
    'SELECT full_name, email, phone, company_name, company_description, company_address,
            founder_name, founded_date
     FROM users WHERE id = ?'
);
$stmt->execute(array($userId));
$profile = $stmt->fetch();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1><?= e($labels['title']) ?></h1>
    <p><?= e($labels['intro']) ?></p>

    <?php foreach ($errors as $error): ?>
        <?php echo '<div class="alert alert-error">'; ?><?= e($error) ?><?php echo '</'.'div'.'>'; ?>
    <?php endforeach; ?>

    <form method="post" class="form-card panel-card form-grid" style="max-width:640px;">
        <h2 class="form-section-title"><?= e($labels['company_heading']) ?></h2>

        <?php echo '<div>'; ?>
            <label for="company_name"><?= e($labels['company_label']) ?></label>
            <input type="text" id="company_name" name="company_name" required
                   value="<?= e($_POST['company_name'] ?? $profile['company_name'] ?? '') ?>">
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<div class="form-row-2">'; ?>
            <?php echo '<div>'; ?>
                <label for="founded_date"><?= e($labels['founded_label']) ?></label>
                <input type="date" id="founded_date" name="founded_date"
                       value="<?= e($_POST['founded_date'] ?? $profile['founded_date'] ?? '') ?>">
            <?php echo '</'.'div'.'>'; ?>
            <?php echo '<div>'; ?>
                <label for="founder_name"><?= e($labels['founder_label']) ?></label>
                <input type="text" id="founder_name" name="founder_name"
                       value="<?= e($_POST['founder_name'] ?? $profile['founder_name'] ?? '') ?>">
            <?php echo '</'.'div'.'>'; ?>
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<div>'; ?>
            <label for="full_name">Yetkili Ad Soyad</label>
            <input type="text" id="full_name" name="full_name" required
                   value="<?= e($_POST['full_name'] ?? $profile['full_name']) ?>">
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<div>'; ?>
            <label for="email">E-posta</label>
            <input type="email" id="email" value="<?= e($profile['email']) ?>" disabled>
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<div>'; ?>
            <label for="phone">Telefon</label>
            <input type="text" id="phone" name="phone" value="<?= e($_POST['phone'] ?? $profile['phone'] ?? '') ?>">
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<div>'; ?>
            <label for="company_address"><?= e($labels['address_label']) ?></label>
            <input type="text" id="company_address" name="company_address"
                   placeholder="<?= e($labels['address_placeholder']) ?>"
                   value="<?= e($_POST['company_address'] ?? $profile['company_address'] ?? '') ?>">
        <?php echo '</'.'div'.'>'; ?>

        <?php echo '<div>'; ?>
            <label for="company_description"><?= e($labels['about_label']) ?></label>
            <textarea id="company_description" name="company_description" rows="6"
                      placeholder="<?= e($labels['about_placeholder']) ?>"><?= e($_POST['company_description'] ?? $profile['company_description'] ?? '') ?></textarea>
        <?php echo '</'.'div'.'>'; ?>

        <button type="submit" class="btn btn-primary">Kaydet</button>
    </form>
<?php echo '</'.'div'.'>'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

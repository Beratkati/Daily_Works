<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(dashboard_path_for_role(current_user()['role']));
}

$pageTitle = 'Kayıt Ol';
$errors = array();
$defaultRole = ($_GET['role'] ?? 'worker') === 'agency' ? 'agency' : 'worker';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = ($_POST['role'] ?? 'worker') === 'agency' ? 'agency' : 'worker';
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $companyName = trim($_POST['company_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($fullName === '' || $email === '' || $password === '') {
        $errors[] = 'Ad soyad, e-posta ve şifre zorunludur.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçerli bir e-posta girin.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Şifre en az 6 karakter olmalıdır.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Şifreler eşleşmiyor.';
    }
    if ($role === 'agency' && $companyName === '') {
        $errors[] = 'Ajans kaydında şirket/ajans adı zorunludur.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute(array($email));
        if ($check->fetch()) {
            $errors[] = 'Bu e-posta adresi zaten kayıtlı.';
        } else {
            $stmt = db()->prepare(
                'INSERT INTO users (email, password_hash, role, full_name, phone, company_name)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute(array(
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
                $fullName,
                $phone ?: null,
                $role === 'agency' ? $companyName : null,
            ));

            $userId = (int) db()->lastInsertId();
            login_user(array(
                'id' => $userId,
                'email' => $email,
                'role' => $role,
                'full_name' => $fullName,
                'company_name' => $role === 'agency' ? $companyName : null,
            ));

            flash('success', 'Kayıt başarılı. Hoş geldiniz!');
            redirect(dashboard_path_for_role($role));
        }
    }

    $defaultRole = isset($role) ? $role : $defaultRole;
}

require __DIR__ . '/includes/header.php';
?>

<div class="container auth-wrap">
    <div class="form-card">
        <h1>Kayıt Ol</h1>
        <p>Ajans veya çalışan olarak hesap oluşturun.</p>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form method="post" class="form-grid">
            <div>
                <label for="role">Hesap türü</label>
                <select id="role" name="role" required>
                    <option value="worker" <?= $defaultRole === 'worker' ? 'selected' : '' ?>>Çalışan / Öğrenci</option>
                    <option value="agency" <?= $defaultRole === 'agency' ? 'selected' : '' ?>>Ajans / İşveren</option>
                </select>
            </div>

            <div id="company-field">
                <label for="company_name">Ajans / Şirket adı</label>
                <input type="text" id="company_name" name="company_name" value="<?= e($_POST['company_name'] ?? '') ?>">
            </div>

            <div>
                <label for="full_name">Ad Soyad</label>
                <input type="text" id="full_name" name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>">
            </div>

            <div>
                <label for="email">E-posta</label>
                <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>

            <div>
                <label for="phone">Telefon</label>
                <input type="text" id="phone" name="phone" value="<?= e($_POST['phone'] ?? '') ?>">
            </div>

            <div class="form-row-2">
                <div>
                    <label for="password">Şifre</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div>
                    <label for="password_confirm">Şifre tekrar</label>
                    <input type="password" id="password_confirm" name="password_confirm" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Kayıt Ol</button>
        </form>

        <p style="margin-top:1rem;">Zaten hesabınız var mı? <a href="<?= e(url('login.php')) ?>">Giriş yapın</a></p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

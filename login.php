<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(dashboard_path_for_role(current_user()['role']));
}

$pageTitle = 'Giriş';
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'E-posta ve şifre zorunludur.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute(array($email));
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            login_user($user);
            flash('success', 'Başarıyla giriş yaptınız.');
            redirect(dashboard_path_for_role($user['role']));
        }

        $errors[] = 'E-posta veya şifre hatalı.';
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="container auth-wrap">
    <div class="form-card">
        <h1>Giriş Yap</h1>
        <p>Hesabınıza erişin ve panele geçin.</p>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form method="post" class="form-grid">
            <div>
                <label for="email">E-posta</label>
                <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div>
                <label for="password">Şifre</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary">Giriş Yap</button>
        </form>

        <p style="margin-top:1rem;">Hesabınız yok mu? <a href="<?= e(url('register.php')) ?>">Kayıt olun</a></p>
        <p class="footer-meta">Demo: ajans@demo.com / calisan@demo.com — şifre: demo123</p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

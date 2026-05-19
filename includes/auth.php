<?php

declare(strict_types=1);

function current_user()
{
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

function is_logged_in()
{
    return current_user() !== null;
}

function require_login()
{
    if (!is_logged_in()) {
        flash('error', 'Bu sayfayı görüntülemek için giriş yapmalısınız.');
        redirect('login.php');
    }
}

function require_role($role)
{
    require_login();

    $user = current_user();
    $userRole = isset($user['role']) ? $user['role'] : '';

    if ($userRole !== $role) {
        flash('error', 'Bu sayfaya erişim yetkiniz yok.');
        redirect('index.php');
    }
}

function login_user($user)
{
    $_SESSION['user'] = array(
        'id' => (int) $user['id'],
        'email' => $user['email'],
        'role' => $user['role'],
        'full_name' => $user['full_name'],
        'phone' => isset($user['phone']) ? $user['phone'] : null,
        'company_name' => isset($user['company_name']) ? $user['company_name'] : null,
        'bio' => isset($user['bio']) ? $user['bio'] : null,
        'company_description' => isset($user['company_description']) ? $user['company_description'] : null,
    );
}

function refresh_user_session($userId)
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute(array($userId));
    $user = $stmt->fetch();

    if ($user) {
        login_user($user);
    }
}

function logout_user()
{
    unset($_SESSION['user']);
}

function dashboard_path_for_role($role)
{
    return $role === 'agency' ? 'agency/dashboard.php' : 'worker/dashboard.php';
}

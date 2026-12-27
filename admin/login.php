<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_once __DIR__ . '/layout.php';

if (is_logged_in()) {
    header('Location: ' . url_path('/admin/index.php'));
    exit;
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi login kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $password = $_POST['password'] ?? '';
        $login = attempt_login(input_string($_POST, 'username'), is_string($password) ? $password : '');
        if ($login['ok']) {
            header('Location: ' . url_path('/admin/index.php'));
            exit;
        }
        $error = $login['error'];
    }
}

$siteName = get_setting('site_name', 'Company Profile');
$siteLogo = get_setting('site_logo');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — <?= e($siteName) ?></title>
    <link rel="icon" href="<?= e(admin_favicon_url()) ?>">
    <link rel="stylesheet" href="<?= e(admin_asset('admin.css')) ?>">
</head>
<body>
<main class="wp-login-box">
    <?php if ($siteLogo !== ''): ?>
        <img src="<?= e(url_path('/' . ltrim($siteLogo, '/'))) ?>" alt="" class="wp-login-logo">
    <?php endif; ?>
    <h1 class="wp-login-title"><?= e($siteName) ?></h1>

    <?php if ($error !== ''): ?>
        <div class="wp-notice wp-notice-error" role="alert"><p><?= e($error) ?></p></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url_path('/admin/login.php')) ?>" class="wp-login-form">
        <?= csrf_field() ?>
        <div class="wp-field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" class="wp-input" required autofocus autocomplete="username" autocapitalize="none" value="<?= e(input_string($_POST, 'username')) ?>">
        </div>
        <div class="wp-field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" class="wp-input" required autocomplete="current-password">
        </div>
        <div class="wp-login-submit">
            <button type="submit" class="wp-btn wp-btn-primary">Login</button>
        </div>
    </form>

    <p class="wp-login-back"><a href="<?= e(url_path('/')) ?>">← Kembali ke <?= e($siteName) ?></a></p>
</main>
</body>
</html>

<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

if (is_logged_in()) {
    header('Location: ' . url_path('/admin/index.php'));
    exit;
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi login kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if (attempt_login($username, $password)) {
            header('Location: ' . url_path('/admin/index.php'));
            exit;
        }
        $error = 'Username atau password salah.';
    }
}

$siteName = get_setting('site_name', 'Company Profile');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — <?= e($siteName) ?></title>
    <link rel="stylesheet" href="<?= e(url_path('/admin/admin.css')) ?>">
</head>
<body class="wp-login-body">
    <div class="wp-login-box">
        <h1 class="wp-login-title"><?= e($siteName) ?></h1>

        <?php if ($error !== ''): ?>
            <div class="wp-notice wp-notice-error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="wp-card">
            <div class="wp-card-body">
                <form method="POST" action="<?= e(url_path('/admin/login.php')) ?>">
                    <?= csrf_field() ?>
                    <div class="wp-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="wp-input" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
                    </div>
                    <div class="wp-field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="wp-input" required>
                    </div>
                    <button type="submit" class="wp-btn wp-btn-primary" style="width: 100%; padding: 9px;">
                        Masuk ke Admin Panel
                    </button>
                </form>
            </div>
        </div>

        <p style="text-align: center; font-size: 13px;">
            <a href="<?= e(url_path('/')) ?>">← Kembali ke Website</a>
        </p>
    </div>
</body>
</html>

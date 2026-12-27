<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

// Logout hanya lewat tombol Keluar (POST + CSRF), agar link dari situs lain tidak bisa mengeluarkan admin
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? null)) {
    header('Location: ' . url_path('/admin/index.php'));
    exit;
}

logout_admin();
header('Location: ' . url_path('/admin/login.php'));
exit;

<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

// Di hosting, jangan tampilkan rincian error (lokasi folder, query) ke pengunjung
if (PHP_SAPI !== 'cli-server') {
    ini_set('display_errors', '0');
}

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    // Nama cookie dibedakan per folder dan per http/https: website lain di domain yang sama tidak saling mengeluarkan admin,
    // dan form tetap jalan di http walau pengunjung pernah membuka versi https (browser menolak menimpa cookie "secure")
    session_name('sesi' . substr(md5(__DIR__ . ($isHttps ? 'https' : 'http')), 0, 12));
    ini_set('session.use_strict_mode', '1');
    session_start();
}

define('APP_ROOT', dirname(__DIR__));
define('STORAGE_DIR', APP_ROOT . '/storage');
define('UPLOADS_DIR', APP_ROOT . '/uploads');
define('DB_PATH', STORAGE_DIR . '/database.sqlite');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/contact.php';
require_once __DIR__ . '/sitemap.php';

// Pastikan database terinisialisasi otomatis pada kunjungan pertama
db();

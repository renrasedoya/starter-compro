<?php
declare(strict_types=1);

/**
 * Router ringan khusus untuk PHP built-in server:
 *   php -S localhost:8000 router.php
 * (Di cPanel / Apache, routing ditangani otomatis oleh .htaccess)
 */
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Blokir akses langsung ke folder & file sensitif seperti .htaccess
if (preg_match('#^/(storage|core)(/|$)|/\.(git|env)|\.(sqlite3?|db)(-(wal|shm|journal))?$#i', $uriPath)) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

// Route sitemap.xml & robots.txt ke index.php
if ($uriPath === '/sitemap.xml') {
    $_GET['route'] = 'sitemap';
    require __DIR__ . '/index.php';
    return true;
}
if ($uriPath === '/robots.txt') {
    $_GET['route'] = 'robots';
    require __DIR__ . '/index.php';
    return true;
}

// Layani file statis yang benar-benar ada (CSS, JS, gambar, file admin)
$filePath = __DIR__ . $uriPath;
if ($uriPath !== '/' && is_file($filePath)) {
    return false;
}

// Jika direktori /admin diminta, arahkan ke admin/index.php
if (is_dir($filePath) && is_file(rtrim($filePath, '/') . '/index.php')) {
    return false;
}

require __DIR__ . '/index.php';
return true;

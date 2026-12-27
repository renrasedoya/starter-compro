<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item-' . substr(bin2hex(random_bytes(3)), 0, 6);
}

function unique_slug(string $table, string $baseSlug, ?int $ignoreId = null): string
{
    $allowedTables = ['articles', 'categories'];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException('Invalid table for slug check');
    }

    $slug = slugify($baseSlug);
    $candidate = $slug;
    $counter = 2;

    while (true) {
        if ($ignoreId !== null) {
            $stmt = db()->prepare("SELECT COUNT(*) FROM {$table} WHERE slug = ? AND id != ?");
            $stmt->execute([$candidate, $ignoreId]);
        } else {
            $stmt = db()->prepare("SELECT COUNT(*) FROM {$table} WHERE slug = ?");
            $stmt->execute([$candidate]);
        }

        if ((int) $stmt->fetchColumn() === 0) {
            return $candidate;
        }
        $candidate = $slug . '-' . $counter;
        $counter++;
    }
}

function base_path(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = dirname($scriptName);
    if (preg_match('#/admin$#', $dir)) {
        $dir = dirname($dir);
    }
    $dir = rtrim($dir, '/');
    return ($dir === '.' || $dir === '/') ? '' : $dir;
}

function site_url(string $path = ''): string
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    $base = base_path();
    $cleanPath = $path === '' ? '' : '/' . ltrim($path, '/');

    return $scheme . '://' . $host . $base . $cleanPath;
}

function url_path(string $path = ''): string
{
    $base = base_path();
    $cleanPath = '/' . ltrim($path, '/');
    return $base . ($cleanPath === '/' ? '/' : $cleanPath);
}

function get_all_settings(): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }

    $rows = db()->query('SELECT key, value FROM settings')->fetchAll();
    $result = [];
    foreach ($rows as $row) {
        $result[$row['key']] = (string) $row['value'];
    }
    $cache = $result;
    return $cache;
}

function reset_settings_cache(): void
{
    // Re-read fresh settings on next request; helper provided for clarity
}

function get_setting(string $key, string $default = ''): string
{
    $stmt = db()->prepare('SELECT value FROM settings WHERE key = ? LIMIT 1');
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? (string) $val : $default;
}

function save_setting(string $key, string $value): void
{
    $stmt = db()->prepare('
        INSERT INTO settings (key, value) VALUES (?, ?)
        ON CONFLICT(key) DO UPDATE SET value = excluded.value
    ');
    $stmt->execute([$key, $value]);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    if ($token === null || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals((string) $_SESSION['csrf_token'], $token);
}

function flash_set(string $key, string $message, string $type = 'success'): void
{
    $_SESSION['flash'][$key] = [
        'message' => $message,
        'type'    => $type,
    ];
}

function flash_get(string $key): ?array
{
    if (empty($_SESSION['flash'][$key])) {
        return null;
    }
    $data = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return is_array($data) ? $data : null;
}

function whatsapp_url(?string $message = null): string
{
    $rawNumber = get_setting('whatsapp_number', '6281234567890');
    $number = preg_replace('/[^0-9]/', '', $rawNumber) ?? '6281234567890';
    if (str_starts_with($number, '0')) {
        $number = '62' . substr($number, 1);
    }
    $url = 'https://wa.me/' . $number;
    if ($message !== null && trim($message) !== '') {
        $url .= '?text=' . rawurlencode($message);
    }
    return $url;
}

function format_date_id(?string $datetime): string
{
    if ($datetime === null || trim($datetime) === '') {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $m = (int) date('n', $ts);
    return date('j', $ts) . ' ' . ($months[$m] ?? date('M', $ts)) . ' ' . date('Y', $ts);
}

function render_article_content(string $content): string
{
    $trimmed = trim($content);
    if ($trimmed === '') {
        return '';
    }

    // Jika konten sudah memakai tag HTML blok umum, bersihkan tag berbahaya lalu tampilkan
    if (preg_match('/<(p|h2|h3|h4|ul|ol|blockquote|div)\b/i', $trimmed)) {
        $allowed = '<p><br><h2><h3><h4><strong><b><em><i><u><ul><ol><li><blockquote><a><img><hr>';
        return strip_tags($trimmed, $allowed);
    }

    // Jika teks biasa, ubah baris kosong menjadi paragraf rapi
    $paragraphs = preg_split("/\r?\n\s*\r?\n/", $trimmed) ?: [$trimmed];
    $html = '';
    foreach ($paragraphs as $p) {
        $p = trim($p);
        if ($p !== '') {
            $html .= '<p>' . nl2br(e($p)) . '</p>' . "\n";
        }
    }
    return $html;
}

function upload_image(array $file, string $prefix = 'img'): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'skipped' => true, 'error' => 'Tidak ada file dipilih.'];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload gagal (kode error: ' . (int) $file['error'] . ').'];
    }

    $maxBytes = 3 * 1024 * 1024; // 3 MB
    if ((int) ($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'Ukuran gambar maksimal 3 MB.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'File upload tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName) ?: '';
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Format gambar harus JPG, PNG, WebP, atau GIF.'];
    }

    if (!is_dir(UPLOADS_DIR)) {
        mkdir(UPLOADS_DIR, 0755, true);
    }

    $ext = $allowedMimes[$mime];
    $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'img';
    $filename = $safePrefix . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = UPLOADS_DIR . '/' . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file gambar ke folder uploads/.'];
    }

    return [
        'ok'   => true,
        'path' => 'uploads/' . $filename,
    ];
}

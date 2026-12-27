<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Ambil input teks dari $_GET/$_POST; input berbentuk array dianggap kosong. */
function input_string(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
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
    // Sengaja bukan ON CONFLICT ... DO UPDATE: hosting lama masih memakai SQLite di bawah 3.24
    db()->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)')->execute([$key, $value]);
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

function verify_csrf(mixed $token): bool
{
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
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

/** Hanya terima path internal: tolak "//host", backslash, dan karakter kontrol (browser mengabaikan tab/newline). */
function is_safe_redirect_path(string $path): bool
{
    return preg_match('#^/(?!/)[^\\\\\x00-\x1f\x7f]*\z#', $path) === 1;
}

/** "0812-3456-7890", "+62 812 3456 7890", atau "812-3456-7890" menjadi "6281234567890". */
function normalize_whatsapp(string $number): string
{
    // shortcut: nomor luar negeri berawalan 8 (Jepang 81, Cina 86) ikut dianggap nomor Indonesia, bedakan lewat tanda "+" bila dibutuhkan
    $digits = preg_replace('/[^0-9]/', '', $number) ?? '';
    return preg_replace('/^(62)?0+|^(?=8)/', '62', $digits) ?? '';
}

function whatsapp_url(?string $message = null): string
{
    $url = 'https://wa.me/' . normalize_whatsapp(get_setting('whatsapp_number', '6281234567890'));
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

    // Teks tanpa tag HTML ditampilkan apa adanya. "<" yang bukan awal tag ("usia <17 tahun") juga teks biasa
    $hasTags = preg_match('#<(p|h2|h3|h4|ul|ol|li|blockquote|div|strong|b|em|i|u|a|img|br|hr)[\s/>]#i', $trimmed) === 1;
    $html = $hasTags ? sanitize_html(preg_replace('#<(?![a-z/!])#i', '&lt;', $trimmed) ?? '') : e($trimmed);

    // Teks di luar subjudul & daftar dijadikan paragraf: baris kosong = paragraf baru, Enter sekali = baris baru
    $out = '';
    $depth = 0;
    foreach (preg_split('#(</?(?:p|h2|h3|h4|ul|ol|blockquote)>|<hr>)#', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $i => $part) {
        if ($i % 2 === 1) {
            $depth += $part === '<hr>' ? 0 : ($part[1] === '/' ? -1 : 1);
            $out .= $part;
        } elseif ($depth > 0) {
            $out .= $part;
        } else {
            foreach (preg_split('/\R\s*\R/', $part) ?: [] as $paragraph) {
                $paragraph = trim($paragraph);
                $out .= $paragraph !== '' ? '<p>' . nl2br($paragraph) . "</p>\n" : '';
            }
        }
    }
    return $out;
}

/** Cuplikan teks polos dari isi artikel, dipakai saat ringkasan dikosongkan. */
function article_snippet(string $content, int $length): string
{
    // Spasi sebelum tag: "<p>Satu</p><p>Dua</p>" menjadi "Satu Dua", bukan "SatuDua"
    $text = strip_tags(preg_replace(['#<(?![a-z/!])#i', '#<#'], ['&lt;', ' <'], $content) ?? '');
    $text = preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '';
    return mb_strimwidth(trim($text), 0, $length, '…', 'UTF-8');
}

/** Sanitizer whitelist: HTML disusun ulang dari nol, jadi hanya tag & atribut di daftar ini yang bisa lolos. */
function sanitize_html(string $html): string
{
    // Tanpa ekstensi dom, pilih jalur aman: tampilkan sebagai teks biasa
    if (!class_exists('DOMDocument')) {
        return e(strip_tags($html));
    }

    $doc = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>' . $html . '</body></html>',
        LIBXML_NONET
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $body = $doc->getElementsByTagName('body')->item(0);
    return $body ? sanitize_children($body) : '';
}

function sanitize_children(DOMNode $parent): string
{
    static $allowedTags = [
        'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [],
        'u' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'hr' => [],
        'a'   => ['href', 'title', 'target', 'rel', 'class', 'data-cta', 'data-cta-label', 'data-cta-location'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'class'],
    ];
    static $droppedWithContent = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'textarea', 'select', 'title',
    ];

    $out = '';
    foreach ($parent->childNodes as $node) {
        if ($node instanceof DOMText) {
            $out .= e($node->textContent);
            continue;
        }
        if (!$node instanceof DOMElement) {
            continue;
        }

        $tag = strtolower($node->nodeName);
        if (in_array($tag, $droppedWithContent, true)) {
            continue;
        }
        if (!isset($allowedTags[$tag])) {
            $out .= sanitize_children($node);
            continue;
        }

        $attrs = [];
        foreach ($allowedTags[$tag] as $name) {
            if ($node->hasAttribute($name)) {
                $attrs[$name] = trim($node->getAttribute($name));
            }
        }
        if (isset($attrs['href']) && !is_safe_content_url($attrs['href'], ['http', 'https', 'mailto', 'tel'])) {
            unset($attrs['href']);
        }
        if ($tag === 'img' && !is_safe_content_url($attrs['src'] ?? '', ['http', 'https'])) {
            continue;
        }
        if (isset($attrs['target'])) {
            $attrs['target'] = '_blank';
            $attrs['rel'] = trim(($attrs['rel'] ?? '') . ' noopener');
        }

        $out .= '<' . $tag;
        foreach ($attrs as $name => $value) {
            $out .= ' ' . $name . '="' . e($value) . '"';
        }
        $out .= '>';
        if (!in_array($tag, ['br', 'hr', 'img'], true)) {
            $out .= sanitize_children($node) . '</' . $tag . '>';
        }
    }
    return $out;
}

function is_safe_content_url(string $url, array $allowedSchemes): bool
{
    // Browser mengabaikan spasi/karakter kontrol, jadi "java\tscript:" harus terbaca sebagai "javascript:"
    $clean = preg_replace('/[\x00-\x20\x7f]+/', '', $url) ?? '';
    if ($clean === '') {
        return false;
    }
    if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $clean, $m)) {
        return in_array(strtolower($m[1]), $allowedSchemes, true);
    }
    return true;
}

/** Ubah nilai php.ini seperti "8M" menjadi byte. */
function ini_bytes(string $value): int
{
    $number = (int) $value;
    return match (strtolower(substr(trim($value), -1))) {
        'g'     => $number * 1024 ** 3,
        'm'     => $number * 1024 ** 2,
        'k'     => $number * 1024,
        default => $number,
    };
}

/** Batas upload efektif: 3 MB atau batas server jika lebih kecil (0 di php.ini berarti tanpa batas). */
function max_upload_bytes(): int
{
    return min(array_filter([
        3 * 1024 * 1024,
        ini_bytes((string) ini_get('upload_max_filesize')),
        ini_bytes((string) ini_get('post_max_size')),
    ], static fn (int $bytes): bool => $bytes > 0));
}

function max_upload_label(): string
{
    return str_replace('.', ',', (string) round(max_upload_bytes() / 1024 ** 2, 1)) . ' MB';
}

/** Jika kiriman melebihi post_max_size, PHP mengosongkan $_POST dan $_FILES sehingga cek CSRF ikut gagal. */
function post_exceeds_server_limit(): bool
{
    $limit = ini_bytes((string) ini_get('post_max_size'));
    return $limit > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit;
}

/** Hapus file lama milik situs. Hanya file di dalam uploads/ yang boleh terhapus. */
function delete_upload(string $path): void
{
    $root = realpath(UPLOADS_DIR);
    $file = $path !== '' ? realpath(APP_ROOT . '/' . ltrim($path, '/')) : false;
    if ($root === false || $file === false || !is_file($file)) {
        return;
    }
    if (!str_starts_with($file, $root . DIRECTORY_SEPARATOR) || str_starts_with(basename($file), '.')) {
        return;
    }
    @unlink($file);
}

function upload_image(array $file, string $prefix = 'img', array $allowedExts = ['jpg', 'png', 'webp', 'gif']): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'skipped' => true, 'error' => 'Tidak ada file dipilih.'];
    }

    $errorCode = $file['error'] ?? UPLOAD_ERR_OK;
    if (in_array($errorCode, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || (int) ($file['size'] ?? 0) > max_upload_bytes()) {
        return ['ok' => false, 'error' => 'Ukuran file terlalu besar. Maksimal ' . max_upload_label() . ', silakan perkecil gambarnya dulu.'];
    }
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload gagal (kode error: ' . (int) $errorCode . '). Silakan coba lagi.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'File upload tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName) ?: '';
    $extByMime = [
        'image/jpeg'               => 'jpg',
        'image/png'                => 'png',
        'image/webp'               => 'webp',
        'image/gif'                => 'gif',
        'image/x-icon'             => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];
    $ext = $extByMime[$mime] ?? '';

    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Format gambar harus ' . strtoupper(implode(', ', $allowedExts)) . '.'];
    }

    $imageInfo = @getimagesize($tmpName);
    if ($imageInfo === false || ($extByMime[$imageInfo['mime']] ?? '') !== $ext) {
        return ['ok' => false, 'error' => 'File ini rusak atau bukan gambar yang valid.'];
    }
    // Gambar asli tidak berisi kode program. Tolak gambar yang disisipi skrip
    if (preg_match('/<\?php|<script|__HALT_COMPILER/i', (string) file_get_contents($tmpName)) !== 0) {
        return ['ok' => false, 'error' => 'File ini berisi kode program, jadi tidak bisa dipakai sebagai gambar.'];
    }

    if (!is_dir(UPLOADS_DIR)) {
        mkdir(UPLOADS_DIR, 0755, true);
    }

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

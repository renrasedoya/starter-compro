<?php
declare(strict_types=1);

/** Penanda sesi yang ikut berubah saat password diganti dan berbeda di setiap website. */
function admin_session_key(string $passwordHash): string
{
    return hash('sha256', $passwordHash);
}

function is_logged_in(): bool
{
    $id = $_SESSION['admin_user_id'] ?? null;
    if (!is_int($id)) {
        return false;
    }

    // Folder sesi bisa dipakai bersama oleh website lain di akun hosting yang sama, jadi ID user saja tidak cukup
    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    return hash_equals(admin_session_key((string) $stmt->fetchColumn()), (string) ($_SESSION['admin_session_key'] ?? ''));
}

function current_admin(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, username, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['admin_user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function require_admin(): void
{
    if (!is_logged_in()) {
        header('Location: ' . url_path('/admin/login.php'));
        exit;
    }
}

const LOGIN_MAX_ATTEMPTS = 5;
const CONTACT_MAX_MESSAGES = 10;
const ATTEMPT_WINDOW_SECONDS = 15 * 60;

/** Kunci pembatas untuk satu pengunjung, misalnya "login:203.0.113.7". */
function attempt_key(string $action): string
{
    // shortcut: di belakang proxy/CDN semua pengunjung bisa terbaca satu IP, pakai mod_remoteip di server bila itu terjadi
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    // Satu pelanggan IPv6 memegang jutaan alamat, jadi yang dihitung jaringannya (/64). "::ffff:1.2.3.4" adalah IPv4 biasa
    $bin = @inet_pton($ip);
    if ($bin !== false && strlen($bin) === 16 && !str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) {
        $ip = bin2hex(substr($bin, 0, 8));
    }
    return $action . ':' . $ip;
}

/** Catat satu percobaan. Hasil 0 berarti masih dalam batas, selain itu perkiraan menit sampai boleh mencoba lagi. */
function record_attempt(string $key, int $max): int
{
    $now = time();
    $windowStart = $now - ATTEMPT_WINDOW_SECONDS;

    // Tabel login_attempts juga dipakai untuk form kontak, dibedakan oleh awalan kuncinya
    db()->prepare('DELETE FROM login_attempts WHERE attempted_at <= ?')->execute([$windowStart]);

    // Dicek dan dicatat dalam satu query, agar request paralel tidak lolos dari batas
    $record = db()->prepare('
        INSERT INTO login_attempts (ip, attempted_at)
        SELECT :key, :now WHERE (SELECT COUNT(*) FROM login_attempts WHERE ip = :key2) < ' . $max
    );
    $record->execute([':key' => $key, ':now' => $now, ':key2' => $key]);
    if ($record->rowCount() > 0) {
        return 0;
    }

    $oldest = db()->prepare('SELECT MIN(attempted_at) FROM login_attempts WHERE ip = ?');
    $oldest->execute([$key]);
    return max(1, (int) ceil(((int) $oldest->fetchColumn() - $windowStart) / 60));
}

function attempt_login(string $username, string $password): array
{
    // Dicatat sebelum password dicek
    $attemptKey = attempt_key('login');
    $minutes = record_attempt($attemptKey, LOGIN_MAX_ATTEMPTS);
    if ($minutes > 0) {
        return ['ok' => false, 'error' => 'Terlalu banyak percobaan login yang gagal. Demi keamanan, silakan coba lagi sekitar ' . $minutes . ' menit lagi.'];
    }

    $stmt = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([trim($username)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Username atau password salah.'];
    }

    db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$attemptKey]);

    // ID sesi dan token CSRF dari sebelum login tidak boleh berlaku lagi
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['admin_user_id'] = (int) $user['id'];
    $_SESSION['admin_username'] = (string) $user['username'];
    $_SESSION['admin_session_key'] = admin_session_key((string) $user['password_hash']);
    return ['ok' => true];
}

function admin_uses_default_password(): bool
{
    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['admin_user_id'] ?? 0]);
    $hash = (string) $stmt->fetchColumn();

    // password_verify sengaja lambat, jadi hasilnya disimpan di sesi sampai password berubah
    $key = sha1($hash);
    if (($_SESSION['default_password_check']['key'] ?? '') !== $key) {
        $_SESSION['default_password_check'] = [
            'key'        => $key,
            'is_default' => password_verify(DEFAULT_ADMIN_PASSWORD, $hash),
        ];
    }
    return $_SESSION['default_password_check']['is_default'];
}

function logout_admin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
}

function change_admin_password(int $userId, string $currentPassword, string $newPassword): array
{
    if (mb_strlen($newPassword) < 8) {
        return ['ok' => false, 'error' => 'Password baru minimal 8 karakter.'];
    }
    if ($newPassword === DEFAULT_ADMIN_PASSWORD) {
        return ['ok' => false, 'error' => 'Password bawaan "' . DEFAULT_ADMIN_PASSWORD . '" tidak boleh dipakai. Silakan pilih password lain.'];
    }

    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($currentPassword, (string) $row['password_hash'])) {
        return ['ok' => false, 'error' => 'Password saat ini tidak sesuai.'];
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $upd = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $upd->execute([$newHash, $userId]);

    // Perangkat lain yang masih login otomatis keluar, hanya sesi ini yang berlanjut
    session_regenerate_id(true);
    $_SESSION['admin_session_key'] = admin_session_key($newHash);

    return ['ok' => true, 'message' => 'Password admin berhasil diperbarui.'];
}

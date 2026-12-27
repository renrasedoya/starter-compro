<?php
declare(strict_types=1);

function is_logged_in(): bool
{
    return !empty($_SESSION['admin_user_id']) && is_int($_SESSION['admin_user_id']);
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
const LOGIN_WINDOW_SECONDS = 15 * 60;

function attempt_login(string $username, string $password): array
{
    // shortcut: di belakang proxy/CDN semua pengunjung bisa terbaca satu IP, pakai mod_remoteip di server bila itu terjadi
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $now = time();
    $windowStart = $now - LOGIN_WINDOW_SECONDS;

    db()->prepare('DELETE FROM login_attempts WHERE attempted_at <= ?')->execute([$windowStart]);

    // Percobaan dicatat sebelum password dicek, dalam satu query, agar request paralel tidak lolos dari batas
    $record = db()->prepare('
        INSERT INTO login_attempts (ip, attempted_at)
        SELECT :ip, :now WHERE (SELECT COUNT(*) FROM login_attempts WHERE ip = :ip2) < ' . LOGIN_MAX_ATTEMPTS
    );
    $record->execute([':ip' => $ip, ':now' => $now, ':ip2' => $ip]);

    if ($record->rowCount() === 0) {
        $oldest = db()->prepare('SELECT MIN(attempted_at) FROM login_attempts WHERE ip = ?');
        $oldest->execute([$ip]);
        $minutes = max(1, (int) ceil(((int) $oldest->fetchColumn() - $windowStart) / 60));
        return ['ok' => false, 'error' => 'Terlalu banyak percobaan login yang gagal. Demi keamanan, silakan coba lagi sekitar ' . $minutes . ' menit lagi.'];
    }

    $stmt = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([trim($username)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Username atau password salah.'];
    }

    db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);

    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int) $user['id'];
    $_SESSION['admin_username'] = (string) $user['username'];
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

    return ['ok' => true, 'message' => 'Password admin berhasil diperbarui.'];
}

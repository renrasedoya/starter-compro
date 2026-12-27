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

function attempt_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([trim($username)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int) $user['id'];
    $_SESSION['admin_username'] = (string) $user['username'];
    return true;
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
    if (mb_strlen($newPassword) < 6) {
        return ['ok' => false, 'error' => 'Password baru minimal 6 karakter.'];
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

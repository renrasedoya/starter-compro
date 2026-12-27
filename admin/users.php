<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

$admin = current_admin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // Password tidak di-trim: spasi di awal/akhir bisa jadi memang bagian dari password
    [$current, $newPass, $confirm] = array_map(
        static fn (string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '',
        ['current_password', 'new_password', 'confirm_password']
    );

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('admin_users', 'Token keamanan tidak valid.', 'error');
    } elseif ($newPass !== $confirm) {
        flash_set('admin_users', 'Konfirmasi password baru tidak cocok.', 'error');
    } else {
        $res = change_admin_password((int) ($admin['id'] ?? 0), $current, $newPass);
        if ($res['ok']) {
            flash_set('admin_users', (string) $res['message']);
        } else {
            flash_set('admin_users', (string) $res['error'], 'error');
        }
    }

    header('Location: ' . url_path('/admin/users.php'));
    exit;
}

admin_header('Pengguna', 'users');
admin_page_head('Pengguna', [], flash_get('admin_users'));
?>

<div class="wp-card">
    <div class="wp-card-header"><h2>Info Akun</h2></div>
    <div class="wp-card-body">
        <table class="form-table">
            <tr>
                <th scope="row">Username</th>
                <td><?= e($admin['username'] ?? 'admin') ?></td>
            </tr>
            <tr>
                <th scope="row">Role</th>
                <td>Administrator</td>
            </tr>
        </table>
    </div>
</div>

<form method="POST" action="<?= e(url_path('/admin/users.php')) ?>" class="wp-card">
    <?= csrf_field() ?>
    <div class="wp-card-header"><h2>Ganti Password</h2></div>
    <div class="wp-card-body">
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="current_password">Password Lama</label></th>
                <td><input type="password" id="current_password" name="current_password" class="wp-input" required autocomplete="current-password"></td>
            </tr>
            <tr>
                <th scope="row"><label for="new_password">Password Baru</label></th>
                <td>
                    <input type="password" id="new_password" name="new_password" class="wp-input" required minlength="8" autocomplete="new-password">
                    <div class="wp-help">Minimal 8 karakter dan tidak boleh memakai password bawaan.</div>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="confirm_password">Konfirmasi Password Baru</label></th>
                <td><input type="password" id="confirm_password" name="confirm_password" class="wp-input" required minlength="8" autocomplete="new-password"></td>
            </tr>
        </table>
    </div>
    <div class="wp-card-footer"><button type="submit" class="wp-btn wp-btn-primary">Ganti Password</button></div>
</form>

<?php admin_footer(); ?>

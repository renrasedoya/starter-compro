<?php
declare(strict_types=1);

function admin_header(string $pageTitle, string $activeNav = 'dashboard'): void
{
    $settings = get_all_settings();
    $siteName = $settings['site_name'] ?? 'Admin Panel';
    $unreadCount = (int) db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
    $admin = current_admin();
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Admin <?= e($siteName) ?></title>
    <link rel="stylesheet" href="<?= e(url_path('/admin/admin.css')) ?>">
</head>
<body>
<div class="wp-wrap">
    <aside class="wp-sidebar">
        <div class="wp-brand">
            <span>Panel Admin</span>
        </div>
        <ul class="wp-nav">
            <li><a href="<?= e(url_path('/admin/index.php')) ?>" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard</a></li>
            <li><a href="<?= e(url_path('/admin/articles.php')) ?>" class="<?= $activeNav === 'articles' ? 'active' : '' ?>">Artikel</a></li>
            <li><a href="<?= e(url_path('/admin/categories.php')) ?>" class="<?= $activeNav === 'categories' ? 'active' : '' ?>">Kategori</a></li>
            <li>
                <a href="<?= e(url_path('/admin/inbox.php')) ?>" class="<?= $activeNav === 'inbox' ? 'active' : '' ?>">
                    <span>Pesan Masuk</span>
                    <?php if ($unreadCount > 0): ?>
                        <span class="wp-pill-count"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="<?= e(url_path('/admin/settings.php')) ?>" class="<?= $activeNav === 'settings' ? 'active' : '' ?>">Pengaturan</a></li>
            <li class="wp-nav-divider"></li>
            <li><a href="<?= e(url_path('/')) ?>" target="_blank" rel="noopener">Lihat Website ↗</a></li>
            <li>
                <form method="POST" action="<?= e(url_path('/admin/logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit">Keluar</button>
                </form>
            </li>
        </ul>
    </aside>

    <div class="wp-main">
        <header class="wp-topbar">
            <div><strong><?= e($siteName) ?></strong></div>
            <div style="font-size: 13px; color: var(--wp-muted);">
                Halo, <strong><?= e($admin['username'] ?? 'admin') ?></strong>
            </div>
        </header>
        <main class="wp-content">
            <?php if (admin_uses_default_password()): ?>
                <div class="wp-notice wp-notice-error">
                    <strong>Password admin masih bawaan (<?= e(DEFAULT_ADMIN_PASSWORD) ?>).</strong>
                    Siapa pun bisa menebaknya dan masuk ke panel ini.
                    <a href="<?= e(url_path('/admin/settings.php#ganti-password')) ?>">Ganti password sekarang →</a>
                </div>
            <?php endif; ?>
    <?php
}

function admin_footer(): void
{
    ?>
        </main>
    </div>
</div>
<script>
// Peringatkan sebelum form dikirim, supaya isian lain tidak hilang karena file terlalu besar
document.querySelectorAll('input[type="file"]').forEach(function (input) {
  input.addEventListener('change', function () {
    var tooBig = input.files.length > 0 && input.files[0].size > <?= max_upload_bytes() ?>;
    input.setCustomValidity(tooBig ? 'Ukuran file terlalu besar. Maksimal <?= e(max_upload_label()) ?>.' : '');
    input.reportValidity();
  });
});
</script>
</body>
</html>
    <?php
}

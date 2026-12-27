<?php
declare(strict_types=1);

/** Alamat file CSS/JS admin beserta versinya, agar browser tidak memakai salinan lama setelah update. */
function admin_asset(string $file): string
{
    return url_path('/admin/' . $file) . '?v=' . filemtime(__DIR__ . '/' . $file);
}

/** Favicon situs di tab admin. "data:," mencegah browser mencari /favicon.ico yang tidak ada. */
function admin_favicon_url(): string
{
    $favicon = get_setting('site_favicon');
    return $favicon !== '' ? url_path('/' . ltrim($favicon, '/')) : 'data:,';
}

function admin_icon(string $name): string
{
    $paths = [
        'dashboard' => '<path d="M4.5 18.5a9 9 0 1 1 15 0"/><path d="m12 14 4-5"/><circle cx="12" cy="14" r="1.2"/>',
        'articles'  => '<path d="M6 3h8.5L19 7.5V21H6z"/><path d="M14.5 3v4.5H19M9 12h7M9 16h7"/>',
        'category'  => '<path d="M3 6h6l2 2.5h10V19H3z"/>',
        'inbox'     => '<rect x="3" y="5" width="18" height="14" rx="1.5"/><path d="m3.5 7 8.5 6 8.5-6"/>',
        'settings'  => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'users'     => '<circle cx="12" cy="8" r="4"/><path d="M4 20.5c1-4 4-6 8-6s7 2 8 6"/>',
        'home'      => '<path d="m3.5 11.5 8.5-7.5 8.5 7.5"/><path d="M6 10v10h12V10"/>',
        'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    ];
    return '<svg class="wp-icon" viewBox="0 0 24 24" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function admin_header(string $pageTitle, string $activeNav = 'dashboard'): void
{
    $settings = get_all_settings();
    $siteName = $settings['site_name'] ?? 'Admin Panel';
    $unreadCount = (int) db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
    $admin = current_admin();
    $menu = [
        'dashboard' => ['label' => 'Dashboard', 'path' => '/admin/index.php'],
        'articles'  => ['label' => 'Artikel', 'path' => '/admin/articles.php', 'children' => [
            'articles'     => ['label' => 'Semua Artikel', 'path' => '/admin/articles.php'],
            'article-form' => ['label' => 'Tambah Artikel', 'path' => '/admin/article-form.php'],
            'categories'   => ['label' => 'Kategori', 'path' => '/admin/categories.php'],
        ]],
        'inbox'     => ['label' => 'Inbox Kontak', 'path' => '/admin/inbox.php', 'count' => $unreadCount],
        'settings'  => ['label' => 'Pengaturan', 'path' => '/admin/settings.php'],
        'users'     => ['label' => 'Pengguna', 'path' => '/admin/settings.php#ganti-password'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Admin <?= e($siteName) ?></title>
    <link rel="icon" href="<?= e(admin_favicon_url()) ?>">
    <link rel="stylesheet" href="<?= e(admin_asset('admin.css')) ?>">
</head>
<body data-max-upload-bytes="<?= max_upload_bytes() ?>" data-max-upload-label="<?= e(max_upload_label()) ?>">
<header class="wp-topbar">
    <button type="button" class="wp-topbar-item wp-nav-toggle" data-nav-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="Buka menu">
        <?= admin_icon('menu') ?>
    </button>
    <a href="<?= e(url_path('/')) ?>" target="_blank" rel="noopener" class="wp-topbar-item wp-topbar-site" title="Buka website di tab baru">
        <?= admin_icon('home') ?>
        <span><?= e($siteName) ?></span>
    </a>
    <details class="wp-user-menu">
        <summary class="wp-topbar-item">Halo, <?= e($admin['username'] ?? 'admin') ?></summary>
        <div class="wp-user-dropdown">
            <a href="<?= e(url_path('/admin/settings.php#ganti-password')) ?>">Ganti Password</a>
            <form method="POST" action="<?= e(url_path('/admin/logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit">Keluar</button>
            </form>
        </div>
    </details>
</header>

<nav class="wp-sidebar" id="admin-sidebar" aria-label="Menu admin">
    <ul class="wp-nav">
        <?php foreach ($menu as $key => $item): ?>
            <?php
            $children = $item['children'] ?? [];
            $isActive = $key === $activeNav || isset($children[$activeNav]);
            ?>
            <li class="<?= $isActive ? 'is-active' : '' ?>" data-nav="<?= e($key) ?>">
                <a href="<?= e(url_path($item['path'])) ?>" <?= $isActive && !$children ? 'aria-current="page"' : '' ?>>
                    <?= admin_icon($key) ?>
                    <span><?= e($item['label']) ?></span>
                    <?php if (!empty($item['count'])): ?>
                        <span class="wp-pill-count"><?= $item['count'] ?><span class="screen-reader-text"> pesan belum dibaca</span></span>
                    <?php endif; ?>
                </a>
                <?php if ($children): ?>
                    <ul class="wp-submenu">
                        <?php foreach ($children as $childKey => $child): ?>
                            <li><a href="<?= e(url_path($child['path'])) ?>" <?= $childKey === $activeNav ? 'aria-current="page"' : '' ?>><?= e($child['label']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
<div class="wp-overlay" data-nav-close></div>

<main class="wp-content">
    <?php
}

/**
 * Judul halaman, tombol aksi kecil di sampingnya, lalu semua notice tepat di bawahnya.
 *
 * @param array<string, string> $actions label tombol => alamat
 */
function admin_page_head(string $title, array $actions = [], ?array $flash = null): void
{
    ?>
    <div class="wp-page-head">
        <h1><?= e($title) ?></h1>
        <?php foreach ($actions as $label => $url): ?>
            <a href="<?= e($url) ?>" class="page-title-action"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <?php
    if ($flash) {
        admin_notice($flash['message'], $flash['type']);
    }
    if (admin_uses_default_password()) {
        // Sengaja tanpa is-dismissible: hanya hilang setelah password diganti
        ?>
        <div class="wp-notice wp-notice-warning">
            <p>
                <strong>Password admin masih bawaan (<?= e(DEFAULT_ADMIN_PASSWORD) ?>).</strong>
                Siapa pun bisa menebaknya dan masuk ke panel ini.
                <a href="<?= e(url_path('/admin/settings.php#ganti-password')) ?>">Ganti password sekarang</a>
            </p>
        </div>
        <?php
    }
}

/** Jenis notice: success, error, warning, info. Tombol tutup ditambahkan oleh admin.js. */
function admin_notice(string $message, string $type = 'success'): void
{
    echo '<div class="wp-notice wp-notice-' . e($type) . ' is-dismissible"><p>' . e($message) . '</p></div>' . "\n";
}

function admin_footer(): void
{
    ?>
</main>
<script src="<?= e(admin_asset('admin.js')) ?>"></script>
</body>
</html>
    <?php
}

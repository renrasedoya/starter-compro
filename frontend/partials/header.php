<?php
declare(strict_types=1);
/** @var array $seo */
/** @var array $settings */
/** @var string $requestPath path tanpa nama subfolder, dihitung di index.php */
$currentPath = $requestPath;
$siteName = $settings['site_name'] ?? 'Company Profile';
$siteLogo = trim((string) ($settings['site_logo'] ?? ''));
$siteFavicon = trim((string) ($settings['site_favicon'] ?? ''));
$initials = mb_strtoupper(mb_substr(preg_replace('/^(PT|CV)\.?\s+/i', '', $siteName) ?: $siteName, 0, 2));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php render_head_hooks($seo); ?>
    <!-- "data:," mencegah browser mencari /favicon.ico yang tidak ada -->
    <link rel="icon" href="<?= e($siteFavicon !== '' ? url_path('/' . ltrim($siteFavicon, '/')) : 'data:,') ?>">
    <!-- ?v= berubah setiap file diedit, agar pengunjung tidak memakai salinan lama -->
    <link rel="stylesheet" href="<?= e(url_path('/assets/css/style.css') . '?v=' . @filemtime(APP_ROOT . '/assets/css/style.css')) ?>">
</head>
<body>
<?php render_body_hooks(); ?>

<header class="site-header">
    <div class="container header-inner">
        <a href="<?= e(url_path('/')) ?>" class="brand">
            <?php if ($siteLogo !== ''): ?>
                <img src="<?= e(url_path('/' . ltrim($siteLogo, '/'))) ?>" alt="<?= e($siteName) ?>" class="brand-logo">
            <?php else: ?>
                <span class="brand-badge"><?= e($initials) ?></span>
            <?php endif; ?>
            <span><?= e($siteName) ?></span>
        </a>

        <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-label="Buka menu">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M4 6h16"/>
                <path d="M4 12h16"/>
                <path d="M4 18h16"/>
            </svg>
        </button>

        <nav class="nav-menu" data-nav-menu>
            <a href="<?= e(url_path('/')) ?>" class="nav-link <?= $currentPath === '/' ? 'active' : '' ?>">Beranda</a>
            <a href="<?= e(url_path('/')) ?>#tentang" class="nav-link">Tentang Kami</a>
            <a href="<?= e(url_path('/')) ?>#layanan" class="nav-link">Layanan</a>
            <a href="<?= e(url_path('/artikel')) ?>" class="nav-link <?= str_starts_with($currentPath, '/artikel') ? 'active' : '' ?>">Artikel</a>
            <a href="<?= e(url_path('/kontak')) ?>" class="nav-link <?= $currentPath === '/kontak' ? 'active' : '' ?>">Kontak</a>
            <a
                href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya ingin berkonsultasi.')) ?>"
                target="_blank"
                rel="noopener"
                class="btn btn-primary btn-sm"
                data-cta="whatsapp"
                data-cta-label="Chat WhatsApp Navbar"
                data-cta-location="header"
            >
                Chat WhatsApp
            </a>
        </nav>
    </div>
</header>
<main>

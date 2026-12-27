<?php
declare(strict_types=1);
/** @var array $seo */
/** @var array $settings */
require __DIR__ . '/partials/header.php';
?>

<section class="section">
    <div class="container" style="text-align: center; max-width: 560px;">
        <span class="eyebrow">404</span>
        <h1 class="section-title">Halaman Tidak Ditemukan</h1>
        <p class="section-desc" style="margin-bottom: 28px;">
            Maaf, halaman yang Anda cari mungkin sudah dipindahkan atau alamatnya kurang tepat.
        </p>
        <a href="<?= e(url_path('/')) ?>" class="btn btn-primary">Kembali ke Beranda</a>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>

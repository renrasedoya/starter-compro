<?php
declare(strict_types=1);
/** @var array $seo */
/** @var array $settings */
require __DIR__ . '/partials/header.php';
?>

<section class="section">
    <div class="container not-found">
        <h1 class="section-title">404: Halaman Tidak Ditemukan</h1>
        <p class="section-desc">
            Maaf, halaman yang Anda cari mungkin sudah dipindahkan atau alamatnya kurang tepat.
        </p>
        <a href="<?= e(url_path('/')) ?>" class="btn btn-primary">Kembali ke Beranda</a>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>

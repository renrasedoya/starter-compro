<?php
declare(strict_types=1);
/** @var array $seo */
/** @var array $settings */
/** @var array $categories */
/** @var array $articles */
/** @var string $activeCategorySlug */
require __DIR__ . '/partials/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Artikel & Insight</span>
            <h1 class="section-title">Kumpulan Artikel Terbaru</h1>
            <p class="section-desc">Panduan praktis, wawasan industri, dan berita terbaru dari <?= e($settings['site_name'] ?? '') ?>.</p>
        </div>

        <div class="filter-pills">
            <a href="<?= e(url_path('/artikel')) ?>" class="pill <?= $activeCategorySlug === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($categories as $cat): ?>
                <a
                    href="<?= e(url_path('/artikel') . '?kategori=' . rawurlencode((string) $cat['slug'])) ?>"
                    class="pill <?= $activeCategorySlug === $cat['slug'] ? 'active' : '' ?>"
                >
                    <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($articles)): ?>
            <div class="card">
                <h3>Belum Ada Artikel</h3>
                <p style="margin-bottom: 0;">Belum ada artikel yang tersedia pada kategori ini. Silakan kembali lagi nanti atau lihat semua artikel.</p>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($articles as $art): ?>
                    <article class="card article-card">
                        <a href="<?= e(url_path('/artikel/' . $art['slug'])) ?>" class="article-thumb">
                            <?php if (!empty($art['featured_image'])): ?>
                                <img src="<?= e(url_path('/' . ltrim((string) $art['featured_image'], '/'))) ?>" alt="<?= e($art['title']) ?>">
                            <?php else: ?>
                                <span><?= e($art['category_name'] ?: 'Artikel') ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="article-body">
                            <div class="article-meta">
                                <?php if (!empty($art['category_name'])): ?>
                                    <span class="badge"><?= e($art['category_name']) ?></span>
                                <?php endif; ?>
                                <span><?= e(format_date_id($art['published_at'] ?: $art['created_at'])) ?></span>
                            </div>
                            <h3>
                                <a href="<?= e(url_path('/artikel/' . $art['slug'])) ?>"><?= e($art['title']) ?></a>
                            </h3>
                            <p><?= e($art['excerpt'] ?: mb_substr(strip_tags((string) $art['content']), 0, 125) . '...') ?></p>
                            <a href="<?= e(url_path('/artikel/' . $art['slug'])) ?>" class="card-link">Baca selengkapnya →</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>

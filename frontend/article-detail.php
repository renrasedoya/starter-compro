<?php
declare(strict_types=1);
/** @var array $seo */
/** @var array $settings */
/** @var array $article */
/** @var array $relatedArticles */
require __DIR__ . '/partials/header.php';
$siteName = $settings['site_name'] ?? 'Perusahaan Kami';
?>

<section class="section">
    <div class="container">
        <article class="article-single">
            <div class="breadcrumb">
                <a href="<?= e(url_path('/')) ?>">Beranda</a> /
                <a href="<?= e(url_path('/artikel')) ?>">Artikel</a> /
                <span><?= e($article['title']) ?></span>
            </div>

            <div class="article-meta">
                <?php if (!empty($article['category_name'])): ?>
                    <span class="badge"><?= e($article['category_name']) ?></span>
                <?php endif; ?>
                <span>Dipublikasikan <?= e(format_date_id($article['published_at'] ?: $article['created_at'])) ?></span>
            </div>

            <h1><?= e($article['title']) ?></h1>

            <?php if (!empty($article['featured_image'])): ?>
                <div class="article-featured">
                    <img src="<?= e(url_path('/' . ltrim((string) $article['featured_image'], '/'))) ?>" alt="<?= e($article['title']) ?>">
                </div>
            <?php endif; ?>

            <div class="article-content">
                <?= render_article_content((string) $article['content']) ?>
            </div>

            <div class="cta-banner">
                <div>
                    <h2>Ingin Diskusi Lebih Lanjut tentang Topik Ini?</h2>
                    <p>Tim <?= e($siteName) ?> siap membantu menjawab pertanyaan bisnis Anda.</p>
                </div>
                <a
                    href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya baru membaca artikel "' . $article['title'] . '" dan ingin bertanya.')) ?>"
                    target="_blank"
                    rel="noopener"
                    class="btn btn-primary"
                    data-cta="whatsapp"
                    data-cta-label="Article Detail WhatsApp"
                    data-cta-location="article_detail"
                >
                    Tanya via WhatsApp
                </a>
            </div>
        </article>

        <?php if (!empty($relatedArticles)): ?>
            <div class="related">
                <h2 class="section-title">Artikel Lainnya</h2>
                <div class="grid-3">
                    <?php foreach ($relatedArticles as $rel): ?>
                        <article class="card article-card">
                            <div class="article-body">
                                <div class="article-meta">
                                    <?php if (!empty($rel['category_name'])): ?>
                                        <span class="badge"><?= e($rel['category_name']) ?></span>
                                    <?php endif; ?>
                                    <span><?= e(format_date_id($rel['published_at'] ?: $rel['created_at'])) ?></span>
                                </div>
                                <h3><a href="<?= e(url_path('/artikel/' . $rel['slug'])) ?>"><?= e($rel['title']) ?></a></h3>
                                <a href="<?= e(url_path('/artikel/' . $rel['slug'])) ?>" class="card-link">Baca selengkapnya →</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>

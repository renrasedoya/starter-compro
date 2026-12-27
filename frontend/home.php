<?php
declare(strict_types=1);
/** @var array $seo */
/** @var array $settings */
/** @var array $latestArticles */
/** @var array|null $contactResult */
require __DIR__ . '/partials/header.php';
$siteName = $settings['site_name'] ?? 'Perusahaan Anda';
?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="container">
        <h1><?= e(($settings['site_tagline'] ?? '') ?: $siteName) ?></h1>
        <p><?= e($settings['meta_description'] ?? '') ?></p>
        <div class="hero-actions">
            <a
                href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya ingin konsultasi gratis.')) ?>"
                target="_blank"
                rel="noopener"
                class="btn btn-primary"
                data-cta="whatsapp"
                data-cta-label="Konsultasi Gratis via WhatsApp"
                data-cta-location="hero"
            >
                Konsultasi via WhatsApp
            </a>
            <a
                href="#kontak"
                class="btn btn-outline"
                data-cta="scroll_contact"
                data-cta-label="Isi Form Kontak"
                data-cta-location="hero"
            >
                Kirim Pesan
            </a>
        </div>
    </div>
</section>

<!-- TENTANG KAMI -->
<section class="section section-alt" id="tentang">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Tentang <?= e($siteName) ?></h2>
            <p class="section-desc">
                Contoh teks. Ceritakan singkat siapa Anda, sejak kapan berdiri, dan siapa yang Anda bantu.
            </p>
        </div>

        <div class="grid-3">
            <div class="card">
                <h3>Keunggulan Pertama</h3>
                <p>Contoh teks. Tulis alasan utama pelanggan memilih Anda.</p>
            </div>
            <div class="card">
                <h3>Keunggulan Kedua</h3>
                <p>Contoh teks. Tulis hal yang membedakan Anda dari yang lain.</p>
            </div>
            <div class="card">
                <h3>Keunggulan Ketiga</h3>
                <p>Contoh teks. Tulis jaminan atau dukungan yang Anda berikan.</p>
            </div>
        </div>
    </div>
</section>

<!-- LAYANAN -->
<section class="section" id="layanan">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Layanan Kami</h2>
            <p class="section-desc">Contoh teks. Ganti ketiga layanan di bawah ini dengan layanan bisnis Anda.</p>
        </div>

        <div class="grid-3">
            <div class="card">
                <h3>Konsultasi Bisnis</h3>
                <p>Contoh layanan. Jelaskan masalah yang diselesaikan dan hasil yang didapat pelanggan.</p>
                <a
                    href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya tertarik dengan layanan Konsultasi Bisnis.')) ?>"
                    target="_blank"
                    rel="noopener"
                    class="card-link"
                    data-cta="whatsapp"
                    data-cta-label="Tanya Layanan Konsultasi"
                    data-cta-location="services"
                >
                    Tanya via WhatsApp →
                </a>
            </div>
            <div class="card">
                <h3>Digitalisasi Bisnis</h3>
                <p>Contoh layanan. Jelaskan apa saja yang dikerjakan dan berapa lama prosesnya.</p>
                <a
                    href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya tertarik dengan layanan Digitalisasi Bisnis.')) ?>"
                    target="_blank"
                    rel="noopener"
                    class="card-link"
                    data-cta="whatsapp"
                    data-cta-label="Tanya Layanan Digitalisasi"
                    data-cta-location="services"
                >
                    Tanya via WhatsApp →
                </a>
            </div>
            <div class="card">
                <h3>Pelatihan Tim</h3>
                <p>Contoh layanan. Jelaskan untuk siapa layanan ini dan apa yang mereka pelajari.</p>
                <a
                    href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya tertarik dengan layanan Pelatihan Tim.')) ?>"
                    target="_blank"
                    rel="noopener"
                    class="card-link"
                    data-cta="whatsapp"
                    data-cta-label="Tanya Layanan Pelatihan"
                    data-cta-location="services"
                >
                    Tanya via WhatsApp →
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ARTIKEL TERBARU (DINAMIS DARI SQLITE) -->
<section class="section section-alt" id="artikel">
    <div class="container">
        <div class="section-bar">
            <div class="section-head">
                <h2 class="section-title">Artikel Terbaru</h2>
                <p class="section-desc">Contoh teks. Bagian ini otomatis menampilkan artikel terbaru dari Admin Panel.</p>
            </div>
            <a href="<?= e(url_path('/artikel')) ?>" class="btn btn-outline btn-sm">Lihat Semua Artikel →</a>
        </div>

        <?php if (empty($latestArticles)): ?>
            <div class="card"><p>Belum ada artikel yang dipublikasikan.</p></div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($latestArticles as $art): ?>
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
                            <p><?= e($art['excerpt'] ?: article_snippet((string) $art['content'], 120)) ?></p>
                            <a href="<?= e(url_path('/artikel/' . $art['slug'])) ?>" class="card-link">Baca selengkapnya →</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- CTA WHATSAPP BANNER -->
<section class="section">
    <div class="container">
        <div class="cta-banner">
            <div>
                <h2>Ada yang Ingin Ditanyakan?</h2>
                <p>Contoh teks. Tulis ajakan singkat agar pengunjung menghubungi Anda lewat WhatsApp.</p>
            </div>
            <a
                href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya ingin jadwalkan konsultasi awal.')) ?>"
                target="_blank"
                rel="noopener"
                class="btn btn-primary"
                data-cta="whatsapp"
                data-cta-label="CTA Banner WhatsApp"
                data-cta-location="home_banner"
            >
                Chat via WhatsApp
            </a>
        </div>
    </div>
</section>

<!-- FORM KONTAK -->
<section class="section section-alt" id="kontak">
    <div class="container">
        <div class="grid-2">
            <div>
                <h2 class="section-title">Hubungi Kami</h2>
                <p class="section-desc">
                    Kirim pesan lewat formulir di halaman ini atau hubungi kami langsung.
                </p>
                <div class="card contact-list">
                    <?php if (!empty($settings['contact_address'])): ?>
                        <div><strong>Alamat Kantor:</strong><br><span><?= e($settings['contact_address']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($settings['contact_email'])): ?>
                        <div><strong>Email:</strong><br><a href="mailto:<?= e($settings['contact_email']) ?>" class="link"><?= e($settings['contact_email']) ?></a></div>
                    <?php endif; ?>
                    <div>
                        <strong>WhatsApp:</strong><br>
                        <a
                            href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya ingin bertanya.')) ?>"
                            target="_blank"
                            rel="noopener"
                            class="link"
                            data-cta="whatsapp"
                            data-cta-label="Kontak Section WhatsApp"
                            data-cta-location="home_contact"
                        >
                            +<?= e($settings['whatsapp_number'] ?? '-') ?>
                        </a>
                    </div>
                </div>
            </div>

            <div>
                <?php
                $redirectTarget = url_path('/#kontak');
                require __DIR__ . '/partials/contact-form.php';
                ?>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>

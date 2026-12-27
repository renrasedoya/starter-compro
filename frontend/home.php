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
    <div class="container hero-grid">
        <div>
            <span class="eyebrow" style="color: #fbbf24;">Solusi Profesional untuk Bisnis Anda</span>
            <h1><?= e($settings['site_tagline'] ?? 'Partner Terpercaya untuk Pertumbuhan Bisnis Anda') ?></h1>
            <p><?= e($settings['meta_description'] ?? '') ?></p>
            <div class="hero-actions">
                <a
                    href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya ingin konsultasi gratis.')) ?>"
                    target="_blank"
                    rel="noopener"
                    class="btn btn-wa"
                    data-cta="whatsapp"
                    data-cta-label="Konsultasi Gratis via WhatsApp"
                    data-cta-location="hero"
                >
                    Konsultasi via WhatsApp
                </a>
                <a
                    href="#kontak"
                    class="btn btn-outline"
                    style="color: #fff; border-color: rgba(255,255,255,0.4);"
                    data-cta="scroll_contact"
                    data-cta-label="Isi Form Kontak"
                    data-cta-location="hero"
                >
                    Kirim Pesan
                </a>
            </div>
        </div>

        <div class="hero-card">
            <div class="hero-stat-list">
                <div class="hero-stat">
                    <div class="hero-stat-num">100+</div>
                    <div>
                        <strong>Klien Bisnis Terbantu</strong>
                        <span>Dari UMKM bertumbuh hingga perusahaan nasional di berbagai kota.</span>
                    </div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-num">98%</div>
                    <div>
                        <strong>Tingkat Kepuasan Klien</strong>
                        <span>Pendampingan responsif dengan target kerja yang jelas dan terukur.</span>
                    </div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-num">24/7</div>
                    <div>
                        <strong>Komunikasi Transparan</strong>
                        <span>Laporan perkembangan rutin dan mudah dihubungi lewat WhatsApp.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- TENTANG KAMI -->
<section class="section section-alt" id="tentang">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Tentang Kami</span>
            <h2 class="section-title">Mengenal <?= e($siteName) ?></h2>
            <p class="section-desc">
                Kami hadir membantu pemilik bisnis membangun fondasi operasional dan pemasaran yang rapi, efisien, dan siap berkembang di era digital.
            </p>
        </div>

        <div class="grid-3">
            <div class="card">
                <div class="card-icon">01</div>
                <h3>Berpengalaman & Praktis</h3>
                <p>Pendekatan kami berfokus pada solusi yang langsung bisa diterapkan oleh tim Anda tanpa proses yang berbelit.</p>
            </div>
            <div class="card">
                <div class="card-icon">02</div>
                <h3>Berbasis Data</h3>
                <p>Setiap rekomendasi dan implementasi diukur dengan indikator yang jelas agar investasi bisnis Anda tepat sasaran.</p>
            </div>
            <div class="card">
                <div class="card-icon">03</div>
                <h3>Dukungan Jangka Panjang</h3>
                <p>Kami mendampingi mulai dari perencanaan, eksekusi, hingga evaluasi berkala sesuai pertumbuhan usaha Anda.</p>
            </div>
        </div>
    </div>
</section>

<!-- LAYANAN -->
<section class="section" id="layanan">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Layanan Utama</span>
            <h2 class="section-title">Solusi yang Kami Tawarkan</h2>
            <p class="section-desc">Pilih layanan sesuai tahap dan kebutuhan bisnis Anda saat ini. Semua paket dapat disesuaikan.</p>
        </div>

        <div class="grid-3">
            <div class="card">
                <div class="card-icon">A</div>
                <h3>Konsultasi Strategi Bisnis</h3>
                <p>Pemetaan target pasar, penyusunan penawaran produk, dan rencana aksi 90 hari agar pertumbuhan lebih terarah.</p>
                <a
                    href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya tertarik dengan layanan Konsultasi Strategi Bisnis.')) ?>"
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
                <div class="card-icon">B</div>
                <h3>Implementasi Sistem & Digitalisasi</h3>
                <p>Membangun website profesional, sistem pencatatan prospek, serta otomatisasi alur kerja harian perusahaan.</p>
                <a
                    href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya tertarik dengan layanan Implementasi Sistem & Digitalisasi.')) ?>"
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
                <div class="card-icon">C</div>
                <h3>Pendampingan & Pelatihan Tim</h3>
                <p>Workshop internal dan mentoring rutin agar tim Anda mandiri mengelola operasional dan pemasaran digital.</p>
                <a
                    href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya tertarik dengan layanan Pendampingan & Pelatihan Tim.')) ?>"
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
        <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 36px;">
            <div class="section-head" style="margin-bottom: 0;">
                <span class="eyebrow">Artikel & Insight</span>
                <h2 class="section-title">Bacaan Terbaru untuk Pemilik Bisnis</h2>
                <p class="section-desc">Tips praktis dan studi kasus yang dikelola langsung dari Admin Panel.</p>
            </div>
            <a href="<?= e(url_path('/artikel')) ?>" class="btn btn-outline btn-sm">Lihat Semua Artikel →</a>
        </div>

        <?php if (empty($latestArticles)): ?>
            <div class="card"><p style="margin:0;">Belum ada artikel yang dipublikasikan.</p></div>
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
                            <p><?= e($art['excerpt'] ?: mb_substr(strip_tags((string) $art['content']), 0, 120) . '...') ?></p>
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
                <h2>Siap Diskusi tentang Kebutuhan Bisnis Anda?</h2>
                <p>Hubungi tim kami sekarang untuk sesi konsultasi awal tanpa biaya. Kami bantu petakan langkah terbaiknya.</p>
            </div>
            <a
                href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya ingin jadwalkan konsultasi awal.')) ?>"
                target="_blank"
                rel="noopener"
                class="btn btn-wa"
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
                <span class="eyebrow">Hubungi Kami</span>
                <h2 class="section-title">Mari Terhubung dengan Tim Kami</h2>
                <p class="section-desc" style="margin-bottom: 24px;">
                    Punya pertanyaan tentang layanan, penawaran kerja sama, atau permintaan presentasi? Kirim pesan melalui formulir di samping atau hubungi kami langsung.
                </p>
                <div class="card" style="gap: 12px;">
                    <div><strong>Alamat Kantor:</strong><br><span style="color: var(--muted);"><?= e($settings['contact_address'] ?? '-') ?></span></div>
                    <div><strong>Email:</strong><br><a href="mailto:<?= e($settings['contact_email'] ?? '') ?>" style="color: var(--primary); font-weight: 600;"><?= e($settings['contact_email'] ?? '-') ?></a></div>
                    <div>
                        <strong>WhatsApp:</strong><br>
                        <a
                            href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya ingin bertanya.')) ?>"
                            target="_blank"
                            rel="noopener"
                            style="color: var(--wa-green); font-weight: 600;"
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

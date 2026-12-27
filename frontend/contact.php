<?php
declare(strict_types=1);
/** @var array $seo */
/** @var array $settings */
/** @var array|null $contactResult */
require __DIR__ . '/partials/header.php';
$siteName = $settings['site_name'] ?? 'Perusahaan Kami';
?>

<section class="section">
    <div class="container">
        <div class="grid-2">
            <div>
                <span class="eyebrow">Kontak</span>
                <h1 class="section-title">Hubungi <?= e($siteName) ?></h1>
                <p class="section-desc" style="margin-bottom: 28px;">
                    Silakan kirim pesan lewat formulir di halaman ini atau klik tombol WhatsApp untuk respons yang lebih cepat.
                </p>

                <div class="card" style="gap: 16px; margin-bottom: 20px;">
                    <div><strong>Alamat Kantor</strong><br><span style="color: var(--muted);"><?= e($settings['contact_address'] ?? '-') ?></span></div>
                    <div><strong>Email Resmi</strong><br><a href="mailto:<?= e($settings['contact_email'] ?? '') ?>" style="color: var(--primary); font-weight: 600;"><?= e($settings['contact_email'] ?? '-') ?></a></div>
                    <div><strong>Nomor WhatsApp</strong><br><span style="color: var(--muted);">+<?= e($settings['whatsapp_number'] ?? '-') ?></span></div>
                </div>

                <a
                    href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya ingin berkonsultasi mengenai layanan Anda.')) ?>"
                    target="_blank"
                    rel="noopener"
                    class="btn btn-wa"
                    data-cta="whatsapp"
                    data-cta-label="Halaman Kontak WhatsApp"
                    data-cta-location="contact_page"
                >
                    Chat Langsung via WhatsApp
                </a>
            </div>

            <div>
                <?php
                $redirectTarget = url_path('/kontak');
                require __DIR__ . '/partials/contact-form.php';
                ?>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>

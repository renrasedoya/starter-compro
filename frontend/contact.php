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
                <h1 class="section-title">Hubungi <?= e($siteName) ?></h1>
                <p class="section-desc">
                    Silakan kirim pesan lewat formulir di halaman ini atau klik tombol WhatsApp untuk respons yang lebih cepat.
                </p>

                <div class="card contact-list">
                    <?php if (!empty($settings['contact_address'])): ?>
                        <div><strong>Alamat Kantor</strong><br><span><?= e($settings['contact_address']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($settings['contact_email'])): ?>
                        <div><strong>Email Resmi</strong><br><a href="mailto:<?= e($settings['contact_email']) ?>" class="link"><?= e($settings['contact_email']) ?></a></div>
                    <?php endif; ?>
                    <div><strong>Nomor WhatsApp</strong><br><span>+<?= e($settings['whatsapp_number'] ?? '-') ?></span></div>
                </div>

                <a
                    href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya ingin berkonsultasi mengenai layanan Anda.')) ?>"
                    target="_blank"
                    rel="noopener"
                    class="btn btn-primary"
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

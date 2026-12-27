<?php
declare(strict_types=1);
/** @var array $settings */
$siteName = $settings['site_name'] ?? 'Company Profile';
?>
</main>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <h4><?= e($siteName) ?></h4>
                <p><?= e($settings['site_tagline'] ?? '') ?></p>
                <p><?= e($settings['contact_address'] ?? '') ?></p>
            </div>
            <div>
                <h4>Navigasi</h4>
                <ul>
                    <li><a href="<?= e(url_path('/')) ?>">Beranda</a></li>
                    <li><a href="<?= e(url_path('/')) ?>#tentang">Tentang Kami</a></li>
                    <li><a href="<?= e(url_path('/')) ?>#layanan">Layanan</a></li>
                    <li><a href="<?= e(url_path('/artikel')) ?>">Artikel</a></li>
                    <li><a href="<?= e(url_path('/kontak')) ?>">Kontak</a></li>
                </ul>
            </div>
            <div>
                <h4>Hubungi Kami</h4>
                <ul>
                    <?php if (!empty($settings['contact_email'])): ?>
                        <li>Email: <a href="mailto:<?= e($settings['contact_email']) ?>"><?= e($settings['contact_email']) ?></a></li>
                    <?php endif; ?>
                    <li>
                        WhatsApp:
                        <a
                            href="<?= e(whatsapp_url('Halo ' . $siteName . ', saya ingin bertanya mengenai layanan Anda.')) ?>"
                            target="_blank"
                            rel="noopener"
                            data-cta="whatsapp"
                            data-cta-label="Footer WhatsApp"
                            data-cta-location="footer"
                        >
                            +<?= e($settings['whatsapp_number'] ?? '') ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e($siteName) ?>. Seluruh hak cipta dilindungi.</span>
            <a href="<?= e(url_path('/admin/')) ?>">Login Admin</a>
        </div>
    </div>
</footer>

<script src="<?= e(url_path('/assets/js/main.js') . '?v=' . @filemtime(APP_ROOT . '/assets/js/main.js')) ?>"></script>
<?php render_footer_hooks(); ?>
</body>
</html>

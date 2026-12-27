<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

$imageSettings = [
    'site_logo' => [
        'label'  => 'Logo Perusahaan',
        'prefix' => 'logo',
        'exts'   => ['jpg', 'png', 'webp', 'gif'],
        'accept' => 'image/jpeg,image/png,image/webp,image/gif',
        'help'   => 'Format PNG transparan / JPG / WebP. Tanpa logo, website memakai inisial teks.',
    ],
    'site_favicon' => [
        'label'  => 'Favicon',
        'prefix' => 'favicon',
        'exts'   => ['png', 'ico', 'webp'],
        'accept' => '.png,.ico,.webp',
        'help'   => 'Ikon kecil di tab browser. Format PNG / ICO / WebP, sebaiknya persegi (misalnya 512×512).',
    ],
    'default_og_image' => [
        'label'  => 'Default OG Image',
        'prefix' => 'og',
        'exts'   => ['jpg', 'png', 'webp'],
        'accept' => 'image/jpeg,image/png,image/webp',
        'help'   => 'Gambar yang muncul saat link website dibagikan di WhatsApp / media sosial. Format JPG / PNG / WebP, rekomendasi 1200×630.',
    ],
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (post_exceeds_server_limit()) {
        flash_set('admin_settings', 'Total ukuran file terlalu besar, jadi tidak ada yang disimpan. Maksimal ' . max_upload_label() . ' per gambar, silakan upload satu per satu.', 'error');
        header('Location: ' . url_path('/admin/settings.php'));
        exit;
    }
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('admin_settings', 'Token keamanan tidak valid.', 'error');
        header('Location: ' . url_path('/admin/settings.php'));
        exit;
    }

    $section = (string) ($_POST['section'] ?? 'general');

    if ($section === 'general') {
        $fields = [
            'site_name',
            'site_tagline',
            'meta_description',
            'whatsapp_number',
            'contact_email',
            'contact_address',
            'header_scripts',
            'body_scripts',
            'footer_scripts',
        ];
        foreach ($fields as $key) {
            save_setting($key, input_string($_POST, $key));
        }

        $uploadErrors = [];
        foreach ($imageSettings as $key => $image) {
            $upload = upload_image($_FILES[$key] ?? [], $image['prefix'], $image['exts']);
            if ($upload['ok']) {
                $oldPath = get_setting($key);
                save_setting($key, $upload['path']);
                delete_upload($oldPath);
            } elseif (empty($upload['skipped'])) {
                $uploadErrors[] = $image['label'] . ': ' . $upload['error'];
            }
        }

        if ($uploadErrors) {
            flash_set('admin_settings', 'Pengaturan tersimpan, tetapi ada gambar yang gagal diupload. ' . implode(' ', $uploadErrors), 'error');
        } else {
            flash_set('admin_settings', 'Pengaturan situs dan script berhasil disimpan.');
        }
    } elseif ($section === 'remove_image') {
        $key = input_string($_POST, 'image_key');
        if (isset($imageSettings[$key])) {
            $oldPath = get_setting($key);
            save_setting($key, '');
            delete_upload($oldPath);
            flash_set('admin_settings', $imageSettings[$key]['label'] . ' berhasil dihapus.');
        }
    } elseif ($section === 'password') {
        // Password tidak di-trim: spasi di awal/akhir bisa jadi memang bagian dari password
        [$current, $newPass, $confirm] = array_map(
            static fn (string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '',
            ['current_password', 'new_password', 'confirm_password']
        );

        if ($newPass !== $confirm) {
            flash_set('admin_settings', 'Konfirmasi password baru tidak cocok.', 'error');
        } else {
            $admin = current_admin();
            $res = change_admin_password((int) ($admin['id'] ?? 0), $current, $newPass);
            if ($res['ok']) {
                flash_set('admin_settings', (string) $res['message']);
            } else {
                flash_set('admin_settings', (string) $res['error'], 'error');
            }
        }
    }

    header('Location: ' . url_path('/admin/settings.php'));
    exit;
}

// Baca langsung dari DB agar selalu terbaru setelah POST
$rows = db()->query('SELECT key, value FROM settings')->fetchAll();
$s = [];
foreach ($rows as $row) {
    $s[$row['key']] = (string) $row['value'];
}

$flash = flash_get('admin_settings');
admin_header('Pengaturan', 'settings');
?>

<div class="wp-page-head">
    <h1>Pengaturan Website</h1>
</div>

<?php if ($flash): ?>
    <div class="wp-notice <?= $flash['type'] === 'error' ? 'wp-notice-error' : '' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<form method="POST" action="<?= e(url_path('/admin/settings.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="general">

    <div class="wp-card">
        <div class="wp-card-header">1. Identitas Perusahaan</div>
        <div class="wp-card-body">
            <div class="wp-field">
                <label for="site_name">Nama Perusahaan / Brand</label>
                <input type="text" id="site_name" name="site_name" class="wp-input" required value="<?= e($s['site_name'] ?? '') ?>">
            </div>

            <div class="wp-field">
                <label for="site_tagline">Tagline / Slogan Utama</label>
                <input type="text" id="site_tagline" name="site_tagline" class="wp-input" value="<?= e($s['site_tagline'] ?? '') ?>">
            </div>

            <div class="wp-field">
                <label for="meta_description">Deskripsi Singkat Situs (Meta Description Beranda)</label>
                <textarea id="meta_description" name="meta_description" rows="2" class="wp-textarea"><?= e($s['meta_description'] ?? '') ?></textarea>
            </div>

            <div class="wp-field">
                <label for="whatsapp_number">Nomor WhatsApp (gunakan awalan 62)</label>
                <input type="text" id="whatsapp_number" name="whatsapp_number" class="wp-input" placeholder="6281234567890" value="<?= e($s['whatsapp_number'] ?? '') ?>">
                <div class="wp-help">Contoh: 6281234567890 (tanpa tanda + atau spasi).</div>
            </div>

            <div class="wp-field">
                <label for="contact_email">Email Perusahaan</label>
                <input type="email" id="contact_email" name="contact_email" class="wp-input" value="<?= e($s['contact_email'] ?? '') ?>">
            </div>

            <div class="wp-field">
                <label for="contact_address">Alamat Kantor</label>
                <textarea id="contact_address" name="contact_address" rows="2" class="wp-textarea"><?= e($s['contact_address'] ?? '') ?></textarea>
            </div>

            <?php foreach ($imageSettings as $key => $image): ?>
                <div class="wp-field">
                    <label for="<?= e($key) ?>"><?= e($image['label']) ?> (Opsional)</label>
                    <?php if (!empty($s[$key])): ?>
                        <div class="wp-image-preview">
                            <img src="<?= e(url_path('/' . ltrim($s[$key], '/'))) ?>" alt="Preview <?= e($image['label']) ?>">
                            <button
                                type="submit"
                                form="form-hapus-gambar"
                                name="image_key"
                                value="<?= e($key) ?>"
                                class="wp-btn wp-btn-danger wp-btn-sm"
                                onclick="return confirm('Hapus <?= e($image['label']) ?>? Perubahan lain di halaman ini yang belum disimpan akan hilang.');"
                            >Hapus <?= e($image['label']) ?></button>
                        </div>
                    <?php endif; ?>
                    <input type="file" id="<?= e($key) ?>" name="<?= e($key) ?>" accept="<?= e($image['accept']) ?>" class="wp-input">
                    <div class="wp-help"><?= e($image['help']) ?> Maksimal <?= e(max_upload_label()) ?>.</div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="wp-card">
        <div class="wp-card-header">2. Script Tambahan (GTM, Google Analytics, Meta Pixel)</div>
        <div class="wp-card-body">
            <div class="wp-field">
                <label for="header_scripts">Header Scripts (dimasukkan di dalam <code>&lt;head&gt;</code>)</label>
                <textarea id="header_scripts" name="header_scripts" rows="4" class="wp-textarea wp-code-input" placeholder="Tempel kode Google Tag Manager &lt;head&gt; atau Meta Pixel di sini..."><?= e($s['header_scripts'] ?? '') ?></textarea>
            </div>

            <div class="wp-field">
                <label for="body_scripts">Body Scripts (dimasukkan tepat setelah <code>&lt;body&gt;</code>)</label>
                <textarea id="body_scripts" name="body_scripts" rows="3" class="wp-textarea wp-code-input" placeholder="Tempel kode Google Tag Manager &lt;noscript&gt; di sini..."><?= e($s['body_scripts'] ?? '') ?></textarea>
            </div>

            <div class="wp-field" style="margin-bottom: 16px;">
                <label for="footer_scripts">Footer Scripts (dimasukkan sebelum <code>&lt;/body&gt;</code>)</label>
                <textarea id="footer_scripts" name="footer_scripts" rows="3" class="wp-textarea wp-code-input" placeholder="Tempel kode live chat atau script tambahan lain di sini..."><?= e($s['footer_scripts'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="wp-btn wp-btn-primary">Simpan Pengaturan</button>
        </div>
    </div>
</form>

<!-- Terpisah dari form utama agar menekan Enter di kolom teks tidak memicu tombol hapus -->
<form method="POST" action="<?= e(url_path('/admin/settings.php')) ?>" id="form-hapus-gambar">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="remove_image">
</form>

<form method="POST" action="<?= e(url_path('/admin/settings.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="password">
    <div class="wp-card" id="ganti-password">
        <div class="wp-card-header">3. Ganti Password Admin</div>
        <div class="wp-card-body" style="max-width: 440px;">
            <div class="wp-field">
                <label for="current_password">Password Saat Ini</label>
                <input type="password" id="current_password" name="current_password" class="wp-input" required>
            </div>
            <div class="wp-field">
                <label for="new_password">Password Baru (minimal 8 karakter)</label>
                <input type="password" id="new_password" name="new_password" class="wp-input" required minlength="8">
            </div>
            <div class="wp-field">
                <label for="confirm_password">Ulangi Password Baru</label>
                <input type="password" id="confirm_password" name="confirm_password" class="wp-input" required minlength="8">
            </div>
            <button type="submit" class="wp-btn">Ganti Password</button>
        </div>
    </div>
</form>

<?php admin_footer(); ?>

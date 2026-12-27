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
    $section = input_string($_POST, 'section') ?: 'general';
    $returnUrl = url_path('/admin/settings.php') . (input_string($_POST, 'tab') === 'scripts' ? '#scripts' : '');

    if (post_exceeds_server_limit()) {
        flash_set('admin_settings', 'Total ukuran file terlalu besar, jadi tidak ada yang disimpan. Maksimal ' . max_upload_label() . ' per gambar, silakan upload satu per satu.', 'error');
        header('Location: ' . $returnUrl);
        exit;
    }
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('admin_settings', 'Token keamanan tidak valid.', 'error');
        header('Location: ' . $returnUrl);
        exit;
    }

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
        $errors = [];
        foreach ($fields as $key) {
            if (!isset($_POST[$key])) {
                continue; // admin.js hanya mengirim kolom yang diubah
            }
            $value = input_string($_POST, $key);
            if ($key === 'whatsapp_number') {
                $value = normalize_whatsapp($value);
            }

            if ($key === 'site_name' && $value === '') {
                $errors[] = 'Nama Perusahaan tidak boleh kosong.';
            } elseif ($key === 'whatsapp_number' && !preg_match('/^[0-9]{8,15}$/', $value)) {
                $errors[] = 'Nomor WhatsApp belum benar. Isi satu nomor saja, contoh: 6281234567890.';
            } else {
                save_setting($key, $value);
            }
        }

        foreach ($imageSettings as $key => $image) {
            $upload = upload_image($_FILES[$key] ?? [], $image['prefix'], $image['exts']);
            if ($upload['ok']) {
                $oldPath = get_setting($key);
                save_setting($key, $upload['path']);
                delete_upload($oldPath);
            } elseif (empty($upload['skipped'])) {
                $errors[] = $image['label'] . ': ' . $upload['error'];
            }
        }

        if ($errors) {
            flash_set('admin_settings', 'Sebagian pengaturan belum tersimpan. ' . implode(' ', $errors), 'error');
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
    }

    header('Location: ' . $returnUrl);
    exit;
}

// Baca langsung dari DB agar selalu terbaru setelah POST
$rows = db()->query('SELECT key, value FROM settings')->fetchAll();
$s = [];
foreach ($rows as $row) {
    $s[$row['key']] = (string) $row['value'];
}

admin_header('Pengaturan', 'settings');
admin_page_head('Pengaturan Website', [], flash_get('admin_settings'));
?>

<nav class="nav-tab-wrapper" aria-label="Bagian pengaturan">
    <a href="#umum" class="nav-tab">Umum</a>
    <a href="#scripts" class="nav-tab">Header &amp; Footer Scripts</a>
</nav>

<!-- Tab Umum dan Scripts satu form, jadi isian di kedua tab selalu ikut tersimpan -->
<form method="POST" action="<?= e(url_path('/admin/settings.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="general">

    <section class="nav-tab-panel" id="umum" aria-label="Umum">
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="site_name">Nama Perusahaan</label></th>
                <td><input type="text" id="site_name" name="site_name" class="wp-input" required value="<?= e($s['site_name'] ?? '') ?>"></td>
            </tr>
            <tr>
                <th scope="row"><label for="site_tagline">Tagline / Slogan</label></th>
                <td><input type="text" id="site_tagline" name="site_tagline" class="wp-input" value="<?= e($s['site_tagline'] ?? '') ?>"></td>
            </tr>
            <tr>
                <th scope="row"><label for="meta_description">Deskripsi Singkat</label></th>
                <td>
                    <textarea id="meta_description" name="meta_description" rows="3" class="wp-textarea"><?= e($s['meta_description'] ?? '') ?></textarea>
                    <div class="wp-help">Tampil di beranda dan di hasil pencarian Google. Idealnya maksimal 155 karakter.</div>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="whatsapp_number">Nomor WhatsApp</label></th>
                <td>
                    <input type="text" id="whatsapp_number" name="whatsapp_number" class="wp-input" required placeholder="6281234567890" value="<?= e($s['whatsapp_number'] ?? '') ?>">
                    <div class="wp-help">Isi satu nomor saja, misalnya 0812-3456-7890 atau 6281234567890. Penulisannya dirapikan otomatis.</div>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="contact_email">Email Perusahaan</label></th>
                <td><input type="email" id="contact_email" name="contact_email" class="wp-input" value="<?= e($s['contact_email'] ?? '') ?>"></td>
            </tr>
            <tr>
                <th scope="row"><label for="contact_address">Alamat Kantor</label></th>
                <td><textarea id="contact_address" name="contact_address" rows="2" class="wp-textarea"><?= e($s['contact_address'] ?? '') ?></textarea></td>
            </tr>
            <?php foreach ($imageSettings as $key => $image): ?>
                <tr>
                    <th scope="row"><label for="<?= e($key) ?>"><?= e($image['label']) ?></label></th>
                    <td>
                        <?php if (!empty($s[$key])): ?>
                            <div class="wp-image-preview">
                                <img src="<?= e(url_path('/' . ltrim($s[$key], '/'))) ?>" alt="Preview <?= e($image['label']) ?>">
                                <button
                                    type="submit"
                                    form="form-hapus-gambar"
                                    name="image_key"
                                    value="<?= e($key) ?>"
                                    class="wp-btn-danger"
                                    onclick="return confirm('Hapus <?= e($image['label']) ?>? Perubahan lain di halaman ini yang belum disimpan akan hilang.');"
                                >Hapus <?= e($image['label']) ?></button>
                            </div>
                        <?php endif; ?>
                        <input type="file" id="<?= e($key) ?>" name="<?= e($key) ?>" accept="<?= e($image['accept']) ?>" class="wp-input">
                        <div class="wp-help"><?= e($image['help']) ?> Maksimal <?= e(max_upload_label()) ?>.</div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p><button type="submit" class="wp-btn wp-btn-primary">Simpan Perubahan</button></p>
    </section>

    <section class="nav-tab-panel" id="scripts" aria-label="Header &amp; Footer Scripts">
        <p>Tempat memasang kode Google Tag Manager, Google Analytics, Meta Pixel, atau live chat.</p>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="header_scripts">Header Scripts</label></th>
                <td>
                    <textarea id="header_scripts" name="header_scripts" rows="6" class="wp-textarea wp-code-input" placeholder="Tempel kode Google Tag Manager &lt;head&gt; atau Meta Pixel di sini..."><?= e($s['header_scripts'] ?? '') ?></textarea>
                    <div class="wp-help">Dimasukkan di dalam <code>&lt;head&gt;</code>.</div>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="body_scripts">Body Scripts</label></th>
                <td>
                    <textarea id="body_scripts" name="body_scripts" rows="4" class="wp-textarea wp-code-input" placeholder="Tempel kode Google Tag Manager &lt;noscript&gt; di sini..."><?= e($s['body_scripts'] ?? '') ?></textarea>
                    <div class="wp-help">Dimasukkan tepat setelah <code>&lt;body&gt;</code>.</div>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="footer_scripts">Footer Scripts</label></th>
                <td>
                    <textarea id="footer_scripts" name="footer_scripts" rows="4" class="wp-textarea wp-code-input" placeholder="Tempel kode live chat atau script tambahan lain di sini..."><?= e($s['footer_scripts'] ?? '') ?></textarea>
                    <div class="wp-help">Dimasukkan sebelum <code>&lt;/body&gt;</code>.</div>
                </td>
            </tr>
        </table>
        <p><button type="submit" name="tab" value="scripts" class="wp-btn wp-btn-primary">Simpan Perubahan</button></p>
    </section>
</form>

<!-- Terpisah dari form utama agar menekan Enter di kolom teks tidak memicu tombol hapus -->
<form method="POST" action="<?= e(url_path('/admin/settings.php')) ?>" id="form-hapus-gambar">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="remove_image">
</form>

<?php admin_footer(); ?>

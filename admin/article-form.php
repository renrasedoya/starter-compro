<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$article = [
    'id'               => 0,
    'category_id'      => '',
    'title'            => '',
    'slug'             => '',
    'excerpt'          => '',
    'content'          => '',
    'featured_image'   => '',
    'status'           => 'published',
    'meta_title'       => '',
    'meta_description' => '',
    'published_at'     => '',
];

if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM articles WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('admin_articles', 'Artikel tidak ditemukan.', 'error');
        header('Location: ' . url_path('/admin/articles.php'));
        exit;
    }
    $article = $found;
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (post_exceeds_server_limit()) {
        $error = 'Artikel belum tersimpan karena ukuran file terlalu besar. Maksimal ' . max_upload_label() . '. Tekan tombol Kembali di browser agar tulisan Anda tidak hilang, lalu pilih gambar yang lebih kecil.';
    } elseif (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $title = trim((string) ($_POST['title'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'published'], true)) {
            $status = 'draft';
        }
        $metaTitle = trim((string) ($_POST['meta_title'] ?? ''));
        $metaDesc = trim((string) ($_POST['meta_description'] ?? ''));
        $oldImage = (string) $article['featured_image'];
        $featuredImage = !empty($_POST['remove_featured_image']) ? '' : $oldImage;

        // Upload paling akhir, agar validasi yang gagal tidak meninggalkan file yatim di uploads/
        if ($title === '') {
            $error = 'Judul artikel wajib diisi.';
        } else {
            $upload = upload_image($_FILES['featured_image'] ?? [], 'artikel');
            if ($upload['ok']) {
                $featuredImage = $upload['path'];
            } elseif (empty($upload['skipped'])) {
                $error = $upload['error'];
            }
        }

        if ($error === '') {
            $slug = unique_slug('articles', $rawSlug !== '' ? $rawSlug : $title, $isEdit ? $id : null);
            $now = date('Y-m-d H:i:s');
            $publishedAt = $article['published_at'] ?: ($status === 'published' ? $now : null);
            if ($status === 'published' && empty($publishedAt)) {
                $publishedAt = $now;
            }

            if ($isEdit) {
                $stmt = db()->prepare("
                    UPDATE articles SET
                        category_id = :category_id,
                        title = :title,
                        slug = :slug,
                        excerpt = :excerpt,
                        content = :content,
                        featured_image = :featured_image,
                        status = :status,
                        meta_title = :meta_title,
                        meta_description = :meta_description,
                        published_at = :published_at,
                        updated_at = :updated_at
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':category_id'      => $categoryId > 0 ? $categoryId : null,
                    ':title'            => $title,
                    ':slug'             => $slug,
                    ':excerpt'          => $excerpt,
                    ':content'          => $content,
                    ':featured_image'   => $featuredImage,
                    ':status'           => $status,
                    ':meta_title'       => $metaTitle,
                    ':meta_description' => $metaDesc,
                    ':published_at'     => $publishedAt,
                    ':updated_at'       => $now,
                    ':id'               => $id,
                ]);
                if ($featuredImage !== $oldImage) {
                    delete_upload($oldImage);
                }
                flash_set('admin_article_form', 'Artikel berhasil diperbarui.');
                header('Location: ' . url_path('/admin/article-form.php?id=' . $id));
                exit;
            } else {
                $stmt = db()->prepare("
                    INSERT INTO articles (
                        category_id, title, slug, excerpt, content, featured_image,
                        status, meta_title, meta_description, published_at, created_at, updated_at
                    ) VALUES (
                        :category_id, :title, :slug, :excerpt, :content, :featured_image,
                        :status, :meta_title, :meta_description, :published_at, :created_at, :updated_at
                    )
                ");
                $stmt->execute([
                    ':category_id'      => $categoryId > 0 ? $categoryId : null,
                    ':title'            => $title,
                    ':slug'             => $slug,
                    ':excerpt'          => $excerpt,
                    ':content'          => $content,
                    ':featured_image'   => $featuredImage,
                    ':status'           => $status,
                    ':meta_title'       => $metaTitle,
                    ':meta_description' => $metaDesc,
                    ':published_at'     => $publishedAt,
                    ':created_at'       => $now,
                    ':updated_at'       => $now,
                ]);
                $newId = (int) db()->lastInsertId();
                flash_set('admin_article_form', 'Artikel baru berhasil disimpan.');
                header('Location: ' . url_path('/admin/article-form.php?id=' . $newId));
                exit;
            }
        }

        // Keep user input on validation error
        $article = array_merge($article, [
            'title'            => $title,
            'slug'             => $rawSlug,
            'category_id'      => $categoryId,
            'excerpt'          => $excerpt,
            'content'          => $content,
            'status'           => $status,
            'meta_title'       => $metaTitle,
            'meta_description' => $metaDesc,
        ]);
    }
}

$categories = db()->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
$flash = flash_get('admin_article_form');
$siteName = get_setting('site_name', 'Company Profile');
$baseArticleUrl = site_url('/artikel/');

admin_header($isEdit ? 'Edit Artikel' : 'Tambah Artikel Baru', 'articles');
?>

<div class="wp-page-head">
    <h1><?= $isEdit ? 'Edit Artikel' : 'Tambah Artikel Baru' ?></h1>
    <div style="display: flex; gap: 8px;">
        <a href="<?= e(url_path('/admin/articles.php')) ?>" class="wp-btn">← Semua Artikel</a>
        <?php if ($isEdit && $article['status'] === 'published'): ?>
            <a href="<?= e(url_path('/artikel/' . $article['slug'])) ?>" target="_blank" rel="noopener" class="wp-btn">Lihat Artikel ↗</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($flash): ?>
    <div class="wp-notice"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="wp-notice wp-notice-error"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST" action="<?= e(url_path('/admin/article-form.php' . ($isEdit ? '?id=' . $id : ''))) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="wp-editor-grid">
        <!-- KOLOM KIRI: Judul, Slug, Konten, Kotak SEO Yoast-style -->
        <div>
            <div class="wp-card">
                <div class="wp-card-body">
                    <div class="wp-field">
                        <label for="art_title">Judul Artikel *</label>
                        <input
                            type="text"
                            id="art_title"
                            name="title"
                            class="wp-input wp-title-input"
                            required
                            placeholder="Tulis judul artikel yang jelas dan menarik..."
                            value="<?= e($article['title']) ?>"
                        >
                    </div>

                    <div class="wp-field">
                        <label for="art_slug">Slug / Alamat URL</label>
                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                            <span style="font-size: 12.5px; color: var(--wp-muted);"><?= e($baseArticleUrl) ?></span>
                            <input
                                type="text"
                                id="art_slug"
                                name="slug"
                                class="wp-input"
                                style="flex: 1; min-width: 200px;"
                                placeholder="otomatis-dari-judul"
                                value="<?= e($article['slug']) ?>"
                            >
                        </div>
                        <div class="wp-help">Kosongkan agar otomatis dibuat dari judul artikel.</div>
                    </div>

                    <div class="wp-field">
                        <label for="art_excerpt">Ringkasan Singkat (Excerpt)</label>
                        <textarea
                            id="art_excerpt"
                            name="excerpt"
                            rows="2"
                            class="wp-textarea"
                            placeholder="Ringkasan 1–2 kalimat yang tampil di kartu daftar artikel..."
                        ><?= e($article['excerpt']) ?></textarea>
                    </div>

                    <div class="wp-field" style="margin-bottom: 0;">
                        <label for="art_content">Isi Artikel</label>
                        <div class="wp-toolbar">
                            <button type="button" onclick="wrapText('<strong>', '</strong>')">Bold</button>
                            <button type="button" onclick="wrapText('<em>', '</em>')">Italic</button>
                            <button type="button" onclick="wrapText('<h2>', '</h2>')">Subjudul H2</button>
                            <button type="button" onclick="wrapText('<h3>', '</h3>')">Subjudul H3</button>
                            <button type="button" onclick="wrapText('<ul>\n  <li>', '</li>\n</ul>')">Daftar Bullet</button>
                            <button type="button" onclick="wrapText('<a href=&quot;https://&quot;>', '</a>')">Link</button>
                        </div>
                        <textarea
                            id="art_content"
                            name="content"
                            rows="14"
                            class="wp-textarea"
                            placeholder="Tulis isi artikel di sini. Boleh teks biasa (pisahkan paragraf dengan Enter 2x) atau HTML dasar..."
                        ><?= e($article['content']) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- KOTAK SEO ALA YOAST -->
            <div class="wp-card">
                <div class="wp-card-header">
                    <span>Pengaturan SEO (Preview Google)</span>
                    <span style="font-size: 12px; color: var(--wp-muted); font-weight: 400;">Opsional — otomatis terisi dari judul jika kosong</span>
                </div>
                <div class="wp-card-body">
                    <div class="yoast-preview">
                        <div class="yoast-url" id="seo_preview_url"><?= e($baseArticleUrl . ($article['slug'] ?: 'judul-artikel-anda')) ?></div>
                        <div class="yoast-title" id="seo_preview_title"><?= e($article['meta_title'] ?: ($article['title'] ?: 'Judul Artikel Anda — ' . $siteName)) ?></div>
                        <div class="yoast-desc" id="seo_preview_desc"><?= e($article['meta_description'] ?: ($article['excerpt'] ?: 'Cuplikan deskripsi artikel Anda di hasil pencarian Google akan muncul di sini.')) ?></div>
                    </div>

                    <div class="wp-field">
                        <label for="meta_title">
                            Meta Title
                            <span class="yoast-counter" id="meta_title_count">0 / 60</span>
                        </label>
                        <input
                            type="text"
                            id="meta_title"
                            name="meta_title"
                            class="wp-input"
                            maxlength="120"
                            placeholder="Idealnya 50–60 karakter"
                            value="<?= e($article['meta_title']) ?>"
                        >
                    </div>

                    <div class="wp-field" style="margin-bottom: 0;">
                        <label for="meta_description">
                            Meta Description
                            <span class="yoast-counter" id="meta_desc_count">0 / 160</span>
                        </label>
                        <textarea
                            id="meta_description"
                            name="meta_description"
                            rows="3"
                            class="wp-textarea"
                            maxlength="260"
                            placeholder="Ringkasan menarik agar orang tertarik mengklik di Google (idealnya 120–155 karakter)"
                        ><?= e($article['meta_description']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: Publish, Kategori, Featured Image -->
        <div>
            <div class="wp-card">
                <div class="wp-card-header">Publish</div>
                <div class="wp-card-body">
                    <div class="wp-field">
                        <label for="art_status">Status Artikel</label>
                        <select id="art_status" name="status" class="wp-select">
                            <option value="published" <?= $article['status'] === 'published' ? 'selected' : '' ?>>Published (Tayang di Website)</option>
                            <option value="draft" <?= $article['status'] === 'draft' ? 'selected' : '' ?>>Draft (Belum Tayang)</option>
                        </select>
                    </div>
                    <button type="submit" class="wp-btn wp-btn-primary" style="width: 100%; padding: 9px;">
                        <?= $isEdit ? 'Update Artikel' : 'Publish / Simpan Artikel' ?>
                    </button>
                </div>
            </div>

            <div class="wp-card">
                <div class="wp-card-header">
                    <span>Kategori</span>
                    <a href="<?= e(url_path('/admin/categories.php')) ?>" style="font-size: 12px; font-weight: 400;">Kelola</a>
                </div>
                <div class="wp-card-body">
                    <div class="wp-field" style="margin-bottom: 0;">
                        <select name="category_id" class="wp-select">
                            <option value="0">— Tanpa Kategori —</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= (int) $article['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="wp-card">
                <div class="wp-card-header">Featured Image</div>
                <div class="wp-card-body">
                    <?php if (!empty($article['featured_image'])): ?>
                        <div style="margin-bottom: 12px;">
                            <img src="<?= e(url_path('/' . ltrim((string) $article['featured_image'], '/'))) ?>" alt="Featured image" style="width: 100%; border-radius: 4px; border: 1px solid var(--wp-border-light);">
                            <label style="display: flex; align-items: center; gap: 6px; margin-top: 8px; font-weight: 400; font-size: 12.5px; color: var(--wp-danger);">
                                <input type="checkbox" name="remove_featured_image" value="1"> Hapus gambar ini
                            </label>
                        </div>
                    <?php endif; ?>
                    <div class="wp-field" style="margin-bottom: 0;">
                        <input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp,image/gif" class="wp-input">
                        <div class="wp-help">Format JPG, PNG, WebP, atau GIF. Maksimal <?= e(max_upload_label()) ?>.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
function wrapText(openTag, closeTag) {
  var ta = document.getElementById('art_content');
  if (!ta) return;
  var start = ta.selectionStart, end = ta.selectionEnd;
  var selected = ta.value.substring(start, end) || 'Teks di sini';
  ta.value = ta.value.substring(0, start) + openTag + selected + closeTag + ta.value.substring(end);
  ta.focus();
}

(function () {
  var isEdit = <?= $isEdit ? 'true' : 'false' ?>;
  var titleEl = document.getElementById('art_title');
  var slugEl = document.getElementById('art_slug');
  var excerptEl = document.getElementById('art_excerpt');
  var metaTitleEl = document.getElementById('meta_title');
  var metaDescEl = document.getElementById('meta_description');
  var pUrl = document.getElementById('seo_preview_url');
  var pTitle = document.getElementById('seo_preview_title');
  var pDesc = document.getElementById('seo_preview_desc');
  var cTitle = document.getElementById('meta_title_count');
  var cDesc = document.getElementById('meta_desc_count');
  var baseUrl = <?= json_encode($baseArticleUrl) ?>;
  var siteName = <?= json_encode($siteName) ?>;
  var slugTouched = isEdit && slugEl.value.trim() !== '';

  function toSlug(str) {
    return str.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
  }

  function refreshSeoPreview() {
    var slug = slugEl.value.trim() || toSlug(titleEl.value) || 'judul-artikel-anda';
    var mTitle = metaTitleEl.value.trim() || (titleEl.value.trim() ? titleEl.value.trim() + ' — ' + siteName : 'Judul Artikel Anda — ' + siteName);
    var mDesc = metaDescEl.value.trim() || excerptEl.value.trim() || 'Cuplikan deskripsi artikel Anda di hasil pencarian Google akan muncul di sini.';

    pUrl.textContent = baseUrl + slug;
    pTitle.textContent = mTitle;
    pDesc.textContent = mDesc;

    var tLen = metaTitleEl.value.trim().length;
    cTitle.textContent = tLen + ' / 60';
    cTitle.className = 'yoast-counter ' + (tLen > 60 ? 'warn' : (tLen >= 30 ? 'good' : ''));

    var dLen = metaDescEl.value.trim().length;
    cDesc.textContent = dLen + ' / 160';
    cDesc.className = 'yoast-counter ' + (dLen > 160 ? 'warn' : (dLen >= 70 ? 'good' : ''));
  }

  slugEl.addEventListener('input', function () { slugTouched = true; refreshSeoPreview(); });
  titleEl.addEventListener('input', function () {
    if (!slugTouched) slugEl.value = toSlug(titleEl.value);
    refreshSeoPreview();
  });
  excerptEl.addEventListener('input', refreshSeoPreview);
  metaTitleEl.addEventListener('input', refreshSeoPreview);
  metaDescEl.addEventListener('input', refreshSeoPreview);
  refreshSeoPreview();
})();
</script>

<?php admin_footer(); ?>

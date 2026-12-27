<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

$id = (int) (input_string($_GET, 'id') ?: input_string($_POST, 'id'));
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

$categories = db()->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (post_exceeds_server_limit()) {
        $error = 'Artikel belum tersimpan karena ukuran file terlalu besar. Maksimal ' . max_upload_label() . '. Tekan tombol Kembali di browser agar tulisan Anda tidak hilang, lalu pilih gambar yang lebih kecil.';
    } else {
        $title = input_string($_POST, 'title');
        $rawSlug = input_string($_POST, 'slug');
        $categoryId = (int) input_string($_POST, 'category_id');
        if (!in_array($categoryId, array_map('intval', array_column($categories, 'id')), true)) {
            $categoryId = 0; // kategorinya bisa saja baru dihapus di tab lain
        }
        $excerpt = input_string($_POST, 'excerpt');
        $content = input_string($_POST, 'content');
        $status = input_string($_POST, 'status');
        if (!in_array($status, ['draft', 'published'], true)) {
            $status = 'draft';
        }
        $metaTitle = input_string($_POST, 'meta_title');
        $metaDesc = input_string($_POST, 'meta_description');
        $oldImage = (string) $article['featured_image'];
        $featuredImage = !empty($_POST['remove_featured_image']) ? '' : $oldImage;

        // Upload paling akhir, agar validasi yang gagal tidak meninggalkan file yatim di uploads/
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $error = 'Artikel belum tersimpan karena sesi login sempat berganti. Tulisan Anda masih ada di bawah, silakan simpan sekali lagi.';
        } elseif ($title === '') {
            $error = 'Judul artikel wajib diisi.';
        } elseif ($status === 'published' && $content === '') {
            $error = 'Artikel belum tersimpan karena isinya masih kosong. Tulis isinya dulu, atau pilih status Draft.';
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

$siteName = get_setting('site_name', 'Company Profile');
$siteFavicon = get_setting('site_favicon');
$baseArticleUrl = site_url('/artikel/');

admin_header($isEdit ? 'Edit Artikel' : 'Tambah Artikel', $isEdit ? 'articles' : 'article-form');
admin_page_head(
    $isEdit ? 'Edit Artikel' : 'Tambah Artikel',
    $isEdit ? ['Tambah Artikel' => url_path('/admin/article-form.php')] : [],
    $error !== '' ? ['message' => $error, 'type' => 'error'] : flash_get('admin_article_form')
);
?>

<form method="POST" action="<?= e(url_path('/admin/article-form.php' . ($isEdit ? '?id=' . $id : ''))) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="wp-editor-grid">
        <!-- KOLOM KIRI: Judul + Permalink, Konten, Ringkasan, Kotak SEO -->
        <div>
            <div id="titlediv">
                <label for="art_title" class="screen-reader-text">Judul artikel</label>
                <input type="text" id="art_title" name="title" class="wp-input wp-title-input" required placeholder="Tambahkan judul" value="<?= e($article['title']) ?>">
                <div class="wp-permalink">
                    <label for="art_slug">Permalink:</label>
                    <span><?= e($baseArticleUrl) ?></span>
                    <input type="text" id="art_slug" name="slug" class="wp-input" placeholder="otomatis-dari-judul" value="<?= e($article['slug']) ?>">
                    <?php if ($isEdit && $article['status'] === 'published'): ?>
                        <a href="<?= e(url_path('/artikel/' . $article['slug'])) ?>" target="_blank" rel="noopener">Lihat Artikel</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="wp-editor-box">
                <label for="art_content" class="screen-reader-text">Isi artikel</label>
                <div class="wp-toolbar">
                    <button type="button" onclick="wrapText('<strong>', '</strong>')">Bold</button>
                    <button type="button" onclick="wrapText('<em>', '</em>')">Italic</button>
                    <button type="button" onclick="wrapText('<h2>', '</h2>')">Subjudul H2</button>
                    <button type="button" onclick="wrapText('<h3>', '</h3>')">Subjudul H3</button>
                    <button type="button" onclick="wrapText('<ul>\n  <li>', '</li>\n</ul>', '</li>\n  <li>')">Daftar Bullet</button>
                    <button type="button" onclick="wrapText('<a href=&quot;https://&quot;>', '</a>')">Link</button>
                </div>
                <textarea id="art_content" name="content" rows="18" class="wp-textarea" placeholder="Tulis isi artikel di sini. Boleh teks biasa (pisahkan paragraf dengan Enter 2x) atau HTML dasar..."><?= e($article['content']) ?></textarea>
            </div>

            <section class="wp-card is-collapsible">
                <div class="wp-card-header"><h2>Ringkasan</h2></div>
                <div class="wp-card-body">
                    <label for="art_excerpt" class="screen-reader-text">Ringkasan artikel</label>
                    <textarea id="art_excerpt" name="excerpt" rows="2" class="wp-textarea"><?= e($article['excerpt']) ?></textarea>
                    <div class="wp-help">1–2 kalimat yang tampil di kartu daftar artikel.</div>
                </div>
            </section>

            <!-- KOTAK SEO ALA YOAST -->
            <section class="wp-card is-collapsible">
                <div class="wp-card-header"><h2>SEO (Preview Google)</h2></div>
                <div class="wp-card-body">
                    <div class="yoast-preview">
                        <div class="yoast-site">
                            <span class="yoast-favicon">
                                <?php if ($siteFavicon !== ''): ?>
                                    <img src="<?= e(url_path('/' . ltrim($siteFavicon, '/'))) ?>" alt="">
                                <?php else: ?>
                                    <?= e(mb_strtoupper(mb_substr($siteName, 0, 1))) ?>
                                <?php endif; ?>
                            </span>
                            <div>
                                <div class="yoast-site-name"><?= e($siteName) ?></div>
                                <div class="yoast-url" id="seo_preview_url"><?= e($baseArticleUrl . ($article['slug'] ?: 'judul-artikel-anda')) ?></div>
                            </div>
                        </div>
                        <div class="yoast-title" id="seo_preview_title"></div>
                        <div class="yoast-desc" id="seo_preview_desc"></div>
                    </div>

                    <div class="wp-field">
                        <label for="meta_title">Meta Title</label>
                        <input type="text" id="meta_title" name="meta_title" class="wp-input" maxlength="120" placeholder="Idealnya 30–60 karakter" value="<?= e($article['meta_title']) ?>">
                        <div class="yoast-meter" id="meta_title_meter"><div class="yoast-bar"><span></span></div><span class="yoast-counter"></span></div>
                    </div>

                    <div class="wp-field">
                        <label for="meta_description">Meta Description</label>
                        <textarea id="meta_description" name="meta_description" rows="3" class="wp-textarea" maxlength="260" placeholder="Ringkasan menarik agar orang tertarik mengklik di Google (idealnya 70–155 karakter)"><?= e($article['meta_description']) ?></textarea>
                        <div class="yoast-meter" id="meta_desc_meter"><div class="yoast-bar"><span></span></div><span class="yoast-counter"></span></div>
                    </div>
                    <div class="wp-help">Opsional. Jika kosong, otomatis memakai judul dan ringkasan artikel.</div>
                </div>
            </section>
        </div>

        <!-- KOLOM KANAN: Publish, Kategori, Featured Image -->
        <div>
            <section class="wp-card is-collapsible">
                <div class="wp-card-header"><h2>Publish</h2></div>
                <div class="wp-card-body">
                    <div class="wp-field">
                        <label for="art_status">Status</label>
                        <select id="art_status" name="status" class="wp-select">
                            <option value="published" <?= $article['status'] === 'published' ? 'selected' : '' ?>>Published (tayang di website)</option>
                            <option value="draft" <?= $article['status'] === 'draft' ? 'selected' : '' ?>>Draft (belum tayang)</option>
                        </select>
                    </div>
                </div>
                <div class="wp-card-footer">
                    <button type="submit" class="wp-btn wp-btn-primary"><?= $isEdit ? 'Update Artikel' : 'Simpan Artikel' ?></button>
                </div>
            </section>

            <section class="wp-card is-collapsible">
                <div class="wp-card-header"><h2>Kategori</h2></div>
                <div class="wp-card-body">
                    <div class="wp-checklist" role="radiogroup" aria-label="Kategori artikel">
                        <?php foreach (array_merge([['id' => 0, 'name' => 'Tanpa Kategori']], $categories) as $cat): ?>
                            <label>
                                <input type="radio" name="category_id" value="<?= (int) $cat['id'] ?>" <?= (int) $article['category_id'] === (int) $cat['id'] ? 'checked' : '' ?>>
                                <?= e($cat['name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="wp-help"><a href="<?= e(url_path('/admin/categories.php')) ?>" target="_blank" rel="noopener">Kelola kategori</a></div>
                </div>
            </section>

            <section class="wp-card is-collapsible">
                <div class="wp-card-header"><h2>Featured Image</h2></div>
                <div class="wp-card-body">
                    <?php if (!empty($article['featured_image'])): ?>
                        <img src="<?= e(url_path('/' . ltrim((string) $article['featured_image'], '/'))) ?>" alt="Featured image saat ini" class="wp-featured-image">
                        <label class="wp-remove-image">
                            <input type="checkbox" name="remove_featured_image" value="1"> Hapus gambar ini
                        </label>
                    <?php endif; ?>
                    <label for="featured_image" class="screen-reader-text">Pilih featured image</label>
                    <input type="file" id="featured_image" name="featured_image" accept="image/jpeg,image/png,image/webp,image/gif" class="wp-input">
                    <div class="wp-help">Format JPG, PNG, WebP, atau GIF. Maksimal <?= e(max_upload_label()) ?>.</div>
                </div>
            </section>
        </div>
    </div>
</form>

<script>
function wrapText(openTag, closeTag, lineSeparator) {
  var ta = document.getElementById('art_content');
  if (!ta) return;
  var start = ta.selectionStart, end = ta.selectionEnd;
  var selected = ta.value.substring(start, end) || 'Teks di sini';
  if (lineSeparator) selected = selected.trim().split(/\s*\n\s*/).join(lineSeparator);
  ta.setRangeText(openTag + selected + closeTag, start, end, 'end');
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
  var baseUrl = <?= json_encode($baseArticleUrl, JSON_HEX_TAG) ?>;
  var siteName = <?= json_encode($siteName, JSON_HEX_TAG) ?>;
  var slugTouched = isEdit && slugEl.value.trim() !== '';

  function toSlug(str) {
    return str.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
  }

  function updateMeter(id, length, min, max) {
    var meter = document.getElementById(id);
    var state = length === 0 ? '' : (length > max ? 'bad' : (length < min ? 'warn' : 'good'));
    var note = { '': '', bad: ' · Terlalu panjang', warn: ' · Terlalu pendek', good: ' · Pas' }[state];
    meter.className = 'yoast-meter ' + state;
    meter.querySelector('.yoast-bar span').style.width = Math.min(100, length / max * 100) + '%';
    meter.querySelector('.yoast-counter').textContent = length + ' / ' + max + note;
  }

  function refreshSeoPreview() {
    var slug = slugEl.value.trim() || toSlug(titleEl.value) || 'judul-artikel-anda';
    var mTitle = metaTitleEl.value.trim() || (titleEl.value.trim() ? titleEl.value.trim() + ' — ' + siteName : 'Judul Artikel Anda — ' + siteName);
    var mDesc = metaDescEl.value.trim() || excerptEl.value.trim() || 'Cuplikan deskripsi artikel Anda di hasil pencarian Google akan muncul di sini.';

    pUrl.textContent = baseUrl + slug;
    pTitle.textContent = mTitle;
    pDesc.textContent = mDesc;

    updateMeter('meta_title_meter', metaTitleEl.value.trim().length, 30, 60);
    updateMeter('meta_desc_meter', metaDescEl.value.trim().length, 70, 155);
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

  // Sesi login bisa habis saat menulis lama. Sapa server berkala, dan ambil token terbaru sebelum menyimpan agar tulisan tidak hilang
  var form = titleEl.form;
  var contentEl = document.getElementById('art_content');
  var unsaved = <?= $error !== '' ? 'true' : 'false' ?>;
  var saving = false;
  function refreshToken() {
    return fetch(form.action, { redirect: 'error' }).then(function (res) { return res.text(); }).then(function (html) {
      form.csrf_token.value = new DOMParser().parseFromString(html, 'text/html').querySelector('[name="csrf_token"]').value;
    });
  }
  setInterval(function () { refreshToken().catch(function () {}); }, 5 * 60 * 1000);
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (saving) return; // tombol ditekan dua kali
    saving = true;
    setTimeout(function () { saving = false; }, 30000);
    refreshToken().then(function () { form.submit(); }, function () {
      saving = false;
      alert('Artikel BELUM tersimpan karena sesi login habis atau internet terputus.\n\nTulisan Anda masih aman di halaman ini. Login lagi di tab baru, lalu kembali ke sini dan simpan sekali lagi.');
    });
  });
  window.addEventListener('pageshow', function () { saving = false; }); // kembali ke halaman ini lewat tombol Back
  window.addEventListener('beforeunload', function (e) {
    if (!saving && (unsaved || contentEl.value !== contentEl.defaultValue)) e.preventDefault();
  });
})();
</script>

<?php admin_footer(); ?>

<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('admin_cats', 'Token keamanan tidak valid.', 'error');
    } else {
        $action = input_string($_POST, 'action');
        $name = input_string($_POST, 'name');
        if ($action === 'add') {
            if ($name === '') {
                flash_set('admin_cats', 'Nama kategori tidak boleh kosong.', 'error');
            } else {
                $slug = unique_slug('categories', $name);
                $stmt = db()->prepare('INSERT INTO categories (name, slug) VALUES (?, ?)');
                $stmt->execute([$name, $slug]);
                flash_set('admin_cats', 'Kategori "' . $name . '" berhasil ditambahkan.');
            }
        } elseif ($action === 'update') {
            $id = (int) input_string($_POST, 'id');
            if ($name === '') {
                flash_set('admin_cats', 'Nama kategori tidak boleh kosong.', 'error');
                header('Location: ' . url_path('/admin/categories.php?edit=' . $id));
                exit;
            }
            $slug = unique_slug('categories', input_string($_POST, 'slug') ?: $name, $id);
            $stmt = db()->prepare('UPDATE categories SET name = ?, slug = ? WHERE id = ?');
            $stmt->execute([$name, $slug, $id]);
            flash_set('admin_cats', 'Kategori "' . $name . '" berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = db()->prepare('DELETE FROM categories WHERE id = ?');
                $stmt->execute([$id]);
                flash_set('admin_cats', 'Kategori berhasil dihapus.');
            }
        }
    }
    header('Location: ' . url_path('/admin/categories.php'));
    exit;
}

$categories = db()->query("
    SELECT c.*, COUNT(a.id) AS article_count
    FROM categories c
    LEFT JOIN articles a ON a.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name ASC
")->fetchAll();

$editId = (int) input_string($_GET, 'edit');
$editing = null;
foreach ($categories as $cat) {
    if ((int) $cat['id'] === $editId) {
        $editing = $cat;
    }
}

$flash = flash_get('admin_cats');
admin_header('Kategori', 'categories');
?>

<div class="wp-page-head">
    <h1>Kategori Artikel</h1>
</div>

<?php if ($flash): ?>
    <div class="wp-notice <?= $flash['type'] === 'error' ? 'wp-notice-error' : '' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="wp-two-col">
    <div class="wp-card">
        <div class="wp-card-header"><?= $editing ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></div>
        <div class="wp-card-body">
            <form method="POST" action="<?= e(url_path('/admin/categories.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
                <?php if ($editing): ?>
                    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
                <?php endif; ?>
                <div class="wp-field">
                    <label for="cat_name">Nama Kategori *</label>
                    <input type="text" id="cat_name" name="name" class="wp-input" required placeholder="Contoh: Berita Perusahaan" value="<?= e($editing['name'] ?? '') ?>">
                    <?php if (!$editing): ?>
                        <div class="wp-help">Slug URL akan dibuat otomatis dari nama kategori.</div>
                    <?php endif; ?>
                </div>
                <?php if ($editing): ?>
                    <div class="wp-field">
                        <label for="cat_slug">Slug URL</label>
                        <input type="text" id="cat_slug" name="slug" class="wp-input" value="<?= e($editing['slug']) ?>">
                        <div class="wp-help">Kosongkan agar dibuat dari nama. Jika slug diubah, link kategori lama yang sudah dibagikan tidak akan menampilkan artikel lagi.</div>
                    </div>
                <?php endif; ?>
                <button type="submit" class="wp-btn wp-btn-primary"><?= $editing ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
                <?php if ($editing): ?>
                    <a href="<?= e(url_path('/admin/categories.php')) ?>" class="wp-btn">Batal</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="wp-card">
        <div class="wp-card-header">Daftar Kategori</div>
        <div class="wp-card-body" style="padding: 0;">
            <table class="wp-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Slug</th>
                        <th>Jumlah Artikel</th>
                        <th style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr><td colspan="4">Belum ada kategori.</td></tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><strong><?= e($cat['name']) ?></strong></td>
                                <td><code><?= e($cat['slug']) ?></code></td>
                                <td><?= (int) $cat['article_count'] ?></td>
                                <td>
                                    <div style="display: flex; gap: 6px;">
                                        <a href="<?= e(url_path('/admin/categories.php?edit=' . (int) $cat['id'])) ?>" class="wp-btn wp-btn-sm">Edit</a>
                                        <form method="POST" action="<?= e(url_path('/admin/categories.php')) ?>" onsubmit="return confirm('Hapus kategori ini? Artikel di dalamnya tidak ikut terhapus.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                            <button type="submit" class="wp-btn wp-btn-danger wp-btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php admin_footer(); ?>

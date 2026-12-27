<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('admin_cats', 'Token keamanan tidak valid.', 'error');
    } else {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'add') {
            $name = trim((string) ($_POST['name'] ?? ''));
            if ($name === '') {
                flash_set('admin_cats', 'Nama kategori tidak boleh kosong.', 'error');
            } else {
                $slug = unique_slug('categories', $name);
                $stmt = db()->prepare('INSERT INTO categories (name, slug) VALUES (?, ?)');
                $stmt->execute([$name, $slug]);
                flash_set('admin_cats', 'Kategori "' . $name . '" berhasil ditambahkan.');
            }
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
        <div class="wp-card-header">Tambah Kategori Baru</div>
        <div class="wp-card-body">
            <form method="POST" action="<?= e(url_path('/admin/categories.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="wp-field">
                    <label for="cat_name">Nama Kategori *</label>
                    <input type="text" id="cat_name" name="name" class="wp-input" required placeholder="Contoh: Berita Perusahaan">
                    <div class="wp-help">Slug URL akan dibuat otomatis dari nama kategori.</div>
                </div>
                <button type="submit" class="wp-btn wp-btn-primary">Tambah Kategori</button>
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
                        <th style="width: 90px;">Aksi</th>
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
                                    <form method="POST" action="<?= e(url_path('/admin/categories.php')) ?>" onsubmit="return confirm('Hapus kategori ini? Artikel di dalamnya tidak ikut terhapus.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                        <button type="submit" class="wp-btn wp-btn-danger wp-btn-sm">Hapus</button>
                                    </form>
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

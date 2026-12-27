<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

// Hapus artikel via POST + CSRF
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (verify_csrf($_POST['csrf_token'] ?? null)) {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $imageStmt = db()->prepare('SELECT featured_image FROM articles WHERE id = ?');
            $imageStmt->execute([$id]);
            $featuredImage = (string) $imageStmt->fetchColumn();

            $stmt = db()->prepare('DELETE FROM articles WHERE id = ?');
            $stmt->execute([$id]);
            delete_upload($featuredImage);
            flash_set('admin_articles', 'Artikel berhasil dihapus.');
        }
    } else {
        flash_set('admin_articles', 'Token keamanan tidak valid.', 'error');
    }
    header('Location: ' . url_path('/admin/articles.php'));
    exit;
}

$statusFilter = (string) ($_GET['status'] ?? 'all');
if (!in_array($statusFilter, ['all', 'published', 'draft'], true)) {
    $statusFilter = 'all';
}

$allCount = (int) db()->query('SELECT COUNT(*) FROM articles')->fetchColumn();
$pubCount = (int) db()->query("SELECT COUNT(*) FROM articles WHERE status = 'published'")->fetchColumn();
$draftCount = (int) db()->query("SELECT COUNT(*) FROM articles WHERE status = 'draft'")->fetchColumn();

if ($statusFilter === 'all') {
    $articles = db()->query("
        SELECT a.*, c.name AS category_name
        FROM articles a
        LEFT JOIN categories c ON c.id = a.category_id
        ORDER BY a.created_at DESC
    ")->fetchAll();
} else {
    $stmt = db()->prepare("
        SELECT a.*, c.name AS category_name
        FROM articles a
        LEFT JOIN categories c ON c.id = a.category_id
        WHERE a.status = ?
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$statusFilter]);
    $articles = $stmt->fetchAll();
}

$flash = flash_get('admin_articles');
admin_header('Artikel', 'articles');
?>

<div class="wp-page-head">
    <h1>Artikel</h1>
    <a href="<?= e(url_path('/admin/article-form.php')) ?>" class="wp-btn wp-btn-primary">+ Tambah Artikel</a>
</div>

<?php if ($flash): ?>
    <div class="wp-notice <?= $flash['type'] === 'error' ? 'wp-notice-error' : '' ?>">
        <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<div class="wp-tabs">
    <a href="<?= e(url_path('/admin/articles.php')) ?>" class="<?= $statusFilter === 'all' ? 'active' : '' ?>">Semua (<?= $allCount ?>)</a>
    <a href="<?= e(url_path('/admin/articles.php?status=published')) ?>" class="<?= $statusFilter === 'published' ? 'active' : '' ?>">Published (<?= $pubCount ?>)</a>
    <a href="<?= e(url_path('/admin/articles.php?status=draft')) ?>" class="<?= $statusFilter === 'draft' ? 'active' : '' ?>">Draft (<?= $draftCount ?>)</a>
</div>

<div class="wp-card">
    <div class="wp-card-body" style="padding: 0; overflow-x: auto;">
        <table class="wp-table">
            <thead>
                <tr>
                    <th>Judul Artikel</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th style="width: 190px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($articles)): ?>
                    <tr><td colspan="5">Belum ada artikel pada filter ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($articles as $art): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url_path('/admin/article-form.php?id=' . (int) $art['id'])) ?>">
                                    <strong><?= e($art['title']) ?></strong>
                                </a>
                                <div class="wp-help">/artikel/<?= e($art['slug']) ?></div>
                            </td>
                            <td><?= e($art['category_name'] ?: '-') ?></td>
                            <td>
                                <span class="wp-badge <?= $art['status'] === 'published' ? 'wp-badge-published' : 'wp-badge-draft' ?>">
                                    <?= $art['status'] === 'published' ? 'Published' : 'Draft' ?>
                                </span>
                            </td>
                            <td><?= e(format_date_id($art['published_at'] ?: $art['created_at'])) ?></td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <a href="<?= e(url_path('/admin/article-form.php?id=' . (int) $art['id'])) ?>" class="wp-btn wp-btn-sm">Edit</a>
                                    <?php if ($art['status'] === 'published'): ?>
                                        <a href="<?= e(url_path('/artikel/' . $art['slug'])) ?>" target="_blank" rel="noopener" class="wp-btn wp-btn-sm">Lihat</a>
                                    <?php endif; ?>
                                    <form method="POST" action="<?= e(url_path('/admin/articles.php')) ?>" onsubmit="return confirm('Hapus artikel ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $art['id'] ?>">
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

<?php admin_footer(); ?>

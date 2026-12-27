<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

$statusFilter = input_string($_GET, 'status');
if (!in_array($statusFilter, ['published', 'draft'], true)) {
    $statusFilter = 'all';
}
$listUrl = url_path('/admin/articles.php' . ($statusFilter !== 'all' ? '?status=' . $statusFilter : ''));

// Hapus artikel via POST + CSRF
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (verify_csrf($_POST['csrf_token'] ?? null)) {
        $id = (int) input_string($_POST, 'id');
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
    header('Location: ' . $listUrl);
    exit;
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

admin_header('Artikel', 'articles');
admin_page_head('Artikel', ['Tambah Artikel' => url_path('/admin/article-form.php')], flash_get('admin_articles'));

$filters = [
    'all'       => ['Semua', $allCount, '/admin/articles.php'],
    'published' => ['Published', $pubCount, '/admin/articles.php?status=published'],
    'draft'     => ['Draft', $draftCount, '/admin/articles.php?status=draft'],
];
?>

<ul class="wp-tabs">
    <?php foreach ($filters as $key => [$label, $count, $path]): ?>
        <li><a href="<?= e(url_path($path)) ?>" <?= $key === $statusFilter ? 'aria-current="page"' : '' ?>><?= e($label) ?></a> (<?= $count ?>)</li>
    <?php endforeach; ?>
</ul>

<div class="wp-table-wrap">
    <table class="wp-table">
        <thead>
            <tr>
                <th>Judul</th>
                <th style="width: 170px;">Kategori</th>
                <th style="width: 110px;">Status</th>
                <th style="width: 150px;">Tanggal</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($articles)): ?>
                <tr><td colspan="4">Belum ada artikel pada filter ini.</td></tr>
            <?php else: ?>
                <?php foreach ($articles as $art): ?>
                    <?php $editUrl = url_path('/admin/article-form.php?id=' . (int) $art['id']); ?>
                    <tr>
                        <td>
                            <a href="<?= e($editUrl) ?>" class="row-title"><?= e($art['title']) ?></a>
                            <div class="wp-help">/artikel/<?= e($art['slug']) ?></div>
                            <ul class="row-actions">
                                <li><a href="<?= e($editUrl) ?>">Edit</a></li>
                                <li>
                                    <form method="POST" action="<?= e($listUrl) ?>" onsubmit="return confirm('Hapus artikel ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $art['id'] ?>">
                                        <button type="submit" class="wp-btn-danger">Hapus</button>
                                    </form>
                                </li>
                                <?php if ($art['status'] === 'published'): ?>
                                    <li><a href="<?= e(url_path('/artikel/' . $art['slug'])) ?>" target="_blank" rel="noopener">Lihat</a></li>
                                <?php endif; ?>
                            </ul>
                        </td>
                        <td><?= e($art['category_name'] ?: '—') ?></td>
                        <td>
                            <span class="wp-badge <?= $art['status'] === 'published' ? 'wp-badge-published' : 'wp-badge-draft' ?>">
                                <?= $art['status'] === 'published' ? 'Published' : 'Draft' ?>
                            </span>
                        </td>
                        <td><?= e(format_date_id($art['published_at'] ?: $art['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php admin_footer(); ?>

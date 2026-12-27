<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

$publishedCount = (int) db()->query("SELECT COUNT(*) FROM articles WHERE status = 'published'")->fetchColumn();
$draftCount = (int) db()->query("SELECT COUNT(*) FROM articles WHERE status = 'draft'")->fetchColumn();
$categoryCount = (int) db()->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$unreadCount = (int) db()->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

$recentArticles = db()->query("
    SELECT a.id, a.title, a.status, a.created_at, c.name AS category_name
    FROM articles a
    LEFT JOIN categories c ON c.id = a.category_id
    ORDER BY a.created_at DESC
    LIMIT 5
")->fetchAll();

$recentMessages = db()->query("
    SELECT * FROM contact_messages
    ORDER BY created_at DESC
    LIMIT 5
")->fetchAll();

admin_header('Dashboard', 'dashboard');
?>

<div class="wp-page-head">
    <h1>Dashboard</h1>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="<?= e(url_path('/admin/article-form.php')) ?>" class="wp-btn wp-btn-primary">+ Tulis Artikel Baru</a>
        <a href="<?= e(url_path('/admin/settings.php')) ?>" class="wp-btn">Pengaturan & Script</a>
    </div>
</div>

<div class="wp-stats">
    <div class="wp-stat">
        <div class="wp-stat-label">Artikel Published</div>
        <div class="wp-stat-val"><?= $publishedCount ?></div>
    </div>
    <div class="wp-stat">
        <div class="wp-stat-label">Artikel Draft</div>
        <div class="wp-stat-val"><?= $draftCount ?></div>
    </div>
    <div class="wp-stat">
        <div class="wp-stat-label">Total Kategori</div>
        <div class="wp-stat-val"><?= $categoryCount ?></div>
    </div>
    <div class="wp-stat">
        <div class="wp-stat-label">Pesan Belum Dibaca</div>
        <div class="wp-stat-val" style="color: <?= $unreadCount > 0 ? 'var(--wp-accent)' : 'inherit' ?>;"><?= $unreadCount ?></div>
    </div>
</div>

<div class="wp-card">
    <div class="wp-card-header">
        <span>Artikel Terbaru</span>
        <a href="<?= e(url_path('/admin/articles.php')) ?>" style="font-size: 12.5px; font-weight: 500;">Lihat Semua →</a>
    </div>
    <div class="wp-card-body" style="padding: 0;">
        <table class="wp-table">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentArticles)): ?>
                    <tr><td colspan="4">Belum ada artikel.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentArticles as $a): ?>
                        <tr>
                            <td><a href="<?= e(url_path('/admin/article-form.php?id=' . (int) $a['id'])) ?>"><strong><?= e($a['title']) ?></strong></a></td>
                            <td><?= e($a['category_name'] ?: '-') ?></td>
                            <td>
                                <span class="wp-badge <?= $a['status'] === 'published' ? 'wp-badge-published' : 'wp-badge-draft' ?>">
                                    <?= $a['status'] === 'published' ? 'Published' : 'Draft' ?>
                                </span>
                            </td>
                            <td><?= e(format_date_id($a['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="wp-card">
    <div class="wp-card-header">
        <span>Pesan Masuk Terbaru</span>
        <a href="<?= e(url_path('/admin/inbox.php')) ?>" style="font-size: 12.5px; font-weight: 500;">Buka Inbox →</a>
    </div>
    <div class="wp-card-body" style="padding: 0;">
        <table class="wp-table">
            <thead>
                <tr>
                    <th>Pengirim</th>
                    <th>Kontak</th>
                    <th>Pesan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentMessages)): ?>
                    <tr><td colspan="4">Belum ada pesan masuk.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentMessages as $m): ?>
                        <tr class="<?= (int) $m['is_read'] === 0 ? 'is-unread' : '' ?>">
                            <td><strong><?= e($m['name']) ?></strong></td>
                            <td><?= e($m['contact']) ?></td>
                            <td><?= e(mb_substr((string) $m['message'], 0, 80)) ?><?= mb_strlen((string) $m['message']) > 80 ? '...' : '' ?></td>
                            <td>
                                <span class="wp-badge <?= (int) $m['is_read'] === 0 ? 'wp-badge-unread' : 'wp-badge-read' ?>">
                                    <?= (int) $m['is_read'] === 0 ? 'Belum Dibaca' : 'Dibaca' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_footer(); ?>

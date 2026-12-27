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
    SELECT id, title, status, created_at
    FROM articles
    ORDER BY created_at DESC
    LIMIT 5
")->fetchAll();

$recentMessages = db()->query("
    SELECT * FROM contact_messages
    ORDER BY created_at DESC
    LIMIT 5
")->fetchAll();

admin_header('Dashboard', 'dashboard');
admin_page_head('Dashboard', ['Tambah Artikel' => url_path('/admin/article-form.php')]);
?>

<div class="wp-dashboard">
    <section class="wp-card is-collapsible">
        <div class="wp-card-header"><h2>Sekilas</h2></div>
        <div class="wp-card-body">
            <ul class="wp-glance">
                <li><a href="<?= e(url_path('/admin/articles.php?status=published')) ?>"><?= admin_icon('articles') ?> <?= $publishedCount ?> Artikel tayang</a></li>
                <li><a href="<?= e(url_path('/admin/articles.php?status=draft')) ?>"><?= admin_icon('articles') ?> <?= $draftCount ?> Artikel draft</a></li>
                <li><a href="<?= e(url_path('/admin/categories.php')) ?>"><?= admin_icon('category') ?> <?= $categoryCount ?> Kategori</a></li>
                <li><a href="<?= e(url_path('/admin/inbox.php?filter=unread')) ?>"><?= admin_icon('inbox') ?> <?= $unreadCount ?> Pesan belum dibaca</a></li>
            </ul>
        </div>
    </section>

    <section class="wp-card is-collapsible">
        <div class="wp-card-header"><h2>Aktivitas</h2></div>
        <div class="wp-card-body wp-activity">
            <div class="wp-activity-section">
                <h3>Artikel Terbaru</h3>
                <?php if (empty($recentArticles)): ?>
                    <p>Belum ada artikel.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($recentArticles as $a): ?>
                            <li>
                                <span class="wp-activity-date"><?= e(format_date_id($a['created_at'])) ?></span>
                                <div>
                                    <a href="<?= e(url_path('/admin/article-form.php?id=' . (int) $a['id'])) ?>"><?= e($a['title']) ?></a>
                                    <?php if ($a['status'] === 'draft'): ?><span class="wp-badge wp-badge-draft">Draft</span><?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <div class="wp-activity-section">
                <h3>Pesan Terbaru</h3>
                <?php if (empty($recentMessages)): ?>
                    <p>Belum ada pesan masuk.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($recentMessages as $m): ?>
                            <li>
                                <span class="wp-activity-date"><?= e(format_date_id($m['created_at'])) ?></span>
                                <div>
                                    <?php if ((int) $m['is_read'] === 0): ?>
                                        <strong><?= e($m['name']) ?></strong> <span class="wp-badge wp-badge-unread">Belum dibaca</span>
                                    <?php else: ?>
                                        <?= e($m['name']) ?>
                                    <?php endif; ?>
                                    <div class="wp-help"><?= e(mb_strimwidth((string) $m['message'], 0, 90, '...', 'UTF-8')) ?></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <a href="<?= e(url_path('/admin/inbox.php')) ?>">Buka semua pesan</a>
            </div>
        </div>
    </section>
</div>

<?php admin_footer(); ?>

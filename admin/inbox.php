<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('admin_inbox', 'Token keamanan tidak valid.', 'error');
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        if ($action === 'toggle_read' && $id > 0) {
            $newState = (int) ($_POST['is_read'] ?? 1) === 1 ? 1 : 0;
            $stmt = db()->prepare('UPDATE contact_messages SET is_read = ? WHERE id = ?');
            $stmt->execute([$newState, $id]);
            flash_set('admin_inbox', $newState === 1 ? 'Pesan ditandai sudah dibaca.' : 'Pesan ditandai belum dibaca.');
        } elseif ($action === 'delete' && $id > 0) {
            $stmt = db()->prepare('DELETE FROM contact_messages WHERE id = ?');
            $stmt->execute([$id]);
            flash_set('admin_inbox', 'Pesan berhasil dihapus.');
        }
    }
    header('Location: ' . url_path('/admin/inbox.php'));
    exit;
}

$filter = (string) ($_GET['filter'] ?? 'all');
$allCount = (int) db()->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
$unreadCount = (int) db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();

if ($filter === 'unread') {
    $messages = db()->query('SELECT * FROM contact_messages WHERE is_read = 0 ORDER BY created_at DESC')->fetchAll();
} else {
    $messages = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
}

$flash = flash_get('admin_inbox');
admin_header('Pesan Masuk', 'inbox');
?>

<div class="wp-page-head">
    <h1>Inbox Form Kontak</h1>
</div>

<?php if ($flash): ?>
    <div class="wp-notice <?= $flash['type'] === 'error' ? 'wp-notice-error' : '' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="wp-tabs">
    <a href="<?= e(url_path('/admin/inbox.php')) ?>" class="<?= $filter !== 'unread' ? 'active' : '' ?>">Semua (<?= $allCount ?>)</a>
    <a href="<?= e(url_path('/admin/inbox.php?filter=unread')) ?>" class="<?= $filter === 'unread' ? 'active' : '' ?>">Belum Dibaca (<?= $unreadCount ?>)</a>
</div>

<div class="wp-card">
    <div class="wp-card-body" style="padding: 0; overflow-x: auto;">
        <table class="wp-table">
            <thead>
                <tr>
                    <th style="width: 170px;">Pengirim</th>
                    <th style="width: 190px;">Email / WhatsApp</th>
                    <th>Pesan</th>
                    <th style="width: 130px;">Tanggal</th>
                    <th style="width: 110px;">Status</th>
                    <th style="width: 190px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($messages)): ?>
                    <tr><td colspan="6">Belum ada pesan masuk.</td></tr>
                <?php else: ?>
                    <?php foreach ($messages as $m): ?>
                        <?php $isRead = (int) $m['is_read'] === 1; ?>
                        <tr class="<?= !$isRead ? 'is-unread' : '' ?>">
                            <td><strong><?= e($m['name']) ?></strong></td>
                            <td><?= e($m['contact']) ?></td>
                            <td style="white-space: pre-wrap;"><?= e($m['message']) ?></td>
                            <td>
                                <?= e(format_date_id($m['created_at'])) ?>
                                <div class="wp-help"><?= e(date('H:i', strtotime((string) $m['created_at']))) ?> WIB</div>
                            </td>
                            <td>
                                <span class="wp-badge <?= $isRead ? 'wp-badge-read' : 'wp-badge-unread' ?>">
                                    <?= $isRead ? 'Sudah Dibaca' : 'Belum Dibaca' ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <form method="POST" action="<?= e(url_path('/admin/inbox.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_read">
                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                        <input type="hidden" name="is_read" value="<?= $isRead ? 0 : 1 ?>">
                                        <button type="submit" class="wp-btn wp-btn-sm">
                                            <?= $isRead ? 'Tandai Belum Dibaca' : 'Tandai Dibaca' ?>
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= e(url_path('/admin/inbox.php')) ?>" onsubmit="return confirm('Hapus pesan ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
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

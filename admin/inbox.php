<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';
require_admin();
require_once __DIR__ . '/layout.php';

// Batas ini menjaga Inbox tetap bisa dibuka walau kebanjiran pesan spam
const INBOX_LIMIT = 500;

$filter = input_string($_GET, 'filter') === 'unread' ? 'unread' : 'all';
$listUrl = url_path('/admin/inbox.php' . ($filter === 'unread' ? '?filter=unread' : ''));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('admin_inbox', 'Token keamanan tidak valid.', 'error');
    } else {
        $action = input_string($_POST, 'action');
        $id = (int) input_string($_POST, 'id');
        if ($action === 'toggle_read' && $id > 0) {
            $newState = input_string($_POST, 'is_read') === '0' ? 0 : 1;
            $stmt = db()->prepare('UPDATE contact_messages SET is_read = ? WHERE id = ?');
            $stmt->execute([$newState, $id]);
            flash_set('admin_inbox', $newState === 1 ? 'Pesan ditandai sudah dibaca.' : 'Pesan ditandai belum dibaca.');
        } elseif ($action === 'delete' && $id > 0) {
            $stmt = db()->prepare('DELETE FROM contact_messages WHERE id = ?');
            $stmt->execute([$id]);
            flash_set('admin_inbox', 'Pesan berhasil dihapus.');
        }
    }
    header('Location: ' . $listUrl);
    exit;
}

$allCount = (int) db()->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
$unreadCount = (int) db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();

$messages = db()->query(
    'SELECT * FROM contact_messages ' . ($filter === 'unread' ? 'WHERE is_read = 0 ' : '') . 'ORDER BY created_at DESC, id DESC LIMIT ' . INBOX_LIMIT
)->fetchAll();

admin_header('Inbox', 'inbox');
admin_page_head('Inbox', [], flash_get('admin_inbox'));
?>

<ul class="wp-tabs">
    <li><a href="<?= e(url_path('/admin/inbox.php')) ?>" <?= $filter !== 'unread' ? 'aria-current="page"' : '' ?>>Semua</a> (<?= $allCount ?>)</li>
    <li><a href="<?= e(url_path('/admin/inbox.php?filter=unread')) ?>" <?= $filter === 'unread' ? 'aria-current="page"' : '' ?>>Belum Dibaca</a> (<?= $unreadCount ?>)</li>
</ul>

<?php if (count($messages) === INBOX_LIMIT): ?>
    <p>Hanya <?= INBOX_LIMIT ?> pesan terbaru yang ditampilkan. Hapus pesan yang tidak perlu agar pesan lama muncul.</p>
<?php endif; ?>

<div class="wp-table-wrap">
    <table class="wp-table">
        <thead>
            <tr>
                <th style="width: 220px;">Pengirim</th>
                <th>Pesan</th>
                <th style="width: 120px;">Status</th>
                <th style="width: 150px;">Tanggal</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($messages)): ?>
                <tr><td colspan="4">Belum ada pesan masuk.</td></tr>
            <?php else: ?>
                <?php foreach ($messages as $m): ?>
                    <?php $isRead = (int) $m['is_read'] === 1; ?>
                    <tr class="<?= !$isRead ? 'is-unread' : '' ?>">
                        <td>
                            <?= e($m['name']) ?>
                            <div class="wp-help"><?= e($m['contact']) ?></div>
                            <ul class="row-actions">
                                <li>
                                    <form method="POST" action="<?= e($listUrl) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_read">
                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                        <input type="hidden" name="is_read" value="<?= $isRead ? 0 : 1 ?>">
                                        <button type="submit" class="wp-btn-link"><?= $isRead ? 'Tandai Belum Dibaca' : 'Tandai Dibaca' ?></button>
                                    </form>
                                </li>
                                <li>
                                    <form method="POST" action="<?= e($listUrl) ?>" onsubmit="return confirm('Hapus pesan ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                        <button type="submit" class="wp-btn-danger">Hapus</button>
                                    </form>
                                </li>
                            </ul>
                        </td>
                        <td style="white-space: pre-wrap; overflow-wrap: anywhere;"><?= e($m['message']) ?></td>
                        <td>
                            <span class="wp-badge <?= $isRead ? 'wp-badge-read' : 'wp-badge-unread' ?>">
                                <?= $isRead ? 'Sudah Dibaca' : 'Belum Dibaca' ?>
                            </span>
                        </td>
                        <td>
                            <?= e(format_date_id($m['created_at'])) ?>
                            <div class="wp-help"><?= e(date('H:i', strtotime((string) $m['created_at']))) ?> WIB</div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php admin_footer(); ?>

<?php
/** Shared notifications page (all roles). Expects $ROLE and $me. */
if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    if ($action === 'read_all') {
        q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$me['id']]);
        flash('success', 'All notifications marked as read.');
    } elseif ($action === 'clear') {
        q('DELETE FROM notifications WHERE user_id = ?', [$me['id']]);
        flash('success', 'All notifications cleared.');
    } elseif ($action === 'delete') {
        q('DELETE FROM notifications WHERE id = ? AND user_id = ?', [(int)($_POST['id'] ?? 0), $me['id']]);
    } elseif ($action === 'read') {
        $n = q('SELECT link FROM notifications WHERE id = ? AND user_id = ?', [(int)($_POST['id'] ?? 0), $me['id']])->fetch();
        q('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [(int)($_POST['id'] ?? 0), $me['id']]);
        if ($n && $n['link'] && preg_match('#^(admin|organizer|participant)/[A-Za-z0-9_./?=&-]+$#', $n['link'])) {
            redirect($n['link']);
        }
    }
    redirect($ROLE . '/notifications.php');
}

$items = q('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100', [$me['id']])->fetchAll();
$pageTitle = 'Notifications';
require ROOT_PATH . '/includes/header.php';
?>
<div class="page-head"><h2>Notifications</h2>
    <?php if ($items): ?>
    <div class="d-flex gap-2">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-check-double me-1"></i> Mark all as read</button></form>
        <form method="post" class="js-confirm" data-title="Clear all notifications?" data-confirm="Clear all" data-color="#dc2626"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash me-1"></i> Clear all</button></form>
    </div>
    <?php endif; ?>
</div>
<div class="card">
    <?php foreach ($items as $n): ?>
        <div class="notif-row <?= $n['is_read'] ? '' : 'unread' ?>">
            <div class="ico"><i class="fa-solid fa-bell"></i></div>
            <div class="flex-grow-1">
                <div class="fw-semibold"><?= e($n['title']) ?></div>
                <div class="text-muted small"><?= e($n['message']) ?></div>
                <div class="text-muted" style="font-size:11px"><?= e(fmt_dt($n['created_at'])) ?> (<?= e(time_ago($n['created_at'])) ?>)</div>
            </div>
            <div class="d-flex gap-1 align-items-start">
                <?php if ($n['link'] || !$n['is_read']): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                    <button class="btn btn-sm btn-outline-primary act-btn" title="<?= $n['link'] ? 'Open' : 'Mark as read' ?>"><i class="fa-solid <?= $n['link'] ? 'fa-arrow-up-right-from-square' : 'fa-check' ?>"></i></button></form>
                <?php endif; ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger act-btn" title="Delete"><i class="fa-solid fa-xmark"></i></button></form>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (!$items): ?><div class="empty-state"><i class="fa-regular fa-bell-slash d-block"></i>You have no notifications.</div><?php endif; ?>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>

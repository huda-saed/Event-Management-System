<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    $uid = (int)($_POST['user_id'] ?? 0);
    $u = q('SELECT * FROM users WHERE id = ?', [$uid])->fetch();
    if (!$u) {
        flash('error', 'User not found.');
    } elseif ($uid === (int)$me['id']) {
        flash('error', 'You cannot change or delete your own account here.');
    } elseif ($action === 'toggle') {
        $new = $u['status'] === 'active' ? 'inactive' : 'active';
        q('UPDATE users SET status = ? WHERE id = ?', [$new, $uid]);
        flash('success', 'User ' . ($new === 'active' ? 'activated' : 'deactivated') . '.');
    } elseif ($action === 'delete') {
        q('DELETE FROM users WHERE id = ?', [$uid]);
        flash('success', 'User deleted.');
    }
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

$fRole = get_str('role');
$fStatus = get_str('status');
$where = ['1=1'];
$params = [];
if (in_array($fRole, ROLES, true)) {
    $where[] = 'u.role = ?';
    $params[] = $fRole;
}
if (in_array($fStatus, ['active', 'inactive'], true)) {
    $where[] = 'u.status = ?';
    $params[] = $fStatus;
}
$users = q('SELECT u.*, (SELECT COUNT(*) FROM registrations r WHERE r.user_id = u.id) AS regs, (SELECT COUNT(*) FROM events e WHERE e.organizer_id = u.id) AS evs
            FROM users u WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(u.role, \'admin\', \'organizer\', \'participant\'), u.full_name', $params)->fetchAll();

$titles = ['organizer' => 'Organizers', 'participant' => 'Participants', 'admin' => 'Administrators'];
$pageTitle = $titles[$fRole] ?? 'All Users';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h2><?= e($pageTitle) ?> <small class="text-muted fs-6">(<?= count($users) ?>)</small></h2>
    <a class="btn btn-primary" href="<?= e(url('admin/user_form.php' . ($fRole ? '?role=' . urlencode($fRole) : ''))) ?>"><i class="fa-solid fa-user-plus me-1"></i> Add user</a>
</div>
<div class="card mb-3"><div class="card-body">
    <form class="toolbar" method="get">
        <input type="text" class="form-control" placeholder="Search name, email, phone..." data-table-search="#userTable">
        <select name="role" class="form-select">
            <option value="">All roles</option>
            <?php foreach (ROLES as $r): ?><option value="<?= $r ?>" <?= $fRole === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?>
        </select>
        <select name="status" class="form-select">
            <option value="">All statuses</option>
            <option value="active" <?= $fStatus === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $fStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
        <button class="btn btn-navy" type="submit"><i class="fa-solid fa-filter me-1"></i>Filter</button>
        <a class="btn btn-light" href="<?= e(url('admin/users.php')) ?>">Reset</a>
    </form>
</div></div>
<div class="card"><div class="table-responsive">
    <table class="table table-modern" id="userTable">
        <thead><tr><th>User</th><th>Phone</th><th>Role</th><th>Activity</th><th>Status</th><th>Joined</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><div class="d-flex align-items-center gap-2"><span class="avatar" style="width:34px;height:34px;font-size:.75rem"><?= e(initials($u['full_name'])) ?></span>
                    <div><div class="fw-semibold"><?= e($u['full_name']) ?></div><div class="small text-muted"><?= e($u['email']) ?></div></div></div></td>
                <td class="small"><?= e($u['phone'] ?: '-') ?></td>
                <td><span class="badge-status role-<?= e($u['role']) ?>"><?= e(role_label($u['role'])) ?></span></td>
                <td class="small"><?= $u['role'] === 'organizer' ? (int)$u['evs'] . ' events' : ($u['role'] === 'participant' ? (int)$u['regs'] . ' registrations' : '-') ?></td>
                <td><?= status_badge($u['status']) ?></td>
                <td class="small text-nowrap"><?= e(fmt_date($u['created_at'])) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-secondary act-btn" title="Edit" href="<?= e(url('admin/user_form.php?id=' . (int)$u['id'])) ?>"><i class="fa-solid fa-pen"></i></a>
                    <?php if ((int)$u['id'] !== (int)$me['id']): ?>
                        <form method="post" class="d-inline js-confirm" data-title="<?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?> this user?" data-confirm="Yes">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <button class="btn btn-sm btn-outline-warning act-btn" title="<?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>"><i class="fa-solid <?= $u['status'] === 'active' ? 'fa-user-slash' : 'fa-user-check' ?>"></i></button>
                        </form>
                        <form method="post" class="d-inline js-confirm" data-title="Delete this user?" data-text="Their registrations<?= $u['role'] === 'organizer' ? ' and all their events' : '' ?> will be deleted too." data-confirm="Yes, delete" data-color="#dc2626">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger act-btn" title="Delete"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <tr class="no-results" style="<?= $users ? 'display:none' : '' ?>"><td colspan="7"><div class="empty-state"><i class="fa-solid fa-users-slash d-block"></i>No users found.</div></td></tr>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

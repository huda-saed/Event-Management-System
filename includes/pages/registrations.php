<?php
/** Shared registrations list for admin and organizer. Expects $ROLE and $me. */
$isAdmin = $ROLE === 'admin';
$scope = $isAdmin ? null : (int)$me['id'];

if (is_post()) {
    verify_csrf();
    [$ok, $msg] = registration_change_status((int)($_POST['reg_id'] ?? 0), post_str('status'), $scope);
    flash($ok ? 'success' : 'error', $msg);
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

$fEvent = (int)($_GET['event_id'] ?? 0);
$fStatus = get_str('status');
$where = ['1=1'];
$params = [];
if (!$isAdmin) {
    $where[] = 'e.organizer_id = ?';
    $params[] = $scope;
}
if ($fEvent > 0) {
    $where[] = 'e.id = ?';
    $params[] = $fEvent;
}
if (in_array($fStatus, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
    $where[] = 'r.status = ?';
    $params[] = $fStatus;
}
$rows = q('SELECT r.id, r.status, r.registered_at, u.full_name, u.email, u.phone, e.id AS event_id, e.title, e.event_date
           FROM registrations r JOIN users u ON u.id = r.user_id JOIN events e ON e.id = r.event_id
           WHERE ' . implode(' AND ', $where) . ' ORDER BY r.registered_at DESC, r.id DESC LIMIT 1000', $params)->fetchAll();
$events = q('SELECT id, title FROM events' . ($isAdmin ? '' : ' WHERE organizer_id = ?') . ' ORDER BY event_date DESC', $isAdmin ? [] : [$scope])->fetchAll();

$pageTitle = 'Registrations';
require ROOT_PATH . '/includes/header.php';
?>
<div class="page-head"><h2>Event registrations <small class="text-muted fs-6">(<?= count($rows) ?>)</small></h2>
    <a class="btn btn-outline-primary" href="<?= e(url($ROLE . '/reports.php?type=registrations')) ?>"><i class="fa-solid fa-file-export me-1"></i> Export report</a></div>

<div class="card mb-3"><div class="card-body">
    <form class="toolbar" method="get">
        <input type="text" class="form-control" placeholder="Search name, email, event..." data-table-search="#regTable">
        <select name="event_id" class="form-select">
            <option value="0">All events</option>
            <?php foreach ($events as $x): ?><option value="<?= (int)$x['id'] ?>" <?= $fEvent === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['title']) ?></option><?php endforeach; ?>
        </select>
        <select name="status" class="form-select">
            <option value="">All statuses</option>
            <?php foreach (['pending', 'approved', 'rejected', 'cancelled'] as $s): ?><option value="<?= $s ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-navy" type="submit"><i class="fa-solid fa-filter me-1"></i>Filter</button>
        <a class="btn btn-light" href="<?= e(url($ROLE . '/registrations.php')) ?>">Reset</a>
    </form>
</div></div>

<div class="card"><div class="table-responsive">
    <table class="table table-modern" id="regTable">
        <thead><tr><th>#</th><th>Participant</th><th>Event</th><th>Event date</th><th>Status</th><th>Registered</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $i => $r): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><div class="fw-semibold"><?= e($r['full_name']) ?></div><div class="small text-muted"><?= e($r['email']) ?></div></td>
                <td><a href="<?= e(url($ROLE . '/event_view.php?id=' . (int)$r['event_id'])) ?>"><?= e($r['title']) ?></a></td>
                <td class="small text-nowrap"><?= e(fmt_date($r['event_date'])) ?></td>
                <td><?= status_badge($r['status']) ?></td>
                <td class="small text-nowrap"><?= e(fmt_dt($r['registered_at'])) ?></td>
                <td class="text-end text-nowrap">
                    <?php foreach ([['approved', 'btn-success', 'fa-check', 'Approve'], ['rejected', 'btn-outline-danger', 'fa-xmark', 'Reject']] as $b):
                        if ($r['status'] === $b[0] || $r['status'] === 'cancelled') { continue; } ?>
                        <form method="post" class="d-inline js-confirm" data-title="<?= e($b[3]) ?> this registration?" data-confirm="<?= e($b[3]) ?>" data-icon="question">
                            <?= csrf_field() ?><input type="hidden" name="reg_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="status" value="<?= e($b[0]) ?>">
                            <button class="btn btn-sm <?= $b[1] ?> act-btn" title="<?= e($b[3]) ?>"><i class="fa-solid <?= $b[2] ?>"></i></button>
                        </form>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <tr class="no-results" style="<?= $rows ? 'display:none' : '' ?>"><td colspan="7"><div class="empty-state"><i class="fa-solid fa-ticket d-block"></i>No registrations found.</div></td></tr>
        </tbody>
    </table>
</div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>

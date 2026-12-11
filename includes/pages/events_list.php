<?php
/** Shared event list for admin and organizer. Expects $ROLE ('admin'|'organizer') and $me. */
$isAdmin = $ROLE === 'admin';
$orgId = $isAdmin ? null : (int)$me['id'];

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    $id = (int)($_POST['event_id'] ?? 0);
    $ev = q('SELECT * FROM events WHERE id = ?', [$id])->fetch();
    if (!$ev || (!$isAdmin && (int)$ev['organizer_id'] !== $orgId)) {
        flash('error', 'Event not found.');
    } elseif ($isAdmin && $action === 'approve' && in_array($ev['status'], ['pending', 'rejected'], true)) {
        event_change_status($id, 'approved');
        flash('success', 'Event approved and published.');
    } elseif ($isAdmin && $action === 'reject' && $ev['status'] === 'pending') {
        $note = post_str('note');
        if ($note === '') {
            flash('error', 'Please provide a reason for rejecting the event.');
        } else {
            event_change_status($id, 'rejected', mb_substr($note, 0, 250));
            flash('success', 'Event rejected. The organizer has been notified.');
        }
    } elseif (!$isAdmin && $action === 'submit' && in_array($ev['status'], ['draft', 'rejected'], true)) {
        $target = setting('events_need_approval', '1') === '1' ? 'pending' : 'approved';
        event_change_status($id, $target);
        flash('success', $target === 'pending' ? 'Event submitted for admin approval.' : 'Event published.');
    } elseif ($action === 'cancel' && in_array($ev['status'], ['approved', 'pending'], true)) {
        event_change_status($id, 'cancelled');
        flash('success', 'Event cancelled. Registered participants were notified.');
    } elseif ($action === 'delete') {
        $regs = (int)q("SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status IN ('pending','approved')", [$id])->fetchColumn();
        if (!$isAdmin && in_array($ev['status'], ['approved', 'completed'], true) && $regs > 0) {
            flash('error', 'Events with active registrations cannot be deleted. Cancel the event instead.');
        } else {
            delete_event_image($ev['image']);
            q('DELETE FROM events WHERE id = ?', [$id]);
            flash('success', 'Event deleted.');
        }
    } else {
        flash('error', 'That action is not available for this event.');
    }
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

$fStatus = get_str('status');
$fCat = (int)($_GET['category'] ?? 0);
$fQ = get_str('q');
$where = ['1=1'];
$params = [];
if (!$isAdmin) {
    $where[] = 'e.organizer_id = ?';
    $params[] = $orgId;
}
if (in_array($fStatus, ['draft', 'pending', 'approved', 'rejected', 'cancelled', 'completed'], true)) {
    $where[] = 'e.status = ?';
    $params[] = $fStatus;
}
if ($fCat > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $fCat;
}
if ($fQ !== '') {
    $where[] = '(e.title LIKE ? OR e.location LIKE ? OR u.full_name LIKE ?)';
    $like = '%' . $fQ . '%';
    array_push($params, $like, $like, $like);
}
$events = q(EVENT_SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY e.event_date DESC, e.id DESC LIMIT 500', $params)->fetchAll();
$cats = q('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$pageTitle = $isAdmin ? 'Manage Events' : 'My Events';
require ROOT_PATH . '/includes/header.php';
?>
<div class="page-head">
    <h2><?= $isAdmin ? 'All Events' : 'My Events' ?> <small class="text-muted fs-6">(<?= count($events) ?>)</small></h2>
    <a class="btn btn-primary" href="<?= e(url($ROLE . '/event_form.php')) ?>"><i class="fa-solid fa-circle-plus me-1"></i> Create Event</a>
</div>

<div class="card mb-3"><div class="card-body">
    <form class="toolbar" method="get">
        <input type="text" name="q" class="form-control" placeholder="Search title, location<?= $isAdmin ? ', organizer' : '' ?>..." value="<?= e($fQ) ?>">
        <select name="status" class="form-select">
            <option value="">All statuses</option>
            <?php foreach (['draft', 'pending', 'approved', 'rejected', 'cancelled', 'completed'] as $s): ?>
                <option value="<?= $s ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="category" class="form-select">
            <option value="0">All categories</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $fCat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-navy" type="submit"><i class="fa-solid fa-filter me-1"></i>Filter</button>
        <a class="btn btn-light" href="<?= e(url($ROLE . '/events.php')) ?>">Reset</a>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-modern" id="eventsTable">
            <thead><tr>
                <th>Event</th><?php if ($isAdmin): ?><th>Organizer</th><?php endif; ?><th>Date &amp; Time</th><th>Capacity</th><th>Status</th><th class="text-end">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($events as $ev):
                $pct = $ev['max_participants'] > 0 ? min(100, round($ev['taken'] / $ev['max_participants'] * 100)) : 0; ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?= event_cover($ev, 'thumb') ?>
                            <div>
                                <a class="fw-semibold" href="<?= e(url($ROLE . '/event_view.php?id=' . (int)$ev['id'])) ?>"><?= e($ev['title']) ?></a>
                                <div class="small text-muted"><i class="fa-solid <?= e($ev['category_icon']) ?> me-1"></i><?= e($ev['category_name']) ?></div>
                            </div>
                        </div>
                    </td>
                    <?php if ($isAdmin): ?><td class="small"><?= e($ev['organizer_name']) ?></td><?php endif; ?>
                    <td class="small text-nowrap"><?= e(fmt_date($ev['event_date'])) ?><div class="text-muted"><?= e(fmt_time($ev['start_time'])) ?> - <?= e(fmt_time($ev['end_time'])) ?></div></td>
                    <td style="min-width:130px">
                        <div class="small mb-1"><?= (int)$ev['taken'] ?> / <?= (int)$ev['max_participants'] ?></div>
                        <div class="progress"><div class="progress-bar <?= $pct >= 100 ? 'full' : '' ?>" style="width:<?= $pct ?>%"></div></div>
                    </td>
                    <td><?= status_badge($ev['status']) ?>
                        <?php if ($ev['status'] === 'rejected' && $ev['admin_note']): ?><div class="small text-danger mt-1" style="max-width:190px"><?= e($ev['admin_note']) ?></div><?php endif; ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary act-btn" title="View / manage participants" href="<?= e(url($ROLE . '/event_view.php?id=' . (int)$ev['id'])) ?>"><i class="fa-solid fa-eye"></i></a>
                        <?php if ($isAdmin || $ev['status'] !== 'completed'): ?>
                            <a class="btn btn-sm btn-outline-secondary act-btn" title="Edit" href="<?= e(url($ROLE . '/event_form.php?id=' . (int)$ev['id'])) ?>"><i class="fa-solid fa-pen"></i></a>
                        <?php endif; ?>

                        <?php if ($isAdmin && in_array($ev['status'], ['pending', 'rejected'], true)): ?>
                            <form method="post" class="d-inline js-confirm" data-title="Approve this event?" data-text="It will become visible to participants." data-confirm="Approve" data-color="#16a34a" data-icon="question">
                                <?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
                                <button class="btn btn-sm btn-success act-btn" title="Approve"><i class="fa-solid fa-check"></i></button>
                            </form>
                        <?php endif; ?>
                        <?php if ($isAdmin && $ev['status'] === 'pending'): ?>
                            <button type="button" class="btn btn-sm btn-warning act-btn" title="Reject" data-bs-toggle="modal" data-bs-target="#rejectModal" data-id="<?= (int)$ev['id'] ?>" data-title="<?= e($ev['title']) ?>"><i class="fa-solid fa-xmark"></i></button>
                        <?php endif; ?>
                        <?php if (!$isAdmin && in_array($ev['status'], ['draft', 'rejected'], true)): ?>
                            <form method="post" class="d-inline js-confirm" data-title="Submit for approval?" data-text="An administrator will review this event." data-confirm="Submit" data-color="#16a34a" data-icon="question">
                                <?= csrf_field() ?><input type="hidden" name="action" value="submit"><input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
                                <button class="btn btn-sm btn-success act-btn" title="Submit for approval"><i class="fa-solid fa-paper-plane"></i></button>
                            </form>
                        <?php endif; ?>
                        <?php if (in_array($ev['status'], ['approved', 'pending'], true)): ?>
                            <form method="post" class="d-inline js-confirm" data-title="Cancel this event?" data-text="All active registrations will be cancelled and participants notified." data-confirm="Yes, cancel event">
                                <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
                                <button class="btn btn-sm btn-outline-dark act-btn" title="Cancel event"><i class="fa-solid fa-ban"></i></button>
                            </form>
                        <?php endif; ?>
                        <form method="post" class="d-inline js-confirm" data-title="Delete this event?" data-text="This permanently removes the event and all its registrations." data-confirm="Yes, delete" data-color="#dc2626">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger act-btn" title="Delete"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$events): ?>
                <tr><td colspan="<?= $isAdmin ? 6 : 5 ?>"><div class="empty-state"><i class="fa-regular fa-calendar-xmark d-block"></i>No events found.</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($isAdmin): ?>
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="event_id" id="rejectId">
            <div class="modal-header"><h5 class="modal-title">Reject event</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="mb-2">You are rejecting: <strong id="rejectTitle"></strong></p>
                <label class="form-label required" for="rejectNote">Reason (shown to the organizer)</label>
                <textarea class="form-control" name="note" id="rejectNote" rows="3" maxlength="250" required></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button><button class="btn btn-warning" type="submit">Reject event</button></div>
        </form>
    </div></div>
</div>
<?php
ob_start(); ?>
<script>
document.getElementById('rejectModal').addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget;
    document.getElementById('rejectId').value = b.dataset.id;
    document.getElementById('rejectTitle').textContent = b.dataset.title;
});
</script>
<?php $extraScripts = ob_get_clean(); endif; ?>
<?php require ROOT_PATH . '/includes/footer.php'; ?>

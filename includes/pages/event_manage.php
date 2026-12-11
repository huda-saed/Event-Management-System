<?php
/** Shared event detail + participant management for admin and organizer. Expects $ROLE and $me. */
$isAdmin = $ROLE === 'admin';
$id = (int)($_GET['id'] ?? 0);
$ev = q(EVENT_SELECT . ' WHERE e.id = ?', [$id])->fetch();
if (!$ev || (!$isAdmin && (int)$ev['organizer_id'] !== (int)$me['id'])) {
    flash('error', 'Event not found.');
    redirect($ROLE . '/events.php');
}

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    if ($action === 'reg_status') {
        [$ok, $msg] = registration_change_status((int)($_POST['reg_id'] ?? 0), post_str('status'), $isAdmin ? null : (int)$me['id']);
        flash($ok ? 'success' : 'error', $msg);
    } elseif ($isAdmin && $action === 'approve' && in_array($ev['status'], ['pending', 'rejected'], true)) {
        event_change_status($id, 'approved');
        flash('success', 'Event approved and published.');
    } elseif ($isAdmin && $action === 'reject' && $ev['status'] === 'pending') {
        $note = post_str('note');
        if ($note === '') {
            flash('error', 'Please provide a reason for rejecting the event.');
        } else {
            event_change_status($id, 'rejected', mb_substr($note, 0, 250));
            flash('success', 'Event rejected.');
        }
    } elseif ($action === 'cancel_event' && in_array($ev['status'], ['approved', 'pending'], true)) {
        event_change_status($id, 'cancelled');
        flash('success', 'Event cancelled and participants notified.');
    }
    redirect($ROLE . '/event_view.php?id=' . $id);
}

$regs = q('SELECT r.*, u.full_name, u.email, u.phone FROM registrations r JOIN users u ON u.id = r.user_id WHERE r.event_id = ? ORDER BY FIELD(r.status, \'pending\', \'approved\', \'rejected\', \'cancelled\'), r.registered_at DESC', [$id])->fetchAll();
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0];
foreach ($regs as $r) {
    $counts[$r['status']]++;
}
$left = max(0, (int)$ev['max_participants'] - (int)$ev['taken']);
$pct = $ev['max_participants'] > 0 ? min(100, round($ev['taken'] / $ev['max_participants'] * 100)) : 0;

$pageTitle = 'Event Details';
require ROOT_PATH . '/includes/header.php';
?>
<div class="page-head">
    <h2><?= e($ev['title']) ?> <?= status_badge($ev['status']) ?></h2>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-light" href="<?= e(url($ROLE . '/events.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
        <?php if ($isAdmin || $ev['status'] !== 'completed'): ?>
            <a class="btn btn-outline-primary" href="<?= e(url($ROLE . '/event_form.php?id=' . $id)) ?>"><i class="fa-solid fa-pen me-1"></i> Edit</a>
        <?php endif; ?>
        <a class="btn btn-outline-secondary" href="<?= e(url($ROLE . '/reports.php?type=registrations&event_id=' . $id)) ?>"><i class="fa-solid fa-file-export me-1"></i> Report</a>
        <?php if ($isAdmin && in_array($ev['status'], ['pending', 'rejected'], true)): ?>
            <form method="post" class="d-inline js-confirm" data-title="Approve this event?" data-confirm="Approve" data-color="#16a34a" data-icon="question">
                <?= csrf_field() ?><input type="hidden" name="action" value="approve"><button class="btn btn-success"><i class="fa-solid fa-check me-1"></i> Approve</button>
            </form>
        <?php endif; ?>
        <?php if ($isAdmin && $ev['status'] === 'pending'): ?>
            <button class="btn btn-warning" type="button" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="fa-solid fa-xmark me-1"></i> Reject</button>
        <?php endif; ?>
        <?php if (in_array($ev['status'], ['approved', 'pending'], true)): ?>
            <form method="post" class="d-inline js-confirm" data-title="Cancel this event?" data-text="All active registrations will be cancelled and participants notified." data-confirm="Yes, cancel event">
                <?= csrf_field() ?><input type="hidden" name="action" value="cancel_event"><button class="btn btn-outline-dark"><i class="fa-solid fa-ban me-1"></i> Cancel event</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($ev['status'] === 'rejected' && $ev['admin_note']): ?>
    <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation me-1"></i><strong>Rejection reason:</strong> <?= e($ev['admin_note']) ?></div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <?= event_cover($ev, 'event-cover') ?>
            <div class="card-body">
                <span class="badge text-bg-light text-purple mb-2"><i class="fa-solid <?= e($ev['category_icon']) ?> me-1"></i><?= e($ev['category_name']) ?></span>
                <p style="white-space:pre-line"><?= e($ev['description']) ?></p>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <ul class="info-list">
                <li><i class="fa-regular fa-calendar"></i><div><div class="small text-muted">Date</div><b><?= e(fmt_date($ev['event_date'])) ?></b></div></li>
                <li><i class="fa-regular fa-clock"></i><div><div class="small text-muted">Time</div><b><?= e(fmt_time($ev['start_time'])) ?> - <?= e(fmt_time($ev['end_time'])) ?></b></div></li>
                <li><i class="fa-solid fa-location-dot"></i><div><div class="small text-muted">Location</div><b><?= e($ev['location']) ?></b></div></li>
                <li><i class="fa-solid fa-user-tie"></i><div><div class="small text-muted">Organizer</div><b><?= e($ev['organizer_name']) ?></b></div></li>
                <li><i class="fa-solid fa-hourglass-end"></i><div><div class="small text-muted">Registration deadline</div><b><?= e(fmt_date($ev['registration_deadline'])) ?></b></div></li>
            </ul>
            <div class="mt-2">
                <div class="d-flex justify-content-between small mb-1"><span>Capacity</span><span><b><?= (int)$ev['taken'] ?></b> / <?= (int)$ev['max_participants'] ?> (<?= $left ?> left)</span></div>
                <div class="progress"><div class="progress-bar <?= $pct >= 100 ? 'full' : '' ?>" style="width:<?= $pct ?>%"></div></div>
            </div>
        </div></div>
    </div>
</div>

<div class="row g-3 mb-3">
    <?php foreach ([['pending', 'amber', 'fa-hourglass-half'], ['approved', 'green', 'fa-circle-check'], ['rejected', 'rose', 'fa-circle-xmark'], ['cancelled', 'navy', 'fa-ban']] as $c): ?>
        <div class="col-6 col-lg-3"><div class="stat-card <?= $c[1] ?>"><div class="stat-icon"><i class="fa-solid <?= $c[2] ?>"></i></div>
            <div><div class="stat-value"><?= $counts[$c[0]] ?></div><div class="stat-label"><?= ucfirst($c[0]) ?></div></div></div></div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span>Participants (<?= count($regs) ?>)</span>
        <div class="toolbar">
            <input type="text" class="form-control form-control-sm" placeholder="Search participants..." data-table-search="#partTable">
            <select class="form-select form-select-sm" data-table-filter="#partTable" data-col="3">
                <option value="">All statuses</option><option>Pending</option><option>Approved</option><option>Rejected</option><option>Cancelled</option>
            </select>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-modern" id="partTable">
            <thead><tr><th>#</th><th>Participant</th><th>Phone</th><th>Status</th><th>Registered</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($regs as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><div class="fw-semibold"><?= e($r['full_name']) ?></div><div class="small text-muted"><?= e($r['email']) ?></div></td>
                    <td class="small"><?= e($r['phone'] ?: '-') ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td class="small text-nowrap"><?= e(fmt_dt($r['registered_at'])) ?></td>
                    <td class="text-end text-nowrap">
                        <?php foreach ([['approved', 'btn-success', 'fa-check', 'Approve'], ['rejected', 'btn-outline-danger', 'fa-xmark', 'Reject']] as $b):
                            if ($r['status'] === $b[0] || $r['status'] === 'cancelled') { continue; } ?>
                            <form method="post" class="d-inline js-confirm" data-title="<?= e($b[3]) ?> this registration?" data-confirm="<?= e($b[3]) ?>" data-icon="question">
                                <?= csrf_field() ?><input type="hidden" name="action" value="reg_status"><input type="hidden" name="reg_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="status" value="<?= e($b[0]) ?>">
                                <button class="btn btn-sm <?= $b[1] ?> act-btn" title="<?= e($b[3]) ?>"><i class="fa-solid <?= $b[2] ?>"></i></button>
                            </form>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr class="no-results" style="<?= $regs ? 'display:none' : '' ?>"><td colspan="6"><div class="empty-state py-4"><i class="fa-solid fa-user-slash d-block"></i>No participants found.</div></td></tr>
            </tbody>
        </table>
    </div>
</div>

<?php if ($isAdmin && $ev['status'] === 'pending'): ?>
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="reject">
            <div class="modal-header"><h5 class="modal-title">Reject event</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><label class="form-label required" for="note">Reason (shown to the organizer)</label>
                <textarea class="form-control" name="note" id="note" rows="3" maxlength="250" required></textarea></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button><button class="btn btn-warning" type="submit">Reject event</button></div>
        </form>
    </div></div>
</div>
<?php endif; ?>
<?php require ROOT_PATH . '/includes/footer.php'; ?>

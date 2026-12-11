<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('participant');

if (is_post()) {
    verify_csrf();
    [$ok, $msg] = cancel_registration((int)($_POST['reg_id'] ?? 0), (int)$me['id']);
    flash($ok ? 'success' : 'error', $msg);
    redirect('participant/my_registrations.php');
}

$rows = q('SELECT r.id, r.status, r.registered_at, e.id AS event_id, e.title, e.event_date, e.start_time, e.end_time, e.location, e.status AS event_status, c.name AS category_name
           FROM registrations r JOIN events e ON e.id = r.event_id JOIN categories c ON c.id = e.category_id
           WHERE r.user_id = ? ORDER BY e.event_date DESC, r.id DESC', [$me['id']])->fetchAll();
$today = date('Y-m-d');
$pageTitle = 'My Registrations';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h2>My registrations <small class="text-muted fs-6">(<?= count($rows) ?>)</small></h2>
    <a class="btn btn-primary" href="<?= e(url('participant/events.php')) ?>"><i class="fa-solid fa-magnifying-glass me-1"></i> Browse events</a></div>
<div class="card mb-3"><div class="card-body"><div class="toolbar">
    <input type="text" class="form-control" placeholder="Search registrations..." data-table-search="#myRegs">
    <select class="form-select" data-table-filter="#myRegs" data-col="3"><option value="">All statuses</option><option>Pending</option><option>Approved</option><option>Rejected</option><option>Cancelled</option></select>
</div></div></div>
<div class="card"><div class="table-responsive">
    <table class="table table-modern" id="myRegs">
        <thead><tr><th>Event</th><th>Date &amp; time</th><th>Location</th><th>Status</th><th>Registered</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><a class="fw-semibold" href="<?= e(url('participant/event_view.php?id=' . (int)$r['event_id'])) ?>"><?= e($r['title']) ?></a><div class="small text-muted"><?= e($r['category_name']) ?></div></td>
                <td class="small text-nowrap"><?= e(fmt_date($r['event_date'])) ?><div class="text-muted"><?= e(fmt_time($r['start_time'])) ?> - <?= e(fmt_time($r['end_time'])) ?></div></td>
                <td class="small"><?= e($r['location']) ?></td>
                <td><?= status_badge($r['status']) ?></td>
                <td class="small text-nowrap"><?= e(fmt_dt($r['registered_at'])) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-primary act-btn" title="View event" href="<?= e(url('participant/event_view.php?id=' . (int)$r['event_id'])) ?>"><i class="fa-solid fa-eye"></i></a>
                    <?php if (in_array($r['status'], ['pending', 'approved'], true) && $r['event_date'] >= $today): ?>
                        <form method="post" class="d-inline js-confirm" data-title="Cancel your registration?" data-text="<?= e($r['title']) ?>" data-confirm="Yes, cancel it" data-color="#dc2626">
                            <?= csrf_field() ?><input type="hidden" name="reg_id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger act-btn" title="Cancel registration"><i class="fa-solid fa-xmark"></i></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <tr class="no-results" style="<?= $rows ? 'display:none' : '' ?>"><td colspan="6"><div class="empty-state"><i class="fa-solid fa-ticket d-block"></i>You have not registered for any events yet.</div></td></tr>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('organizer');
$oid = (int)$me['id'];
$today = date('Y-m-d');

$st = q('SELECT status, COUNT(*) AS total FROM events WHERE organizer_id = ? GROUP BY status', [$oid])->fetchAll(PDO::FETCH_KEY_PAIR);
$totalEvents = array_sum($st);
$upcoming = (int)q("SELECT COUNT(*) FROM events WHERE organizer_id = ? AND status = 'approved' AND event_date >= ?", [$oid, $today])->fetchColumn();
$regTotal = (int)q('SELECT COUNT(*) FROM registrations r JOIN events e ON e.id = r.event_id WHERE e.organizer_id = ?', [$oid])->fetchColumn();
$regPending = (int)q("SELECT COUNT(*) FROM registrations r JOIN events e ON e.id = r.event_id WHERE e.organizer_id = ? AND r.status = 'pending'", [$oid])->fetchColumn();

$perEvent = q("SELECT e.title, COUNT(r.id) AS total FROM events e LEFT JOIN registrations r ON r.event_id = e.id AND r.status IN ('pending','approved')
               WHERE e.organizer_id = ? AND e.status IN ('approved','completed') GROUP BY e.id, e.title, e.event_date ORDER BY e.event_date DESC LIMIT 8", [$oid])->fetchAll();
$recent = q('SELECT r.id, r.status, r.registered_at, u.full_name, e.title, e.id AS event_id FROM registrations r JOIN users u ON u.id = r.user_id JOIN events e ON e.id = r.event_id
             WHERE e.organizer_id = ? ORDER BY r.registered_at DESC, r.id DESC LIMIT 6', [$oid])->fetchAll();
$next = q(EVENT_SELECT . " WHERE e.organizer_id = ? AND e.status = 'approved' AND e.event_date >= ? ORDER BY e.event_date, e.start_time LIMIT 4", [$oid, $today])->fetchAll();

$pageTitle = 'Organizer Dashboard';
$useCharts = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['My Events', $totalEvents, 'fa-calendar-days', ''],
        ['Upcoming', $upcoming, 'fa-hourglass-half', 'green'],
        ['Awaiting Approval', (int)($st['pending'] ?? 0), 'fa-clipboard-check', 'amber'],
        ['Drafts / Rejected', (int)($st['draft'] ?? 0) + (int)($st['rejected'] ?? 0), 'fa-file-pen', 'rose'],
        ['Total Registrations', $regTotal, 'fa-ticket', 'navy'],
        ['Pending Registrations', $regPending, 'fa-user-clock', 'sky'],
    ] as $c): ?>
        <div class="col-6 col-lg-4 col-xl-2"><div class="stat-card <?= e($c[3]) ?> flex-column text-center justify-content-center">
            <div class="stat-icon"><i class="fa-solid <?= e($c[2]) ?>"></i></div>
            <div class="stat-value"><?= (int)$c[1] ?></div><div class="stat-label"><?= e($c[0]) ?></div></div></div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Registrations per event</div><div class="card-body"><div class="chart-box"><canvas id="chPerEvent"></canvas></div></div></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Events by status</div><div class="card-body"><div class="chart-box"><canvas id="chStatus"></canvas></div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-7"><div class="card h-100">
        <div class="card-header d-flex justify-content-between">Recent registrations <a class="small" href="<?= e(url('organizer/registrations.php')) ?>">View all</a></div>
        <div class="table-responsive"><table class="table table-modern">
            <thead><tr><th>Participant</th><th>Event</th><th>Status</th><th>When</th></tr></thead><tbody>
            <?php foreach ($recent as $r): ?>
                <tr><td class="fw-semibold"><?= e($r['full_name']) ?></td><td><a href="<?= e(url('organizer/event_view.php?id=' . (int)$r['event_id'])) ?>"><?= e($r['title']) ?></a></td>
                    <td><?= status_badge($r['status']) ?></td><td class="small text-nowrap"><?= e(time_ago($r['registered_at'])) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="4" class="text-center text-muted py-4">No registrations yet.</td></tr><?php endif; ?>
            </tbody></table></div>
    </div></div>
    <div class="col-xl-5"><div class="card h-100">
        <div class="card-header">Upcoming events</div>
        <div class="list-group list-group-flush">
            <?php foreach ($next as $ev): ?>
                <a class="list-group-item list-group-item-action d-flex gap-3 align-items-center" href="<?= e(url('organizer/event_view.php?id=' . (int)$ev['id'])) ?>">
                    <?= event_cover($ev, 'thumb') ?>
                    <div class="flex-grow-1"><div class="fw-semibold small"><?= e($ev['title']) ?></div>
                        <div class="text-muted" style="font-size:12px"><?= e(fmt_date($ev['event_date'])) ?> &middot; <?= (int)$ev['taken'] ?>/<?= (int)$ev['max_participants'] ?> registered</div></div>
                </a>
            <?php endforeach; ?>
            <?php if (!$next): ?><div class="p-3 text-muted small">No upcoming events. <a href="<?= e(url('organizer/event_form.php')) ?>">Create one</a>.</div><?php endif; ?>
        </div>
    </div></div>
</div>
<?php
$J = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
ob_start(); ?>
<script>
new Chart(document.getElementById('chPerEvent'), {
    type: 'bar',
    data: { labels: <?= json_encode(array_column($perEvent, 'title'), $J) ?>, datasets: [{ label: 'Registrations', data: <?= json_encode(array_map('intval', array_column($perEvent, 'total')), $J) ?>, backgroundColor: '#7c3aed', borderRadius: 8 }] },
    options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
});
new Chart(document.getElementById('chStatus'), {
    type: 'doughnut',
    data: { labels: <?= json_encode(array_map('ucfirst', array_keys($st)), $J) ?>, datasets: [{ data: <?= json_encode(array_map('intval', array_values($st)), $J) ?>, backgroundColor: ['#0f172a', '#7c3aed', '#a78bfa', '#f59e0b', '#10b981', '#f43f5e', '#64748b'] }] },
    options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
});
</script>
<?php $extraScripts = ob_get_clean(); require __DIR__ . '/../includes/footer.php'; ?>

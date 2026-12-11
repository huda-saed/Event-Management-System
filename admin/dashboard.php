<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');
$today = date('Y-m-d');

$stats = [
    'events' => (int)q('SELECT COUNT(*) FROM events')->fetchColumn(),
    'participants' => (int)q("SELECT COUNT(*) FROM users WHERE role = 'participant'")->fetchColumn(),
    'organizers' => (int)q("SELECT COUNT(*) FROM users WHERE role = 'organizer'")->fetchColumn(),
    'upcoming' => (int)q("SELECT COUNT(*) FROM events WHERE status = 'approved' AND event_date >= ?", [$today])->fetchColumn(),
    'completed' => (int)q("SELECT COUNT(*) FROM events WHERE status = 'completed'")->fetchColumn(),
    'pending' => (int)q("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn(),
    'registrations' => (int)q('SELECT COUNT(*) FROM registrations')->fetchColumn(),
];

$byCat = q('SELECT c.name, COUNT(e.id) AS total FROM categories c LEFT JOIN events e ON e.category_id = c.id GROUP BY c.id, c.name ORDER BY c.name')->fetchAll();
$byRegStatus = q('SELECT status, COUNT(*) AS total FROM registrations GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

$start = new DateTime('first day of this month');
$start->modify('-5 months');
$monthRows = q("SELECT DATE_FORMAT(registered_at, '%Y-%m') AS ym, COUNT(*) AS total FROM registrations WHERE registered_at >= ? GROUP BY DATE_FORMAT(registered_at, '%Y-%m')", [$start->format('Y-m-01 00:00:00')])->fetchAll(PDO::FETCH_KEY_PAIR);
$mLabels = [];
$mData = [];
$cursor = clone $start;
for ($i = 0; $i < 6; $i++) {
    $mLabels[] = $cursor->format('M Y');
    $mData[] = (int)($monthRows[$cursor->format('Y-m')] ?? 0);
    $cursor->modify('+1 month');
}

$recent = q('SELECT r.id, r.status, r.registered_at, u.full_name, u.email, e.title FROM registrations r
             JOIN users u ON u.id = r.user_id JOIN events e ON e.id = r.event_id ORDER BY r.registered_at DESC, r.id DESC LIMIT 8')->fetchAll();
$pendingEvents = q(EVENT_SELECT . " WHERE e.status = 'pending' ORDER BY e.created_at DESC LIMIT 5")->fetchAll();

$pageTitle = 'Admin Dashboard';
$useCharts = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Total Events', $stats['events'], 'fa-calendar-days', ''],
        ['Total Participants', $stats['participants'], 'fa-user-graduate', 'navy'],
        ['Total Organizers', $stats['organizers'], 'fa-user-tie', 'sky'],
        ['Upcoming Events', $stats['upcoming'], 'fa-hourglass-half', 'green'],
        ['Completed Events', $stats['completed'], 'fa-circle-check', 'navy'],
        ['Pending Approvals', $stats['pending'], 'fa-clipboard-check', 'amber'],
        ['Total Registrations', $stats['registrations'], 'fa-ticket', 'rose'],
    ];
    foreach ($cards as $c): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="stat-card <?= e($c[3]) ?>">
                <div class="stat-icon"><i class="fa-solid <?= e($c[2]) ?>"></i></div>
                <div><div class="stat-value"><?= (int)$c[1] ?></div><div class="stat-label"><?= e($c[0]) ?></div></div>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(url('admin/event_form.php')) ?>" class="stat-card text-decoration-none" style="border-left-color:var(--navy);background:var(--navy);color:#fff">
            <div class="stat-icon" style="background:rgba(255,255,255,.12);color:#fff"><i class="fa-solid fa-plus"></i></div>
            <div><div class="fw-bold">Create Event</div><div class="small" style="color:#cbd5e1">Add a new event</div></div>
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">Registrations - last 6 months</div><div class="card-body"><div class="chart-box"><canvas id="chMonthly"></canvas></div></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Events by category</div><div class="card-body"><div class="chart-box"><canvas id="chCategory"></canvas></div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">Recent registrations <a class="small" href="<?= e(url('admin/registrations.php')) ?>">View all</a></div>
            <div class="table-responsive">
                <table class="table table-modern">
                    <thead><tr><th>Participant</th><th>Event</th><th>Status</th><th>Registered</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><div class="fw-semibold"><?= e($r['full_name']) ?></div><div class="small text-muted"><?= e($r['email']) ?></div></td>
                            <td><?= e($r['title']) ?></td>
                            <td><?= status_badge($r['status']) ?></td>
                            <td class="text-nowrap small"><?= e(fmt_dt($r['registered_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recent): ?><tr><td colspan="4" class="text-center text-muted py-4">No registrations yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header">Registrations by status</div>
            <div class="card-body"><div class="chart-box" style="height:230px"><canvas id="chStatus"></canvas></div></div>
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between">Awaiting approval <span class="badge text-bg-warning"><?= $stats['pending'] ?></span></div>
            <div class="list-group list-group-flush">
                <?php foreach ($pendingEvents as $pe): ?>
                    <a class="list-group-item list-group-item-action" href="<?= e(url('admin/event_view.php?id=' . (int)$pe['id'])) ?>">
                        <div class="fw-semibold small"><?= e($pe['title']) ?></div>
                        <div class="text-muted" style="font-size:12px">by <?= e($pe['organizer_name']) ?> &middot; <?= e(fmt_date($pe['event_date'])) ?></div>
                    </a>
                <?php endforeach; ?>
                <?php if (!$pendingEvents): ?><div class="p-3 text-muted small">Nothing waiting for approval.</div><?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php
$regLabels = ['pending', 'approved', 'rejected', 'cancelled'];
$regData = array_map(fn($s) => (int)($byRegStatus[$s] ?? 0), $regLabels);
$J = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
ob_start(); ?>
<script>
(function () {
    var purple = '#7c3aed', navy = '#0f172a';
    var palette = ['#7c3aed', '#0f172a', '#a78bfa', '#4c1d95', '#38bdf8', '#f59e0b', '#10b981', '#f43f5e'];
    new Chart(document.getElementById('chMonthly'), {
        type: 'bar',
        data: { labels: <?= json_encode($mLabels, $J) ?>, datasets: [{ label: 'Registrations', data: <?= json_encode($mData, $J) ?>, backgroundColor: purple, borderRadius: 8 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
    new Chart(document.getElementById('chCategory'), {
        type: 'doughnut',
        data: { labels: <?= json_encode(array_column($byCat, 'name'), $J) ?>, datasets: [{ data: <?= json_encode(array_map('intval', array_column($byCat, 'total')), $J) ?>, backgroundColor: palette }] },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
    });
    new Chart(document.getElementById('chStatus'), {
        type: 'pie',
        data: { labels: ['Pending', 'Approved', 'Rejected', 'Cancelled'], datasets: [{ data: <?= json_encode($regData, $J) ?>, backgroundColor: ['#f59e0b', '#10b981', '#f43f5e', '#64748b'] }] },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
    });
})();
</script>
<?php
$extraScripts = ob_get_clean();
require __DIR__ . '/../includes/footer.php';

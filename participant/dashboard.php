<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('participant');
$uid = (int)$me['id'];
$today = date('Y-m-d');

$cnt = q('SELECT status, COUNT(*) AS total FROM registrations WHERE user_id = ? GROUP BY status', [$uid])->fetchAll(PDO::FETCH_KEY_PAIR);
$mine = q('SELECT r.id, r.status, e.id AS event_id, e.title, e.event_date, e.start_time, e.location, c.icon AS category_icon, e.image
           FROM registrations r JOIN events e ON e.id = r.event_id JOIN categories c ON c.id = e.category_id
           WHERE r.user_id = ? AND r.status IN (\'pending\',\'approved\') AND e.event_date >= ? AND e.status = \'approved\' ORDER BY e.event_date, e.start_time LIMIT 5', [$uid, $today])->fetchAll();
$suggest = q(EVENT_SELECT . " WHERE e.status = 'approved' AND e.event_date >= ? AND e.registration_deadline >= ?
            AND e.id NOT IN (SELECT event_id FROM registrations WHERE user_id = ? AND status IN ('pending','approved','rejected'))
            ORDER BY e.event_date LIMIT 3", [$today, $today, $uid])->fetchAll();

$pageTitle = 'My Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="card mb-4" style="background:linear-gradient(135deg,var(--navy),var(--navy-2));color:#fff"><div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div><h4 class="fw-bold mb-1">Hello, <?= e(explode(' ', $me['full_name'])[0]) ?>!</h4><div style="color:#cbd5e1">Find your next event and manage your registrations here.</div></div>
    <a class="btn btn-light fw-semibold" href="<?= e(url('participant/events.php')) ?>"><i class="fa-solid fa-magnifying-glass me-1"></i> Browse events</a>
</div></div>

<div class="row g-3 mb-4">
    <?php foreach ([['Total Registrations', array_sum($cnt), 'fa-ticket', ''], ['Approved', $cnt['approved'] ?? 0, 'fa-circle-check', 'green'], ['Pending', $cnt['pending'] ?? 0, 'fa-hourglass-half', 'amber'], ['Cancelled / Rejected', ($cnt['cancelled'] ?? 0) + ($cnt['rejected'] ?? 0), 'fa-ban', 'rose']] as $c): ?>
        <div class="col-6 col-lg-3"><div class="stat-card <?= e($c[3]) ?>"><div class="stat-icon"><i class="fa-solid <?= e($c[2]) ?>"></i></div>
            <div><div class="stat-value"><?= (int)$c[1] ?></div><div class="stat-label"><?= e($c[0]) ?></div></div></div></div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header d-flex justify-content-between">My upcoming events <a class="small" href="<?= e(url('participant/my_registrations.php')) ?>">View all</a></div>
        <div class="list-group list-group-flush">
            <?php foreach ($mine as $m): ?>
                <a class="list-group-item list-group-item-action d-flex gap-3 align-items-center" href="<?= e(url('participant/event_view.php?id=' . (int)$m['event_id'])) ?>">
                    <?= event_cover($m, 'thumb') ?>
                    <div class="flex-grow-1"><div class="fw-semibold small"><?= e($m['title']) ?></div>
                        <div class="text-muted" style="font-size:12px"><?= e(fmt_date($m['event_date'])) ?>, <?= e(fmt_time($m['start_time'])) ?> &middot; <?= e($m['location']) ?></div></div>
                    <?= status_badge($m['status']) ?>
                </a>
            <?php endforeach; ?>
            <?php if (!$mine): ?><div class="empty-state py-4"><i class="fa-regular fa-calendar d-block"></i>You have no upcoming registrations.</div><?php endif; ?>
        </div>
    </div></div>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header">Suggested for you</div>
        <div class="list-group list-group-flush">
            <?php foreach ($suggest as $s): ?>
                <a class="list-group-item list-group-item-action d-flex gap-3 align-items-center" href="<?= e(url('participant/event_view.php?id=' . (int)$s['id'])) ?>">
                    <?= event_cover($s, 'thumb') ?>
                    <div class="flex-grow-1"><div class="fw-semibold small"><?= e($s['title']) ?></div>
                        <div class="text-muted" style="font-size:12px"><?= e($s['category_name']) ?> &middot; <?= e(fmt_date($s['event_date'])) ?></div></div>
                    <span class="small text-purple fw-semibold"><?= max(0, (int)$s['max_participants'] - (int)$s['taken']) ?> left</span>
                </a>
            <?php endforeach; ?>
            <?php if (!$suggest): ?><div class="empty-state py-4"><i class="fa-regular fa-face-smile d-block"></i>No new events right now.</div><?php endif; ?>
        </div>
    </div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

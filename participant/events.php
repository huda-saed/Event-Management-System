<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('participant');
$today = date('Y-m-d');

$fQ = get_str('q');
$fCat = (int)($_GET['category'] ?? 0);
$fWhen = get_str('when');
$fSort = get_str('sort');
$where = ["e.status = 'approved'", 'e.event_date >= ?'];
$params = [$today];
if ($fQ !== '') {
    $where[] = '(e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)';
    $like = '%' . $fQ . '%';
    array_push($params, $like, $like, $like);
}
if ($fCat > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $fCat;
}
if ($fWhen === 'week') {
    $where[] = 'e.event_date <= ?';
    $params[] = date('Y-m-d', strtotime('+7 days'));
} elseif ($fWhen === 'month') {
    $where[] = 'e.event_date <= ?';
    $params[] = date('Y-m-d', strtotime('+30 days'));
} elseif ($fWhen === 'open') {
    $where[] = 'e.registration_deadline >= ?';
    $params[] = $today;
}
$order = $fSort === 'popular' ? 'taken DESC, e.event_date' : ($fSort === 'latest' ? 'e.created_at DESC' : 'e.event_date, e.start_time');

$total = (int)q('SELECT COUNT(*) FROM events e WHERE ' . implode(' AND ', $where), $params)->fetchColumn();
$per = 9;
[$page, $pages, $offset] = paginate($total, $per, (int)($_GET['page'] ?? 1));
$events = q(EVENT_SELECT . ' WHERE ' . implode(' AND ', $where) . " ORDER BY $order LIMIT $per OFFSET $offset", $params)->fetchAll();
$cats = q('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$mine = q('SELECT event_id, status FROM registrations WHERE user_id = ?', [$me['id']])->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'Browse Events';
require __DIR__ . '/../includes/header.php';
?>
<div class="card mb-4"><div class="card-body">
    <form method="get" class="row g-2">
        <div class="col-lg-4"><div class="input-icon"><i class="fa-solid fa-magnifying-glass lead-i"></i><input class="form-control" name="q" placeholder="Search events, locations..." value="<?= e($fQ) ?>"></div></div>
        <div class="col-6 col-lg-2"><select class="form-select" name="category"><option value="0">All categories</option>
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $fCat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-6 col-lg-2"><select class="form-select" name="when">
            <option value="">Any date</option><option value="week" <?= $fWhen === 'week' ? 'selected' : '' ?>>Next 7 days</option><option value="month" <?= $fWhen === 'month' ? 'selected' : '' ?>>Next 30 days</option><option value="open" <?= $fWhen === 'open' ? 'selected' : '' ?>>Registration open</option></select></div>
        <div class="col-6 col-lg-2"><select class="form-select" name="sort">
            <option value="">Soonest first</option><option value="popular" <?= $fSort === 'popular' ? 'selected' : '' ?>>Most popular</option><option value="latest" <?= $fSort === 'latest' ? 'selected' : '' ?>>Recently added</option></select></div>
        <div class="col-6 col-lg-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">Search</button><a class="btn btn-light" href="<?= e(url('participant/events.php')) ?>" title="Reset"><i class="fa-solid fa-rotate-left"></i></a></div>
    </form>
</div></div>

<p class="text-muted small mb-3"><?= $total ?> event(s) found</p>
<div class="row g-4">
    <?php foreach ($events as $ev):
        $left = (int)$ev['max_participants'] - (int)$ev['taken'];
        $my = $mine[$ev['id']] ?? null; ?>
        <div class="col-md-6 col-xl-4">
            <div class="card event-card">
                <div class="position-relative"><?= event_cover($ev) ?>
                    <span class="cat-pill"><?= e($ev['category_name']) ?></span>
                    <div class="date-pill"><b><?= e(date('d', strtotime($ev['event_date']))) ?></b><small><?= e(date('M', strtotime($ev['event_date']))) ?></small></div></div>
                <div class="card-body pt-4">
                    <h5 class="fw-bold mb-2"><?= e($ev['title']) ?></h5>
                    <div class="meta-line mb-1"><i class="fa-regular fa-clock"></i><?= e(fmt_time($ev['start_time'])) ?> - <?= e(fmt_time($ev['end_time'])) ?></div>
                    <div class="meta-line mb-1"><i class="fa-solid fa-location-dot"></i><?= e($ev['location']) ?></div>
                    <div class="meta-line mb-3"><i class="fa-solid fa-users"></i><?= $left > 0 ? $left . ' seats left' : '<span class="text-danger fw-semibold">Fully booked</span>' ?></div>
                    <div class="d-flex gap-2 align-items-center">
                        <a class="btn btn-outline-primary btn-sm flex-grow-1" href="<?= e(url('participant/event_view.php?id=' . (int)$ev['id'])) ?>">View details</a>
                        <?php if ($my && in_array($my, ['pending', 'approved'], true)): ?><?= status_badge($my) ?><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php if (!$events): ?><div class="card"><div class="empty-state"><i class="fa-regular fa-calendar-xmark d-block"></i>No events match your search.</div></div><?php endif; ?>
<?= pager($page, $pages) ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>

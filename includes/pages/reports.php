<?php
/** Shared reports page (admin + organizer). Expects $ROLE and $me. */
require_once ROOT_PATH . '/includes/reports.php';
$isAdmin = $ROLE === 'admin';
$orgId = $isAdmin ? null : (int)$me['id'];

$catalog = report_catalog();
$type = get_str('type');
if (!isset($catalog[$type])) {
    $type = 'all_events';
}
$filters = [
    'from' => get_str('from'),
    'to' => get_str('to'),
    'event_id' => (int)($_GET['event_id'] ?? 0),
    'reg_status' => get_str('reg_status'),
];
$report = build_report($type, $orgId, $filters);

$metaParts = ['Generated: ' . date('M d, Y g:i A'), 'By: ' . $me['full_name'] . ' (' . role_label($ROLE) . ')'];
if (valid_date($filters['from'])) {
    $metaParts[] = 'From: ' . fmt_date($filters['from']);
}
if (valid_date($filters['to'])) {
    $metaParts[] = 'To: ' . fmt_date($filters['to']);
}
$metaParts[] = 'Records: ' . count($report['rows']);

$export = get_str('export');
if ($export === 'pdf' || $export === 'excel') {
    export_report($report, $metaParts, $export === 'pdf' ? 'pdf' : 'xlsx');
}

$events = q('SELECT id, title, event_date FROM events' . ($isAdmin ? '' : ' WHERE organizer_id = ?') . ' ORDER BY event_date DESC', $isAdmin ? [] : [$orgId])->fetchAll();
$qs = $_GET;
unset($qs['export']);
$qs['type'] = $type;

$pageTitle = 'Reports';
require ROOT_PATH . '/includes/header.php';
?>
<div class="page-head"><h2>Reports</h2></div>

<div class="card mb-3"><div class="card-body">
    <form method="get" class="row g-3 align-items-end">
        <div class="col-md-4 col-lg-3">
            <label class="form-label" for="type">Report type</label>
            <select class="form-select" name="type" id="type">
                <?php foreach ($catalog as $k => $label): ?><option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-4 col-lg-2"><label class="form-label" for="from">Event date from</label><input type="date" class="form-control" name="from" id="from" value="<?= e($filters['from']) ?>"></div>
        <div class="col-6 col-md-4 col-lg-2"><label class="form-label" for="to">Event date to</label><input type="date" class="form-control" name="to" id="to" value="<?= e($filters['to']) ?>"></div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="event_id">Event <small class="text-muted">(registrations / participants)</small></label>
            <select class="form-select" name="event_id" id="event_id">
                <option value="0">All events</option>
                <?php foreach ($events as $x): ?><option value="<?= (int)$x['id'] ?>" <?= $filters['event_id'] === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['title']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 col-lg-2">
            <label class="form-label" for="reg_status">Registration status</label>
            <select class="form-select" name="reg_status" id="reg_status">
                <option value="">Any</option>
                <?php foreach (['pending', 'approved', 'rejected', 'cancelled'] as $s): ?><option value="<?= $s ?>" <?= $filters['reg_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-chart-line me-1"></i> Generate report</button>
            <a class="btn btn-light" href="<?= e(url($ROLE . '/reports.php')) ?>">Reset</a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span><?= e($report['title']) ?> <span class="badge text-bg-light text-purple ms-1"><?= count($report['rows']) ?> records</span></span>
        <div class="d-flex gap-2 no-print">
            <a class="btn btn-danger btn-sm" href="?<?= e(http_build_query($qs + ['export' => 'pdf'])) ?>"><i class="fa-solid fa-file-pdf me-1"></i> Export PDF</a>
            <a class="btn btn-success btn-sm" href="?<?= e(http_build_query($qs + ['export' => 'excel'])) ?>"><i class="fa-solid fa-file-excel me-1"></i> Export Excel</a>
            <button class="btn btn-outline-secondary btn-sm" type="button" onclick="window.print()"><i class="fa-solid fa-print me-1"></i> Print</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-modern">
            <thead><tr><?php foreach ($report['headers'] as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($report['rows'] as $row): ?>
                <tr><?php foreach ($row as $cell): ?><td><?= e($cell) ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            <?php if (!$report['rows']): ?><tr><td colspan="<?= count($report['headers']) ?>"><div class="empty-state"><i class="fa-solid fa-chart-simple d-block"></i>No data for the selected filters.</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>

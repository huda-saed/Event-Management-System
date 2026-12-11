<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('participant');
$id = (int)($_GET['id'] ?? 0);
$today = date('Y-m-d');

$ev = q(EVENT_SELECT . ' WHERE e.id = ?', [$id])->fetch();
$reg = $ev ? q('SELECT * FROM registrations WHERE event_id = ? AND user_id = ?', [$id, $me['id']])->fetch() : null;
// Participants may open approved/completed/cancelled events, or any event they registered for
if (!$ev || (!in_array($ev['status'], ['approved', 'completed', 'cancelled'], true) && !$reg)) {
    flash('error', 'Event not found.');
    redirect('participant/events.php');
}

if (is_post()) {
    verify_csrf();
    if (post_str('action') === 'register') {
        [$ok, $msg] = register_for_event($id, (int)$me['id']);
        flash($ok ? 'success' : 'error', $msg);
    } elseif (post_str('action') === 'cancel' && $reg) {
        [$ok, $msg] = cancel_registration((int)$reg['id'], (int)$me['id']);
        flash($ok ? 'success' : 'error', $msg);
    }
    redirect('participant/event_view.php?id=' . $id);
}

$left = max(0, (int)$ev['max_participants'] - (int)$ev['taken']);
$pct = $ev['max_participants'] > 0 ? min(100, round($ev['taken'] / $ev['max_participants'] * 100)) : 0;
$active = $reg && in_array($reg['status'], ['pending', 'approved'], true);
$open = $ev['status'] === 'approved' && $ev['event_date'] >= $today && $ev['registration_deadline'] >= $today;

$pageTitle = 'Event Details';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h2><?= e($ev['title']) ?> <?= $ev['status'] !== 'approved' ? status_badge($ev['status']) : '' ?></h2>
    <a class="btn btn-light" href="<?= e(url('participant/events.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i> Back to events</a></div>
<div class="row g-4">
    <div class="col-lg-8">
        <?php $u = event_img_url($ev['image']); ?>
        <?php if ($u): ?><div class="event-cover-lg mb-3" style="background-image:url('<?= e($u) ?>')"></div>
        <?php else: ?><div class="event-cover-lg placeholder mb-3"><i class="fa-solid <?= e($ev['category_icon']) ?>"></i></div><?php endif; ?>
        <div class="card"><div class="card-body">
            <span class="badge text-bg-light text-purple mb-2"><i class="fa-solid <?= e($ev['category_icon']) ?> me-1"></i><?= e($ev['category_name']) ?></span>
            <h5 class="fw-bold">About this event</h5>
            <p class="mb-0" style="white-space:pre-line"><?= e($ev['description']) ?></p>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-body">
            <ul class="info-list">
                <li><i class="fa-regular fa-calendar"></i><div><div class="small text-muted">Date</div><b><?= e(fmt_date($ev['event_date'])) ?></b></div></li>
                <li><i class="fa-regular fa-clock"></i><div><div class="small text-muted">Time</div><b><?= e(fmt_time($ev['start_time'])) ?> - <?= e(fmt_time($ev['end_time'])) ?></b></div></li>
                <li><i class="fa-solid fa-location-dot"></i><div><div class="small text-muted">Location</div><b><?= e($ev['location']) ?></b></div></li>
                <li><i class="fa-solid fa-user-tie"></i><div><div class="small text-muted">Organizer</div><b><?= e($ev['organizer_name']) ?></b></div></li>
                <li><i class="fa-solid fa-hourglass-end"></i><div><div class="small text-muted">Register by</div><b><?= e(fmt_date($ev['registration_deadline'])) ?></b></div></li>
            </ul>
            <div class="d-flex justify-content-between small mb-1 mt-2"><span>Availability</span><span><b><?= $left ?></b> of <?= (int)$ev['max_participants'] ?> left</span></div>
            <div class="progress mb-3"><div class="progress-bar <?= $pct >= 100 ? 'full' : '' ?>" style="width:<?= $pct ?>%"></div></div>

            <?php if ($reg): ?>
                <div class="alert alert-light border small py-2">Your registration status: <?= status_badge($reg['status']) ?></div>
            <?php endif; ?>

            <?php if ($active): ?>
                <?php if ($ev['event_date'] >= $today): ?>
                <form method="post" class="js-confirm" data-title="Cancel your registration?" data-text="Your seat will be released." data-confirm="Yes, cancel it" data-color="#dc2626">
                    <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
                    <button class="btn btn-outline-danger w-100"><i class="fa-solid fa-xmark me-1"></i> Cancel registration</button>
                </form>
                <?php endif; ?>
            <?php elseif (!$open): ?>
                <button class="btn btn-secondary w-100" disabled><?= $ev['status'] !== 'approved' ? 'Registration not available' : ($ev['event_date'] < $today ? 'Event has ended' : 'Registration closed') ?></button>
            <?php elseif ($reg && $reg['status'] === 'rejected'): ?>
                <button class="btn btn-secondary w-100" disabled>Registration rejected</button>
            <?php elseif ($left <= 0): ?>
                <button class="btn btn-secondary w-100" disabled><i class="fa-solid fa-ban me-1"></i> Event is full</button>
            <?php else: ?>
                <form method="post" class="js-confirm" data-title="Register for this event?" data-text="<?= e($ev['title']) ?>" data-confirm="Register" data-icon="question" data-once>
                    <?= csrf_field() ?><input type="hidden" name="action" value="register">
                    <button class="btn btn-primary w-100 py-2"><i class="fa-solid fa-ticket me-1"></i> <?= $reg ? 'Register again' : 'Register now' ?></button>
                </form>
            <?php endif; ?>
        </div></div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

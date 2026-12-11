<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
$today = date('Y-m-d');
$siteName = setting('site_name', 'Event Management System');

$totals = [
    'events' => (int)q("SELECT COUNT(*) FROM events WHERE status IN ('approved','completed')")->fetchColumn(),
    'upcoming' => (int)q("SELECT COUNT(*) FROM events WHERE status = 'approved' AND event_date >= ?", [$today])->fetchColumn(),
    'people' => (int)q("SELECT COUNT(*) FROM users WHERE role = 'participant'")->fetchColumn(),
];
$events = q(EVENT_SELECT . " WHERE e.status = 'approved' AND e.event_date >= ? ORDER BY e.event_date, e.start_time LIMIT 6", [$today])->fetchAll();
$cats = q('SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = c.id AND e.status = \'approved\' AND e.event_date >= ?) AS total FROM categories c ORDER BY c.name', [$today])->fetchAll();

function landing_event_link(array $ev, ?array $user): string
{
    if (!$user) {
        return url('login.php');
    }
    return url($user['role'] . '/event_view.php?id=' . (int)$ev['id']);
}

$pageTitle = 'Home';
require __DIR__ . '/includes/public_header.php';
?>
<nav class="navbar navbar-expand-lg navbar-dark landing-nav">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-calendar-check me-2" style="color:#a78bfa"></i><?= e($siteName) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse justify-content-end" id="nav">
            <ul class="navbar-nav align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="#events">Events</a></li>
                <li class="nav-item"><a class="nav-link" href="#categories">Categories</a></li>
                <?php if ($user): ?>
                    <li class="nav-item"><a class="btn btn-primary btn-sm px-3" href="<?= e(url(role_home($user['role']))) ?>"><i class="fa-solid fa-gauge-high me-1"></i>My Dashboard</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('login.php')) ?>">Login</a></li>
                    <li class="nav-item"><a class="btn btn-primary btn-sm px-3" href="<?= e(url('register.php')) ?>">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge rounded-pill text-bg-light text-purple mb-3 px-3 py-2"><i class="fa-solid fa-star me-1"></i> Discover. Register. Attend.</span>
                <h1 class="mb-3">Conferences, workshops &amp; ceremonies &mdash; all in one place.</h1>
                <p class="lead mb-4">Browse upcoming events, reserve your seat in seconds and keep track of every registration from your personal dashboard.</p>
                <?php if ($user): ?>
                    <a class="btn btn-light btn-lg px-4 me-2 fw-semibold" href="<?= e(url(role_home($user['role']))) ?>">Go to dashboard</a>
                <?php else: ?>
                    <a class="btn btn-primary btn-lg px-4 me-2" href="<?= e(url('register.php')) ?>">Get started</a>
                    <a class="btn btn-outline-light btn-lg px-4" href="<?= e(url('login.php')) ?>">Login</a>
                <?php endif; ?>
            </div>
            <div class="col-lg-5">
                <div class="row g-3 text-center">
                    <div class="col-4"><div class="hero-stat"><b><?= $totals['events'] ?></b><small>Events</small></div></div>
                    <div class="col-4"><div class="hero-stat"><b><?= $totals['upcoming'] ?></b><small>Upcoming</small></div></div>
                    <div class="col-4"><div class="hero-stat"><b><?= $totals['people'] ?></b><small>Members</small></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5" id="categories" style="background:var(--gray-bg)">
    <div class="container">
        <h2 class="section-title text-center mb-4">Event categories</h2>
        <div class="row g-3 justify-content-center">
            <?php foreach ($cats as $c): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="cat-tile"><i class="fa-solid <?= e($c['icon']) ?>"></i>
                        <div class="fw-semibold"><?= e($c['name']) ?></div>
                        <small class="text-muted"><?= (int)$c['total'] ?> upcoming</small></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5" id="events">
    <div class="container">
        <h2 class="section-title text-center mb-1">Upcoming events</h2>
        <p class="text-center text-muted mb-4">Log in as a participant to register for any event.</p>
        <?php if (!$events): ?>
            <div class="empty-state"><i class="fa-regular fa-calendar-xmark d-block"></i>No upcoming events yet. Please check back soon.</div>
        <?php endif; ?>
        <div class="row g-4">
            <?php foreach ($events as $ev): $left = (int)$ev['max_participants'] - (int)$ev['taken']; ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card event-card">
                        <div class="position-relative">
                            <?= event_cover($ev) ?>
                            <span class="cat-pill"><?= e($ev['category_name']) ?></span>
                            <div class="date-pill"><b><?= e(date('d', strtotime($ev['event_date']))) ?></b><small><?= e(date('M', strtotime($ev['event_date']))) ?></small></div>
                        </div>
                        <div class="card-body pt-4">
                            <h5 class="fw-bold mb-2"><?= e($ev['title']) ?></h5>
                            <div class="meta-line mb-1"><i class="fa-regular fa-clock"></i><?= e(fmt_time($ev['start_time'])) ?> - <?= e(fmt_time($ev['end_time'])) ?></div>
                            <div class="meta-line mb-1"><i class="fa-solid fa-location-dot"></i><?= e($ev['location']) ?></div>
                            <div class="meta-line mb-3"><i class="fa-solid fa-users"></i><?= $left > 0 ? $left . ' seats left' : '<span class="text-danger fw-semibold">Fully booked</span>' ?></div>
                            <a class="btn btn-outline-primary btn-sm w-100" href="<?= e(landing_event_link($ev, $user)) ?>">View details</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<footer class="landing-footer text-center">
    <div class="container small">&copy; <?= date('Y') ?> <?= e($siteName) ?> &middot; Built with PHP, MySQL &amp; Bootstrap 5</div>
</footer>
<?php require __DIR__ . '/includes/public_footer.php'; ?>

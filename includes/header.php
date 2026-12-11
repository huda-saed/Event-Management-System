<?php
/** Dashboard layout: <head>, sidebar and top navigation. Expects $pageTitle (and optional $useCharts). */
$user = current_user();
$role = $user['role'];
$pageTitle = $pageTitle ?? 'Dashboard';
$siteName = setting('site_name', 'Event Management System');
$unread = (int)q('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']])->fetchColumn();
$latestNotes = q('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 5', [$user['id']])->fetchAll();
$pendingCount = $role === 'admin' ? (int)q("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn() : 0;

$menus = [
    'admin' => [
        ['section' => 'Main'],
        ['Dashboard', 'fa-gauge-high', 'dashboard.php'],
        ['section' => 'Events'],
        ['All Events', 'fa-calendar-days', 'events.php', 'q' => ['status' => ''], 'also' => ['event_form.php', 'event_view.php']],
        ['Pending Approvals', 'fa-clipboard-check', 'events.php', 'q' => ['status' => 'pending'], 'badge' => $pendingCount],
        ['Registrations', 'fa-ticket', 'registrations.php'],
        ['Categories', 'fa-tags', 'categories.php'],
        ['section' => 'Users'],
        ['All Users', 'fa-users', 'users.php', 'q' => ['role' => ''], 'also' => ['user_form.php']],
        ['Organizers', 'fa-user-tie', 'users.php', 'q' => ['role' => 'organizer']],
        ['Participants', 'fa-user-graduate', 'users.php', 'q' => ['role' => 'participant']],
        ['section' => 'System'],
        ['Reports', 'fa-chart-pie', 'reports.php'],
        ['Settings', 'fa-gear', 'settings.php'],
        ['Notifications', 'fa-bell', 'notifications.php', 'badge' => $unread],
        ['My Profile', 'fa-id-badge', 'profile.php'],
    ],
    'organizer' => [
        ['section' => 'Main'],
        ['Dashboard', 'fa-gauge-high', 'dashboard.php'],
        ['section' => 'My Events'],
        ['My Events', 'fa-calendar-days', 'events.php', 'also' => ['event_view.php']],
        ['Create Event', 'fa-circle-plus', 'event_form.php'],
        ['Registrations', 'fa-ticket', 'registrations.php'],
        ['Reports', 'fa-chart-pie', 'reports.php'],
        ['section' => 'Account'],
        ['Notifications', 'fa-bell', 'notifications.php', 'badge' => $unread],
        ['My Profile', 'fa-id-badge', 'profile.php'],
    ],
    'participant' => [
        ['section' => 'Main'],
        ['Dashboard', 'fa-gauge-high', 'dashboard.php'],
        ['Browse Events', 'fa-magnifying-glass', 'events.php', 'also' => ['event_view.php']],
        ['My Registrations', 'fa-ticket', 'my_registrations.php'],
        ['section' => 'Account'],
        ['Notifications', 'fa-bell', 'notifications.php', 'badge' => $unread],
        ['My Profile', 'fa-id-badge', 'profile.php'],
    ],
][$role];

$curFile = basename($_SERVER['SCRIPT_NAME']);
$isActive = function (array $it) use ($curFile): bool {
    $files = array_merge([$it[2]], $it['also'] ?? []);
    if (!in_array($curFile, $files, true)) {
        return false;
    }
    foreach ($it['q'] ?? [] as $k => $v) {
        if ((string)($_GET[$k] ?? '') !== $v) {
            return false;
        }
    }
    return true;
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e($siteName) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="app-body">
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<aside class="sidebar" id="sidebar">
    <a class="sidebar-brand" href="<?= e(url(role_home($role))) ?>">
        <span class="brand-icon"><i class="fa-solid fa-calendar-check"></i></span>
        <span class="brand-text"><?= e($siteName) ?></span>
    </a>
    <nav class="sidebar-nav">
        <?php foreach ($menus as $it): ?>
            <?php if (isset($it['section'])): ?>
                <div class="nav-section"><?= e($it['section']) ?></div>
                <?php continue; ?>
            <?php endif; ?>
            <?php
            $href = $it[2];
            if (!empty($it['q'])) {
                $qs = array_filter($it['q'], fn($v) => $v !== '');
                $href .= $qs ? '?' . http_build_query($qs) : '';
            }
            ?>
            <a class="nav-link-item <?= $isActive($it) ? 'active' : '' ?>" href="<?= e(url($role . '/' . $href)) ?>">
                <i class="fa-solid <?= e($it[1]) ?>"></i><span><?= e($it[0]) ?></span>
                <?php if (!empty($it['badge'])): ?><span class="nav-badge"><?= (int)$it['badge'] ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <form method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn-logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>
</aside>

<div class="main-area">
    <header class="topbar">
        <button class="icon-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle menu"><i class="fa-solid fa-bars"></i></button>
        <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
        <div class="topbar-right">
            <div class="dropdown">
                <button class="icon-btn position-relative" data-bs-toggle="dropdown" aria-expanded="false" type="button" aria-label="Notifications">
                    <i class="fa-regular fa-bell"></i>
                    <?php if ($unread): ?><span class="notif-dot"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-menu p-0">
                    <div class="px-3 py-2 fw-semibold border-bottom">Notifications</div>
                    <?php if (!$latestNotes): ?>
                        <div class="p-3 text-muted small">No notifications yet.</div>
                    <?php endif; ?>
                    <?php foreach ($latestNotes as $n): ?>
                        <a class="dropdown-item notif-item <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= e(url($role . '/notifications.php')) ?>">
                            <div class="fw-semibold small"><?= e($n['title']) ?></div>
                            <div class="text-muted small text-wrap"><?= e(mb_strimwidth($n['message'], 0, 80, '...')) ?></div>
                            <div class="text-muted" style="font-size:11px"><?= e(time_ago($n['created_at'])) ?></div>
                        </a>
                    <?php endforeach; ?>
                    <a class="dropdown-item text-center small text-primary-emphasis py-2 border-top" href="<?= e(url($role . '/notifications.php')) ?>">View all</a>
                </div>
            </div>
            <div class="dropdown">
                <button class="user-chip" data-bs-toggle="dropdown" aria-expanded="false" type="button">
                    <span class="avatar"><?= e(initials($user['full_name'])) ?></span>
                    <span class="d-none d-md-block text-start lh-sm">
                        <span class="d-block fw-semibold small"><?= e($user['full_name']) ?></span>
                        <span class="d-block text-muted" style="font-size:11px"><?= e(role_label($role)) ?></span>
                    </span>
                    <i class="fa-solid fa-chevron-down small text-muted"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= e(url($role . '/profile.php')) ?>"><i class="fa-solid fa-id-badge me-2"></i>My Profile</a></li>
                    <li><a class="dropdown-item" href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-house me-2"></i>Home page</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="post" action="<?= e(url('logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button class="dropdown-item text-danger" type="submit"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>
    <main class="content">

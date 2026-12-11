<?php
/** General helpers: escaping, URLs, flash, CSRF, validation, formatting, uploads. */

const EVENT_SELECT = "SELECT e.*, c.name AS category_name, c.icon AS category_icon, u.full_name AS organizer_name,
    (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status IN ('pending','approved')) AS taken
    FROM events e
    JOIN categories c ON c.id = e.category_id
    JOIN users u ON u.id = e.organizer_id";

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path)
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function post_str(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

function get_str(string $key): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function pull_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $t = $_POST['csrf_token'] ?? '';
    if (!is_string($t) || !hash_equals((string)($_SESSION['csrf'] ?? ''), $t)) {
        http_response_code(419);
        exit('Security token mismatch or expired session. Please go back, refresh the page and try again.');
    }
}

/* ---------- Validation ---------- */
function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x !== false && $x->format('Y-m-d') === $d;
}

function valid_time(string $t): bool
{
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $t);
}

function valid_password(string $p): ?string
{
    if (strlen($p) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}

/* ---------- Formatting ---------- */
function fmt_date(?string $d): string
{
    return $d ? date('M d, Y', strtotime($d)) : '-';
}

function fmt_time(?string $t): string
{
    return $t ? date('g:i A', strtotime($t)) : '-';
}

function fmt_dt(?string $d): string
{
    return $d ? date('M d, Y g:i A', strtotime($d)) : '-';
}

function time_ago(string $dt): string
{
    $diff = time() - strtotime($dt);
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' min ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' hr ago';
    }
    return floor($diff / 86400) . ' day(s) ago';
}

function status_badge(string $s): string
{
    return '<span class="badge-status st-' . e($s) . '">' . e(ucfirst($s)) . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $out = strtoupper(substr($parts[0] ?? '', 0, 1));
    if (count($parts) > 1) {
        $out .= strtoupper(substr(end($parts), 0, 1));
    }
    return $out ?: '?';
}

/* ---------- Settings ---------- */
function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        try {
            $cache = db()->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable $ex) {
            $cache = [];
        }
    }
    return isset($cache[$key]) ? (string)$cache[$key] : $default;
}

/* ---------- Notifications ---------- */
function notify(int $userId, string $title, string $message, ?string $link = null): void
{
    q('INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)', [$userId, $title, $message, $link]);
}

function notify_admins(string $title, string $message, ?string $link = null): void
{
    foreach (q("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll() as $a) {
        notify((int)$a['id'], $title, $message, $link);
    }
}

/* ---------- Event helpers ---------- */
function event_img_url(?string $img): ?string
{
    return $img ? url('uploads/events/' . rawurlencode($img)) : null;
}

function event_cover(array $ev, string $cls = 'event-cover'): string
{
    $u = event_img_url($ev['image'] ?? null);
    if ($u) {
        return '<div class="' . e($cls) . '" style="background-image:url(\'' . e($u) . '\')"></div>';
    }
    $icon = $ev['category_icon'] ?? 'fa-calendar-days';
    return '<div class="' . e($cls) . ' placeholder"><i class="fa-solid ' . e($icon) . '"></i></div>';
}

function delete_event_image(?string $img): void
{
    if ($img && strpos($img, 'sample-') !== 0 && preg_match('/^[a-f0-9]+\.(jpg|png|webp|gif)$/', $img)) {
        $f = UPLOAD_DIR . 'events/' . $img;
        if (is_file($f)) {
            @unlink($f);
        }
    }
}

/** Mark approved events whose date has passed as completed. */
function sync_event_status(): void
{
    try {
        q("UPDATE events SET status = 'completed' WHERE status = 'approved' AND event_date < ?", [date('Y-m-d')]);
    } catch (Throwable $ex) {
        // ignore (e.g. while the database is not yet imported)
    }
}

/* ---------- Uploads ---------- */
function upload_image(array $file, string $sub, ?string &$error): ?string
{
    $error = null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Image upload failed. Please try again.';
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $error = 'Image must be smaller than 2 MB.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? null;
    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        $error = 'Only JPG, PNG, WEBP or GIF images are allowed.';
        return null;
    }
    $dir = UPLOAD_DIR . $sub . '/';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        $error = 'Could not save the uploaded image. Check folder permissions on /uploads.';
        return null;
    }
    return $name;
}

/* ---------- Pagination ---------- */
function paginate(int $total, int $per, int $page): array
{
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    return [$page, $pages, ($page - 1) * $per];
}

function pager(int $page, int $pages): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="mt-4"><ul class="pagination justify-content-center flex-wrap">';
    for ($i = 1; $i <= $pages; $i++) {
        $qs = http_build_query(array_merge($_GET, ['page' => $i]));
        $html .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="?' . e($qs) . '">' . $i . '</a></li>';
    }
    return $html . '</ul></nav>';
}

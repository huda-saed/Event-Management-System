<?php
/** Session based authentication and role based access control. */

const ROLES = ['admin', 'organizer', 'participant'];

function role_label(string $role): string
{
    return ['admin' => 'Super Admin', 'organizer' => 'Event Organizer', 'participant' => 'Participant'][$role] ?? ucfirst($role);
}

function role_home(string $role): string
{
    return $role . '/dashboard.php';
}

/** Currently logged-in user (fresh from DB, so deactivation takes effect at once) or null. */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['uid'])) {
        $row = q('SELECT id, full_name, email, phone, role, status, created_at FROM users WHERE id = ?', [(int)$_SESSION['uid']])->fetch();
        if ($row && $row['status'] === 'active') {
            $user = $row;
        } else {
            unset($_SESSION['uid']);
        }
    }
    return $user;
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    unset($_SESSION['login_fails'], $_SESSION['login_lock']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '';
        }
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
    return $u;
}

function require_role(string $role): array
{
    $u = require_login();
    if ($u['role'] !== $role) {
        flash('error', 'Access denied. You do not have permission to open that page.');
        redirect(role_home($u['role']));
    }
    return $u;
}

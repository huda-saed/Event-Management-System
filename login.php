<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($u = current_user()) {
    redirect(role_home($u['role']));
}

$error = '';
$email = '';
if (is_post()) {
    verify_csrf();
    $email = strtolower(post_str('email'));
    $pass = (string)($_POST['password'] ?? '');

    if (($_SESSION['login_lock'] ?? 0) > time()) {
        $error = 'Too many failed attempts. Please wait a few minutes and try again.';
    } elseif ($email === '' || $pass === '') {
        $error = 'Please enter your email and password.';
    } else {
        $row = q('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        if ($row && password_verify($pass, $row['password'])) {
            if ($row['status'] !== 'active') {
                $error = 'Your account has been deactivated. Please contact the administrator.';
            } else {
                if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
                    q('UPDATE users SET password = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
                }
                $intended = $_SESSION['intended'] ?? '';
                unset($_SESSION['intended']);
                login_user($row);
                flash('success', 'Welcome back, ' . $row['full_name'] . '!');
                // Only follow "intended" URLs that point into this app and into the user's own area
                $prefix = BASE_URL . '/' . $row['role'] . '/';
                if ($intended !== '' && strpos($intended, $prefix) === 0 && strpos($intended, '//') === false) {
                    header('Location: ' . $intended);
                    exit;
                }
                redirect(role_home($row['role']));
            }
        } else {
            $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
            if ($_SESSION['login_fails'] >= 5) {
                $_SESSION['login_lock'] = time() + 300;
                $_SESSION['login_fails'] = 0;
            }
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Login';
$bodyClass = 'auth-body';
require __DIR__ . '/includes/public_header.php';
?>
<div class="auth-card">
    <div class="text-center mb-4">
        <div class="auth-logo"><i class="fa-solid fa-calendar-check"></i></div>
        <h3 class="fw-bold mb-1" style="color:var(--navy)">Welcome back</h3>
        <p class="text-muted mb-0">Sign in to <?= e(setting('site_name', 'Event Management System')) ?></p>
    </div>
    <?php if ($error): ?><div class="alert alert-danger py-2 small"><i class="fa-solid fa-circle-exclamation me-1"></i><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate data-once>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <div class="input-icon"><i class="fa-regular fa-envelope lead-i"></i>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required autofocus></div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <div class="input-icon"><i class="fa-solid fa-lock lead-i"></i>
                <input type="password" class="form-control" id="password" name="password" placeholder="Your password" required>
                <button type="button" class="toggle-pass" data-target="#password" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div>
        </div>
        <button class="btn btn-primary w-100 py-2 fw-semibold" type="submit"><i class="fa-solid fa-right-to-bracket me-1"></i> Login</button>
    </form>
    <p class="text-center mt-3 mb-3 small">Don't have an account? <a href="<?= e(url('register.php')) ?>" class="fw-semibold">Register as participant</a></p>
    <div class="demo-box">
        <div class="fw-semibold mb-1"><i class="fa-solid fa-flask me-1"></i> Demo accounts (click to fill)</div>
        <button type="button" data-demo-email="admin@ems.com" data-demo-pass="Admin@123">Super Admin</button>
        <button type="button" data-demo-email="organizer1@ems.com" data-demo-pass="Organizer@123">Organizer</button>
        <button type="button" data-demo-email="participant1@ems.com" data-demo-pass="Participant@123">Participant</button>
    </div>
    <p class="text-center mt-3 mb-0 small"><a href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back to home</a></p>
</div>
<?php require __DIR__ . '/includes/public_footer.php'; ?>

<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($u = current_user()) {
    redirect(role_home($u['role']));
}

$errors = [];
$f = ['full_name' => '', 'email' => '', 'phone' => ''];
$open = setting('allow_public_signup', '1') === '1';

if (is_post()) {
    verify_csrf();
    if (!$open) {
        $errors[] = 'Public registration is currently disabled.';
    }
    $f['full_name'] = post_str('full_name');
    $f['email'] = strtolower(post_str('email'));
    $f['phone'] = post_str('phone');
    $pass = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($f['full_name'] === '' || mb_strlen($f['full_name']) < 3 || mb_strlen($f['full_name']) > 120) {
        $errors[] = 'Please enter your full name (3 - 120 characters).';
    }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($f['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,30}$/', $f['phone'])) {
        $errors[] = 'Phone number may only contain digits, spaces, +, - and parentheses.';
    }
    if ($msg = valid_password($pass)) {
        $errors[] = $msg;
    }
    if ($pass !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$errors && q('SELECT id FROM users WHERE email = ?', [$f['email']])->fetch()) {
        $errors[] = 'An account with this email already exists.';
    }
    if (!$errors) {
        q("INSERT INTO users (full_name, email, password, phone, role, status) VALUES (?, ?, ?, ?, 'participant', 'active')",
            [$f['full_name'], $f['email'], password_hash($pass, PASSWORD_DEFAULT), $f['phone'] ?: null]);
        $newId = (int)db()->lastInsertId();
        notify($newId, 'Welcome!', 'Your account has been created. Browse events and register for the ones you like.', 'participant/events.php');
        flash('success', 'Account created successfully. You can log in now.');
        redirect('login.php');
    }
}

$pageTitle = 'Register';
$bodyClass = 'auth-body';
require __DIR__ . '/includes/public_header.php';
?>
<div class="auth-card wide">
    <div class="text-center mb-4">
        <div class="auth-logo"><i class="fa-solid fa-user-plus"></i></div>
        <h3 class="fw-bold mb-1" style="color:var(--navy)">Create your account</h3>
        <p class="text-muted mb-0">Join as a participant and register for events</p>
    </div>
    <?php if (!$open): ?><div class="alert alert-warning small">Public registration is currently disabled by the administrator.</div><?php endif; ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger small py-2"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" novalidate data-once>
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label required" for="full_name">Full name</label>
                <div class="input-icon"><i class="fa-regular fa-user lead-i"></i>
                    <input type="text" class="form-control" id="full_name" name="full_name" maxlength="120" value="<?= e($f['full_name']) ?>" required></div>
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="email">Email</label>
                <div class="input-icon"><i class="fa-regular fa-envelope lead-i"></i>
                    <input type="email" class="form-control" id="email" name="email" maxlength="150" value="<?= e($f['email']) ?>" required></div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="phone">Phone</label>
                <div class="input-icon"><i class="fa-solid fa-phone lead-i"></i>
                    <input type="text" class="form-control" id="phone" name="phone" maxlength="30" value="<?= e($f['phone']) ?>"></div>
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="password">Password</label>
                <div class="input-icon"><i class="fa-solid fa-lock lead-i"></i>
                    <input type="password" class="form-control" id="password" name="password" required>
                    <button type="button" class="toggle-pass" data-target="#password" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div>
                <div class="form-text">Min. 8 characters with letters and numbers.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="confirm_password">Confirm password</label>
                <div class="input-icon"><i class="fa-solid fa-lock lead-i"></i>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required></div>
            </div>
        </div>
        <button class="btn btn-primary w-100 py-2 fw-semibold mt-4" type="submit" <?= $open ? '' : 'disabled' ?>><i class="fa-solid fa-user-plus me-1"></i> Create account</button>
    </form>
    <p class="text-center mt-3 mb-0 small">Already registered? <a href="<?= e(url('login.php')) ?>" class="fw-semibold">Login here</a></p>
</div>
<?php require __DIR__ . '/includes/public_footer.php'; ?>

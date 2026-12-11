<?php
/** Shared profile page (all roles). Expects $ROLE and $me. */
$errors = [];
$f = ['full_name' => $me['full_name'], 'email' => $me['email'], 'phone' => (string)$me['phone']];

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    if ($action === 'profile') {
        $f['full_name'] = post_str('full_name');
        $f['email'] = strtolower(post_str('email'));
        $f['phone'] = post_str('phone');
        if (mb_strlen($f['full_name']) < 3 || mb_strlen($f['full_name']) > 120) {
            $errors[] = 'Please enter your full name (3 - 120 characters).';
        }
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 150) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (q('SELECT id FROM users WHERE email = ? AND id <> ?', [$f['email'], $me['id']])->fetch()) {
            $errors[] = 'That email address is already used by another account.';
        }
        if ($f['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,30}$/', $f['phone'])) {
            $errors[] = 'Phone number may only contain digits, spaces, +, - and parentheses.';
        }
        if (!$errors) {
            q('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?', [$f['full_name'], $f['email'], $f['phone'] ?: null, $me['id']]);
            flash('success', 'Profile updated successfully.');
            redirect($ROLE . '/profile.php');
        }
    } elseif ($action === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');
        $hash = (string)q('SELECT password FROM users WHERE id = ?', [$me['id']])->fetchColumn();
        if (!password_verify($cur, $hash)) {
            $errors[] = 'Your current password is incorrect.';
        }
        if ($msg = valid_password($new)) {
            $errors[] = $msg;
        }
        if ($new !== $conf) {
            $errors[] = 'New password and confirmation do not match.';
        }
        if (!$errors) {
            q('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed successfully.');
            redirect($ROLE . '/profile.php');
        }
    }
}

$pageTitle = 'My Profile';
require ROOT_PATH . '/includes/header.php';
?>
<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card text-center"><div class="card-body py-4">
            <div class="avatar mx-auto mb-3" style="width:84px;height:84px;font-size:1.8rem"><?= e(initials($me['full_name'])) ?></div>
            <h5 class="fw-bold mb-1"><?= e($me['full_name']) ?></h5>
            <span class="badge-status role-<?= e($ROLE) ?>"><?= e(role_label($ROLE)) ?></span>
            <hr>
            <div class="text-start small">
                <div class="mb-2"><i class="fa-regular fa-envelope text-purple me-2"></i><?= e($me['email']) ?></div>
                <div class="mb-2"><i class="fa-solid fa-phone text-purple me-2"></i><?= e($me['phone'] ?: 'Not provided') ?></div>
                <div><i class="fa-regular fa-calendar text-purple me-2"></i>Member since <?= e(fmt_date($me['created_at'])) ?></div>
            </div>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header">Profile information</div><div class="card-body">
            <form method="post" novalidate data-once>
                <?= csrf_field() ?><input type="hidden" name="action" value="profile">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label required" for="full_name">Full name</label>
                        <input class="form-control" id="full_name" name="full_name" maxlength="120" value="<?= e($f['full_name']) ?>" required></div>
                    <div class="col-md-6"><label class="form-label required" for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="150" value="<?= e($f['email']) ?>" required></div>
                    <div class="col-md-6"><label class="form-label" for="phone">Phone</label>
                        <input class="form-control" id="phone" name="phone" maxlength="30" value="<?= e($f['phone']) ?>"></div>
                </div>
                <button class="btn btn-primary mt-3" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i> Save changes</button>
            </form>
        </div></div>
        <div class="card"><div class="card-header">Change password</div><div class="card-body">
            <form method="post" novalidate data-once autocomplete="off">
                <?= csrf_field() ?><input type="hidden" name="action" value="password">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label required" for="current_password">Current password</label><input type="password" class="form-control" id="current_password" name="current_password" required></div>
                    <div class="col-md-4"><label class="form-label required" for="new_password">New password</label><input type="password" class="form-control" id="new_password" name="new_password" required></div>
                    <div class="col-md-4"><label class="form-label required" for="confirm_password">Confirm new password</label><input type="password" class="form-control" id="confirm_password" name="confirm_password" required></div>
                </div>
                <div class="form-text">Min. 8 characters with letters and numbers.</div>
                <button class="btn btn-navy mt-3" type="submit"><i class="fa-solid fa-key me-1"></i> Update password</button>
            </form>
        </div></div>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$u = null;
if ($id) {
    $u = q('SELECT * FROM users WHERE id = ?', [$id])->fetch();
    if (!$u) {
        flash('error', 'User not found.');
        redirect('admin/users.php');
    }
}
$presetRole = get_str('role');
$f = $u ?: ['full_name' => '', 'email' => '', 'phone' => '', 'role' => in_array($presetRole, ROLES, true) ? $presetRole : 'organizer', 'status' => 'active'];
$errors = [];

if (is_post()) {
    verify_csrf();
    $f['full_name'] = post_str('full_name');
    $f['email'] = strtolower(post_str('email'));
    $f['phone'] = post_str('phone');
    $f['role'] = post_str('role');
    $f['status'] = post_str('status');
    $pass = (string)($_POST['password'] ?? '');

    if (mb_strlen($f['full_name']) < 3 || mb_strlen($f['full_name']) > 120) {
        $errors[] = 'Full name is required (3 - 120 characters).';
    }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 150) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (q('SELECT id FROM users WHERE email = ? AND id <> ?', [$f['email'], $id])->fetch()) {
        $errors[] = 'This email is already in use.';
    }
    if ($f['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,30}$/', $f['phone'])) {
        $errors[] = 'Phone number format is invalid.';
    }
    if (!in_array($f['role'], ROLES, true)) {
        $errors[] = 'Please select a valid role.';
    }
    if (!in_array($f['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Please select a valid status.';
    }
    if ($id === (int)$me['id'] && ($f['role'] !== 'admin' || $f['status'] !== 'active')) {
        $errors[] = 'You cannot change your own role or deactivate your own account.';
    }
    if (!$u || $pass !== '') {
        if ($m = valid_password($pass)) {
            $errors[] = $m;
        }
    }
    if (!$errors) {
        if ($u) {
            q('UPDATE users SET full_name=?, email=?, phone=?, role=?, status=? WHERE id=?', [$f['full_name'], $f['email'], $f['phone'] ?: null, $f['role'], $f['status'], $id]);
            if ($pass !== '') {
                q('UPDATE users SET password = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
            }
            flash('success', 'User updated successfully.');
        } else {
            q('INSERT INTO users (full_name, email, password, phone, role, status) VALUES (?,?,?,?,?,?)',
                [$f['full_name'], $f['email'], password_hash($pass, PASSWORD_DEFAULT), $f['phone'] ?: null, $f['role'], $f['status']]);
            flash('success', 'User created successfully.');
        }
        redirect('admin/users.php' . ($f['role'] !== 'admin' ? '?role=' . $f['role'] : ''));
    }
}

$pageTitle = $u ? 'Edit User' : 'Add User';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h2><?= e($pageTitle) ?></h2><a class="btn btn-light" href="<?= e(url('admin/users.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i> Back</a></div>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="card" style="max-width:820px"><div class="card-body">
    <form method="post" novalidate data-once autocomplete="off">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label required" for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" maxlength="120" value="<?= e($f['full_name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label required" for="email">Email</label><input type="email" class="form-control" id="email" name="email" maxlength="150" value="<?= e($f['email']) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" maxlength="30" value="<?= e((string)$f['phone']) ?>"></div>
            <div class="col-md-6"><label class="form-label <?= $u ? '' : 'required' ?>" for="password">Password <?= $u ? '<small class="text-muted">(leave blank to keep current)</small>' : '' ?></label>
                <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" <?= $u ? '' : 'required' ?>></div>
            <div class="col-md-6"><label class="form-label required" for="role">Role</label>
                <select class="form-select" id="role" name="role"><?php foreach (ROLES as $r): ?><option value="<?= $r ?>" <?= $f['role'] === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label required" for="status">Status</label>
                <select class="form-select" id="status" name="status"><option value="active" <?= $f['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $f['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
        </div>
        <button class="btn btn-primary mt-4" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i> <?= $u ? 'Update user' : 'Create user' ?></button>
    </form>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

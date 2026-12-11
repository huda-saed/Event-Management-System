<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');
$errors = [];

if (is_post()) {
    verify_csrf();
    $name = post_str('site_name');
    $mail = post_str('contact_email');
    $tag = post_str('site_tagline');
    if ($name === '' || mb_strlen($name) > 80) {
        $errors[] = 'Site name is required (max 80 characters).';
    }
    if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid contact email.';
    }
    if (!$errors) {
        $vals = ['site_name' => $name, 'site_tagline' => mb_substr($tag, 0, 150), 'contact_email' => $mail,
            'auto_approve_registrations' => isset($_POST['auto_approve_registrations']) ? '1' : '0',
            'allow_public_signup' => isset($_POST['allow_public_signup']) ? '1' : '0',
            'events_need_approval' => isset($_POST['events_need_approval']) ? '1' : '0'];
        foreach ($vals as $k => $v) {
            q('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, $v]);
        }
        flash('success', 'System settings saved.');
        redirect('admin/settings.php');
    }
}
$pageTitle = 'System Settings';
require __DIR__ . '/../includes/header.php';
$chk = fn($k, $d = '0') => setting($k, $d) === '1' ? 'checked' : '';
?>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" novalidate data-once>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-6"><div class="card h-100"><div class="card-header">General</div><div class="card-body">
            <div class="mb-3"><label class="form-label required" for="site_name">Site name</label><input class="form-control" id="site_name" name="site_name" maxlength="80" value="<?= e(setting('site_name', 'Event Management System')) ?>" required></div>
            <div class="mb-3"><label class="form-label" for="site_tagline">Tagline</label><input class="form-control" id="site_tagline" name="site_tagline" maxlength="150" value="<?= e(setting('site_tagline')) ?>"></div>
            <div><label class="form-label" for="contact_email">Contact email</label><input type="email" class="form-control" id="contact_email" name="contact_email" value="<?= e(setting('contact_email')) ?>"></div>
        </div></div></div>
        <div class="col-lg-6"><div class="card h-100"><div class="card-header">Behaviour</div><div class="card-body">
            <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="a1" name="auto_approve_registrations" <?= $chk('auto_approve_registrations') ?>>
                <label class="form-check-label" for="a1"><b>Auto-approve registrations</b><br><small class="text-muted">If off, organizers approve each registration manually.</small></label></div>
            <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="a2" name="events_need_approval" <?= $chk('events_need_approval', '1') ?>>
                <label class="form-check-label" for="a2"><b>Organizer events need admin approval</b><br><small class="text-muted">If off, submitted events are published immediately.</small></label></div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="a3" name="allow_public_signup" <?= $chk('allow_public_signup', '1') ?>>
                <label class="form-check-label" for="a3"><b>Allow public participant sign-up</b><br><small class="text-muted">Controls the Register page.</small></label></div>
        </div></div></div>
    </div>
    <button class="btn btn-primary mt-3" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i> Save settings</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>

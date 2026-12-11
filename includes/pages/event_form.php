<?php
/** Shared create/edit event form. Expects $ROLE ('admin'|'organizer') and $me. */
$isAdmin = $ROLE === 'admin';
$id = (int)($_GET['id'] ?? 0);
$ev = null;
if ($id) {
    $ev = q('SELECT * FROM events WHERE id = ?', [$id])->fetch();
    if (!$ev || (!$isAdmin && (int)$ev['organizer_id'] !== (int)$me['id'])) {
        flash('error', 'Event not found.');
        redirect($ROLE . '/events.php');
    }
    if (!$isAdmin && $ev['status'] === 'completed') {
        flash('error', 'Completed events can no longer be edited.');
        redirect($ROLE . '/events.php');
    }
}
$cats = q('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$orgs = $isAdmin ? q("SELECT id, full_name, role FROM users WHERE role IN ('organizer','admin') AND status = 'active' ORDER BY role, full_name")->fetchAll() : [];

$f = $ev ?: [
    'title' => '', 'description' => '', 'category_id' => '', 'image' => null, 'event_date' => '', 'start_time' => '09:00',
    'end_time' => '17:00', 'location' => '', 'max_participants' => 100, 'organizer_id' => $me['id'],
    'registration_deadline' => '', 'status' => $isAdmin ? 'approved' : 'draft', 'admin_note' => null,
];
$errors = [];

if (is_post()) {
    verify_csrf();
    $f['title'] = post_str('title');
    $f['description'] = post_str('description');
    $f['category_id'] = (int)($_POST['category_id'] ?? 0);
    $f['event_date'] = post_str('event_date');
    $f['start_time'] = substr(post_str('start_time'), 0, 5);
    $f['end_time'] = substr(post_str('end_time'), 0, 5);
    $f['location'] = post_str('location');
    $f['max_participants'] = (int)($_POST['max_participants'] ?? 0);
    $f['registration_deadline'] = post_str('registration_deadline');
    $f['organizer_id'] = $isAdmin ? (int)($_POST['organizer_id'] ?? 0) : (int)$me['id'];
    $today = date('Y-m-d');

    if ($f['title'] === '' || mb_strlen($f['title']) < 3 || mb_strlen($f['title']) > 180) {
        $errors[] = 'Event title is required (3 - 180 characters).';
    }
    if ($f['description'] === '' || mb_strlen($f['description']) < 10) {
        $errors[] = 'Please provide a description of at least 10 characters.';
    }
    if (!in_array($f['category_id'], array_map('intval', array_column($cats, 'id')), true)) {
        $errors[] = 'Please select a valid category.';
    }
    if (!valid_date($f['event_date'])) {
        $errors[] = 'Please choose a valid event date.';
    } elseif (!$ev && $f['event_date'] < $today) {
        $errors[] = 'The event date cannot be in the past.';
    }
    if (!valid_time($f['start_time']) || !valid_time($f['end_time'])) {
        $errors[] = 'Please provide valid start and end times.';
    } elseif ($f['end_time'] <= $f['start_time']) {
        $errors[] = 'End time must be later than the start time.';
    }
    if ($f['location'] === '' || mb_strlen($f['location']) > 200) {
        $errors[] = 'Event location is required (max 200 characters).';
    }
    if ($f['max_participants'] < 1 || $f['max_participants'] > 100000) {
        $errors[] = 'Maximum participants must be between 1 and 100000.';
    } elseif ($ev) {
        $taken = (int)q("SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status IN ('pending','approved')", [$id])->fetchColumn();
        if ($f['max_participants'] < $taken) {
            $errors[] = "Maximum participants cannot be lower than the current number of registrations ($taken).";
        }
    }
    if (!valid_date($f['registration_deadline'])) {
        $errors[] = 'Please choose a valid registration deadline.';
    } elseif (valid_date($f['event_date']) && $f['registration_deadline'] > $f['event_date']) {
        $errors[] = 'Registration deadline cannot be after the event date.';
    }
    if ($isAdmin && !in_array($f['organizer_id'], array_map('intval', array_column($orgs, 'id')), true)) {
        $errors[] = 'Please select a valid organizer.';
    }
    $imgErr = null;
    $newImg = upload_image($_FILES['image'] ?? [], 'events', $imgErr);
    if ($imgErr) {
        $errors[] = $imgErr;
    }

    if (!$errors) {
        $oldStatus = $ev['status'] ?? null;
        if ($isAdmin) {
            $status = post_str('status');
            if (!in_array($status, ['draft', 'pending', 'approved', 'rejected', 'cancelled', 'completed'], true)) {
                $status = $oldStatus ?: 'approved';
            }
        } else {
            $submit = post_str('submit_type') === 'submit';
            $auto = setting('events_need_approval', '1') === '1' ? 'pending' : 'approved';
            if (!$ev || in_array($oldStatus, ['draft', 'rejected', 'pending'], true)) {
                $status = $submit ? $auto : 'draft';
            } else {
                $status = $oldStatus; // approved / cancelled stay as they are
            }
        }
        $note = $status === 'rejected' ? ($f['admin_note'] ?? null) : null;

        if ($ev) {
            $img = $ev['image'];
            if ($newImg) {
                delete_event_image($ev['image']);
                $img = $newImg;
            } elseif (isset($_POST['remove_image'])) {
                delete_event_image($ev['image']);
                $img = null;
            }
            q('UPDATE events SET title=?, description=?, category_id=?, image=?, event_date=?, start_time=?, end_time=?, location=?, max_participants=?, organizer_id=?, registration_deadline=?, status=?, admin_note=? WHERE id=?',
                [$f['title'], $f['description'], $f['category_id'], $img, $f['event_date'], $f['start_time'], $f['end_time'], $f['location'], $f['max_participants'], $f['organizer_id'], $f['registration_deadline'], $status, $note, $id]);
            $eventId = $id;
        } else {
            q('INSERT INTO events (title, description, category_id, image, event_date, start_time, end_time, location, max_participants, organizer_id, registration_deadline, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$f['title'], $f['description'], $f['category_id'], $newImg, $f['event_date'], $f['start_time'], $f['end_time'], $f['location'], $f['max_participants'], $f['organizer_id'], $f['registration_deadline'], $status]);
            $eventId = (int)db()->lastInsertId();
        }

        // Notifications
        if ($status === 'pending' && $oldStatus !== 'pending') {
            notify_admins('Event awaiting approval', 'The event "' . $f['title'] . '" was submitted for approval by ' . $me['full_name'] . '.', 'admin/events.php?status=pending');
        }
        if ($isAdmin && $ev && $status !== $oldStatus && in_array($status, ['approved', 'rejected'], true) && (int)$f['organizer_id'] !== (int)$me['id']) {
            notify((int)$f['organizer_id'], 'Event ' . $status, 'Your event "' . $f['title'] . '" is now ' . $status . '.', 'organizer/event_view.php?id=' . $eventId);
        }
        if ($isAdmin && !$ev && (int)$f['organizer_id'] !== (int)$me['id']) {
            notify((int)$f['organizer_id'], 'New event assigned', 'An administrator created the event "' . $f['title'] . '" for you.', 'organizer/event_view.php?id=' . $eventId);
        }

        $msg = $ev ? 'Event updated successfully.' : 'Event created successfully.';
        if (!$isAdmin && $status === 'pending' && $oldStatus !== 'pending') {
            $msg .= ' It was submitted for admin approval.';
        } elseif (!$isAdmin && $status === 'draft') {
            $msg .= ' Saved as draft - submit it for approval when you are ready.';
        }
        flash('success', $msg);
        redirect($ROLE . '/events.php');
    }
}

$pageTitle = $ev ? 'Edit Event' : 'Create Event';
require ROOT_PATH . '/includes/header.php';
$fv = fn($k) => e($f[$k] ?? '');
?>
<div class="page-head">
    <h2><?= $ev ? 'Edit event' : 'Create a new event' ?></h2>
    <a class="btn btn-light" href="<?= e(url($ROLE . '/events.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i> Back to events</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<?php if ($ev && $ev['status'] === 'rejected' && $ev['admin_note']): ?>
    <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation me-1"></i><strong>Rejected by admin:</strong> <?= e($ev['admin_note']) ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" novalidate data-once>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card"><div class="card-header">Event details</div><div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label required" for="title">Event title</label>
                        <input class="form-control" id="title" name="title" maxlength="180" value="<?= $fv('title') ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label required" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="6" required><?= $fv('description') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="category_id">Category</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">Select category</option>
                            <?php foreach ($cats as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= (int)$f['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="location">Location</label>
                        <input class="form-control" id="location" name="location" maxlength="200" value="<?= $fv('location') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required" for="event_date">Event date</label>
                        <input type="date" class="form-control" id="event_date" name="event_date" value="<?= $fv('event_date') ?>" required>
                    </div>
                    <div class="col-md-4 col-6">
                        <label class="form-label required" for="start_time">Start time</label>
                        <input type="time" class="form-control" id="start_time" name="start_time" value="<?= e(substr((string)$f['start_time'], 0, 5)) ?>" required>
                    </div>
                    <div class="col-md-4 col-6">
                        <label class="form-label required" for="end_time">End time</label>
                        <input type="time" class="form-control" id="end_time" name="end_time" value="<?= e(substr((string)$f['end_time'], 0, 5)) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="registration_deadline">Registration deadline</label>
                        <input type="date" class="form-control" id="registration_deadline" name="registration_deadline" value="<?= $fv('registration_deadline') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="max_participants">Maximum participants</label>
                        <input type="number" min="1" max="100000" class="form-control" id="max_participants" name="max_participants" value="<?= (int)$f['max_participants'] ?>" required>
                    </div>
                </div>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3"><div class="card-header">Event image</div><div class="card-body">
                <?php $cur = event_img_url($f['image'] ?? null); ?>
                <img id="imgPrev" class="img-fluid rounded mb-2 <?= $cur ? '' : 'd-none' ?>" src="<?= e($cur ?? '') ?>" alt="Event image preview">
                <input type="file" class="form-control" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#imgPrev">
                <div class="form-text">JPG, PNG, WEBP or GIF, max 2 MB.</div>
                <?php if ($cur): ?>
                    <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_image" id="remove_image"><label class="form-check-label small" for="remove_image">Remove current image</label></div>
                <?php endif; ?>
            </div></div>

            <div class="card"><div class="card-header">Publishing</div><div class="card-body">
                <?php if ($isAdmin): ?>
                    <div class="mb-3">
                        <label class="form-label required" for="organizer_id">Organizer</label>
                        <select class="form-select" id="organizer_id" name="organizer_id" required>
                            <?php foreach ($orgs as $o): ?>
                                <option value="<?= (int)$o['id'] ?>" <?= (int)$f['organizer_id'] === (int)$o['id'] ? 'selected' : '' ?>><?= e($o['full_name']) ?> (<?= e(role_label($o['role'])) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="status">Event status</label>
                        <select class="form-select" id="status" name="status">
                            <?php foreach (['draft', 'pending', 'approved', 'rejected', 'cancelled', 'completed'] as $s): ?>
                                <option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-primary w-100" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i> <?= $ev ? 'Update event' : 'Create event' ?></button>
                <?php else: ?>
                    <?php $locked = $ev && !in_array($ev['status'], ['draft', 'rejected', 'pending'], true); ?>
                    <?php if ($ev): ?><p class="small mb-3">Current status: <?= status_badge($ev['status']) ?></p><?php endif; ?>
                    <?php if ($locked): ?>
                        <button class="btn btn-primary w-100" type="submit" name="submit_type" value="draft"><i class="fa-solid fa-floppy-disk me-1"></i> Save changes</button>
                    <?php else: ?>
                        <button class="btn btn-primary w-100 mb-2" type="submit" name="submit_type" value="submit"><i class="fa-solid fa-paper-plane me-1"></i> <?= setting('events_need_approval', '1') === '1' ? 'Submit for approval' : 'Publish event' ?></button>
                        <button class="btn btn-outline-secondary w-100" type="submit" name="submit_type" value="draft"><i class="fa-solid fa-floppy-disk me-1"></i> Save as draft</button>
                    <?php endif; ?>
                <?php endif; ?>
            </div></div>
        </div>
    </div>
</form>
<?php require ROOT_PATH . '/includes/footer.php'; ?>

<?php
/** Business logic shared by several roles: event status changes and registrations. */

/**
 * Change an event's status (approve / reject / cancel / submit ...) and notify people involved.
 * Permission checks are the caller's responsibility.
 */
function event_change_status(int $eventId, string $status, ?string $note = null): bool
{
    $ev = q('SELECT * FROM events WHERE id = ?', [$eventId])->fetch();
    if (!$ev) {
        return false;
    }
    q('UPDATE events SET status = ?, admin_note = ? WHERE id = ?', [$status, $status === 'rejected' ? $note : null, $eventId]);

    $org = (int)$ev['organizer_id'];
    $title = $ev['title'];
    if ($status === 'approved') {
        notify($org, 'Event approved', 'Your event "' . $title . '" has been approved and is now open for registration.', 'organizer/event_view.php?id=' . $eventId);
    } elseif ($status === 'rejected') {
        notify($org, 'Event rejected', 'Your event "' . $title . '" was rejected.' . ($note ? ' Reason: ' . $note : ''), 'organizer/event_form.php?id=' . $eventId);
    } elseif ($status === 'pending') {
        notify_admins('Event awaiting approval', 'The event "' . $title . '" was submitted for approval.', 'admin/events.php?status=pending');
    } elseif ($status === 'cancelled') {
        $regs = q("SELECT id, user_id FROM registrations WHERE event_id = ? AND status IN ('pending','approved')", [$eventId])->fetchAll();
        q("UPDATE registrations SET status = 'cancelled' WHERE event_id = ? AND status IN ('pending','approved')", [$eventId]);
        foreach ($regs as $r) {
            notify((int)$r['user_id'], 'Event cancelled', 'Unfortunately the event "' . $title . '" has been cancelled.', 'participant/my_registrations.php');
        }
        notify($org, 'Event cancelled', 'Your event "' . $title . '" has been cancelled.', 'organizer/events.php');
    }
    return true;
}

/** Register a participant for an event. Returns [success(bool), message(string)]. */
function register_for_event(int $eventId, int $userId): array
{
    $pdo = db();
    $status = setting('auto_approve_registrations', '0') === '1' ? 'approved' : 'pending';
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM events WHERE id = ? FOR UPDATE');
        $st->execute([$eventId]);
        $ev = $st->fetch();
        $today = date('Y-m-d');
        $fail = null;
        if (!$ev || $ev['status'] !== 'approved') {
            $fail = 'This event is not open for registration.';
        } elseif ($ev['event_date'] < $today) {
            $fail = 'This event has already taken place.';
        } elseif ($ev['registration_deadline'] < $today) {
            $fail = 'The registration deadline for this event has passed.';
        }
        $existing = null;
        if (!$fail) {
            $st = $pdo->prepare('SELECT * FROM registrations WHERE event_id = ? AND user_id = ? FOR UPDATE');
            $st->execute([$eventId, $userId]);
            $existing = $st->fetch();
            if ($existing && in_array($existing['status'], ['pending', 'approved'], true)) {
                $fail = 'You are already registered for this event.';
            } elseif ($existing && $existing['status'] === 'rejected') {
                $fail = 'Your registration for this event was rejected by the organizer.';
            }
        }
        if (!$fail) {
            $st = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status IN ('pending','approved')");
            $st->execute([$eventId]);
            if ((int)$st->fetchColumn() >= (int)$ev['max_participants']) {
                $fail = 'Sorry, this event is full. The maximum number of participants has been reached.';
            }
        }
        if ($fail) {
            $pdo->rollBack();
            return [false, $fail];
        }
        if ($existing) {
            $pdo->prepare('UPDATE registrations SET status = ?, registered_at = NOW() WHERE id = ?')->execute([$status, $existing['id']]);
        } else {
            $pdo->prepare('INSERT INTO registrations (event_id, user_id, status) VALUES (?, ?, ?)')->execute([$eventId, $userId, $status]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex instanceof PDOException && $ex->getCode() === '23000') {
            return [false, 'You are already registered for this event.'];
        }
        return [false, 'Registration failed. Please try again.' . (APP_DEBUG ? ' (' . $ex->getMessage() . ')' : '')];
    }

    $u = q('SELECT full_name FROM users WHERE id = ?', [$userId])->fetch();
    notify((int)$ev['organizer_id'], 'New registration', ($u['full_name'] ?? 'A participant') . ' registered for "' . $ev['title'] . '".', 'organizer/event_view.php?id=' . $eventId);
    $msg = $status === 'approved'
        ? 'Registration confirmed! Your place is secured.'
        : 'Registration received! It is pending approval by the organizer.';
    notify($userId, 'Registration ' . ($status === 'approved' ? 'confirmed' : 'received'), $msg . ' Event: "' . $ev['title'] . '".', 'participant/my_registrations.php');
    return [true, $msg];
}

/** Participant cancels their own registration. */
function cancel_registration(int $regId, int $userId): array
{
    $r = q('SELECT r.*, e.title, e.event_date, e.organizer_id FROM registrations r JOIN events e ON e.id = r.event_id WHERE r.id = ? AND r.user_id = ?', [$regId, $userId])->fetch();
    if (!$r) {
        return [false, 'Registration not found.'];
    }
    if (!in_array($r['status'], ['pending', 'approved'], true)) {
        return [false, 'This registration cannot be cancelled.'];
    }
    if ($r['event_date'] < date('Y-m-d')) {
        return [false, 'You cannot cancel a registration for an event that has already taken place.'];
    }
    q("UPDATE registrations SET status = 'cancelled' WHERE id = ?", [$regId]);
    notify((int)$r['organizer_id'], 'Registration cancelled', 'A participant cancelled their registration for "' . $r['title'] . '".', 'organizer/event_view.php?id=' . $r['event_id']);
    return [true, 'Your registration has been cancelled.'];
}

/**
 * Organizer/admin changes a registration status (approved / rejected / cancelled).
 * $organizerScope: restrict to this organizer's events (null = admin, unrestricted).
 */
function registration_change_status(int $regId, string $status, ?int $organizerScope): array
{
    if (!in_array($status, ['approved', 'rejected', 'cancelled'], true)) {
        return [false, 'Invalid status.'];
    }
    $r = q('SELECT r.*, e.title, e.organizer_id, e.max_participants FROM registrations r JOIN events e ON e.id = r.event_id WHERE r.id = ?', [$regId])->fetch();
    if (!$r || ($organizerScope !== null && (int)$r['organizer_id'] !== $organizerScope)) {
        return [false, 'Registration not found.'];
    }
    if ($status === 'approved' && !in_array($r['status'], ['pending', 'approved'], true)) {
        $taken = (int)q("SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status IN ('pending','approved')", [$r['event_id']])->fetchColumn();
        if ($taken >= (int)$r['max_participants']) {
            return [false, 'Cannot approve: the event has reached its maximum capacity.'];
        }
    }
    q('UPDATE registrations SET status = ? WHERE id = ?', [$status, $regId]);
    notify((int)$r['user_id'], 'Registration ' . $status, 'Your registration for "' . $r['title'] . '" is now ' . $status . '.', 'participant/my_registrations.php');
    return [true, 'Registration marked as ' . $status . '.'];
}

<?php
/** Report catalogue + data builders (shared by admin and organizer). */

function report_catalog(): array
{
    return [
        'all_events' => 'All Events Report',
        'participants' => 'Participants Report',
        'registrations' => 'Event Registration Report',
        'upcoming' => 'Upcoming Events Report',
        'completed' => 'Completed Events Report',
    ];
}

/**
 * @param int|null $orgId  restrict to one organizer's events (null = everything)
 * @param array    $f      filters: from, to (event date), event_id, reg_status
 * @return array{title:string, headers:array, rows:array}
 */
function build_report(string $type, ?int $orgId, array $f): array
{
    $today = date('Y-m-d');
    $from = valid_date($f['from'] ?? '') ? $f['from'] : null;
    $to = valid_date($f['to'] ?? '') ? $f['to'] : null;
    $eventId = (int)($f['event_id'] ?? 0);
    $regStatus = in_array($f['reg_status'] ?? '', ['pending', 'approved', 'rejected', 'cancelled'], true) ? $f['reg_status'] : null;

    $where = ['1=1'];
    $p = [];
    if ($orgId !== null) {
        $where[] = 'e.organizer_id = ?';
        $p[] = $orgId;
    }
    if ($from) {
        $where[] = 'e.event_date >= ?';
        $p[] = $from;
    }
    if ($to) {
        $where[] = 'e.event_date <= ?';
        $p[] = $to;
    }
    $taken = "(SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status IN ('pending','approved'))";
    $approved = "(SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'approved')";
    $base = ' FROM events e JOIN categories c ON c.id = e.category_id JOIN users u ON u.id = e.organizer_id';
    $rows = [];
    $i = 0;

    switch ($type) {
        case 'participants':
            $title = 'Participants Report';
            $headers = ['#', 'Participant', 'Email', 'Phone', 'Account', 'Registrations', 'Approved', 'Joined'];
            $scoped = $orgId !== null || $eventId > 0;
            if ($scoped) {
                $w = ['1=1'];
                $pp = [];
                if ($orgId !== null) {
                    $w[] = 'e.organizer_id = ?';
                    $pp[] = $orgId;
                }
                if ($eventId > 0) {
                    $w[] = 'e.id = ?';
                    $pp[] = $eventId;
                }
                $data = q("SELECT u.full_name, u.email, u.phone, u.status, COUNT(r.id) AS total, SUM(r.status = 'approved') AS appr, u.created_at
                           FROM users u JOIN registrations r ON r.user_id = u.id JOIN events e ON e.id = r.event_id
                           WHERE u.role = 'participant' AND " . implode(' AND ', $w) . '
                           GROUP BY u.id, u.full_name, u.email, u.phone, u.status, u.created_at ORDER BY u.full_name', $pp)->fetchAll();
            } else {
                $data = q("SELECT u.full_name, u.email, u.phone, u.status, COUNT(r.id) AS total, SUM(r.status = 'approved') AS appr, u.created_at
                           FROM users u LEFT JOIN registrations r ON r.user_id = u.id
                           WHERE u.role = 'participant'
                           GROUP BY u.id, u.full_name, u.email, u.phone, u.status, u.created_at ORDER BY u.full_name")->fetchAll();
            }
            foreach ($data as $d) {
                $rows[] = [++$i, $d['full_name'], $d['email'], $d['phone'] ?: '-', ucfirst($d['status']), (int)$d['total'], (int)$d['appr'], fmt_date($d['created_at'])];
            }
            break;

        case 'registrations':
            $title = 'Event Registration Report';
            $headers = ['#', 'Reg. ID', 'Event', 'Event Date', 'Participant', 'Email', 'Phone', 'Status', 'Registered On'];
            $w = $where;
            $pp = $p;
            if ($eventId > 0) {
                $w[] = 'e.id = ?';
                $pp[] = $eventId;
            }
            if ($regStatus) {
                $w[] = 'r.status = ?';
                $pp[] = $regStatus;
            }
            $data = q('SELECT r.id, e.title, e.event_date, pu.full_name, pu.email, pu.phone, r.status, r.registered_at
                       FROM registrations r JOIN events e ON e.id = r.event_id JOIN users pu ON pu.id = r.user_id
                       WHERE ' . implode(' AND ', $w) . ' ORDER BY e.event_date DESC, r.registered_at DESC', $pp)->fetchAll();
            foreach ($data as $d) {
                $rows[] = [++$i, (int)$d['id'], $d['title'], fmt_date($d['event_date']), $d['full_name'], $d['email'], $d['phone'] ?: '-', ucfirst($d['status']), fmt_dt($d['registered_at'])];
            }
            break;

        case 'upcoming':
            $title = 'Upcoming Events Report';
            $headers = ['#', 'Event', 'Category', 'Organizer', 'Date', 'Time', 'Location', 'Deadline', 'Capacity', 'Registered', 'Seats Left'];
            $w = $where;
            $w[] = "e.status = 'approved'";
            $w[] = 'e.event_date >= ?';
            $pp = array_merge($p, [$today]);
            $data = q("SELECT e.title, c.name AS cat, u.full_name AS org, e.event_date, e.start_time, e.end_time, e.location, e.registration_deadline, e.max_participants, $taken AS taken" . $base
                . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY e.event_date, e.start_time', $pp)->fetchAll();
            foreach ($data as $d) {
                $rows[] = [++$i, $d['title'], $d['cat'], $d['org'], fmt_date($d['event_date']), fmt_time($d['start_time']) . ' - ' . fmt_time($d['end_time']), $d['location'],
                    fmt_date($d['registration_deadline']), (int)$d['max_participants'], (int)$d['taken'], max(0, (int)$d['max_participants'] - (int)$d['taken'])];
            }
            break;

        case 'completed':
            $title = 'Completed Events Report';
            $headers = ['#', 'Event', 'Category', 'Organizer', 'Date', 'Location', 'Capacity', 'Total Registrations', 'Approved Attendees'];
            $w = $where;
            $w[] = "e.status = 'completed'";
            $data = q("SELECT e.title, c.name AS cat, u.full_name AS org, e.event_date, e.location, e.max_participants,
                       (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id) AS total, $approved AS appr" . $base
                . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY e.event_date DESC', $p)->fetchAll();
            foreach ($data as $d) {
                $rows[] = [++$i, $d['title'], $d['cat'], $d['org'], fmt_date($d['event_date']), $d['location'], (int)$d['max_participants'], (int)$d['total'], (int)$d['appr']];
            }
            break;

        case 'all_events':
        default:
            $type = 'all_events';
            $title = 'All Events Report';
            $headers = ['#', 'Event', 'Category', 'Organizer', 'Date', 'Time', 'Location', 'Capacity', 'Registered', 'Status'];
            $data = q("SELECT e.title, c.name AS cat, u.full_name AS org, e.event_date, e.start_time, e.end_time, e.location, e.max_participants, e.status, $taken AS taken" . $base
                . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY e.event_date DESC', $p)->fetchAll();
            foreach ($data as $d) {
                $rows[] = [++$i, $d['title'], $d['cat'], $d['org'], fmt_date($d['event_date']), fmt_time($d['start_time']) . ' - ' . fmt_time($d['end_time']), $d['location'],
                    (int)$d['max_participants'], (int)$d['taken'], ucfirst($d['status'])];
            }
    }
    return ['type' => $type, 'title' => $title, 'headers' => $headers, 'rows' => $rows];
}

/** Stream a report as PDF or Excel and keep a copy in /reports. Never returns. */
function export_report(array $report, array $meta, string $format): void
{
    require_once __DIR__ . '/export.php';
    $slug = preg_replace('/[^a-z0-9]+/i', '_', $report['type']);
    $base = 'Report_' . $slug . '_' . date('Y-m-d_His');

    if ($format === 'pdf') {
        $pdf = new SimplePDF($report['title'], $meta, true);
        $pdf->table($report['headers'], $report['rows']);
        $data = $pdf->output();
        $name = $base . '.pdf';
        $mime = 'application/pdf';
    } else {
        $data = XlsxWriter::build($report['title'], $meta, $report['headers'], $report['rows']);
        if ($data !== null) {
            $name = $base . '.xlsx';
            $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        } else {
            $data = XlsxWriter::htmlFallback($report['title'], $meta, $report['headers'], $report['rows']);
            $name = $base . '.xls';
            $mime = 'application/vnd.ms-excel';
        }
    }
    if (is_dir(REPORT_DIR) && is_writable(REPORT_DIR)) {
        @file_put_contents(REPORT_DIR . $name, $data);
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . strlen($data));
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo $data;
    exit;
}

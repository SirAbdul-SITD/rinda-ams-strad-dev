<?php
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
hr_ensure($pdo);
$hrSettings = hr_settings($pdo);

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function is_valid_date(string $v): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v))
        return false;
    $dt = DateTime::createFromFormat('Y-m-d', $v);
    return $dt && $dt->format('Y-m-d') === $v;
}

function is_valid_time(?string $v): bool
{
    if ($v === null || $v === '')
        return true;
    return (bool) preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $v);
}

/** What is wrong with a pair of times, or ''. Only a whole pair can be compared. */
function times_problem(?string $in, ?string $out): string
{
    if (!$in || !$out)
        return '';
    return strtotime($out) <= strtotime($in) ? 'The check-out time must be after the check-in time' : '';
}

function calc_hours(?string $in, ?string $out): ?float
{
    if (!$in || !$out)
        return null;
    $a = strtotime($in);
    $b = strtotime($out);
    if ($a === false || $b === false)
        return null;
    $diff = $b - $a;
    if ($diff <= 0)
        return null;
    return round($diff / 3600, 2);
}

try {
    if (session_status() === PHP_SESSION_NONE)
        session_start();

    // If you already have CSRF in settings.php, keep this.
    // Otherwise remove this block.
    $csrf = $_POST['csrf_token'] ?? '';
    if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
    }

    $date = isset($_POST['date']) ? trim((string) $_POST['date']) : '';
    if ($date === '' || !is_valid_date($date)) {
        respond(['success' => false, 'message' => 'Valid date is required.'], 422);
    }

    // An old record that already has a later date can still be corrected (checked below).
    if ($date > date('Y-m-d') && empty($_POST['attendance_id'])) {
        respond(['success' => false, 'message' => 'Attendance cannot be saved for a day after today.'], 422);
    }

    $attendance_id = isset($_POST['attendance_id']) && $_POST['attendance_id'] !== '' ? (int) $_POST['attendance_id'] : 0;

    $staff_ids = $_POST['staff_ids'] ?? [];
    $statuses = $_POST['status'] ?? [];
    $check_ins = $_POST['check_in'] ?? [];
    $check_outs = $_POST['check_out'] ?? [];

    // "Half Day" needs the latest database migration; say so instead of failing.
    if (in_array('half-day', array_map(static fn($v) => strtolower((string) $v), (array) $statuses), true)) {
        $col = $pdo->query("SHOW COLUMNS FROM staffs_attendance LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
        if ($col && stripos((string) $col['Type'], "'half-day'") === false) {
            respond(['success' => false, 'message' => 'Half Day can be saved once the latest database update (new database/migrations_cleanup.sql) has been run. Please choose another status for now.'], 422);
        }
    }

    $pdo->beginTransaction();

    // EDIT existing single record
    if ($attendance_id > 0) {
        $edit_staff_id = isset($_POST['edit_staff_id']) ? (int) $_POST['edit_staff_id'] : 0;
        if ($edit_staff_id <= 0) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'Invalid staff for editing.'], 422);
        }

        // Ensure record exists and belongs to that staff
        $chk = $pdo->prepare("SELECT id, date, check_in, check_out FROM staffs_attendance WHERE id = ? AND staff_id = ? LIMIT 1");
        $chk->execute([$attendance_id, $edit_staff_id]);
        $old = $chk->fetch(PDO::FETCH_ASSOC);
        if (!$old) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'Attendance record not found.'], 404);
        }
        if ($date > date('Y-m-d') && $date !== $old['date']) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'Attendance cannot be saved for a day after today.'], 422);
        }

        $status = isset($statuses[$edit_staff_id]) ? strtolower(trim((string) $statuses[$edit_staff_id])) : 'absent';
        if (!in_array($status, ['present', 'absent', 'late', 'half-day'], true))
            $status = 'absent';

        $check_in = ($status === 'absent') ? null : (isset($check_ins[$edit_staff_id]) ? trim((string) $check_ins[$edit_staff_id]) : null);
        $check_out = ($status === 'absent') ? null : (isset($check_outs[$edit_staff_id]) ? trim((string) $check_outs[$edit_staff_id]) : null);
        // Present but checked in after the "late after" time (HR Settings) counts as late.
        $status = hr_attendance_status($check_in ?: null, $hrSettings, $status);

        if (!is_valid_time($check_in) || !is_valid_time($check_out)) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'Invalid time format. Use HH:MM.'], 422);
        }
        // Times that were already saved like this may stay while something else is corrected.
        $same = substr((string) $old['check_in'], 0, 5) === (string) $check_in && substr((string) $old['check_out'], 0, 5) === (string) $check_out;
        if (!$same && ($wrong = times_problem($check_in, $check_out)) !== '') {
            $pdo->rollBack();
            respond(['success' => false, 'message' => $wrong . '.'], 422);
        }

        $working_hours = calc_hours($check_in, $check_out);

        // Moving the record to another day that already has attendance would make two for one day.
        $clash = $pdo->prepare('SELECT id FROM staffs_attendance WHERE staff_id = ? AND date = ? AND id <> ? LIMIT 1');
        $clash->execute([$edit_staff_id, $date, $attendance_id]);
        if ($clash->fetchColumn()) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'This staff member already has attendance on ' . date('j M Y', strtotime($date)) . '. Edit that day instead.'], 422);
        }

        // Edited by HR: later fingerprint imports will not overwrite it.
        $upd = $pdo->prepare("UPDATE staffs_attendance
      SET date = ?, status = ?, check_in = ?, check_out = ?, working_hours = ?, source = 'manual'
      WHERE id = ? AND staff_id = ?");
        $upd->execute([$date, $status, $check_in ?: null, $check_out ?: null, $working_hours, $attendance_id, $edit_staff_id]);

        $pdo->commit();
        respond(['success' => true, 'message' => 'Attendance updated successfully.']);
    }

    // CREATE new attendance (bulk)
    if (!is_array($staff_ids) || count($staff_ids) === 0) {
        $pdo->rollBack();
        respond(['success' => false, 'message' => 'Staff data is required.'], 422);
    }

    // Optional: prevent duplicates for the same date+staff
    $existsChk = $pdo->prepare("SELECT id FROM staffs_attendance WHERE staff_id = ? AND date = ? LIMIT 1");

    $ins = $pdo->prepare("INSERT INTO staffs_attendance
    (staff_id, date, status, check_in, check_out, working_hours, source)
    VALUES (?, ?, ?, ?, ?, ?, 'manual')");

    $saved = 0;
    $skipped = 0;
    foreach ($staff_ids as $sid) {
        $staff_id = (int) $sid;
        if ($staff_id <= 0)
            continue;

        // Ensure staff exists
        $chkStaff = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) FROM staffs WHERE id = ? LIMIT 1");
        $chkStaff->execute([$staff_id]);
        $staff_name = $chkStaff->fetchColumn();
        if ($staff_name === false) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => "Staff ID {$staff_id} not found."], 422);
        }

        // avoid duplicates
        $existsChk->execute([$staff_id, $date]);
        if ($existsChk->fetchColumn()) {
            // Already marked for this date: leave it (use Edit to change it)
            $skipped++;
            continue;
        }

        $status = isset($statuses[$staff_id]) ? strtolower(trim((string) $statuses[$staff_id])) : 'absent';
        if (!in_array($status, ['present', 'absent', 'late', 'half-day'], true))
            $status = 'absent';

        $check_in = ($status === 'absent') ? null : (isset($check_ins[$staff_id]) ? trim((string) $check_ins[$staff_id]) : null);
        $check_out = ($status === 'absent') ? null : (isset($check_outs[$staff_id]) ? trim((string) $check_outs[$staff_id]) : null);
        // Present but checked in after the "late after" time (HR Settings) counts as late.
        $status = hr_attendance_status($check_in ?: null, $hrSettings, $status);

        if (!is_valid_time($check_in) || !is_valid_time($check_out)) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => "Invalid time format for staff ID {$staff_id}. Use HH:MM."], 422);
        }
        if (($wrong = times_problem($check_in, $check_out)) !== '') {
            $pdo->rollBack();
            respond(['success' => false, 'message' => "$wrong for $staff_name. Nothing was saved."], 422);
        }

        $working_hours = calc_hours($check_in, $check_out);

        $ins->execute([$staff_id, $date, $status, $check_in ?: null, $check_out ?: null, $working_hours]);
        $saved++;
    }

    $pdo->commit();
    $msg = $saved > 0 ? "Attendance saved for {$saved} staff." : 'No new attendance was saved.';
    if ($skipped > 0) {
        $msg .= " {$skipped} already had attendance for this date and were left unchanged (use Edit in the table to change them).";
    }
    respond(['success' => true, 'message' => $msg]);

} catch (Throwable $e) {
    if ($pdo->inTransaction())
        $pdo->rollBack();
    error_log("save-attendance.php error: " . $e->getMessage());
    respond(['success' => false, 'message' => 'Error saving attendance.'], 500);
}
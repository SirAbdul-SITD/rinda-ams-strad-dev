<?php
declare(strict_types=1);

require_once '../settings.php';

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

    $attendance_id = isset($_POST['attendance_id']) && $_POST['attendance_id'] !== '' ? (int) $_POST['attendance_id'] : 0;

    $staff_ids = $_POST['staff_ids'] ?? [];
    $statuses = $_POST['status'] ?? [];
    $check_ins = $_POST['check_in'] ?? [];
    $check_outs = $_POST['check_out'] ?? [];

    $pdo->beginTransaction();

    // EDIT existing single record
    if ($attendance_id > 0) {
        $edit_staff_id = isset($_POST['edit_staff_id']) ? (int) $_POST['edit_staff_id'] : 0;
        if ($edit_staff_id <= 0) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'Invalid staff for editing.'], 422);
        }

        // Ensure record exists and belongs to that staff
        $chk = $pdo->prepare("SELECT id FROM staffs_attendance WHERE id = ? AND staff_id = ? LIMIT 1");
        $chk->execute([$attendance_id, $edit_staff_id]);
        if (!$chk->fetchColumn()) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'Attendance record not found.'], 404);
        }

        $status = isset($statuses[$edit_staff_id]) ? strtolower(trim((string) $statuses[$edit_staff_id])) : 'absent';
        if (!in_array($status, ['present', 'absent', 'late', 'half-day'], true))
            $status = 'absent';

        $check_in = ($status === 'absent') ? null : (isset($check_ins[$edit_staff_id]) ? trim((string) $check_ins[$edit_staff_id]) : null);
        $check_out = ($status === 'absent') ? null : (isset($check_outs[$edit_staff_id]) ? trim((string) $check_outs[$edit_staff_id]) : null);

        if (!is_valid_time($check_in) || !is_valid_time($check_out)) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'Invalid time format. Use HH:MM.'], 422);
        }

        $working_hours = calc_hours($check_in, $check_out);

        $upd = $pdo->prepare("UPDATE staffs_attendance
      SET date = ?, status = ?, check_in = ?, check_out = ?, working_hours = ?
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
    (staff_id, date, status, check_in, check_out, working_hours)
    VALUES (?, ?, ?, ?, ?, ?)");

    foreach ($staff_ids as $sid) {
        $staff_id = (int) $sid;
        if ($staff_id <= 0)
            continue;

        // Ensure staff exists
        $chkStaff = $pdo->prepare("SELECT id FROM staffs WHERE id = ? LIMIT 1");
        $chkStaff->execute([$staff_id]);
        if (!$chkStaff->fetchColumn()) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => "Staff ID {$staff_id} not found."], 422);
        }

        // avoid duplicates
        $existsChk->execute([$staff_id, $date]);
        if ($existsChk->fetchColumn()) {
            // skip or throw; choose skip to avoid blocking bulk
            continue;
        }

        $status = isset($statuses[$staff_id]) ? strtolower(trim((string) $statuses[$staff_id])) : 'absent';
        if (!in_array($status, ['present', 'absent', 'late', 'half-day'], true))
            $status = 'absent';

        $check_in = ($status === 'absent') ? null : (isset($check_ins[$staff_id]) ? trim((string) $check_ins[$staff_id]) : null);
        $check_out = ($status === 'absent') ? null : (isset($check_outs[$staff_id]) ? trim((string) $check_outs[$staff_id]) : null);

        if (!is_valid_time($check_in) || !is_valid_time($check_out)) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => "Invalid time format for staff ID {$staff_id}. Use HH:MM."], 422);
        }

        $working_hours = calc_hours($check_in, $check_out);

        $ins->execute([$staff_id, $date, $status, $check_in ?: null, $check_out ?: null, $working_hours]);
    }

    $pdo->commit();
    respond(['success' => true, 'message' => 'Attendance saved successfully.']);

} catch (Throwable $e) {
    if ($pdo->inTransaction())
        $pdo->rollBack();
    error_log("save-attendance.php error: " . $e->getMessage());
    respond(['success' => false, 'message' => 'Error saving attendance.'], 500);
}
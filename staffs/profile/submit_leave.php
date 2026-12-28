<?php
// Staff portal: the signed-in staff member applies for leave. The staff id
// always comes from the session (never from the form). Checks dates, overlap
// with their other requests and their yearly entitlement, then emails HR.
declare(strict_types=1);
require '../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    echo json_encode(['success' => false, 'message' => 'Your session expired. Reload the page and try again.']);
    exit;
}
try {
    hr_ensure($pdo);
    $me = (int) $user_id;
    $cat = (int) ($_POST['category_id'] ?? 0);
    $start = (string) ($_POST['start_date'] ?? '');
    $end = (string) ($_POST['end_date'] ?? '') ?: $start;
    $note = mb_substr(trim((string) ($_POST['explanatory_note'] ?? '')), 0, 2500);
    $chk = hr_leave_check($pdo, $me, $cat, $start, $end);
    if ($start !== '' && $start < date('Y-m-d')) {
        $chk['errors'][] = 'The first day cannot be in the past. Ask HR to record past leave.';
    }
    if ($note === '') {
        $chk['errors'][] = 'Please explain the reason for your leave.';
    }
    if (!$chk['errors'] && $chk['over']) {
        $chk['errors'][] = "That is {$chk['days']} working days but you have " . max(0, (int) $chk['remaining']) . " {$chk['category']} days left this year. Speak to HR if you need more.";
    }
    if ($chk['errors']) {
        echo json_encode(['success' => false, 'message' => implode(' ', $chk['errors'])]);
        exit;
    }
    hr_leave_save($pdo, $me, $cat, $start, $end, $chk['days'], $note);
    $span = hr_leave_span($start, $end, $chk['days']);
    require_once __DIR__ . '/../../includes/push.php';
    push_owners($pdo, 'Leave request', 'A member of staff has asked for leave.', 'hr/pending-leave.php', 'leave_ask');
    hr_mail($SCH, $SCH['notify_list'] ?? [], 'Leave request: ' . $full_name,
        "$full_name has asked for {$chk['category']} ($span).\n\nReason: $note\n\nApprove or reject it in HR > Leave > Pending Requests.");
    echo json_encode(['success' => true, 'message' => "Leave request sent ($span). You will get an email when it is decided."]);
} catch (Throwable $e) {
    error_log('submit_leave: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not send your request. Please try again.']);
}

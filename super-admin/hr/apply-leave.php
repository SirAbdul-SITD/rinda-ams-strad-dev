<?php
// JSON endpoint kept for older screens: HR files a leave request for a staff
// member. Same checks as the Leave page (dates, overlap, yearly entitlement).
declare(strict_types=1);
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
header('Content-Type: application/json');
hr_ensure($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    echo json_encode(['success' => false, 'message' => 'Your session expired. Reload the page and try again.']);
    exit;
}
$sid = (int) ($_POST['staff'] ?? 0);
$cat = (int) ($_POST['type'] ?? 0);
$start = (string) ($_POST['begin'] ?? '');
$end = (string) ($_POST['end'] ?? '') ?: $start;
$note = mb_substr(trim((string) ($_POST['exp'] ?? '')), 0, 2500);
$chk = hr_leave_check($pdo, $sid, $cat, $start, $end);
if ($note === '') {
    $chk['errors'][] = 'Add a short reason.';
}
if ($chk['over']) {
    $chk['errors'][] = 'Only ' . max(0, (int) $chk['remaining']) . ' ' . $chk['category'] . ' days are left this year.';
}
if ($chk['errors']) {
    echo json_encode(['success' => false, 'message' => implode(' ', $chk['errors'])]);
    exit;
}
hr_leave_save($pdo, $sid, $cat, $start, $end, $chk['days'], $note);
hr_notify_staff($pdo, $sid, 'Leave request recorded for you',
    "The school has recorded {$chk['category']} for you (" . hr_leave_span($start, $end, $chk['days']) . '). It is waiting for a decision.',
    'leave_answer', 'Leave recorded', 'The school recorded leave for you.');
unset($_SESSION['attention_cache']);
echo json_encode(['success' => true, 'message' => 'Leave request recorded.']);

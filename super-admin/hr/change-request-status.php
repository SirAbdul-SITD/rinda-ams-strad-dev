<?php
// JSON endpoint kept for older screens: approve / reject / cancel a leave
// request. Same rules as the Leave page (CSRF, allowed decisions only,
// records who decided, emails the staff member).
declare(strict_types=1);
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
header('Content-Type: application/json');
hr_ensure($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    echo json_encode(['success' => false, 'message' => 'Your session expired. Reload the page and try again.']);
    exit;
}
$map = ['approved' => 'approved', 'rejected' => 'rejected', 'cancelled' => 'cancelled', 'canceled' => 'cancelled', 'terminated' => 'cancelled'];
$decision = $map[strtolower((string) ($_POST['status'] ?? ''))] ?? '';
if ($decision === '') {
    echo json_encode(['success' => false, 'message' => 'Unknown status.']);
    exit;
}
[$ok, $msg] = hr_leave_decide($pdo, (int) ($_POST['id'] ?? 0), $decision, (int) $user_id, (string) ($_POST['note'] ?? ''), $SCH);
if ($ok) {
    unset($_SESSION['attention_cache']);
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Leave ' . $decision, 'hr/change-request-status.php', 'leave=' . (int) $_POST['id']);
}
echo json_encode(['success' => $ok, 'message' => $msg]);

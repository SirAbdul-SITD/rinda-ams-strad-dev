<?php
// Staff portal: the signed-in staff member withdraws one of their own pending requests.
declare(strict_types=1);
require '../settings.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    echo json_encode(['success' => false, 'message' => 'Your session expired. Reload the page and try again.']);
    exit;
}
try {
    $st = $pdo->prepare("UPDATE leave_applications SET status = 'Cancelled' WHERE id = ? AND staff_id = ? AND LOWER(status) = 'pending'");
    $st->execute([(int) ($_POST['id'] ?? 0), (int) $user_id]);
    echo json_encode($st->rowCount()
        ? ['success' => true, 'message' => 'Leave request withdrawn.']
        : ['success' => false, 'message' => 'Only your own requests that are still waiting can be withdrawn.']);
} catch (Throwable $e) {
    error_log('cancel_leave: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not withdraw the request.']);
}

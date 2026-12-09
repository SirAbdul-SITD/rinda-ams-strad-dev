<?php
// JSON delete kept for older screens. Teachers can delete only their own uploads.
require_once '../settings.php';
require_once __DIR__ . '/../../includes/lms-portal.php';
header('Content-Type: application/json');
lms_ensure($pdo);
$viewer = ['kind' => 'staff', 'id' => (int) $user_id];
$row = lms_portal_file($pdo, $viewer, (int) ($_POST['id'] ?? 0));
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(lms_portal_csrf(), (string) ($_POST['csrf_token'] ?? ''))) {
    echo json_encode(['status' => 'error', 'message' => 'Your session expired. Reload the page and try again.']);
} elseif (!$row || !lms_portal_can_manage($viewer, $row)) {
    echo json_encode(['status' => 'error', 'message' => 'You can only delete files you uploaded.']);
} else {
    lms_delete($pdo, $row);
    echo json_encode(['status' => 'success', 'message' => 'Deleted.']);
}

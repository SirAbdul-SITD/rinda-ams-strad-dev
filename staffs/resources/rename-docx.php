<?php
// JSON rename kept for older screens. Teachers can change only their own uploads; who can see it is unchanged.
require_once '../settings.php';
require_once __DIR__ . '/../../includes/lms-portal.php';
header('Content-Type: application/json');
lms_ensure($pdo);
$viewer = ['kind' => 'staff', 'id' => (int) $user_id];
$row = lms_portal_file($pdo, $viewer, (int) ($_POST['id'] ?? 0));
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(lms_portal_csrf(), (string) ($_POST['csrf_token'] ?? ''))) {
    echo json_encode(['status' => 'error', 'message' => 'Your session expired. Reload the page and try again.']);
} elseif (!$row || !lms_portal_can_manage($viewer, $row)) {
    echo json_encode(['status' => 'error', 'message' => 'You can only change files you uploaded.']);
} else {
    try {
        lms_update($pdo, (int) $row['id'], [
            'title' => $_POST['title'] ?? $_POST['name'] ?? $row['title'],
            'class' => $_POST['class'] ?? $row['class'],
            'subject' => $_POST['subject'] ?? $row['subject'],
            'audience' => $row['audience'] ?? 'teachers',
        ]);
        echo json_encode(['status' => 'success', 'message' => 'Saved.']);
    } catch (RuntimeException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

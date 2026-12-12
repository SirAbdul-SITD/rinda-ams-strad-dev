<?php
// Staff dashboard: mark the signed-in staff member's messages as read.
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false]);
    exit;
}
try {
    $pdo->prepare('UPDATE staff_messages SET is_read = 1 WHERE staff_id = ? AND is_read = 0')->execute([$user_id]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log('mark-messages-read: ' . $e->getMessage());
    echo json_encode(['success' => false]);
}

<?php
// Administration > Notice Board: delete a notice (JSON).
require_once '../settings.php';
header('Content-Type: application/json');

$id = (int) ($_POST['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0 || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}
try {
    $stmt = $pdo->prepare('DELETE FROM notices WHERE id = ?');
    $stmt->execute([$id]);
    echo json_encode($stmt->rowCount()
        ? ['success' => true, 'message' => 'Notice deleted.']
        : ['success' => false, 'message' => 'Notice not found.']);
} catch (PDOException $e) {
    error_log('delete-notice.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not delete the notice.']);
}

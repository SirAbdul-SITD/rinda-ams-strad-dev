<?php
require('../settings.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid assignment ID.']);
    exit;
}

// Check if assignment exists and belongs to the teacher
$stmt = $pdo->prepare('SELECT id FROM assignments WHERE id = ? AND teacher_id = ?');
$stmt->execute([$id, $user_id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    echo json_encode(['success' => false, 'message' => 'Assignment not found or access denied.']);
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM assignments WHERE id = ? AND teacher_id = ?');
    $stmt->execute([$id, $user_id]);
    echo json_encode(['success' => true, 'message' => 'Assignment deleted successfully.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} 
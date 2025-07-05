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
    echo json_encode(['success' => false, 'message' => 'Invalid material ID.']);
    exit;
}

// Check if material exists and belongs to the teacher
$stmt = $pdo->prepare('SELECT id, file_path FROM materials WHERE id = ? AND uploaded_by = ?');
$stmt->execute([$id, $user_id]);
$material = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$material) {
    echo json_encode(['success' => false, 'message' => 'Material not found or access denied.']);
    exit;
}

try {
    // Delete the file from server
    $filePath = '../lms/uploads/' . $material['file_path'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }
    
    // Delete from database
    $stmt = $pdo->prepare('DELETE FROM materials WHERE id = ? AND uploaded_by = ?');
    $stmt->execute([$id, $user_id]);
    echo json_encode(['success' => true, 'message' => 'Material deleted successfully.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} 
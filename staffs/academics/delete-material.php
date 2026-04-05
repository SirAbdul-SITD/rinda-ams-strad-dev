<?php
require_once('../settings.php');

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (empty($_POST['material_id']) || empty($_POST['course_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    // Check if the material belongs to a course assigned to this teacher
    $stmt = $pdo->prepare("
        SELECT cm.file_path FROM course_materials cm
        INNER JOIN course_topics ct ON cm.topic_id = ct.id
        INNER JOIN courses c ON ct.course_id = c.course_id
        INNER JOIN assigned_classes ac ON c.class_level = (
            SELECT class FROM classes WHERE id = ac.class_id
        )
        WHERE cm.id = ? AND ac.teacher_id = ?
    ");
    $stmt->execute([$_POST['material_id'], $_SESSION['user_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        throw new Exception("Material not found or you do not have permission to delete this material");
    }
    
    $filePath = $result['file_path'];
    
    // Delete the material record
    $stmt = $pdo->prepare("DELETE FROM course_materials WHERE id = ?");
    $success = $stmt->execute([$_POST['material_id']]);
    
    if (!$success) {
        throw new Exception("Failed to delete material from database");
    }
    
    // Delete the file if it exists
    if ($filePath && file_exists($filePath)) {
        if (!unlink($filePath)) {
            throw new Exception("Failed to delete material file");
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Material deleted successfully',
        'redirect' => 'course-details.php?id=' . $_POST['course_id']
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ]);
}
?>
<?php
session_start();
require_once '../settings.php';

// Enable error reporting but don't display errors
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set proper JSON header
header('Content-Type: application/json');

// Function to send JSON response and exit
function sendJsonResponse($success, $message) {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'Unauthorized access. Please make sure you are logged in.');
}

// Validate input
if (empty($_POST['course_id'])) {
    sendJsonResponse(false, 'Lesson ID is required');
}

try {
    // Check if the lesson belongs to a class assigned to this teacher
    $stmt = $pdo->prepare("
        SELECT c.* FROM courses c
        INNER JOIN assigned_classes ac ON c.class_level = (
            SELECT class FROM classes WHERE id = ac.class_id
        )
        WHERE c.course_id = ? AND ac.teacher_id = ?
    ");
    $stmt->execute([$_POST['course_id'], $_SESSION['user_id']]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$course) {
        sendJsonResponse(false, 'Lesson not found or you do not have permission to manage this lesson');
    }

    // Toggle status instead of deleting
    $currentStatus = strtolower($course['status'] ?? 'active');
    $newStatus = ($currentStatus === 'active') ? 'inactive' : 'active';

    $stmt = $pdo->prepare("UPDATE courses SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE course_id = ?");
    $stmt->execute([$newStatus, $_POST['course_id']]);

    if ($stmt->rowCount() > 0) {
        $action = ($newStatus === 'active') ? 'enabled' : 'disabled';
        sendJsonResponse(true, 'Lesson ' . $action . ' successfully');
    } else {
        sendJsonResponse(false, 'No change made');
    }

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    sendJsonResponse(false, 'Database error occurred: ' . $e->getMessage());
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    sendJsonResponse(false, 'An error occurred: ' . $e->getMessage());
}
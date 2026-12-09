<?php
require_once __DIR__ . '/../../includes/session.php';
secure_session_start();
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
    sendJsonResponse(false, 'Course ID is required');
}

try {
    // Check if the course belongs to a class assigned to this teacher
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
        sendJsonResponse(false, 'Course not found or you do not have permission to delete this course');
    }
    
    // Delete related materials first
    $stmt = $pdo->prepare("
        DELETE cm FROM course_materials cm
        INNER JOIN course_topics ct ON cm.topic_id = ct.id
        WHERE ct.course_id = ?
    ");
    $stmt->execute([$_POST['course_id']]);
    
    // Delete topics
    $stmt = $pdo->prepare("DELETE FROM course_topics WHERE course_id = ?");
    $stmt->execute([$_POST['course_id']]);
    
    // Delete student enrollments
    $stmt = $pdo->prepare("DELETE FROM student_courses WHERE course_id = ?");
    $stmt->execute([$_POST['course_id']]);
    
    // Delete the course
    $stmt = $pdo->prepare("DELETE FROM courses WHERE course_id = ?");
    $stmt->execute([$_POST['course_id']]);
    
    if ($stmt->rowCount() > 0) {
        // Delete thumbnail file if exists
        if ($course['thumbnail']) {
            $thumbnail_path = '../' . $course['thumbnail'];
            if (file_exists($thumbnail_path)) {
                unlink($thumbnail_path);
            }
        }
        
        // Delete course folder if exists
        $course_folder = '../uploads/courses/' . preg_replace('/[^a-zA-Z0-9-_]/', '_', $course['course_name']) . '_' . $_POST['course_id'];
        if (is_dir($course_folder)) {
            // Recursively delete folder contents
            function deleteDirectory($dir) {
                if (!is_dir($dir)) return false;
                $files = array_diff(scandir($dir), array('.', '..'));
                foreach ($files as $file) {
                    $path = $dir . '/' . $file;
                    if (is_dir($path)) {
                        deleteDirectory($path);
                    } else {
                        unlink($path);
                    }
                }
                return rmdir($dir);
            }
            deleteDirectory($course_folder);
        }
        
        sendJsonResponse(true, 'Course deleted successfully');
    } else {
        sendJsonResponse(false, 'Course not found');
    }
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    sendJsonResponse(false, 'Database error occurred: ' . $e->getMessage());
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    sendJsonResponse(false, 'An error occurred: ' . $e->getMessage());
}
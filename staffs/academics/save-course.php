<?php
session_start();
require_once '../db.php';
require_once '../settings.php';

// Enable error reporting but don't display errors
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_log("Starting save-course.php script");

// Set proper JSON header
header('Content-Type: application/json');

// Function to send JSON response and exit
function sendJsonResponse($success, $message) {
    error_log("Sending JSON response: " . json_encode(['success' => $success, 'message' => $message]));
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    error_log("Unauthorized access attempt. Session data: " . print_r($_SESSION, true));
    sendJsonResponse(false, 'Unauthorized access. Please make sure you are logged in.');
}

// Check if the class_level is assigned to this teacher
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM assigned_classes ac 
    INNER JOIN classes c ON ac.class_id = c.id 
    WHERE ac.teacher_id = ? AND c.class = ?
");
$stmt->execute([$_SESSION['user_id'], $_POST['class_level']]);
if ($stmt->fetchColumn() == 0) {
    sendJsonResponse(false, 'You can only create courses for classes assigned to you.');
}

// Log the incoming request data
error_log("POST data: " . print_r($_POST, true));
error_log("FILES data: " . print_r($_FILES, true));

// Validate input (Lesson: only name, subject, class)
$required_fields = ['course_name', 'subject', 'class_level'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        error_log("Missing required field: " . $field);
        sendJsonResponse(false, ucfirst(str_replace('_', ' ', $field)) . ' is required');
    }
}

// Enforce teacher subject assignment
$checkSubject = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE assigned = ? AND subject = ?");
$checkSubject->execute([$_SESSION['user_id'], $_POST['subject']]);
if ($checkSubject->fetchColumn() == 0) {
    sendJsonResponse(false, 'You can only create lessons for subjects assigned to you.');
}

try {
    // Auto-generate a unique lesson code
    $auto_code = 'LES-' . substr(uniqid('', true), -8);
    // Ensure code uniqueness
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE course_code = ?");
    $stmt->execute([$auto_code]);
    while ($stmt->fetchColumn() > 0) {
        $auto_code = 'LES-' . substr(uniqid('', true), -8);
        $stmt->execute([$auto_code]);
    }

    // Handle file upload if thumbnail is provided
    $thumbnail_path = null;
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        $full_upload_dir = __DIR__ . '/../../uploads/staff-profiles/';
        // Ensure directory exists and is writable
        if (!is_dir($full_upload_dir)) {
            error_log('Upload dir missing: ' . $full_upload_dir);
            sendJsonResponse(false, 'Upload directory is not writable. Please check server permissions.');
        }
        if (!is_writable($full_upload_dir)) {
            error_log('Upload dir not writable: ' . $full_upload_dir . ' perms=' . substr(sprintf('%o', fileperms($full_upload_dir)), -4));
            sendJsonResponse(false, 'Upload directory is not writable. Please check server permissions.');
        }

        $file_info = pathinfo($_FILES['thumbnail']['name']);
        $extension = strtolower($file_info['extension']);

        // Validate file type
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($extension, $allowed_types)) {
            sendJsonResponse(false, 'Invalid file type. Allowed types: ' . implode(', ', $allowed_types));
        }

        // Generate unique filename and paths
        $new_filename = uniqid() . '.' . $extension;
        $upload_path = 'uploads/staff-profiles/' . $new_filename;
        $full_path = $full_upload_dir . $new_filename;

        if (!move_uploaded_file($_FILES['thumbnail']['tmp_name'], $full_path)) {
            error_log('Failed to move uploaded file to: ' . $full_path);
            sendJsonResponse(false, 'Failed to save uploaded file.');
        }

        $thumbnail_path = $upload_path;
    }
    
    // Prepare data for insertion
    $data = [
        'course_name' => $_POST['course_name'],
        'course_code' => $auto_code,
        'curriculum_type_id' => null,
        'level' => null,
        'description' => $_POST['description'] ?? null,
        'subject' => $_POST['subject'],
        'class_level' => $_POST['class_level'],
        'thumbnail' => $thumbnail_path,
        'folder_id' => null // This can be set later if needed
    ];
    
    // Log the data being inserted
    error_log("Data being inserted: " . print_r($data, true));
    
    // Insert into database
    $sql = "INSERT INTO courses (
                course_name, 
                course_code, 
                curriculum_type_id, 
                level, 
                description, 
                subject, 
                class_level, 
                thumbnail, 
                folder_id,
                created_at,
                updated_at
            ) VALUES (
                :course_name, 
                :course_code, 
                :curriculum_type_id, 
                :level, 
                :description, 
                :subject, 
                :class_level, 
                :thumbnail, 
                :folder_id,
                CURRENT_TIMESTAMP,
                CURRENT_TIMESTAMP
            )";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute($data);
    
    if ($result) {
        error_log("Course added successfully");
        sendJsonResponse(true, 'Lesson added successfully');
    } else {
        $error = $stmt->errorInfo();
        error_log("Database error: " . print_r($error, true));
        sendJsonResponse(false, 'Database error: ' . $error[2]);
    }
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    sendJsonResponse(false, 'Database error occurred: ' . $e->getMessage());
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    sendJsonResponse(false, 'An error occurred: ' . $e->getMessage());
}
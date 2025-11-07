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

// Validate input
$required_fields = ['course_name', 'subject', 'class_level'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        error_log("Missing required field: " . $field);
        sendJsonResponse(false, ucfirst(str_replace('_', ' ', $field)) . ' is required');
    }
}

// Auto-generate or default optional fields if not provided
$generated_code = 'LES-' . substr(uniqid('', true), -6);
$level_value = $_POST['level'] ?? 'N/A';
$curriculum_type_id = $_POST['curriculum_type_id'] ?? null;

try {
    if (!$curriculum_type_id) {
        // Try to use 'Other' curriculum if it exists; otherwise fallback to first available id
        $stmt = $pdo->prepare("SELECT id FROM curriculum_types WHERE name = 'Other' LIMIT 1");
        $stmt->execute();
        $curriculum_type_id = $stmt->fetchColumn();
        if (!$curriculum_type_id) {
            $stmt = $pdo->query("SELECT id FROM curriculum_types ORDER BY id ASC LIMIT 1");
            $curriculum_type_id = $stmt->fetchColumn();
        }
    }
} catch (PDOException $e) {
    // If curriculum types table not present or query fails, set a safe default (null)
    $curriculum_type_id = $curriculum_type_id ?: null;
}

try {
    // Check if course code already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE course_code = ?");
    $stmt->execute([$_POST['course_code']]);
    if ($stmt->fetchColumn() > 0) {
        error_log("Course code already exists: " . $_POST['course_code']);
        sendJsonResponse(false, 'Course code already exists');
    }
    
    // Handle file upload if thumbnail is provided
    $thumbnail_path = null;
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/courses/';
        $full_upload_dir = __DIR__ . '/../../uploads/courses/';
        
        // Check if directory exists and is writable
        if (!file_exists($full_upload_dir)) {
            // Try to create directory with proper permissions
            if (!@mkdir($full_upload_dir, 0777, true)) {
                error_log("Failed to create directory: " . $full_upload_dir . " - Error: " . error_get_last()['message']);
                sendJsonResponse(false, 'Error creating upload directory. Please check server permissions.');
            }
            // Ensure proper permissions after creation
            @chmod($full_upload_dir, 0777);
        } elseif (!is_writable($full_upload_dir)) {
            error_log("Directory not writable: " . $full_upload_dir . " - Current permissions: " . substr(sprintf('%o', fileperms($full_upload_dir)), -4));
            sendJsonResponse(false, 'Upload directory is not writable. Please check server permissions.');
        }
        
        $file_info = pathinfo($_FILES['thumbnail']['name']);
        $extension = strtolower($file_info['extension']);
        
        // Validate file type
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($extension, $allowed_types)) {
            error_log("Invalid file type: " . $extension);
            sendJsonResponse(false, 'Invalid file type. Allowed types: ' . implode(', ', $allowed_types));
        }
        
        // Generate unique filename
        $filename = uniqid() . '.' . $extension;
        $thumbnail_path = 'uploads/courses/' . $filename;
        $full_path = $full_upload_dir . $filename;
        
        // Try to move the uploaded file
        if (!@move_uploaded_file($_FILES['thumbnail']['tmp_name'], $full_path)) {
            error_log("Failed to move uploaded file to: " . $full_path . " - Error: " . error_get_last()['message']);
            sendJsonResponse(false, 'Error uploading file. Please check server permissions.');
        }
        
        // Ensure proper file permissions
        @chmod($full_path, 0644);
    }
    
    // Prepare data for insertion
    $data = [
        'course_name' => $_POST['course_name'],
        'course_code' => $generated_code,
        'curriculum_type_id' => $curriculum_type_id,
        'level' => $level_value,
        'description' => $_POST['description'] ?? null,
        'subject' => $_POST['subject'],
        'class_level' => $_POST['class_level'],
        'thumbnail' => $thumbnail_path,
        'folder_id' => null // This can be set later if needed
    ];
    
    // Log the data being inserted
    error_log("Data being inserted: " . print_r($data, true));
    
    // Insert into database
    // Check if created_by column exists
    $hasCreatedBy = false;
    try {
        $chk = $pdo->query("SHOW COLUMNS FROM courses LIKE 'created_by'");
        $hasCreatedBy = (bool) $chk->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $hasCreatedBy = false;
    }

    if ($hasCreatedBy) {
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
                    created_by,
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
                    :created_by,
                    CURRENT_TIMESTAMP,
                    CURRENT_TIMESTAMP
                )";
        $stmt = $pdo->prepare($sql);
        $dataWithCreator = $data;
        $dataWithCreator['created_by'] = $_SESSION['user_id'];
        $result = $stmt->execute($dataWithCreator);
    } else {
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
    }
    
    if ($result) {
        error_log("Course added successfully");
        sendJsonResponse(true, 'Course added successfully');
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
<?php
// Prevent any output before headers
ob_start();

// Start session before any output
session_start();

// Disable error display but enable logging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Set error handler to prevent output
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("PHP Error [$errno]: $errstr in $errfile on line $errline");
    return true;
});

// Set exception handler
set_exception_handler(function($e) {
    error_log("Uncaught Exception: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'An unexpected error occurred',
        'error' => $e->getMessage()
    ]);
    exit;
});

require_once('../settings.php');

// Set header to return JSON
header('Content-Type: application/json');

// Function to send JSON response
function sendResponse($success, $message, $data = null, $statusCode = 200) {
    ob_clean(); // Clear any output buffer
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Function to handle errors
function handleError($message, $error = null) {
    error_log("Course Update Error: " . $message . ($error ? " - " . $error : ""));
    sendResponse(false, $message, ['error' => $error], 500);
}

// Log the received data for debugging
$log_data = [
    'POST' => $_POST,
    'FILES' => $_FILES,
    'SERVER' => [
        'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'],
        'CONTENT_TYPE' => $_SERVER['CONTENT_TYPE'] ?? 'not set'
    ],
    'SESSION' => [
        'user_id' => $_SESSION['user_id'] ?? null,
        'admin_rights' => $_SESSION['admin_rights'] ?? null
    ]
];
error_log("Update Course Request: " . print_r($log_data, true));

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    sendResponse(false, 'Unauthorized access', [
        'session_data' => [
            'user_id' => $_SESSION['user_id'] ?? null
        ]
    ], 401);
}

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    sendResponse(false, 'Invalid request method. Only POST is allowed.', [
        'received_method' => $_SERVER['REQUEST_METHOD']
    ], 405);
}

// Validate required fields (Lesson: only id, name, subject, class)
$required_fields = ['course_id', 'course_name', 'subject', 'class_level'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || empty($_POST[$field])) {
        sendResponse(false, "Missing required field: $field", [
            'received_data' => $_POST
        ], 400);
    }
}

// Enforce teacher subject assignment
$checkSubject = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE assigned = ? AND subject = ?");
$checkSubject->execute([$_SESSION['user_id'], $_POST['subject']]);
if ($checkSubject->fetchColumn() == 0) {
    sendResponse(false, 'You can only update lessons for subjects assigned to you.', null, 403);
}

try {
    // Get current course data and check if staff can access it
    $stmt = $pdo->prepare("
        SELECT c.* FROM courses c
        INNER JOIN assigned_classes ac ON c.class_level = (
            SELECT class FROM classes WHERE id = ac.class_id
        )
        WHERE c.course_id = ? AND ac.teacher_id = ?
    ");
    $stmt->execute([$_POST['course_id'], $_SESSION['user_id']]);
    $current_course = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$current_course) {
        sendResponse(false, 'Course not found or you do not have permission to edit this course', null, 404);
    }
    
    // Check if the new class_level is assigned to this teacher
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM assigned_classes ac 
        INNER JOIN classes c ON ac.class_id = c.id 
        WHERE ac.teacher_id = ? AND c.class = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $_POST['class_level']]);
    if ($stmt->fetchColumn() == 0) {
        sendResponse(false, 'You can only update courses for classes assigned to you.', null, 403);
    }
    
    
    // Handle file upload if new thumbnail is provided
    $thumbnail_path = $current_course['thumbnail'];
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        // Try multiple known directories and pick the first that exists and is writable
        $candidates = [
            ['abs' => __DIR__ . '/../../uploads/staff-profiles/', 'rel' => 'uploads/staff-profiles/'],
            ['abs' => __DIR__ . '/../../uploads/courses/',        'rel' => 'uploads/courses/'],
            ['abs' => __DIR__ . '/../../uploads/',                'rel' => 'uploads/'],
        ];
        $chosen = null;
        foreach ($candidates as $cand) {
            if (is_dir($cand['abs']) && is_writable($cand['abs'])) { $chosen = $cand; break; }
        }
        if ($chosen === null) {
            foreach ($candidates as $cand) {
                $exists = is_dir($cand['abs']);
                $perms = $exists ? substr(sprintf('%o', fileperms($cand['abs'])), -4) : 'NA';
                error_log('Upload candidate: ' . $cand['abs'] . ' exists=' . ($exists?'1':'0') . ' writable=' . ($exists && is_writable($cand['abs']) ? '1':'0') . ' perms=' . $perms);
            }
            sendResponse(false, 'Upload directory is not writable. Please check server permissions.', null, 400);
        }

        $file_info = pathinfo($_FILES['thumbnail']['name']);
        $extension = strtolower($file_info['extension']);
        
        // Validate file type
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($extension, $allowed_types)) {
            sendResponse(false, 'Invalid file type. Allowed types: ' . implode(', ', $allowed_types), null, 400);
        }
        
        // Generate unique filename
        $new_filename = uniqid() . '.' . $extension;
        $upload_path = $chosen['rel'] . $new_filename;
        $full_path = rtrim($chosen['abs'], '/'). '/' . $new_filename;
        
        if (!move_uploaded_file($_FILES['thumbnail']['tmp_name'], $full_path)) {
            throw new Exception('Failed to move uploaded file. Check directory permissions: ' . $full_path);
        }
        
        // Delete old thumbnail if exists
        if ($current_course['thumbnail']) {
            $old_thumbnail_path = __DIR__ . '/../../' . $current_course['thumbnail'];
            if (file_exists($old_thumbnail_path)) {
                unlink($old_thumbnail_path);
            }
        }
        
        $thumbnail_path = $upload_path;
    }
    
    // Prepare data for update
    $data = [
        'course_name' => $_POST['course_name'],
        'subject' => $_POST['subject'],
        'class_level' => $_POST['class_level'],
        'description' => $_POST['description'] ?? null,
        'thumbnail' => $thumbnail_path,
        'course_id' => $_POST['course_id']
    ];
    
    // Log the data being used for update
    error_log("Update Course Data: " . print_r($data, true));
    
    // Update database
    $sql = "UPDATE courses SET 
            course_name = :course_name,
            subject = :subject,
            class_level = :class_level,
            description = :description,
            thumbnail = :thumbnail,
            updated_at = CURRENT_TIMESTAMP
            WHERE course_id = :course_id";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute($data);
    
    if ($result) {
        sendResponse(true, 'Lesson updated successfully', [
            'course_id' => $_POST['course_id'],
            'thumbnail' => $thumbnail_path
        ]);
    } else {
        $error = $stmt->errorInfo();
        throw new Exception("Failed to update course in database. SQL State: " . $error[0] . " - " . $error[2]);
    }
    
} catch (PDOException $e) {
    handleError('Database error occurred', $e->getMessage());
} catch (Exception $e) {
    handleError('An error occurred', $e->getMessage());
}
?>
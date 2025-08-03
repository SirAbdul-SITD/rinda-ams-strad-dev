<?php
require('../settings.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $type = $_POST['type'];
    $subject_id = intval($_POST['subject_id']);
    $description = trim($_POST['description'] ?? '');
    
    // Validate required fields
    if (empty($title) || empty($type) || empty($subject_id)) {
        $_SESSION['error'] = 'All required fields must be filled.';
        header('Location: materials.php');
        exit;
    }
    
    // Get class_id from subject
    $stmt = $pdo->prepare('SELECT class_id FROM subjects WHERE id = ? AND assigned = ?');
    $stmt->execute([$subject_id, $user_id]);
    $subject = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$subject) {
        $_SESSION['error'] = 'Invalid subject selected.';
        header('Location: materials.php');
        exit;
    }
    
    $class_id = $subject['class_id'];
    
    // Handle file upload
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['file'];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];
        $fileType = $file['type'];
        
        // Get file extension
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        // Allowed file types
        $allowed = ['pdf', 'doc', 'docx', 'txt', 'mp4', 'avi', 'mov', 'wav', 'mp3', 'jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($fileExt, $allowed)) {
            $_SESSION['error'] = 'File type not allowed.';
            header('Location: materials.php');
            exit;
        }
        
        if ($fileSize > 50000000) { // 50MB limit
            $_SESSION['error'] = 'File size too large.';
            header('Location: materials.php');
            exit;
        }
        
        // Generate unique filename
        $fileNameNew = uniqid('material_', true) . '.' . $fileExt;
        $fileDestination = '../lms/uploads/' . $fileNameNew;
        
        if (move_uploaded_file($fileTmpName, $fileDestination)) {
            try {
                $stmt = $pdo->prepare('INSERT INTO materials (title, description, type, file_path, subject_id, class_id, uploaded_by, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$title, $description, $type, $fileNameNew, $subject_id, $class_id, $user_id]);
                $_SESSION['success'] = 'Material uploaded successfully.';
            } catch (PDOException $e) {
                $_SESSION['error'] = 'Database error: ' . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = 'Error uploading file.';
        }
    } else {
        $_SESSION['error'] = 'No file uploaded or upload error.';
    }
    
    header('Location: materials.php');
    exit;
}

header('Location: materials.php');
exit; 
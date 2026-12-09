<?php
require_once '../settings.php';
require_once __DIR__ . '/upload-paths.php';

// Auth check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit("<script>alert('Unauthorized. Please log in.'); window.location.href='../login.php';</script>");
}

// Use relative path instead of hardcoded absolute path
$base_upload_dir = __DIR__ . '/uploads/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {

        $folder = basename(trim($_POST['target_folder'] ?? ''));
        if (empty($folder)) {
            exit("<script>alert('No target folder specified.'); window.history.back();</script>");
        }

        // Validate folder name (alphanumeric, dash, underscore only)
        if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $folder)) {
            exit("<script>alert('Invalid folder name.'); window.history.back();</script>");
        }

        $uploadDir = rtrim($base_upload_dir . $folder, '/') . '/';

        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                error_log("Failed to create folder: $uploadDir");
                exit("<script>alert('Failed to create upload folder.'); window.history.back();</script>");
            }
        }

        // Validate file size (50MB max for LMS)
        if ($_FILES['file']['size'] > 50 * 1024 * 1024) {
            exit("<script>alert('File too large. Maximum size is 50MB.'); window.history.back();</script>");
        }

        try {
            lms_check_upload_name($_FILES['file']['name']);
        } catch (Exception $e) {
            exit("<script>alert('This type of file cannot be uploaded.'); window.history.back();</script>");
        }

        $fileName   = basename($_FILES['file']['name']);
        // Sanitize filename - remove any path components
        $fileName   = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $fileName);
        $targetPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['file']['tmp_name'], $targetPath)) {
            echo "<script>alert('File uploaded successfully.'); window.location.href = 'file-manager.php';</script>";
        } else {
            error_log("Failed to move uploaded file to: $targetPath");
            echo "<script>alert('Failed to upload file.'); window.history.back();</script>";
        }

    } else {
        echo "<script>alert('No file uploaded or upload error.'); window.history.back();</script>";
    }
}

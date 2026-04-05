<?php
require_once '../settings.php';

// Auth check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}

$ds = DIRECTORY_SEPARATOR;
$storeFolder = __DIR__ . '/../../uploads/student-profiles';

if (!empty($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $tempFile = $_FILES['file']['tmp_name'];
    $originalFilename = $_FILES['file']['name'];

    // Validate MIME type using finfo (not client-supplied type)
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $tempFile);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedMimes)) {
        http_response_code(400);
        exit('Invalid file type. Only image files are allowed.');
    }

    // File size limit: 5MB
    if ($_FILES['file']['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        exit('File too large. Maximum size is 5MB.');
    }

    // Use the session photo_id as base filename
    $Filename = (int) ($_SESSION['photo_id'] ?? 0);
    if ($Filename <= 0) {
        http_response_code(400);
        exit('Invalid session.');
    }

    // Map MIME to extension
    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $extension = $extMap[$mimeType] ?? 'jpg';
    $newFilename = $Filename . '.' . $extension;

    // Ensure upload directory exists
    if (!is_dir($storeFolder)) {
        mkdir($storeFolder, 0755, true);
    }

    $targetFile = $storeFolder . $ds . $newFilename;

    if (move_uploaded_file($tempFile, $targetFile)) {
        // Update photo in database
        $updateQuery = "UPDATE `students` SET `photo` = :photo WHERE id = :id";
        $stmt = $pdo->prepare($updateQuery);
        $stmt->bindParam(':id', $Filename, PDO::PARAM_INT);
        $stmt->bindParam(':photo', $newFilename, PDO::PARAM_STR);
        $stmt->execute();
    } else {
        http_response_code(500);
        error_log("Failed to move uploaded file to: $targetFile");
        exit('Failed to save file.');
    }
}

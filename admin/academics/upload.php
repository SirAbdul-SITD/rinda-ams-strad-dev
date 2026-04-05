<?php
require_once '../settings.php';
$ds = DIRECTORY_SEPARATOR;
$storeFolder = '../../uploads/student-profiles';

if (!empty($_FILES)) {
    $tempFile = $_FILES['file']['tmp_name'];
    $originalFilename = $_FILES['file']['name'];
    $Filename = $_SESSION['photo_id'];

    // Validate MIME type
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $tempFile);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedMimes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed.']);
        exit;
    }

    // Validate file size (5MB max)
    if ($_FILES['file']['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 5MB.']);
        exit;
    }

    // Rename the file
    $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
    $newFilename = $Filename . '.' . $extension;

    // Set the target directory
    $targetPath = dirname(__FILE__) . $ds . $storeFolder . $ds;
    $targetFile = $targetPath . $newFilename;

    // Delete old photo if exists
    $stmt = $pdo->prepare("SELECT photo FROM students WHERE id = :id");
    $stmt->bindParam(':id', $Filename, PDO::PARAM_INT);
    $stmt->execute();
    $oldPhoto = $stmt->fetchColumn();
    if ($oldPhoto && file_exists($targetPath . $oldPhoto) && $oldPhoto !== $newFilename) {
        unlink($targetPath . $oldPhoto);
    }

    // Move the uploaded file
    move_uploaded_file($tempFile, $targetFile);

    // Update DB
    $updateQuery = "UPDATE `students` SET `photo` = :photo WHERE id = :id";
    $stmt = $pdo->prepare($updateQuery);
    $stmt->bindParam(':id', $Filename, PDO::PARAM_INT);
    $stmt->bindParam(':photo', $newFilename, PDO::PARAM_STR);
    $stmt->execute();
}
?>

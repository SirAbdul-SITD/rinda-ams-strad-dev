<?php
require 'db.php';
$ds = DIRECTORY_SEPARATOR;
$storeFolder = 'uploads';

if (!empty($_FILES)) {
    $ref = $_SESSION['ref'] ?? '';
    if (empty($ref)) {
        echo json_encode(['success' => false, 'message' => 'No application reference found.']);
        exit;
    }

    $tempFile = $_FILES['file']['tmp_name'];
    $originalFilename = $_FILES['file']['name'];

    // Validate MIME type
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $tempFile);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedMimes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only images and PDFs are allowed.']);
        exit;
    }

    // Validate file size (5MB max)
    if ($_FILES['file']['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 5MB.']);
        exit;
    }

    // Rename the file
    $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
    $newFilename = $ref . '_' . uniqid() . '.' . $extension;

    // Set the target directory
    $targetPath = dirname(__FILE__) . $ds . $storeFolder . $ds;
    $targetFile = $targetPath . $newFilename;

    // Move the uploaded file
    move_uploaded_file($tempFile, $targetFile);

    // Insert into DB
    $stmt = $pdo->prepare("INSERT INTO application_uploads (ref, filename) VALUES (:ref, :filename)");
    $stmt->bindParam(':ref', $ref);
    $stmt->bindParam(':filename', $newFilename);
    $stmt->execute();
}

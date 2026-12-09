<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit('Method not allowed.');
}

include "../settings.php";

// Auth check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}

$name       = trim($_POST["name"] ?? '');
$class      = trim($_POST["class"] ?? '');
$subject    = trim($_POST["subject"] ?? '');
$folder     = trim($_POST["folder"] ?? '');
$type       = trim($_POST["type"] ?? '');
$permission = trim($_POST["permission"] ?? '');

if ($name === '' || $class === '' || $subject === '') {
    http_response_code(400);
    exit('Missing required fields.');
}

if (empty($_FILES["file"]) || $_FILES["file"]["error"] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    exit('File upload error.');
}

$fileTmpName = $_FILES["file"]["tmp_name"];

// File size limit: 10MB
if ($_FILES["file"]["size"] > 10 * 1024 * 1024) {
    http_response_code(400);
    exit('File too large. Maximum size is 10MB.');
}

// Validate using finfo (real MIME type, not client-supplied)
$allowedMimes = [
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'image/gif'       => 'gif',
    'text/plain'      => 'txt',
    'application/pdf' => 'pdf',
];
$finfo    = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $fileTmpName);
finfo_close($finfo);

if (!array_key_exists($mimeType, $allowedMimes)) {
    http_response_code(400);
    exit('Invalid file format. Allowed: images, txt, pdf.');
}

$fileExt     = $allowedMimes[$mimeType];
$newFileName = uniqid("", true) . "." . $fileExt;
$uploadDir   = __DIR__ . "/upload/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$uploadPath = $uploadDir . $newFileName;

if (!move_uploaded_file($fileTmpName, $uploadPath)) {
    http_response_code(500);
    error_log("Failed to move uploaded file to: $uploadPath");
    exit('Failed to save file.');
}

// Store a row that matches the files table (title = the name the teacher typed)
$kind = str_starts_with($mimeType, 'image/') ? 'image' : 'document';
$sql  = "INSERT INTO files (title, file_name, file_path, type, size, folder, uploaded_by, permission, class, subject, for_teachers, for_students)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    $name,
    $newFileName,
    'upload/' . $newFileName,
    $kind,
    (int) $_FILES["file"]["size"],
    ctype_digit($folder) ? (int) $folder : null,
    (int) $_SESSION['user_id'],
    $permission === 'public' ? 'public' : 'private',
    $class,
    $subject,
    $permission === 'public' ? 1 : 0,
]);

$pdo = null;

header("Location: index.php");
exit();

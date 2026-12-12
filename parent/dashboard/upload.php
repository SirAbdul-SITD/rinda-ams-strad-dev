<?php
// Application documents dropped on the parent Apply / Upload Documents pages.
// Signed-in parents only; only real PDFs, Word files and pictures are kept,
// saved under our own name so nothing uploaded can run as a script.
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

header('Content-Type: application/json; charset=utf-8');

function upload_reply(bool $ok, string $message, int $status = 200, array $extra = []): void
{
    http_response_code($status);
    echo json_encode(['success' => $ok, 'message' => $message] + $extra);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file']) || !is_array($_FILES['file'])) {
    upload_reply(false, 'No file uploaded.', 400);
}
$f = $_FILES['file'];
if (($f['error'] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($f['tmp_name'] ?? ''))) {
    upload_reply(false, 'Upload failed. Please try again.', 400);
}
if ((int) $f['size'] <= 0 || (int) $f['size'] > 10 * 1024 * 1024) {
    upload_reply(false, 'File too large. Max 10MB.', 413);
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
$types = [
    'application/pdf' => 'pdf',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'application/msword' => 'doc',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
];
if (!isset($types[$mime])) {
    upload_reply(false, 'Only PDF, Word (DOC/DOCX), JPG, PNG or WEBP files are allowed.', 422);
}

$dir = __DIR__ . '/../../uploads/application-documents';
if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
    upload_reply(false, 'Server storage not available.', 500);
}
// Never let the web server run anything in this folder.
if (!is_file($dir . '/.htaccess')) {
    @copy(__DIR__ . '/../../uploads/student-profiles/.htaccess', $dir . '/.htaccess');
}

$name = bin2hex(random_bytes(8)) . '_' . time() . '.' . $types[$mime];
if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
    upload_reply(false, 'Failed to save file.', 500);
}
@chmod($dir . '/' . $name, 0644);
upload_reply(true, 'File uploaded.', 200, ['filename' => $name]);

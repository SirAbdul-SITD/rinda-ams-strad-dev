<?php
// Documents dropped on the admissions form or the application status page.
// Only for the application in this browser session, and only while it can
// still be changed. Files are saved under our own name with an extension
// taken from their real type, so nothing uploaded can run as a script.
require 'db.php';
header('Content-Type: application/json; charset=utf-8');

function upload_reply(bool $ok, string $message, int $status = 200): void
{
    http_response_code($status);
    // 'error' is what Dropzone shows under a file that was refused.
    echo json_encode(['success' => $ok, 'message' => $message] + ($ok ? [] : ['error' => $message]));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file']) || !is_array($_FILES['file'])) {
    upload_reply(false, 'No file uploaded.', 400);
}
$ref = (string) ($_SESSION['ref'] ?? '');
$st = $pdo->prepare('SELECT status FROM applications WHERE ref = ? LIMIT 1');
$st->execute([$ref]);
$status = $st->fetchColumn();
if ($ref === '' || $status === false) {
    upload_reply(false, 'No application found. Please open your application again.', 403);
}
if (in_array($status, ['Admitted', 'Rejected'], true)) {
    upload_reply(false, 'This application is closed, so documents can no longer be added.', 403);
}

$f = $_FILES['file'];
if (($f['error'] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($f['tmp_name'] ?? ''))) {
    upload_reply(false, 'Upload failed. Please try again.', 400);
}
if ((int) $f['size'] <= 0 || (int) $f['size'] > 5 * 1024 * 1024) {
    upload_reply(false, 'File too large. The largest allowed is 5MB.', 413);
}
$types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
if (!isset($types[$mime])) {
    upload_reply(false, 'Only pictures (JPG, PNG, GIF, WEBP) and PDF files are allowed.', 422);
}
// A cap per application, so the form can't be used to fill the disk.
$n = $pdo->prepare('SELECT COUNT(*) FROM application_uploads WHERE ref = ?');
$n->execute([$ref]);
if ((int) $n->fetchColumn() >= 20) {
    upload_reply(false, 'You have uploaded the most documents allowed for one application.', 422);
}

$name = preg_replace('/[^A-Za-z0-9_]/', '', $ref) . '_' . bin2hex(random_bytes(6)) . '.' . $types[$mime];
if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $name)) {
    upload_reply(false, 'The file could not be saved. Please try again.', 500);
}
@chmod(__DIR__ . '/uploads/' . $name, 0644);
$pdo->prepare('INSERT INTO application_uploads (ref, filename) VALUES (?, ?)')->execute([$ref, $name]);
upload_reply(true, 'File uploaded.');

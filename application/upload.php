<?php
// Documents dropped on the admissions form or the application status page.
// Only for the application in this browser session, and only while it can
// still be changed. Files are saved under our own name with an extension
// taken from their real type, so nothing uploaded can run as a script.
require 'db.php';
require_once __DIR__ . '/../includes/application-guard.php';
require_once __DIR__ . '/../includes/application-documents.php';
header('Content-Type: application/json; charset=utf-8');

function upload_reply(bool $ok, string $message, int $status = 200): void
{
    http_response_code($status);
    // 'error' is what Dropzone shows under a file that was refused.
    echo json_encode(['success' => $ok, 'message' => $message] + ($ok ? [] : ['error' => $message]));
    exit;
}

/** A php.ini size such as "8M" in bytes. */
function upload_ini_bytes(string $setting): float
{
    $raw = trim((string) ini_get($setting));
    $unit = strtoupper(substr($raw, -1));
    return (float) $raw * ($unit === 'G' ? 1073741824 : ($unit === 'M' ? 1048576 : ($unit === 'K' ? 1024 : 1)));
}

function upload_size_words(float $bytes): string
{
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
}

// More than this server takes in one request (post_max_size): PHP then hands
// the page an empty form. Say that the file is too large, not "no file".
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && upload_ini_bytes('post_max_size') > 0
    && (float) ($_SERVER['CONTENT_LENGTH'] ?? 0) > upload_ini_bytes('post_max_size')) {
    upload_reply(false, 'That file is too large: this server accepts at most ' . upload_size_words(upload_ini_bytes('post_max_size')) . ' at a time. Please choose a smaller file.', 413);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file']) || !is_array($_FILES['file'])) {
    upload_reply(false, 'No file uploaded.', 400);
}
if (!application_token_ok()) {
    upload_reply(false, application_token_words('This page was open for a long time. Please open it again and send the file once more.'), 419);
}
$ref = (string) ($_SESSION['ref'] ?? '');
if (isset($_POST['ref']) && $_POST['ref'] !== $ref) { // two families on one computer
    upload_reply(false, 'Another application was opened in this browser. Please open this one again from the admissions page, with its reference number.', 403);
}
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
// Bigger than this server takes for one file (php.ini): say so, with the limit.
if (in_array($f['error'] ?? -1, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
    upload_reply(false, 'That file is too large: this server accepts files up to ' . upload_size_words(upload_ini_bytes('upload_max_filesize')) . '. Please choose a smaller file.', 413);
}
if (($f['error'] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($f['tmp_name'] ?? ''))) {
    upload_reply(false, 'Upload failed. Please try again.', 400);
}
// 15MB: photos of documents taken with a phone are often 5 to 12MB.
if ((int) $f['size'] <= 0 || (int) $f['size'] > 15 * 1024 * 1024) {
    upload_reply(false, 'File too large. The largest allowed is 15MB.', 413);
}
$types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
    // iPhone photos
    'image/heic' => 'heic', 'image/heif' => 'heif', 'image/heic-sequence' => 'heic', 'image/heif-sequence' => 'heif'];
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
$kind = $types[$mime] ?? null;
if ($kind === null && $mime === 'application/octet-stream') {
    // Older servers do not recognise iPhone photos: go by the file's first bytes and its name.
    $ext = strtolower(pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
    $head = (string) file_get_contents($f['tmp_name'], false, null, 0, 16);
    if (in_array($ext, ['heic', 'heif'], true) && substr($head, 4, 4) === 'ftyp'
        && in_array(substr($head, 8, 4), ['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'mif1', 'msf1'], true)) {
        $kind = $ext;
    }
}
if ($kind === null) {
    upload_reply(false, 'Only pictures (JPG, PNG, GIF, WEBP, HEIC) and PDF files are allowed.', 422);
}
$docKind = is_string($_POST['kind'] ?? null) ? $_POST['kind'] : '';
$refused = application_document_refusal($pdo, $SCH, $docKind, $kind !== 'pdf');
if ($refused !== '') {
    upload_reply(false, $refused, 422);
}
if (!application_rate_ok('upload', 800)) {
    upload_reply(false, 'Too many files were sent from this internet connection in the last hour. Please try again later.', 429);
}
application_extra_ensure($pdo);
// A cap per application, so the form can't be used to fill the disk.
$n = $pdo->prepare('SELECT COUNT(*) FROM application_uploads WHERE ref = ?');
$n->execute([$ref]);
if ((int) $n->fetchColumn() >= 20) { // one browser sends one file at a time: the session waits
    upload_reply(false, 'You have uploaded the most documents allowed for one application.', 422);
}

$name = preg_replace('/[^A-Za-z0-9_]/', '', $ref) . '_' . bin2hex(random_bytes(6)) . '.' . $kind;
if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $name)) {
    upload_reply(false, 'The file could not be saved. Please try again.', 500);
}
@chmod(__DIR__ . '/uploads/' . $name, 0644);
$pdo->prepare('INSERT INTO application_uploads (ref, filename) VALUES (?, ?)')->execute([$ref, $name]);
application_document_kind_save($pdo, (int) $pdo->lastInsertId(), $docKind);
require_once __DIR__ . '/../parent/includes/own-application.php';
application_document_notice($pdo, $ref);
upload_reply(true, 'File uploaded.');

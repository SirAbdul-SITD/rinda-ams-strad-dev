<?php
// Application documents dropped on the parent Upload Documents page.
// Signed-in parents only; only real PDFs, Word files and pictures are kept,
// saved under our own name so nothing uploaded can run as a script.
//
// Each file is attached to the application it is for (application_uploads),
// which is where the school's application page lists documents. The page
// sends that application's reference with the file.
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../includes/own-application.php';
require_once __DIR__ . '/../../includes/application-documents.php';

header('Content-Type: application/json; charset=utf-8');

function upload_reply(bool $ok, string $message, int $status = 200, array $extra = []): void
{
    http_response_code($status);
    // 'error' is what Dropzone shows under a file that was refused.
    echo json_encode(['success' => $ok, 'message' => $message] + ($ok ? [] : ['error' => $message]) + $extra);
    exit();
}

/** PHP's own limit for one file (upload_max_filesize) in words, e.g. "2 MB". */
function upload_ini_limit(): string
{
    $raw = trim((string) ini_get('upload_max_filesize'));
    $unit = strtoupper(substr($raw, -1));
    $bytes = (float) $raw * ($unit === 'G' ? 1073741824 : ($unit === 'M' ? 1048576 : ($unit === 'K' ? 1024 : 1)));
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
}

/**
 * Files the server's type detection only knows by a general name: iPhone
 * photos (HEIC) on older servers, and Word files written by phone apps
 * (Google Docs, WPS Office), which it reports as a plain zip or OLE file.
 * Decided by the file's own bytes together with its name, never the name alone.
 */
function upload_kind_by_content(array $f, string $mime): ?string
{
    $ext = strtolower(pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
    $head = (string) file_get_contents($f['tmp_name'], false, null, 0, 16);
    if (in_array($ext, ['heic', 'heif'], true) && $mime === 'application/octet-stream' && substr($head, 4, 4) === 'ftyp'
        && in_array(substr($head, 8, 4), ['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'mif1', 'msf1'], true)) {
        return $ext;
    }
    if ($ext === 'docx' && in_array($mime, ['application/zip', 'application/octet-stream'], true) && substr($head, 0, 4) === "PK\x03\x04"
        && strpos((string) file_get_contents($f['tmp_name']), 'word/document.xml') !== false) {
        return 'docx';
    }
    if ($ext === 'doc' && in_array($mime, ['application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'], true)) {
        return 'doc';
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file']) || !is_array($_FILES['file'])) {
    upload_reply(false, 'No file uploaded.', 400);
}

// Which application the document is for: one of this parent's own, still open.
$app = parent_app_get($pdo, (int) $user_id, (string) $user_email, is_string($_POST['ref'] ?? null) ? trim($_POST['ref']) : '');
if (!$app) {
    upload_reply(false, 'That application was not found. Please open Upload Document from your Applications list.', 403);
}
if (in_array($app['status'], ['Admitted', 'Rejected'], true)) {
    upload_reply(false, 'This application is closed, so documents can no longer be added.', 403);
}
$ref = (string) $app['ref'];
// A cap per application, so the page can't be used to fill the disk.
$n = $pdo->prepare('SELECT COUNT(*) FROM application_uploads WHERE ref = ?');
$n->execute([$ref]);
if ((int) $n->fetchColumn() >= 20) {
    upload_reply(false, 'You have uploaded the most documents allowed for one application.', 422);
}

$f = $_FILES['file'];
// Bigger than this server takes for one file (php.ini): say so, with the limit.
if (in_array($f['error'] ?? -1, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
    upload_reply(false, 'That file is too large: this server accepts files up to ' . upload_ini_limit() . '. Please choose a smaller file.', 413);
}
if (($f['error'] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($f['tmp_name'] ?? ''))) {
    upload_reply(false, 'Upload failed. Please try again.', 400);
}
// 15MB: photos of documents taken with a phone are often 5 to 12MB.
if ((int) $f['size'] <= 0 || (int) $f['size'] > 15 * 1024 * 1024) {
    upload_reply(false, 'File too large. Max 15MB.', 413);
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
$types = [
    'application/pdf' => 'pdf',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    // iPhone photos
    'image/heic' => 'heic',
    'image/heif' => 'heif',
    'image/heic-sequence' => 'heic',
    'image/heif-sequence' => 'heif',
    'application/msword' => 'doc',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
];
$kind = $types[$mime] ?? upload_kind_by_content($f, $mime);
if ($kind === null) {
    upload_reply(false, 'Only PDF, Word (DOC/DOCX), JPG, PNG, WEBP or HEIC files are allowed.', 422);
}

// Which document it is (one place for each: includes/application-documents.php).
$docKind = is_string($_POST['kind'] ?? null) ? $_POST['kind'] : '';
$refused = application_document_refusal($pdo, $SCH, $docKind, !in_array($kind, ['pdf', 'doc', 'docx'], true));
if ($refused !== '') {
    upload_reply(false, $refused, 422);
}
application_extra_ensure($pdo);

// Same folder as documents from the public admissions form: closed to the web
// (.htaccess there); the school opens them through its application page.
$dir = __DIR__ . '/../../application/uploads';
if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
    upload_reply(false, 'Server storage not available.', 500);
}

$name = preg_replace('/[^A-Za-z0-9_]/', '', $ref) . '_' . bin2hex(random_bytes(6)) . '.' . $kind;
if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
    upload_reply(false, 'Failed to save file.', 500);
}
@chmod($dir . '/' . $name, 0644);

try {
    $pdo->prepare('INSERT INTO application_uploads (ref, filename) VALUES (?, ?)')->execute([$ref, $name]);
    application_document_kind_save($pdo, (int) $pdo->lastInsertId(), $docKind);
} catch (PDOException $e) {
    error_log('parent application upload: ' . $e->getMessage());
    @unlink($dir . '/' . $name);
    upload_reply(false, 'The document could not be saved. Please try again.', 500);
}
application_document_notice($pdo, $ref);
upload_reply(true, 'File uploaded.', 200, ['filename' => $name]);

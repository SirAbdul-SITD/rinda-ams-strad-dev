<?php
declare(strict_types=1);

require_once '../settings.php';

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit();
}

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Invalid request method'], 405);
}

// CSRF
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

// Require file
if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
    respond(['success' => false, 'message' => 'No file uploaded'], 400);
}

$f = $_FILES['file'];

if (!isset($f['error'], $f['tmp_name'], $f['size']) || $f['error'] !== UPLOAD_ERR_OK) {
    $err = $f['error'] ?? -1;
    respond(['success' => false, 'message' => 'Upload failed (code: ' . (int) $err . ')'], 400);
}

$tmp = $f['tmp_name'];
$size = (int) $f['size'];

// Size limit (5MB). Adjust if you truly need larger.
$maxBytes = 5 * 1024 * 1024;
if ($size <= 0 || $size > $maxBytes) {
    respond(['success' => false, 'message' => 'File too large. Max 5MB.'], 413);
}

// Verify actual MIME type (real content)
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($tmp) ?: '';

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

if (!isset($allowed[$mime])) {
    respond(['success' => false, 'message' => 'Only JPG, PNG, or WEBP images are allowed.'], 422);
}

$ext = $allowed[$mime];

// Determine student id safely
// Prefer explicit student id via session photo_id, but validate it.
$studentId = $_SESSION['photo_id'] ?? null;
$postedNo = trim((string) ($_POST['admission_no'] ?? ''));
if ($postedNo !== '') {
    // The edit page sends its own student's admission number; use it so a
    // second open edit tab can't redirect the photo to another student.
    $byNo = $pdo->prepare('SELECT id FROM students WHERE admission_no = ? LIMIT 1');
    $byNo->execute([$postedNo]);
    $studentId = $byNo->fetchColumn() ?: null;
}
$studentId = filter_var($studentId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($studentId === false) {
    respond(['success' => false, 'message' => 'Invalid target student. Reload the page and try again.'], 422);
}

// Ensure student exists
try {
    $chk = $pdo->prepare("SELECT 1 FROM students WHERE id = :id LIMIT 1");
    $chk->execute([':id' => $studentId]);
    if (!$chk->fetchColumn()) {
        respond(['success' => false, 'message' => 'Student not found.'], 404);
    }
} catch (Throwable $e) {
    error_log('[upload.php] Student check failed: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Upload failed. Please try again.'], 500);
}

// Target directory (absolute)
$uploadDir = realpath(__DIR__ . '/../../uploads/student-profiles');
if ($uploadDir === false) {
    // If folder doesn't exist, try to create it
    $uploadDir = __DIR__ . '/../../uploads/student-profiles';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        respond(['success' => false, 'message' => 'Server storage not available.'], 500);
    }
    $uploadDir = realpath($uploadDir) ?: $uploadDir;
}

if (!is_writable($uploadDir)) {
    respond(['success' => false, 'message' => 'Upload folder not writable.'], 500);
}

// Always use our own filename (prevents .php, .phtml, etc.)
$newFilename = $studentId . '.' . $ext;
$targetFile = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $newFilename;

/**
 * Best practice: re-encode image to strip payloads/metadata.
 * We'll do it for JPEG/PNG via GD. WEBP support depends on server.
 */
function reencode_image(string $srcTmp, string $mime, string $dest, string $ext): bool
{
    if (!function_exists('imagecreatefromstring')) {
        // fallback
        return move_uploaded_file($srcTmp, $dest);
    }

    $data = @file_get_contents($srcTmp);
    if ($data === false)
        return false;

    $img = @imagecreatefromstring($data);
    if ($img === false)
        return false;

    $ok = false;
    if ($mime === 'image/jpeg') {
        $ok = imagejpeg($img, $dest, 85);
    } elseif ($mime === 'image/png') {
        // Preserve transparency
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $ok = imagepng($img, $dest, 6);
    } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
        $ok = imagewebp($img, $dest, 85);
    } else {
        // Fallback for unsupported
        $ok = move_uploaded_file($srcTmp, $dest);
    }

    imagedestroy($img);
    return $ok;
}

try {
    // Write file
    $saved = reencode_image($tmp, $mime, $targetFile, $ext);
    if (!$saved) {
        respond(['success' => false, 'message' => 'Failed to save file.'], 500);
    }

    // Lock file perms (important)
    @chmod($targetFile, 0644);

    // Update DB
    $stmt = $pdo->prepare("UPDATE students SET photo = :photo WHERE id = :id LIMIT 1");
    $stmt->execute([
        ':id' => $studentId,
        ':photo' => $newFilename,
    ]);

    respond(['success' => true, 'message' => 'Profile photo updated.', 'filename' => $newFilename]);
} catch (Throwable $e) {
    error_log('[upload.php] Upload/DB update failed: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Upload failed. Please try again.'], 500);
}
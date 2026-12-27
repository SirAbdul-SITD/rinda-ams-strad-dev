<?php
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../includes/student-photo.php';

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

// A photo above the server's request limit arrives as an empty form (no token, no file):
// say that it is too large instead of "invalid session".
require_once __DIR__ . '/../csrf-check.php';
$tooLarge = csrf_post_too_large();
if ($tooLarge !== '') {
    $tooLarge = 'That upload is too large: this server accepts at most ' . $tooLarge . ' at a time. Please choose a smaller file and try again.';
    // "error" is the key the drag-and-drop upload box shows.
    respond(['success' => false, 'message' => $tooLarge, 'error' => $tooLarge], 413);
}

// CSRF
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

// Which student: the edit page sends its own admission number, so a second
// open edit tab can't redirect the photo to another student.
$studentId = $_SESSION['photo_id'] ?? null;
$postedNo = trim((string) ($_POST['admission_no'] ?? ''));
if ($postedNo !== '') {
    $byNo = $pdo->prepare('SELECT id FROM students WHERE admission_no = ? LIMIT 1');
    $byNo->execute([$postedNo]);
    $studentId = $byNo->fetchColumn() ?: null;
}
$studentId = (int) filter_var($studentId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

try {
    $r = student_photo_save($pdo, $studentId, $_FILES['file'] ?? null);
} catch (Throwable $e) {
    error_log('[upload.php] Photo upload failed: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Upload failed. Please try again.'], 500);
}
respond(['success' => $r['ok'], 'message' => $r['message'], 'filename' => $r['filename']], $r['status']);

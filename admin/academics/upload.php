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

if (empty($_SESSION['user_id'])) {
    respond(['success' => false, 'message' => 'Please sign in again.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Invalid request method'], 405);
}
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

// The page sends the student's id; it must be the student the page was opened for.
$studentId = (int) ($_POST['student_id'] ?? 0);
if ($studentId < 1 || $studentId !== (int) ($_SESSION['photo_id'] ?? 0)) {
    respond(['success' => false, 'message' => 'Invalid target student. Reload the page and try again.'], 422);
}

try {
    $r = student_photo_save($pdo, $studentId, $_FILES['file'] ?? null);
} catch (Throwable $e) {
    error_log('[upload.php] Photo upload failed: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Upload failed. Please try again.'], 500);
}
respond(['success' => $r['ok'], 'message' => $r['message'], 'filename' => $r['filename']], $r['status']);

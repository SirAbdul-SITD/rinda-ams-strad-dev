<?php
declare(strict_types=1);

require '../settings.php';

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

// Required params
if (!isset($_POST['studentId'], $_POST['status'])) {
    respond(['success' => false, 'message' => 'Missing parameters'], 400);
}

// Validate studentId (positive integer)
$studentId = filter_var($_POST['studentId'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);
if ($studentId === false) {
    respond(['success' => false, 'message' => 'Invalid studentId'], 422);
}

// Validate status strictly (only 0 or 1)
$status = filter_var($_POST['status'], FILTER_VALIDATE_INT);
if ($status === false || !in_array($status, [0, 1], true)) {
    respond(['success' => false, 'message' => 'Invalid status'], 422);
}

try {
    $sql = "UPDATE students SET status = :status WHERE id = :studentId LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':status' => $status,
        ':studentId' => $studentId,
    ]);

    // rowCount can be 0 if the value is already the same — treat as success
    respond(['success' => true, 'message' => 'Student status updated successfully']);
} catch (Throwable $e) {
    error_log('[switch_student_status.php] Update failed: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Failed to update student status'], 500);
}
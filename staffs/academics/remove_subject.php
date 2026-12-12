<?php
declare(strict_types=1);

require('../settings.php');

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Invalid request method'], 405);
}

// CSRF: the calling page must send csrf_token.
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

// The logged-in teacher, recorded as modified_by.
$user = (int) $user_id;

$subjectId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($subjectId === false) {
    respond(['success' => false, 'message' => 'Invalid subject.'], 422);
}

try {
    $stmt = $pdo->prepare("UPDATE subjects SET status = 3, modified_by = :user WHERE id = :id AND status <> 3");
    $stmt->execute([':user' => $user, ':id' => $subjectId]);

    if ($stmt->rowCount() > 0) {
        respond(['success' => true, 'message' => 'Subject removed successfully.']);
    }
    respond(['success' => false, 'message' => 'Subject not found or already removed.'], 404);
} catch (Throwable $e) {
    error_log('[staffs remove_subject.php] ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Error occurred. Please contact Admin.'], 500);
}

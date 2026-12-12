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

$classId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($classId === false) {
    respond(['success' => false, 'message' => 'Invalid Class.'], 422);
}

try {
    $check = $pdo->prepare("SELECT status FROM classes WHERE id = :id LIMIT 1");
    $check->execute([':id' => $classId]);
    $row = $check->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        respond(['success' => false, 'message' => 'Class not found.'], 404);
    }
    if ((int) $row['status'] === 3) {
        respond(['success' => true, 'message' => 'Class already removed.']);
    }

    // Students must be moved first, or they would be left in a hidden class.
    $inUse = $pdo->prepare("SELECT COUNT(*) FROM students WHERE class_id = :id");
    $inUse->execute([':id' => $classId]);
    $count = (int) $inUse->fetchColumn();
    if ($count > 0) {
        respond(['success' => false, 'message' => "This class still has {$count} student(s). Move them to another class first."], 409);
    }

    $update = $pdo->prepare("UPDATE classes SET status = 3, modified_by = :user WHERE id = :id");
    $update->execute([':user' => $user, ':id' => $classId]);

    respond(['success' => true, 'message' => 'Class removed successfully.']);
} catch (Throwable $e) {
    error_log('[staffs remove_class.php] ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Error occurred. Please contact Admin.'], 500);
}

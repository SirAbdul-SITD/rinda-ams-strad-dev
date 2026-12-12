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

/**
 * CSRF
 * Make sure your AJAX includes csrf_token.
 */
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

/**
 * Inputs
 */
$idRaw = $_POST['id'] ?? null;
$classId = filter_var($idRaw, FILTER_VALIDATE_INT);

if ($classId === false || $classId <= 0) {
    respond(['success' => false, 'message' => 'Invalid Class.'], 422);
}

/**
 * Who modified it
 */
$user = (int) ($_SESSION['user_id'] ?? $_SESSION['staff_id'] ?? 1);

try {
    // Confirm class exists (optional, but gives clearer messages)
    $check = $pdo->prepare("SELECT status FROM classes WHERE id = :id LIMIT 1");
    $check->execute([':id' => $classId]);
    $row = $check->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        respond(['success' => false, 'message' => 'Class not found.'], 404);
    }

    // If already removed, return clean response
    if ((int) $row['status'] === 3) {
        respond(['success' => true, 'message' => 'Class already removed.']);
    }

    // Students must be moved first, or they would be left in a hidden class.
    // (main class or second/Islamiyyah class)
    $inUse = $pdo->prepare("SELECT COUNT(*) FROM students WHERE class_id = :id OR `2ndClass_id` = :id2");
    $inUse->execute([':id' => $classId, ':id2' => $classId]);
    $count = (int) $inUse->fetchColumn();
    if ($count > 0) {
        respond(['success' => false, 'message' => "This class still has {$count} student(s). Move them to another class first."], 409);
    }

    // Soft delete
    $status = 3;
    $update = $pdo->prepare("UPDATE classes SET status = :status, modified_by = :user WHERE id = :id");
    $update->execute([
        ':status' => $status,
        ':user' => $user,
        ':id' => $classId
    ]);

    respond(['success' => true, 'message' => 'Class removed successfully.']);
} catch (Throwable $e) {
    respond(['success' => false, 'message' => 'Error occurred. Please contact Admin.'], 500);
}
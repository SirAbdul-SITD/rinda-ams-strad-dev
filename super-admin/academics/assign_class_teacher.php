<?php
declare(strict_types=1);

require('../settings.php');
require_once __DIR__ . '/../../includes/subject-teacher.php';

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

// CSRF (make sure your JS sends csrf_token)
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

// Validate inputs
$teacher = filter_var($_POST['teacher'] ?? null, FILTER_VALIDATE_INT);
$class = filter_var($_POST['class'] ?? null, FILTER_VALIDATE_INT);
$pos = filter_var($_POST['position'] ?? null, FILTER_VALIDATE_INT);

if ($teacher === false || $teacher <= 0 || $class === false || $class <= 0 || $pos === false || !in_array($pos, [1, 2], true)) {
    respond(['success' => false, 'message' => 'Invalid request.'], 422);
}

// Who modified it
$user = (int) ($_SESSION['user_id'] ?? $_SESSION['staff_id'] ?? 1);

try {
    // Optional sanity checks (prevents assigning to deleted class/disabled teacher)
    $chkClass = $pdo->prepare("SELECT id FROM classes WHERE id = :id AND status = 1 LIMIT 1");
    $chkClass->execute([':id' => $class]);
    if (!$chkClass->fetch()) {
        respond(['success' => false, 'message' => 'Class not found or inactive.'], 404);
    }

    $chkTeacher = $pdo->prepare("SELECT id FROM staffs WHERE id = :id AND status = 1 LIMIT 1");
    $chkTeacher->execute([':id' => $teacher]);
    if (!$chkTeacher->fetch()) {
        respond(['success' => false, 'message' => 'Teacher not found or inactive.'], 404);
    }

    // If role already assigned, trigger your warning modal flow
    $query = "SELECT id FROM assigned_classes WHERE class_id = :class AND pos = :pos LIMIT 1";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':class' => $class,
        ':pos' => $pos
    ]);

    if ($stmt->fetch()) {
        respond(['success' => false, 'message' => 'Role already assigned for this class.']);
    }

    // Insert assignment
    $insertQuery = "
        INSERT INTO assigned_classes (class_id, teacher_id, pos, modified_by)
        VALUES (:class_id, :teacher_id, :pos, :user)
    ";
    $insertQ = $pdo->prepare($insertQuery);
    $insertQ->execute([
        ':class_id' => $class,
        ':teacher_id' => $teacher,
        ':pos' => $pos,
        ':user' => $user
    ]);

    class_teacher_told($pdo, $class, $pos, [], $teacher, $user);
    respond(['success' => true, 'message' => 'Class Assigned Successfully.']);
} catch (Throwable $e) {
    respond(['success' => false, 'message' => 'Error occurred. Please contact Admin.'], 500);
}
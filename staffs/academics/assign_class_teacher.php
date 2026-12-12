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

$teacher = filter_var($_POST['teacher'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$class = filter_var($_POST['class'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$pos = filter_var($_POST['position'] ?? null, FILTER_VALIDATE_INT);
if ($teacher === false || $class === false || $pos === false || !in_array($pos, [1, 2], true)) {
    respond(['success' => false, 'message' => 'Invalid request.'], 422);
}

try {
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

    // Was "class_id = :class & pos = :pos" (bitwise AND), which matched the wrong rows.
    $stmt = $pdo->prepare("SELECT id FROM assigned_classes WHERE class_id = :class AND pos = :pos LIMIT 1");
    $stmt->execute([':class' => $class, ':pos' => $pos]);
    if ($stmt->fetch()) {
        respond(['success' => false, 'message' => 'Role already assigned for this class.']);
    }

    $ins = $pdo->prepare("INSERT INTO assigned_classes (class_id, teacher_id, pos, modified_by) VALUES (:class_id, :teacher_id, :pos, :user)");
    $ins->execute([':class_id' => $class, ':teacher_id' => $teacher, ':pos' => $pos, ':user' => $user]);

    respond(['success' => true, 'message' => 'Class Assigned Successfully.']);
} catch (Throwable $e) {
    error_log('[staffs assign_class_teacher.php] ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Error occurred. Please contact Admin.'], 500);
}

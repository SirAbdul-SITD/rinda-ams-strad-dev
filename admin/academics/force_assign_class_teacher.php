<?php

require('../settings.php');
require_once __DIR__ . '/../../includes/subject-teacher.php';

header('Content-Type: application/json; charset=utf-8');

// CSRF validation (csrf-js.php adds the token to the page's AJAX POSTs)
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh and try again.']);
    exit;
}

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

$teacher = filter_var($_POST['teacher'] ?? null, FILTER_VALIDATE_INT);
$class = filter_var($_POST['class'] ?? null, FILTER_VALIDATE_INT);
$pos = filter_var($_POST['position'] ?? null, FILTER_VALIDATE_INT);

if ($teacher === false || $teacher <= 0 || $class === false || $class <= 0 || $pos === false || !in_array($pos, [1, 2], true)) {
    echo json_encode(['success' => false, 'message' => 'Please select a class, a teacher and a role.']);
    exit;
}

try {
    $chkTeacher = $pdo->prepare("SELECT id FROM staffs WHERE id = :id AND status = 1 LIMIT 1");
    $chkTeacher->execute([':id' => $teacher]);
    if (!$chkTeacher->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Teacher not found or inactive.']);
        exit;
    }

    // Make sure the assignment exists first (otherwise the update silently does nothing)
    $exists = $pdo->prepare("SELECT id FROM assigned_classes WHERE class_id = :class_id AND pos = :pos LIMIT 1");
    $exists->execute([':class_id' => $class, ':pos' => $pos]);
    if (!$exists->fetch()) {
        echo json_encode(['success' => false, 'message' => 'No existing role assignment found for this class.']);
        exit;
    }

    $old = class_teacher_ids($pdo, $class, $pos);
    $updateQuery = "UPDATE assigned_classes SET teacher_id = :teacher_id, modified_by = :user WHERE class_id = :class_id AND pos = :pos";
    $updateQ = $pdo->prepare($updateQuery);
    $updateQ->bindParam(':class_id', $class, PDO::PARAM_INT);
    $updateQ->bindParam(':teacher_id', $teacher, PDO::PARAM_INT);
    $updateQ->bindParam(':pos', $pos, PDO::PARAM_INT);
    $updateQ->bindParam(':user', $user, PDO::PARAM_INT);
    $updateQ->execute();
    class_teacher_told($pdo, $class, $pos, $old, $teacher, $user);

    $response = ['success' => true, 'message' => 'Class role updated successfully.'];
} catch (PDOException $e) {
    error_log('force_assign_class_teacher: ' . $e->getMessage());
    $response = ['success' => false, 'message' => 'Error occurred. Please contact Admin.'];
}

echo json_encode($response);

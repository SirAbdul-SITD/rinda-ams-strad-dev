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
    // 'invalid' tells the page to show this message instead of the "role already assigned" prompt
    echo json_encode(['success' => false, 'invalid' => true, 'message' => 'Please select a class, a teacher and a role.']);
    exit;
}

try {
    $chkClass = $pdo->prepare("SELECT id FROM classes WHERE id = :id AND status = 1 LIMIT 1");
    $chkClass->execute([':id' => $class]);
    if (!$chkClass->fetch()) {
        echo json_encode(['success' => false, 'invalid' => true, 'message' => 'Class not found or inactive.']);
        exit;
    }

    $chkTeacher = $pdo->prepare("SELECT id FROM staffs WHERE id = :id AND status = 1 LIMIT 1");
    $chkTeacher->execute([':id' => $teacher]);
    if (!$chkTeacher->fetch()) {
        echo json_encode(['success' => false, 'invalid' => true, 'message' => 'Teacher not found or inactive.']);
        exit;
    }

    $query = "SELECT id FROM assigned_classes WHERE class_id = :class AND pos = :pos LIMIT 1";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':class', $class, PDO::PARAM_INT);
    $stmt->bindParam(':pos', $pos, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->fetch()) {
        // Role already taken: the page asks whether to replace the teacher
        $response = ['success' => false, 'message' => 'Role already assigned for this class.'];
    } else {
        $insertQuery = "INSERT INTO `assigned_classes` (`class_id`, `teacher_id`, `pos`, `modified_by`) VALUES (:class_id, :teacher_id, :pos, :user)";
        $insertQ = $pdo->prepare($insertQuery);
        $insertQ->bindParam(':class_id', $class, PDO::PARAM_INT);
        $insertQ->bindParam(':teacher_id', $teacher, PDO::PARAM_INT);
        $insertQ->bindParam(':pos', $pos, PDO::PARAM_INT);
        $insertQ->bindParam(':user', $user, PDO::PARAM_INT);
        $insertQ->execute();
        class_teacher_told($pdo, $class, $pos, [], $teacher, $user);

        $response = ['success' => true, 'message' => 'Class Assigned Successfully.'];
    }
} catch (PDOException $e) {
    error_log('assign_class_teacher: ' . $e->getMessage());
    $response = ['success' => false, 'invalid' => true, 'message' => 'Error occurred. Please contact Admin.'];
}

echo json_encode($response);

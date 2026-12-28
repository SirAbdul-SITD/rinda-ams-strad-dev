<?php

require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/subject-teacher.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

$teacher = filter_var($_POST['teacher'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$subject = filter_var($_POST['subject'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($teacher === false || $subject === false) {
    echo json_encode(['success' => false, 'message' => 'Please select a subject and a teacher.']);
    exit;
}

try {
    $chk = $pdo->prepare('SELECT id FROM staffs WHERE id = ? AND status = 1');
    $chk->execute([$teacher]);
    if (!$chk->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Teacher not found or inactive.']);
        exit;
    }
    // Replaces whoever taught the subject before
    subject_teacher_set($pdo, $subject, $teacher, $user);
    $response = ['success' => true, 'message' => 'Subject teacher changed.'];
} catch (Throwable $e) {
    error_log('force_assign_subject_teacher: ' . $e->getMessage());
    $response = ['success' => false, 'message' => 'Error occurred. Please contact Admin.'];
}

echo json_encode($response);

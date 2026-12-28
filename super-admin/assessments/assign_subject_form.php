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
    // 'invalid' tells the page to show this message instead of the "already assigned" prompt
    echo json_encode(['success' => false, 'invalid' => true, 'message' => 'Please select a subject and a teacher.']);
    exit;
}

try {
    $chk = $pdo->prepare('SELECT id FROM staffs WHERE id = ? AND status = 1');
    $chk->execute([$teacher]);
    if (!$chk->fetch()) {
        echo json_encode(['success' => false, 'invalid' => true, 'message' => 'Teacher not found or inactive.']);
        exit;
    }
    $chk = $pdo->prepare('SELECT id FROM subjects WHERE id = ? AND status = 1');
    $chk->execute([$subject]);
    if (!$chk->fetch()) {
        echo json_encode(['success' => false, 'invalid' => true, 'message' => 'Subject not found.']);
        exit;
    }

    $current = subject_teacher_ids($pdo, $subject);
    if ($current === [$teacher]) {
        $response = ['success' => false, 'invalid' => true, 'message' => 'Subject is already assigned to this teacher.'];
    } elseif ($current) {
        // Already has a teacher: the page asks whether to replace them
        $response = ['success' => false, 'message' => 'Subject is already assigned to a teacher.'];
    } else {
        subject_teacher_set($pdo, $subject, $teacher, $user);
        $response = ['success' => true, 'message' => 'Subject Assigned Successfully.'];
    }
} catch (Throwable $e) {
    error_log('assign_subject_form: ' . $e->getMessage());
    $response = ['success' => false, 'invalid' => true, 'message' => 'Error occurred. Please contact Admin.'];
}

echo json_encode($response);

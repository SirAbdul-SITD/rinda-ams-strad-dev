<?php
// Takes the teacher off a subject. Marks and past results are not touched.

require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/subject-teacher.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');

$subject = filter_var($_POST['subject'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($subject === false) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

try {
    if (subject_teacher_clear($pdo, $subject, (int) ($user_id ?? 0)) < 1) {
        echo json_encode(['success' => false, 'message' => 'This subject has no teacher.']);
        exit;
    }
    echo json_encode(['success' => true, 'message' => 'Subject teacher removed.']);
} catch (Throwable $e) {
    error_log('remove_subject_teacher: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error occurred. Please contact Admin.']);
}

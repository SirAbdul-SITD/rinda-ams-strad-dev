<?php
/*
 * Saves a student's class from update_students_class.php.
 *   section=1 -> conventional class (students.class_id)
 *   section=2 -> Islamiyyah class  (students.`2ndClass_id`, multiClass = 1)
 */
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$classId   = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
$studentId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$section   = filter_input(INPUT_POST, 'section', FILTER_VALIDATE_INT);

if (!$classId || !$studentId || !in_array($section, [1, 2], true)) {
    echo json_encode(['success' => false, 'message' => 'Please choose a class before saving.']);
    exit;
}

try {
    $check = $pdo->prepare('SELECT section_id FROM classes WHERE id = :id AND status = 1');
    $check->execute([':id' => $classId]);
    $classSection = $check->fetchColumn();

    if ($classSection === false) {
        echo json_encode(['success' => false, 'message' => 'That class no longer exists.']);
        exit;
    }
    if ($section === 2 && (int) $classSection !== 3) {
        echo json_encode(['success' => false, 'message' => 'Please choose an Islamiyyah class.']);
        exit;
    }

    $sql = $section === 1
        ? 'UPDATE students SET class_id = :class WHERE id = :id'
        : 'UPDATE students SET `2ndClass_id` = :class, multiClass = 1 WHERE id = :id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':class' => $classId, ':id' => $studentId]);

    echo json_encode(['success' => true, 'message' => 'Student class updated successfully.']);
} catch (PDOException $e) {
    error_log('class_update: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}

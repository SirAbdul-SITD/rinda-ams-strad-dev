<?php
/*
 * Saves a student's class from update_students_class.php.
 *   section=1 -> conventional class (students.class_id)
 *   section=2 -> Islamiyyah class  (students.`2ndClass_id`, multiClass = 1);
 *                class_id 0 takes the student out of Islamiyyah (invoices are kept)
 */
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../../includes/parent-notify.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$classId   = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
$studentId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$section   = filter_input(INPUT_POST, 'section', FILTER_VALIDATE_INT);

// Leaving Islamiyyah: only the class membership goes, nothing else is touched.
if ($section === 2 && $classId === 0 && $studentId) {
    try {
        $old = child_old_classes($pdo, $studentId);
        $pdo->prepare('UPDATE students SET `2ndClass_id` = NULL, multiClass = 0 WHERE id = ?')->execute([$studentId]);
        if ($old && $old['2ndClass_id']) {
            child_notice($pdo, 'child_class', $studentId, 'Class changed', '{name} is no longer in the Islamiyyah class.', 'Your child\'s class has changed.', 'dashboard/student.php?admission_no={no}', 'isl' . $studentId);
        }
        echo json_encode(['success' => true, 'message' => 'Removed from the Islamiyyah class. Invoices already issued are kept.']);
    } catch (PDOException $e) {
        error_log('class_update: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
    exit;
}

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
    $islSection = (int) ($pdo->query("SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1")->fetchColumn() ?: 3);
    if ($section === 2 && (int) $classSection !== $islSection) {
        echo json_encode(['success' => false, 'message' => 'Please choose an Islamiyyah class.']);
        exit;
    }

    $sql = $section === 1
        ? 'UPDATE students SET class_id = :class WHERE id = :id'
        : 'UPDATE students SET `2ndClass_id` = :class, multiClass = 1 WHERE id = :id';

    $old = child_old_classes($pdo, $studentId);
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':class' => $classId, ':id' => $studentId]);
    if ($old && (int) $old[$section === 1 ? 'class_id' : '2ndClass_id'] !== $classId) {
        child_notice($pdo, 'child_class', $studentId, 'Class changed', $section === 1 ? '{name} is now in {class}.' : '{name} is now in {second} (Islamiyyah).', 'Your child\'s class has changed.',
            'dashboard/student.php?admission_no={no}', ($section === 1 ? 'class' : 'isl') . $studentId);
    }

    echo json_encode(['success' => true, 'message' => 'Student class updated successfully.']);
} catch (PDOException $e) {
    error_log('class_update: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}

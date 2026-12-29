<?php
require('../settings.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Unauthorized access');
}

// Validate parameters
if (!isset($_GET['class_id'])) {
    die('Missing class_id parameter');
}

$class_id = intval($_GET['class_id']);
$user_id = $_SESSION['user_id'];

// Verify user has access to this class
$stmt = $pdo->prepare('SELECT c.id, c.class FROM classes c INNER JOIN assigned_classes a ON c.id = a.class_id WHERE a.teacher_id = ? AND c.id = ?');
$stmt->execute([$user_id, $class_id]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$class) {
    die('Access denied to this class');
}

require_once __DIR__ . '/../../includes/sheet-excel.php';
require_once __DIR__ . '/../../includes/attendance-register.php'; // late, excused and reasons

// ?export_student=5: one pupil; otherwise the whole class. Always all days.
$student_id = is_scalar($_GET['export_student'] ?? null) ? intval($_GET['export_student']) : 0;

try {
    $notes = att_notes($pdo, 'class', $class_id, '1000-01-01', '9999-12-31');
    $stmt = $pdo->prepare('SELECT DISTINCT s.id, s.firstName, s.lastName, a.date, a.status
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        WHERE a.class_id = ?' . ($student_id ? ' AND a.student_id = ?' : '') . '
        ORDER BY ' . ($student_id ? 'a.date DESC' : 's.lastName, s.firstName, a.date DESC'));
    $stmt->execute($student_id ? [$class_id, $student_id] : [$class_id]);
    $rows = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $note = $notes[(int) $row['id']][$class_id][$row['date']] ?? null;
        $state = att_state((string) $row['status'], $note);
        // Status stays Present or Absent, so that a count made from it is right.
        $rows[] = [trim($row['firstName'] . ' ' . $row['lastName']), sheet_day($row['date']), (string) $row['status'],
            in_array($state, ['Late', 'Excused'], true) ? $state : '', att_reason((string) $row['status'], $note)];
    }
} catch (Exception $e) {
    error_log('Attendance Export Error: ' . $e->getMessage());
    http_response_code(500);
    die('The attendance could not be downloaded. Please go back and try again.');
}

sheet_excel('Attendance ' . $class['class'] . ' ' . date('Y-m-d') . '.xlsx',
    ['Student Name', 'Date', 'Status', 'Late or excused', 'Reason'], $rows ?: [['No attendance records found']]);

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

// Set CSV headers
$filename = 'attendance_export_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, must-revalidate');

require_once __DIR__ . '/../../includes/spreadsheet.php';

// Start CSV output (the first three bytes tell Excel the names are UTF-8, so accents show correctly)
echo "\xEF\xBB\xBF";
echo "Student Name,Date,Status\n";

try {
    if (isset($_GET['export_student'])) {
        // Export single student
        $student_id = intval($_GET['export_student']);
        $stmt = $pdo->prepare('
            SELECT DISTINCT s.firstName, s.lastName, a.date, a.status 
            FROM attendance a 
            JOIN students s ON a.student_id = s.id 
            WHERE a.class_id = ? AND a.student_id = ? 
            ORDER BY a.date DESC
        ');
        $stmt->execute([$class_id, $student_id]);
        
    } else {
        // Export all students (default)
        $stmt = $pdo->prepare('
            SELECT DISTINCT s.firstName, s.lastName, a.date, a.status 
            FROM attendance a 
            JOIN students s ON a.student_id = s.id 
            WHERE a.class_id = ? 
            ORDER BY s.lastName, s.firstName, a.date DESC
        ');
        $stmt->execute([$class_id]);
    }
    
    // Output each row
    $count = 0;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Names are typed by parents and staff: sheet_cell() stops Excel running
        // a cell that starts with = + - @ as a formula (includes/spreadsheet.php).
        $studentName = sheet_cell($row['firstName'] . ' ' . $row['lastName']);
        $date = $row['date'];
        $status = sheet_cell($row['status']);
        
        // Escape commas and quotes in CSV
        $studentName = '"' . str_replace('"', '""', $studentName) . '"';
        $date = '"' . str_replace('"', '""', $date) . '"';
        $status = '"' . str_replace('"', '""', $status) . '"';
        
        echo "$studentName,$date,$status\n";
        $count++;
    }
    
    // If no records found
    if ($count === 0) {
        echo '"No attendance records found","",""' . "\n";
    }
    
} catch (Exception $e) {
    echo '"Error: could not export the attendance.","",""' . "\n";
    error_log("Attendance Export Error: " . $e->getMessage());
}
?>
<?php
require_once '../settings.php';
require_once __DIR__ . '/../../includes/sheet-excel.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    // Get filter parameters
    $isDate = static fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);
    $start_date = $isDate($_GET['start_date'] ?? null) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
    $end_date = $isDate($_GET['end_date'] ?? null) ? $_GET['end_date'] : date('Y-m-d');
    $department_id = (int) ($_GET['department_id'] ?? 0);
    $status = (string) ($_GET['status'] ?? '');

    // Build the query
    $query = "SELECT 
                a.date,
                s.first_name,
                s.last_name,
                dp.department,
                a.status,
                a.check_in,
                a.check_out,
                a.working_hours
              FROM staffs_attendance a
              JOIN staffs s ON a.staff_id = s.id
              LEFT JOIN departments dp ON dp.id = COALESCE(s.department_id, (SELECT dz.department_id FROM designations dz WHERE dz.id = s.designation_id))
              WHERE a.date BETWEEN ? AND ?";

    $params = [$start_date, $end_date];

    if ($department_id > 0) {
        $query .= " AND dp.id = ?";
        $params[] = $department_id;
    }

    if ($status) {
        $query .= " AND a.status = ?";
        $params[] = $status;
    }

    $query .= " ORDER BY a.date DESC, s.first_name, s.last_name";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $attendance_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $lines = [];
    foreach ($attendance_data as $row) {
        $lines[] = [
            sheet_day($row['date']),
            trim($row['first_name'] . ' ' . $row['last_name']),
            (string) ($row['department'] ?? ''),
            ucfirst((string) $row['status']),
            $row['check_in'] ? date('h:i A', strtotime($row['check_in'])) : '-',
            $row['check_out'] ? date('h:i A', strtotime($row['check_out'])) : '-',
            $row['working_hours'] ? $row['working_hours'] . ' hrs' : '-',
        ];
    }
    sheet_excel('attendance_report.xlsx', ['Date', 'Employee Name', 'Department', 'Status', 'Check In', 'Check Out', 'Working Hours'], $lines,
        [['Attendance Report'], ['Period: ' . date('j M Y', strtotime($start_date)) . ' to ' . date('j M Y', strtotime($end_date))], []]);

} catch (Exception $e) {
    // Log the error
    error_log("Attendance report error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());

    // Return error response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Could not generate the report. Please try again.'
    ]);
}
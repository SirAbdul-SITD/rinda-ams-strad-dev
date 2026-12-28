<?php
require_once '../settings.php';
require_once __DIR__ . '/../../includes/spreadsheet.php';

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

    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="attendance_report.xls"');
    header('Cache-Control: max-age=0');

    // Output Excel content
    echo "Attendance Report\n";
    echo "Period: " . date('M d, Y', strtotime($start_date)) . " to " . date('M d, Y', strtotime($end_date)) . "\n\n";

    // Headers
    echo "Date\tEmployee Name\tDepartment\tStatus\tCheck In\tCheck Out\tWorking Hours\n";

    // Data rows. Names are typed by people: keep each one in its own cell (no tabs or
    // line breaks) and stop Excel running it as a formula.
    $cell = static fn($v) => sheet_cell(trim(preg_replace('/[\t\r\n]+/', ' ', (string) $v)));
    foreach ($attendance_data as $row) {
        echo date('M d, Y', strtotime($row['date'])) . "\t";
        echo $cell($row['first_name'] . ' ' . $row['last_name']) . "\t";
        echo $cell($row['department'] ?? '') . "\t";
        echo $cell(ucfirst((string) $row['status'])) . "\t";
        echo ($row['check_in'] ? date('h:i A', strtotime($row['check_in'])) : '-') . "\t";
        echo ($row['check_out'] ? date('h:i A', strtotime($row['check_out'])) : '-') . "\t";
        echo ($row['working_hours'] ? $row['working_hours'] . ' hrs' : '-') . "\n";
    }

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
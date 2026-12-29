<?php
/*
 * HR > Payroll > Download Report (Excel).
 *   type=summary     one row per department with totals
 *   type=detailed    one row per staff member
 *   type=department  one row per staff member, grouped by department
 */
require '../settings.php';
require __DIR__ . '/report-csv.php';

$month = report_month($_GET['month'] ?? null);
$type = $_GET['type'] ?? 'summary';

if ($month === null) {
    die('Please choose a month for the report.');
}

// Department can be set on the staff record or come from the designation.
$from = "FROM payroll p
         JOIN staffs s ON p.staff_id = s.id
         LEFT JOIN designations ds ON s.designation_id = ds.id
         LEFT JOIN departments d ON d.id = COALESCE(s.department_id, ds.department_id)
         WHERE DATE_FORMAT(p.month, '%Y-%m') = ?";

switch ($type) {
    case 'summary':
        $headers = ['Department', 'Total Staff', 'Total Basic Salary', 'Total Allowances', 'Total Deductions', 'Net Salary'];
        $query = "SELECT COALESCE(d.department, 'No department') AS department,
                         COUNT(DISTINCT p.staff_id),
                         SUM(p.basic_salary), SUM(p.total_allowances),
                         SUM(p.total_deductions), SUM(p.net_salary)
                  $from
                  GROUP BY department
                  ORDER BY department";
        break;

    case 'detailed':
    case 'department':
        $headers = ['Staff ID', 'Name', 'Department', 'Designation', 'Basic Salary', 'Allowances',
                    'Deductions', 'Net Salary', 'Payment Date', 'Status'];
        $query = "SELECT s.id, CONCAT(s.first_name, ' ', s.last_name),
                         COALESCE(d.department, 'No department'), COALESCE(ds.designation, ''),
                         p.basic_salary, p.total_allowances, p.total_deductions, p.net_salary,
                         p.payment_date, p.status
                  $from
                  ORDER BY " . ($type === 'department' ? 'd.department, s.first_name' : 's.first_name, s.last_name');
        break;

    default:
        die('Unknown report type.');
}

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute([$month]);
    $rows = $stmt->fetchAll(PDO::FETCH_NUM);
} catch (PDOException $e) {
    error_log('download-payroll-report: ' . $e->getMessage());
    die('Could not build the report. Please try again.');
}

$totals = null;
if ($type === 'summary') {
    $sum = fn(int $i) => array_sum(array_map(fn($r) => (float) $r[$i], $rows));
    $totals = ['TOTAL', $sum(1), $sum(2), $sum(3), $sum(4), $sum(5)];
}

send_sheet_report("payroll_report_{$month}_{$type}.xlsx", $headers, $rows, $totals, $type === 'summary'
    ? [1 => 'whole', 2 => 'money', 3 => 'money', 4 => 'money', 5 => 'money']
    : [4 => 'money', 5 => 'money', 6 => 'money', 7 => 'money', 8 => 'day']);

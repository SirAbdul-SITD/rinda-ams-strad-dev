<?php
/*
 * HR > Penalties > Download Report (Excel).
 *   type=summary     one row per department: count and total, settled or not
 *   type=detailed    one row per penalty
 *   type=department  one row per penalty, grouped by department
 * The older report_type=active|pending|resolved filter is still accepted.
 */
require '../settings.php';
require __DIR__ . '/report-csv.php';
require_once __DIR__ . '/../../includes/hr.php';

$month = report_month($_GET['month'] ?? null);
$type = $_GET['type'] ?? 'detailed';
$statusFilter = $_GET['report_type'] ?? '';

if ($month === null) {
    die('Please choose a month for the report.');
}

$from = "FROM penalties p
         JOIN staffs s ON p.staff_id = s.id
         LEFT JOIN designations ds ON s.designation_id = ds.id
         LEFT JOIN departments d ON d.id = COALESCE(s.department_id, ds.department_id)
         LEFT JOIN penalty_types pt ON pt.id = p.penalty_type_id
         WHERE DATE_FORMAT(p.date, '%Y-%m') = ?";
$params = [$month];
if (in_array($statusFilter, ['active', 'pending', 'resolved'], true)) {
    $from .= ' AND p.status = ?';
    $params[] = $statusFilter;
}

switch ($type) {
    case 'summary':
        $headers = ['Department', 'Penalties', 'Not settled', 'Settled', 'Total Amount'];
        $query = "SELECT COALESCE(d.department, 'No department') AS department,
                         COUNT(*),
                         SUM(p.status IN ('active', 'pending')), SUM(p.status = 'resolved'),
                         SUM(p.amount)
                  $from
                  GROUP BY department
                  ORDER BY department";
        break;

    case 'detailed':
    case 'department':
        $headers = ['Staff', 'Department', 'Penalty Type', 'Description', 'Amount', 'Date', 'Status', 'Created At', 'Settled At'];
        $query = "SELECT CONCAT(s.first_name, ' ', s.last_name),
                         COALESCE(d.department, 'No department'),
                         COALESCE(pt.type_name, p.type, ''),
                         p.description, p.amount, p.date, p.status, p.created_at, p.resolved_at
                  $from
                  ORDER BY " . ($type === 'department' ? 'd.department, p.date DESC' : 'p.date DESC');
        break;

    default:
        die('Unknown report type.');
}

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_NUM);
    if ($type !== 'summary') {
        $rows = array_map(static fn($r) => array_replace($r, [6 => hr_penalty_word((string) $r[6])]), $rows);
    }
} catch (PDOException $e) {
    error_log('download-penalty-report: ' . $e->getMessage());
    die('Could not build the report. Please try again.');
}

$totals = null;
if ($type === 'summary') {
    $sum = fn(int $i) => array_sum(array_map(fn($r) => (float) $r[$i], $rows));
    $totals = ['TOTAL', $sum(1), $sum(2), $sum(3), $sum(4)];
}

send_sheet_report("penalty_report_{$month}_{$type}.xlsx", $headers, $rows, $totals, $type === 'summary'
    ? [1 => 'whole', 2 => 'whole', 3 => 'whole', 4 => 'money']
    : [4 => 'money', 5 => 'day', 7 => 'time', 8 => 'time']);

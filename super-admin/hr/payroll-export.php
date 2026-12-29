<?php
// HR > Payroll > Downloads for a month: bank transfer schedule, pension
// schedule, PAYE schedule and the full payroll register, as Excel files.
// The bank schedule can also be had as CSV (file=csv): the bank's bulk transfer page reads that, not Excel.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../../includes/sheet-excel.php';

hr_ensure($pdo);
$month = (string) ($_GET['month'] ?? '');
$type = (string) ($_GET['type'] ?? 'register');
if (!preg_match('/^\d{4}-\d{2}$/', $month) || !in_array($type, ['bank', 'pension', 'paye', 'register'], true)) {
    header('Location: payroll.php');
    exit;
}
$onlyPending = ($_GET['pending'] ?? '') === '1';

$st = $pdo->prepare("SELECT p.id, p.status, p.basic_salary, p.total_allowances, p.total_deductions, p.net_salary, p.employer_pension,
        CONCAT(s.first_name, ' ', s.last_name) AS name, s.bank_name, s.account_name, s.account_number,
        s.pension_pfa, s.pension_pin, s.tax_id, d.department,
        (SELECT COALESCE(SUM(x.amount), 0) FROM payroll_deductions x WHERE x.payroll_id = p.id AND x.deduction_type = 'pension') AS pension,
        (SELECT COALESCE(SUM(x.amount), 0) FROM payroll_deductions x WHERE x.payroll_id = p.id AND x.deduction_type = 'nhf') AS nhf,
        (SELECT COALESCE(SUM(x.amount), 0) FROM payroll_deductions x WHERE x.payroll_id = p.id AND x.deduction_type = 'paye') AS paye
    FROM payroll p JOIN staffs s ON s.id = p.staff_id
    LEFT JOIN designations ds ON ds.id = s.designation_id
    LEFT JOIN departments d ON d.id = COALESCE(s.department_id, ds.department_id)
    WHERE p.month = ?" . ($onlyPending ? " AND p.status = 'pending'" : '') . '
    ORDER BY s.first_name, s.last_name');
$st->execute([$month . '-01']);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Exported', 'hr/payroll-export.php', "payroll $type $month");
$label = date('Y-m', strtotime($month . '-01'));
$n2 = fn($v) => round((float) $v, 2);

if ($type === 'bank') {
    // Most Nigerian banks' bulk-transfer upload takes name, account number, bank, amount, narration.
    $csv = ($_GET['file'] ?? '') === 'csv';
    $head = ['Beneficiary name', 'Account number', 'Bank', 'Amount', 'Narration'];
    $lines = array_map(fn($r) => [$r['account_name'] ?: $r['name'], (string) $r['account_number'], (string) $r['bank_name'],
        $csv ? number_format((float) $r['net_salary'], 2, '.', '') : $n2($r['net_salary']), 'Salary ' . date('M Y', strtotime($month . '-01'))], $rows);
    $csv ? sheet_download("salary-bank-schedule-$label.csv", $head, $lines) : sheet_excel("salary-bank-schedule-$label.xlsx", $head, $lines);
} elseif ($type === 'pension') {
    $rows = array_filter($rows, fn($r) => (float) $r['pension'] > 0 || (float) $r['employer_pension'] > 0);
    sheet_excel("pension-schedule-$label.xlsx",
        ['Staff name', 'PFA', 'RSA PIN', 'Employee contribution', 'Employer contribution', 'Total'],
        array_map(fn($r) => [$r['name'], (string) $r['pension_pfa'], (string) $r['pension_pin'], $n2($r['pension']), $n2($r['employer_pension']),
            $n2((float) $r['pension'] + (float) $r['employer_pension'])], $rows));
} elseif ($type === 'paye') {
    $rows = array_filter($rows, fn($r) => (float) $r['paye'] > 0);
    sheet_excel("paye-schedule-$label.xlsx",
        ['Staff name', 'Tax ID', 'Gross pay', 'Pension', 'NHF', 'PAYE'],
        array_map(fn($r) => [$r['name'], (string) $r['tax_id'], $n2((float) $r['basic_salary'] + (float) $r['total_allowances']),
            $n2($r['pension']), $n2($r['nhf']), $n2($r['paye'])], $rows));
} else {
    sheet_excel("payroll-register-$label.xlsx",
        ['Staff name', 'Department', 'Basic', 'Allowances', 'Gross', 'Pension', 'NHF', 'PAYE', 'Other deductions', 'Total deductions', 'Net pay', 'Employer pension', 'Status'],
        array_map(fn($r) => [$r['name'], (string) $r['department'], $n2($r['basic_salary']), $n2($r['total_allowances']),
            $n2((float) $r['basic_salary'] + (float) $r['total_allowances']), $n2($r['pension']), $n2($r['nhf']), $n2($r['paye']),
            $n2((float) $r['total_deductions'] - (float) $r['pension'] - (float) $r['nhf'] - (float) $r['paye']),
            $n2($r['total_deductions']), $n2($r['net_salary']), $n2($r['employer_pension']), ucfirst((string) $r['status'])], $rows));
}

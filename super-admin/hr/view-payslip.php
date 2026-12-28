<?php
// HR > Payroll > Payslip: itemised, printable payslip for one staff member and month.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../../includes/school-logo.php';

hr_ensure($pdo);
$p = hr_payslip($pdo, (int) ($_GET['id'] ?? 0));
if (!$p) {
    header('Location: payroll.php');
    exit;
}
echo hr_payslip_html($p, $SCH, school_logo_src('../assets/images/logo.jpg?v=' . school_logo_version()));

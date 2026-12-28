<?php
// Staff portal: print view of one of the signed-in staff member's own paid payslips.
declare(strict_types=1);
require '../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../../includes/school-logo.php';
hr_ensure($pdo);
$id = (int) ($_GET['id'] ?? 0);
$own = $pdo->prepare("SELECT COUNT(*) FROM payroll WHERE id = ? AND staff_id = ? AND status = 'paid'");
$own->execute([$id, (int) $user_id]);
$p = $own->fetchColumn() ? hr_payslip($pdo, $id) : null;
if (!$p) {
    http_response_code(404);
    echo 'Payslip not found.';
    exit;
}
echo hr_payslip_html($p, $SCH, school_logo_src('../assets/images/logo.jpg?v=' . school_logo_version()));

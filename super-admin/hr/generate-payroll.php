<?php
// JSON endpoint kept for older screens: prepares a month's payslips with the shared payroll rules.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../csrf-check.php';
header('Content-Type: application/json');
// Prepares payslips (money records): only with this session's token, like HR > Payroll.
csrf_require_json();

$month = (string) ($_POST['month'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    echo json_encode(['success' => false, 'message' => 'Choose the month to prepare.']);
    exit;
}
try {
    $payDate = (string) ($_POST['payment_date'] ?? '');
    $payDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $payDate) && strtotime($payDate) !== false ? $payDate : null;
    $r = hr_generate($pdo, $month, (int) ($_POST['department'] ?? 0) ?: null, false, $payDate);
    echo json_encode(['success' => true, 'message' => "Prepared {$r['created']} payslips."]);
} catch (Throwable $e) {
    error_log('generate-payroll: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not prepare payroll. Please try again.']);
}

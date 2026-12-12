<?php
// JSON endpoint kept for older screens: prepares a month's payslips with the shared payroll rules.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
header('Content-Type: application/json');

$month = (string) ($_POST['month'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    echo json_encode(['success' => false, 'message' => 'Choose the month to prepare.']);
    exit;
}
try {
    $r = hr_generate($pdo, $month, (int) ($_POST['department'] ?? 0) ?: null, false, $_POST['payment_date'] ?? null);
    echo json_encode(['success' => true, 'message' => "Prepared {$r['created']} payslips."]);
} catch (Throwable $e) {
    error_log('generate-payroll: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not prepare payroll. Please try again.']);
}

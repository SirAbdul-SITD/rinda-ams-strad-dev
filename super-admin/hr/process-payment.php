<?php
// JSON endpoint kept for older screens: marks one payslip paid with the shared payroll rules.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/hr.php';
require_once __DIR__ . '/../csrf-check.php';
header('Content-Type: application/json');
// Marks a payslip paid (money record): only with this session's token, like HR > Payroll.
csrf_require_json();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (int) ($_POST['id'] ?? 0) <= 0) {
    echo json_encode(['success' => false, 'message' => 'Payroll ID is required']);
    exit;
}
try {
    hr_ensure($pdo);
    $n = hr_mark_paid($pdo, [(int) $_POST['id']], date('Y-m-d'), 'bank_transfer', '');
    echo json_encode($n ? ['success' => true, 'message' => 'Payment processed successfully']
                        : ['success' => false, 'message' => 'Payroll record not found or already processed']);
} catch (Throwable $e) {
    error_log('process-payment: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not process the payment. Please try again.']);
}

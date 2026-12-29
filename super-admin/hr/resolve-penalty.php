<?php
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../../includes/hr.php';

header('Content-Type: application/json');

try {
    if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
        throw new Exception('Invalid penalty ID');
    }

    $penalty_id = intval($_POST['id']);

    // Start transaction
    $pdo->beginTransaction();

    // First check if the penalty exists and is not settled yet (stored as active or pending)
    $check_query = "SELECT p.id, p.status, p.staff_id, p.type, p.date, pr.status AS payroll_status, DATE_FORMAT(pr.month, '%M %Y') AS payroll_month
        FROM penalties p LEFT JOIN payroll pr ON pr.id = p.payroll_id WHERE p.id = ? FOR UPDATE";
    $check_stmt = $pdo->prepare($check_query);
    $check_stmt->execute([$penalty_id]);
    $penalty = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$penalty) {
        throw new Exception('Penalty not found');
    }

    if (!in_array($penalty['status'], ['active', 'pending'], true)) {
        throw new Exception('This penalty is settled already.');
    }
    if ($penalty['payroll_status'] === 'pending') {
        // It would read "Settled" while the unpaid payslip still takes the money.
        throw new Exception('This penalty is on the unpaid ' . $penalty['payroll_month'] . ' payslip and is settled when that is paid. To let it go, discard that payslip, mark the penalty settled, then prepare the payroll again.');
    }

    // Update the penalty status to resolved
    $update_query = "UPDATE penalties SET status = 'resolved', resolved_at = CURRENT_TIMESTAMP WHERE id = ? AND status IN ('active', 'pending')";
    $update_stmt = $pdo->prepare($update_query);
    $result = $update_stmt->execute([$penalty_id]);

    if (!$result) {
        throw new Exception('The penalty could not be settled.');
    }

    // Commit transaction
    $pdo->commit();
    if ($update_stmt->rowCount()) {
        hr_record_notice($pdo, [(int) $penalty['staff_id']], "A penalty on your record is settled: {$penalty['type']}, " . date('j M Y', strtotime($penalty['date'])) . '.', 'p' . $penalty_id);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Marked as settled.'
    ]);

} catch (Exception $e) {
    if ($e instanceof PDOException) { // keep database error text out of the reply
        error_log('resolve-penalty.php: ' . $e->getMessage());
        $e = new Exception('Something went wrong. Please try again.');
    }
    // Rollback transaction on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 
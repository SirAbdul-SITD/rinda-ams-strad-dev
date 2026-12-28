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
    $linked = $pdo->prepare('SELECT payroll_id, staff_id, type, date FROM penalties WHERE id = ?');
    $linked->execute([$penalty_id]);
    $old = $linked->fetch(PDO::FETCH_ASSOC);
    if (!empty($old['payroll_id'])) {
        throw new Exception('This penalty is already on a payroll. To remove it, delete or recalculate that unpaid payroll first; a paid one cannot be changed.');
    }

    // Start transaction
    $pdo->beginTransaction();

    // Delete the penalty
    $query = "DELETE FROM penalties WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $result = $stmt->execute([$penalty_id]);

    if (!$result) {
        throw new Exception('Failed to delete penalty');
    }

    // Commit transaction
    $pdo->commit();
    if ($old && $stmt->rowCount()) {
        hr_record_notice($pdo, [(int) $old['staff_id']], "A penalty was removed from your record: {$old['type']}, " . date('j M Y', strtotime($old['date'])) . '.', 'p' . $penalty_id);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Penalty deleted successfully'
    ]);

} catch (Exception $e) {
    if ($e instanceof PDOException) { // keep database error text out of the reply
        error_log('delete-penalty.php: ' . $e->getMessage());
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
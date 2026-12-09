<?php
// Administration > Expenses: delete one expense (JSON).
declare(strict_types=1);

require_once '../settings.php';
header('Content-Type: application/json; charset=utf-8');

$id = (int) ($_POST['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}
try {
    $stmt = $pdo->prepare('DELETE FROM expenses WHERE id = ?');
    $stmt->execute([$id]);
    echo json_encode($stmt->rowCount()
        ? ['success' => true, 'message' => 'Expense deleted.']
        : ['success' => false, 'message' => 'Expense not found.']);
} catch (Throwable $e) {
    error_log('delete-expense.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to delete expense.']);
}

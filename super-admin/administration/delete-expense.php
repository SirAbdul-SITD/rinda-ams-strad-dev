<?php
// Administration > Expenses: delete one expense (JSON).
declare(strict_types=1);

require_once '../settings.php';
header('Content-Type: application/json; charset=utf-8');

$id = (int) ($_POST['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0 || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}
try {
    $old = $pdo->prepare('SELECT description, amount, date, session, term, note FROM expenses WHERE id = ?');
    $old->execute([$id]);
    $old = $old->fetch(PDO::FETCH_ASSOC);
    if ($old && bursar_hides_salaries($pdo) && bursar_salary_line($pdo, (string) $old['description'], (string) $old['note'])) {
        echo json_encode(['success' => false, 'message' => 'Expense not found.']);
        exit;
    }
    $stmt = $pdo->prepare('DELETE FROM expenses WHERE id = ?');
    $stmt->execute([$id]);
    if ($old && $stmt->rowCount()) {
        // Keep a trace of what was removed.
        activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Expense deleted', 'administration/expenses.php',
            sprintf('Expense #%d "%s" ₦%s on %s (%s, term %s)', $id, (string) $old['description'], number_format((float) $old['amount'], 2),
                (string) $old['date'], (string) $old['session'], (string) $old['term']));
    }
    echo json_encode($stmt->rowCount()
        ? ['success' => true, 'message' => 'Expense deleted.']
        : ['success' => false, 'message' => 'Expense not found.']);
} catch (Throwable $e) {
    error_log('delete-expense.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to delete expense.']);
}

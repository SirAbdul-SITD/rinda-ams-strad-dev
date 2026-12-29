<?php
// Administration > Expenses: delete one expense (JSON).
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../includes/money-lines.php';
require_once __DIR__ . '/../../includes/payroll-expenses.php';
header('Content-Type: application/json; charset=utf-8');

$id = (int) ($_POST['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0 || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}
try {
    $link = pe_links($pdo)[$id] ?? null;
    $pdo->beginTransaction();
    if ($link) { // the month's row before the expense, in the same order as pe_sync()
        pe_forget($pdo, $id);
    }
    $old = $pdo->prepare('SELECT id, description, amount, date, session, term, note FROM expenses WHERE id = ? FOR UPDATE');
    $old->execute([$id]);
    $old = $old->fetch(PDO::FETCH_ASSOC);
    if (!$old || (bursar_hides_salaries($pdo) && bursar_salary_line($pdo, (string) $old['description'], (string) $old['note']))) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Expense not found. Someone may have deleted it.']);
        exit;
    }
    if ($link && ($_POST['sure'] ?? '') !== '1') {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'confirm' => 'This line comes from Payroll for ' . date('F Y', strtotime($link['month'] . '-01'))
            . '. The payslips stay paid, but this money is no longer counted as an expense. Payroll will not put it back unless you ask there. Delete it?']);
        exit;
    }
    $pdo->prepare('DELETE FROM expenses WHERE id = ?')->execute([$id]);
    if (money_ready($pdo)) {
        money_expense_category($pdo, $id, 0, null);
    }
    $pdo->commit();
    // Keep a trace of what was removed.
    activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Expense deleted', 'administration/expenses.php',
        sprintf('Expense #%d "%s" ₦%s on %s (%s, term %s)', $id, (string) $old['description'], number_format((float) $old['amount'], 2),
            (string) $old['date'], (string) $old['session'], (string) $old['term']));
    echo json_encode(['success' => true, 'message' => 'Expense deleted.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('delete-expense.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to delete expense.']);
}

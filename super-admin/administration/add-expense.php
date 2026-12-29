<?php
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

$description = trim((string) ($_POST['description'] ?? ''));
$amountRaw = $_POST['amount'] ?? '';
$date = (string) ($_POST['date'] ?? '');
$note = trim((string) ($_POST['note'] ?? ''));
$session = trim((string) ($_POST['session'] ?? ''));
$term = (int) ($_POST['term'] ?? 0);

if ($description === '' || $session === '' || !in_array($term, [1, 2, 3], true)) {
    respond(['success' => false, 'message' => 'Please fill Description, Session and Term.'], 422);
}

if (!is_numeric($amountRaw) || (float) $amountRaw <= 0) {
    respond(['success' => false, 'message' => 'Amount must be a number greater than 0.'], 422);
}
$amount = (float) $amountRaw;

// A bursar who may not see salary lines cannot write them or reach them by number either.
if (bursar_hides_salaries($pdo)) {
    if (bursar_salary_line($pdo, $description, $note)) {
        respond(['success' => false, 'message' => 'Salaries are recorded by the main school account. If this is something else, use other words.'], 422);
    }
    $st = $pdo->prepare('SELECT 1 FROM expenses WHERE id = ? AND ' . bursar_salary_sql());
    $st->execute([(int) ($_POST['id'] ?? 0)]);
    if ($st->fetchColumn()) {
        respond(['success' => false, 'message' => 'Expense not found.'], 404);
    }
}

$dt = DateTime::createFromFormat('Y-m-d', $date);
if (!$dt || $dt->format('Y-m-d') !== $date) {
    respond(['success' => false, 'message' => 'Invalid date.'], 422);
}

// An expense is money already spent. A later date saved in the past can stay when something else is changed.
if ($date > date('Y-m-d')) {
    $st = $pdo->prepare('SELECT date FROM expenses WHERE id = ?');
    $st->execute([(int) ($_POST['id'] ?? 0)]);
    if ((string) $st->fetchColumn() !== $date) {
        respond(['success' => false, 'message' => 'The date cannot be in the future. Enter the day the money was spent.'], 422);
    }
}

// Use whatever logged-in id variable you already have in settings/session.
// If you don’t have one, it will insert NULL (still fine unless you made it NOT NULL).
$updated_by = $updated_by ?? ($staff_id ?? ($user_id ?? null));

$id = (int) ($_POST['id'] ?? 0);

try {
    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE expenses SET description = ?, amount = ?, session = ?, term = ?, date = ?, note = ?, updated_by = ? WHERE id = ?');
        $stmt->execute([$description, $amount, $session, $term, $date, $note, $updated_by, $id]);
        if ($stmt->rowCount() === 0 && !$pdo->query('SELECT 1 FROM expenses WHERE id = ' . $id)->fetchColumn()) {
            respond(['success' => false, 'message' => 'Expense not found.'], 404);
        }
        respond(['success' => true, 'message' => 'Expense updated successfully.']);
    }

    $stmt = $pdo->prepare("
    INSERT INTO expenses (description, amount, session, term, date, note, updated_by)
    VALUES (:description, :amount, :session, :term, :date, :note, :updated_by)
  ");

    $stmt->execute([
        ':description' => $description,
        ':amount' => $amount,
        ':session' => $session,
        ':term' => $term,
        ':date' => $date,
        ':note' => $note,
        ':updated_by' => $updated_by,
    ]);

    respond(['success' => true, 'message' => 'Expense added successfully.']);
} catch (Throwable $e) {
    error_log("add-expense.php error: " . $e->getMessage());
    respond(['success' => false, 'message' => 'Failed to add expense.'], 500);
}
?>
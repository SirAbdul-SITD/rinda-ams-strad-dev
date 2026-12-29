<?php
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/money-lines.php';
require_once __DIR__ . '/../../includes/payroll-expenses.php';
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
    respond(['success' => false, 'message' => 'Please fill in the description, academic year and term.'], 422);
}

$amount = money_typed($amountRaw);
if ($amount === null) {
    respond(['success' => false, 'message' => 'Amount must be a number greater than 0, like 45,000.'], 422);
}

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
    respond(['success' => false, 'message' => 'Choose a date.'], 422);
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
$text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$sure = $text('sure') === '1';
$once = mb_substr($text('once'), 0, 40);
// The category is left as it is when the form does not send one.
$category = isset($_POST['category_id']) && money_ensure($pdo) ? max(0, (int) $_POST['category_id']) : null;

if ($id <= 0 && money_sent_before($once)) {
    respond(['success' => true, 'message' => 'This expense was saved already.']);
}
$link = $id > 0 ? (pe_links($pdo)[$id] ?? null) : null;
if ($link && !bursar_salary_line($pdo, $description, $note)) {
    respond(['success' => false, 'message' => 'This line comes from Payroll. Keep the word "salaries" or "pension" in the description, so that it is still known as pay.'], 422);
}
// A salary line typed by hand for a month that Payroll has put here already would count twice.
if ($id <= 0 && !$sure && bursar_salary_line($pdo, $description, $note)) {
    foreach (pe_months_of($pdo, "$description $note", $date) as $m) {
        $names = [];
        foreach (array_filter([pe_lines($pdo, $m)['salary'], pe_lines($pdo, $m)['pension']]) as $l) {
            $names[] = $l['description'] . ' (' . fee_money($l['amount'], 0) . ')';
        }
        if ($names) {
            respond(['success' => false, 'confirm' => 'Payroll has already put this here: ' . implode(' and ', $names) . '. If this is the same money it will be counted twice. Add it all the same?']);
        }
    }
}

try {
    if ($id > 0) {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT id, description, amount, session, term, date, note FROM expenses WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $old = $st->fetch(PDO::FETCH_ASSOC);
        if (!$old) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'Expense not found. Someone may have deleted it.'], 404);
        }
        $old['category_id'] = 0;
        if (money_ready($pdo)) {
            $st = $pdo->prepare('SELECT c.id FROM expense_category_lines x JOIN money_categories c ON c.id = x.category_id WHERE x.expense_id = ?');
            $st->execute([$id]);
            $old['category_id'] = (int) $st->fetchColumn();
        }
        if (($was = $text('was')) !== '' && $was !== money_mark($old)) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'Someone changed this expense after you opened it, so nothing was saved. Load the page again to see it as it is now.'], 409);
        }
        if ($category !== null && !money_category_ok($pdo, 'expense', $category, $old['category_id'])) {
            $pdo->rollBack();
            respond(['success' => false, 'message' => 'That category is not in your list any more. Choose another one.'], 422);
        }
        $changed = abs((float) $old['amount'] - $amount) > 0.004;
        if ($link && !$sure && ($changed || (string) $old['description'] !== $description)) {
            $pdo->rollBack();
            respond(['success' => false, 'confirm' => 'This line comes from Payroll for ' . date('F Y', strtotime($link['month'] . '-01')) . '. If you change it here, it no longer agrees with the payslips. Change it all the same?']);
        }
        $stmt = $pdo->prepare('UPDATE expenses SET description = ?, amount = ?, session = ?, term = ?, date = ?, note = ?, updated_by = ? WHERE id = ?');
        $stmt->execute([$description, $amount, $session, $term, $date, $note, $updated_by, $id]);
        if ($category !== null && $category !== $old['category_id']) {
            money_expense_category($pdo, $id, $category, (int) $user_id);
        }
        $pdo->commit();
        if ($changed || (string) $old['description'] !== $description || (string) $old['date'] !== $date) {
            activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Expense changed', 'administration/expenses.php',
                sprintf('#%d "%s" %s on %s, now "%s" %s on %s', $id, (string) $old['description'], fee_money($old['amount']), (string) $old['date'], $description, fee_money($amount), $date));
        }
        respond(['success' => true, 'message' => 'Expense updated.']);
    }

    if ($category !== null && !money_category_ok($pdo, 'expense', $category)) {
        respond(['success' => false, 'message' => 'That category is not in your list any more. Choose another one.'], 422);
    }
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO expenses (description, amount, session, term, date, note, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$description, $amount, $session, $term, $date, $note, $updated_by]);
    if ($category) {
        money_expense_category($pdo, (int) $pdo->lastInsertId(), $category, (int) $user_id);
    }
    $pdo->commit();
    money_sent($once);
    respond(['success' => true, 'message' => 'Expense added.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('add-expense.php error: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'The expense could not be saved. Please try again.'], 500);
}

<?php
// Administration > Other income: add, change or delete one line (JSON).
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/money-lines.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');

$answer = static function (bool $ok, string $message, int $status = 200): void {
    http_response_code($status);
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
};
$text = static fn(string $k, int $most = 255): string => is_string($_POST[$k] ?? null) ? mb_substr(trim($_POST[$k]), 0, $most) : '';
if (!money_ensure($pdo)) {
    $answer(false, 'Other income cannot be saved yet. Ask the person who looks after the website to run the database update.', 500);
}
$id = max(0, (int) $text('id'));
$who = [(int) $user_id, (string) $full_name];
$gone = 'This line was not found. Someone may have deleted it.';

try {
    if ($text('do') === 'delete') {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM other_income WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $old = $st->fetch(PDO::FETCH_ASSOC);
        if (!$old) {
            $pdo->rollBack();
            $answer(false, $gone);
        }
        $pdo->prepare('DELETE FROM other_income WHERE id = ?')->execute([$id]);
        $pdo->commit();
        activity_log($pdo, 'super-admin', $who[0], $who[1], 'Other income deleted', 'administration/other-income.php',
            sprintf('#%d "%s" %s on %s (%s, term %s)', $id, $old['description'], fee_money($old['amount']), $old['date'], $old['session'], $old['term']));
        $answer(true, 'Deleted.');
    }

    $new = ['description' => $text('description'), 'payer' => $text('payer', 150), 'amount' => money_typed($_POST['amount'] ?? ''), 'session' => $text('session', 30), 'term' => (int) $text('term'),
        'date' => $text('date', 10), 'note' => $text('note', 2000), 'category_id' => max(0, (int) $text('category_id'))];
    if ($new['description'] === '' || $new['session'] === '' || !in_array($new['term'], [1, 2, 3], true)) {
        $answer(false, 'Please fill in the description, academic year and term.', 422);
    }
    if ($new['amount'] === null) {
        $answer(false, 'Amount must be a number greater than 0, like 45,000.', 422);
    }
    $d = DateTime::createFromFormat('Y-m-d', $new['date']);
    if (!$d || $d->format('Y-m-d') !== $new['date']) {
        $answer(false, 'Choose a date.', 422);
    }
    if ($new['date'] > date('Y-m-d')) {
        $answer(false, 'The date cannot be in the future. Enter the day the money came in.', 422);
    }
    $year = $pdo->prepare('SELECT 1 FROM sessions WHERE session = ?');
    $year->execute([$new['session']]);
    $yearKnown = (bool) $year->fetchColumn();

    if ($id > 0) {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM other_income WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $old = $st->fetch(PDO::FETCH_ASSOC);
        if (!$old) {
            $pdo->rollBack();
            $answer(false, $gone, 404);
        }
        $st = $pdo->prepare('SELECT id FROM money_categories WHERE id = ?');
        $st->execute([(int) $old['category_id']]);
        $old['category_id'] = (int) $st->fetchColumn();
        if ($text('was') !== money_mark($old)) {
            $pdo->rollBack();
            $answer(false, 'Someone changed this line after you opened it, so nothing was saved. Load the page again to see it as it is now.', 409);
        }
        if (!money_category_ok($pdo, 'income', $new['category_id'], $old['category_id']) || (!$yearKnown && $new['session'] !== $old['session'])) {
            $pdo->rollBack();
            $answer(false, 'That category or academic year is not in your list any more. Choose another one.', 422);
        }
        $pdo->prepare('UPDATE other_income SET description = ?, payer = ?, amount = ?, session = ?, term = ?, `date` = ?, note = ?, category_id = ?, updated_by = ? WHERE id = ?')
            ->execute([$new['description'], $new['payer'], $new['amount'], $new['session'], $new['term'], $new['date'], $new['note'], $new['category_id'] ?: null, $who[0], $id]);
        $pdo->commit();
        activity_log($pdo, 'super-admin', $who[0], $who[1], 'Other income changed', 'administration/other-income.php',
            sprintf('#%d "%s" %s on %s, now "%s" %s on %s', $id, $old['description'], fee_money($old['amount']), $old['date'], $new['description'], fee_money($new['amount']), $new['date']));
        $answer(true, 'Saved.');
    }

    if (money_sent_before($text('once', 40))) {
        $answer(true, 'This was saved already.');
    }
    if (!money_category_ok($pdo, 'income', $new['category_id']) || !$yearKnown) {
        $answer(false, 'That category or academic year is not in your list any more. Choose another one.', 422);
    }
    $pdo->prepare('INSERT INTO other_income (description, payer, amount, session, term, `date`, note, category_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$new['description'], $new['payer'], $new['amount'], $new['session'], $new['term'], $new['date'], $new['note'], $new['category_id'] ?: null, $who[0]]);
    money_sent($text('once', 40));
    activity_log($pdo, 'super-admin', $who[0], $who[1], 'Other income added', 'administration/other-income.php', '"' . $new['description'] . '" ' . fee_money($new['amount']) . ' on ' . $new['date']);
    $answer(true, 'Added.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('other-income-save: ' . $e->getMessage());
    $answer(false, 'This could not be saved. Please try again.', 500);
}

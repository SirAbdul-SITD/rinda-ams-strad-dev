<?php
// School Expenses and Other income as an Excel file, with the filters and the search words of the page.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/money-lines.php';
require_once __DIR__ . '/../../includes/payroll-expenses.php';
require_once __DIR__ . '/../../includes/sheet-excel.php';

$kind = ($_GET['kind'] ?? '') === 'income' ? 'income' : 'expense';
$book = money_book($kind);
$f = money_filters($pdo, $kind, $_GET, $sessions);
$find = is_string($_GET['find'] ?? null) ? mb_strtolower(trim($_GET['find'])) : '';
$words = $find === '' ? [] : preg_split('/\s+/u', mb_substr($find, 0, 200));
$terms = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
try {
    $rows = money_rows($pdo, $kind, $f);
} catch (Throwable $e) {
    error_log('money-export: ' . $e->getMessage());
    $_SESSION['money_flash'] = ['type' => 'danger', 'message' => 'The Excel file could not be made. Please try again.'];
    header('Location: ' . $book['page'] . money_query($f));
    exit;
}
$links = $kind === 'expense' ? pe_links($pdo) : [];
$out = [];
$sum = 0.0;
foreach ($rows as $r) {
    $line = [money_day($r['date']), (string) $r['description']];
    if ($kind === 'income') {
        $line[] = (string) $r['payer'];
    }
    $line = array_merge($line, [$r['category_id'] ? (string) $r['category'] : 'No category', round((float) $r['amount'], 2), (string) $r['session'], $terms[(int) $r['term']] ?? '', trim((string) $r['note'])]);
    // The words typed in the search box of the list: every one must be somewhere in the line, as on the page.
    $hay = mb_strtolower(implode(' ', $line) . ' ' . fee_money($r['amount']) . (isset($links[(int) $r['id']]) ? ' from payroll' : ''));
    foreach ($words as $w) {
        if (mb_strpos($hay, $w) === false) {
            continue 2;
        }
    }
    $line[0] = sheet_day($r['date']); // a real date, so that Excel can sort by it
    $out[] = $line;
    $sum += (float) $r['amount'];
}
$head = $kind === 'income' ? ['Date', 'Description', 'Received from', 'Category', 'Amount', 'Academic year', 'Term', 'Note'] : ['Date', 'Description', 'Category', 'Amount', 'Academic year', 'Term', 'Note'];
$n = count($out);
if ($n) {
    $total = array_fill(0, count($head), '');
    $total[0] = 'Total';
    $total[array_search('Amount', $head, true)] = round($sum, 2);
    $out[] = $total;
}
$about = money_filter_words($f, money_categories($pdo, $kind, true)) . ($find !== '' ? ' search "' . $find . '"' : '');
activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, $book['title'] . ' downloaded', 'administration/' . $book['page'], $n . ($n === 1 ? " line, " : " lines, ") . fee_money($sum) . ($about !== '' ? " ($about)" : ''));
sheet_excel($book['file'] . '-' . date('Y-m-d') . '.xlsx', $head, $out);

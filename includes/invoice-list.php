<?php
/**
 * Administration > Student Invoices: the totals of a period, added up by the database, and its list (includes/list-page.php).
 * Read only. The figures follow fee-totals.php.
 *
 *   $f = ['session' => '2026/2027', 'term' => 1..4 (4: the full year), 'who' => 'all', 'cancelled' => false];
 */
require_once __DIR__ . '/fee-totals.php';
require_once __DIR__ . '/list-page.php';

if (!function_exists('invoice_list_rows')) {

    function invoice_list_terms(): array
    {
        return [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
    }

    /** What an invoice's status is called in the list, and its colour. */
    function invoice_list_status(array $inv): array
    {
        $status = (string) $inv['status'];
        if ($status === 'Paid' || ($status !== 'Paid (Discounted)' && $status !== 'Unpaid' && fee_invoice_owed($inv) <= 0)) {
            return ['Paid in full', 'success'];
        }
        return [$status, ['Paid (Discounted)' => 'success', 'Unpaid' => 'danger'][$status] ?? 'warning'];
    }

    /** FROM and WHERE of a period, with its values. */
    function invoice_list_from(PDO $pdo, array $f): array
    {
        $sql = 'students s INNER JOIN fees_invoices i ON i.student_id = s.id LEFT JOIN classes c ON i.class_id = c.id
            WHERE ' . fee_who_sql($f['who']) . ' AND ' . ($f['cancelled'] ? fee_invoice_cancelled_sql() : fee_invoice_shown_sql($pdo)) . ' AND i.session = ?';
        $args = [$f['session']];
        if (in_array($f['term'], [1, 2, 3], true)) {
            $sql .= ' AND i.term = ?';
            $args[] = $f['term'];
        }
        return [$sql, $args];
    }

    /** fee_invoice_owed() inside a query. */
    function invoice_list_owed_sql(): string
    {
        return "(CASE WHEN i.status IN ('Paid', 'Paid (Discounted)') THEN 0 ELSE GREATEST(0, ROUND(i.amount - " . fee_invoice_paid_sql() . ', 2)) END)';
    }

    function invoice_list_sums(PDO $pdo, array $f): array
    {
        [$from, $args] = invoice_list_from($pdo, $f);
        $st = $pdo->prepare("SELECT COUNT(*) AS count, COALESCE(SUM(i.amount), 0) AS amount, COALESCE(SUM(" . fee_invoice_paid_sql() . "), 0) AS paid,
            COALESCE(SUM(i.status IN ('Paid', 'Paid (Discounted)')), 0) AS settled, COALESCE(SUM(" . invoice_list_owed_sql() . "), 0) AS owed FROM $from");
        $st->execute($args);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return ['count' => (int) $r['count'], 'amount' => (float) $r['amount'], 'paid' => (float) $r['paid'], 'settled' => (int) $r['settled'],
            'unsettled' => (int) $r['count'] - (int) $r['settled'], 'owed' => (float) $r['owed']];
    }

    /** The invoices of a period for list_page(). The cancelled ones come all at once: $f['cancelled']. */
    function invoice_list_rows(PDO $pdo, array $f): array
    {
        [$from, $args] = invoice_list_from($pdo, $f);
        $paid = fee_invoice_paid_sql();
        $owed = invoice_list_owed_sql();
        $term = 'CASE i.term';
        foreach (invoice_list_terms() as $n => $name) {
            $term .= " WHEN $n THEN '$name'";
        }
        $status = "CASE WHEN i.status = 'Paid' OR (i.status NOT IN ('Paid (Discounted)', 'Unpaid') AND $owed <= 0) THEN 'Paid in full' ELSE i.status END";
        $name = "CONCAT(s.firstName, ' ', s.lastName)";
        $money = static fn(string $x): array => ['sort' => $x, 'find' => list_money_sql($x)];
        $spec = [
            'select' => "s.id, $name AS full_name, s.status AS student_status, c.class, i.id AS invoice_id, i.type, i.amount, i.paid_amount, i.session, i.term, i.status,
                (SELECT MIN(l.parent_id) FROM parent_student l INNER JOIN parents p ON p.id = l.parent_id AND COALESCE(p.status, 1) = 1 WHERE l.status = 1 AND l.student_id = s.id) AS parent_id",
            'from' => $from,
            'args' => $args,
            'order' => ['i.term ASC', "$name ASC", 'i.id ASC'],
            'num' => 1,
            'cols' => [2 => ['sort' => $name, 'find' => "CONCAT($name, CASE WHEN COALESCE(s.status, 0) = 1 THEN '' ELSE ' Left' END)"], 3 => 'c.class', 4 => 'i.type', 5 => ['sort' => 'i.term', 'find' => "$term ELSE '' END"],
                6 => $money('i.amount'), 7 => $money($paid), 8 => $money($owed), 9 => $status],
            'class' => ['at' => 3],
            'url' => ['session' => $f['session'], 'term' => $f['term'], 'who' => $f['who']],
            'map' => static fn(array $inv): array => ['paid_amount' => fee_invoice_paid($inv), 'owed' => fee_invoice_owed($inv)] + $inv,
        ];
        return $f['cancelled'] ? list_page_rows($pdo, $spec, ['search' => '', 'class' => '', 'order' => [], 'start' => 0, 'length' => -1]) : list_page($pdo, $spec);
    }

    /** One row as the HTML of its cells. */
    function invoice_list_cells(array $inv, int $no): array
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $id = (int) $inv['invoice_id'];
        $paid = (float) $inv['paid_amount'];
        $owed = (float) $inv['owed'];
        [$status, $colour] = invoice_list_status($inv);
        $menu = '<form action="update-invoice-status.php" method="POST"><input type="hidden" name="invoice_id" value="' . $id . '"><button type="submit" class="dropdown-item">Payments &amp; discounts</button></form>'
            . '<a class="dropdown-item" href="family-payment.php?student=' . (int) $inv['id'] . '">Family payment</a>'
            . ($paid <= 0.004 ? '<a class="dropdown-item" href="cancel-invoice.php?id=' . $id . '">Cancel invoice</a>' : '')
            . ($paid > 0 || $inv['status'] === 'Paid' ? '<a class="dropdown-item" href="receipt.php?id=' . $id . '" target="_blank" rel="noopener">Print receipt</a>' : '');
        if (!empty($inv['parent_id'])) {
            $menu .= '<form action="invoice-reminder.php" method="POST"><input type="hidden" name="parent" value="' . (int) $inv['parent_id'] . '"><input type="hidden" name="student" value="' . (int) $inv['id'] . '"><button type="submit" class="dropdown-item">Send Reminder</button></form>'
                . '<form action="../academics/parent.php" method="POST"><input type="hidden" name="parent_id" value="' . (int) $inv['parent_id'] . '"><button type="submit" class="dropdown-item">Parent Profile</button></form>';
        } else {
            $menu .= '<button class="dropdown-item disabled" title="Student not linked to any parent">Send Reminder</button><button class="dropdown-item disabled" title="Student not linked to any parent">Parent Profile</button>';
        }
        return [
            '<label class="tick-box"><input type="checkbox" class="inv-tick" value="' . $id . '" aria-label="' . $h('Tick ' . $inv['full_name'] . ', ' . $inv['type']) . '"></label>',
            (string) $no,
            $h($inv['full_name'] ?? '') . fee_left_badge($inv['student_status']),
            $h($inv['class'] ?? ''),
            $h($inv['type'] ?? ''),
            $h(invoice_list_terms()[(int) $inv['term']] ?? ''),
            '₦' . number_format((float) $inv['amount'], 2),
            '₦' . number_format($paid, 2),
            '<span class="text-' . ($owed <= 0 ? 'success' : 'danger') . '">₦' . number_format($owed, 2) . '</span>',
            '<span class="text-' . $colour . '">' . $h($status) . '</span>',
            '<button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><span class="text-muted sr-only">Action</span></button><div class="dropdown-menu dropdown-menu-right">' . $menu . '</div>',
        ];
    }

    function invoice_list_row(array $inv, int $no): string
    {
        return '<tr><td>' . implode('</td><td>', invoice_list_cells($inv, $no)) . "</td></tr>\n";
    }

    /** More rows for the list: ?session=..&term=..&who=.. */
    function invoice_list_send(PDO $pdo): void
    {
        $f = ['session' => is_string($_GET['session'] ?? null) ? $_GET['session'] : '', 'term' => (int) ($_GET['term'] ?? 4), 'who' => is_string($_GET['who'] ?? null) ? $_GET['who'] : 'all', 'cancelled' => false];
        foreach (invoice_list_rows($pdo, $f) as $i => $inv) {
            echo invoice_list_row($inv, $i + 1);
        }
        list_page_end();
    }
}

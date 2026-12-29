<?php
/**
 * One set of rules for adding up fee invoices, used by the Administration dashboard, Student Invoices,
 * its export, the student page and the parent portal, so that they always show the same figures.
 *
 *   - Money counts every student, also those who have left: what was charged and paid stays in the term.
 *   - Paid and Paid (Discounted) owe nothing. A Paid invoice with no amount recorded was paid in full.
 *   - An invoice of ₦0 is only listed when a discount brought it there (the whole balance was waived).
 *   - A cancelled invoice is kept as ₦0 with the status Cancelled: nothing charged, nothing owed, and not listed
 *     (includes/invoice-cancel.php).
 *   - School services are added from service_charges(). A student's full balance has those of the current
 *     academic year; unpaid ones of earlier years are only pointed out.
 * Read only.
 */

require_once __DIR__ . '/service-plans.php';

if (!function_exists('fee_money')) {

    /** ₦1,500.00, and -₦1,500.00 when it is less than nothing. */
    function fee_money($v, int $decimals = 2): string
    {
        $v = round((float) $v, $decimals);
        return ($v < 0 ? '-' : '') . '₦' . number_format(abs($v), $decimals);
    }

    function fee_invoice_settled(array $inv): bool
    {
        return in_array((string) ($inv['status'] ?? ''), ['Paid', 'Paid (Discounted)'], true);
    }

    /** Cancelled as a mistake (includes/invoice-cancel.php). */
    function fee_invoice_cancelled(array $inv): bool
    {
        return ($inv['status'] ?? '') === 'Cancelled' && abs((float) $inv['amount']) < 0.005;
    }

    /** fee_invoice_cancelled() inside a query. $i: the alias of fees_invoices. */
    function fee_invoice_cancelled_sql(string $i = 'i'): string
    {
        return "($i.status = 'Cancelled' AND $i.amount = 0)";
    }

    /** What was paid on an invoice row (amount, paid_amount, status). */
    function fee_invoice_paid(array $inv): float
    {
        $paid = (float) ($inv['paid_amount'] ?? 0);
        return $paid <= 0 && ($inv['status'] ?? '') === 'Paid' ? (float) $inv['amount'] : $paid;
    }

    function fee_invoice_owed(array $inv): float
    {
        return fee_invoice_settled($inv) ? 0.0 : max(0.0, round((float) $inv['amount'] - fee_invoice_paid($inv), 2));
    }

    /** fee_invoice_paid() inside a query. $i: the alias of fees_invoices. */
    function fee_invoice_paid_sql(string $i = 'i'): string
    {
        return "(CASE WHEN $i.status = 'Paid' AND COALESCE($i.paid_amount, 0) <= 0 THEN $i.amount ELSE COALESCE($i.paid_amount, 0) END)";
    }

    /** Condition for the invoices that are listed: not the empty or cancelled ones, but still the ones that were waived. */
    function fee_invoice_shown_sql(PDO $pdo, string $i = 'i'): string
    {
        static $charges = null;
        if ($charges === null) {
            try {
                $pdo->query('SELECT 1 FROM fee_invoice_charges LIMIT 1');
                $charges = true;
            } catch (Throwable $e) { // no discount was ever given at this school
                $charges = false;
            }
        }
        return $charges ? "($i.amount != 0 OR ($i.status <> 'Cancelled' AND EXISTS (SELECT 1 FROM fee_invoice_charges fic WHERE fic.invoice_id = $i.id)))" : "$i.amount != 0";
    }

    /** One name for a fee however it is typed: "tuition " and "Tuition" are the same fee. */
    function fee_name_key($type): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $type)), 'UTF-8');
    }

    /**
     * Checks for a General Fee that is typed now. $old: the row as it was, when it is edited: what is not changed is not refused.
     * Returns null when it can be saved, else the JSON answer: message, with fee_id for a fee that is already listed,
     * or confirm for an amount so large that it is asked again ($amountOk: it was).
     */
    function fee_setup_problem(PDO $pdo, string $type, int $classId, array $amounts, bool $amountOk, ?array $old = null): ?array
    {
        $no = static fn(string $message, array $more = []) => ['success' => false, 'message' => $message] + $more;
        if ($old === null || $type !== trim((string) $old['type'])) {
            if (mb_strlen($type) > 100) {
                return $no('That name is too long. Use up to 100 letters.');
            }
            if ($old === null || fee_name_key($type) !== fee_name_key($old['type'])) {
                $st = $pdo->prepare('SELECT f.id, f.type, c.class FROM compulsory_fees f LEFT JOIN classes c ON c.id = f.class_id WHERE f.class_id = ? AND f.id <> ? ORDER BY f.id');
                $st->execute([$classId, (int) ($old['id'] ?? 0)]);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $f) {
                    if (fee_name_key($f['type']) === fee_name_key($type)) {
                        return $no(trim((string) $f['type']) . ' is already set for ' . trim((string) $f['class']) . '. Change that fee instead of adding it twice.', ['fee_id' => (int) $f['id']]);
                    }
                }
            }
        }
        $large = 0.0;
        foreach ($amounts as $k => $v) {
            if ($old === null || abs((float) $v - (float) $old[$k]) > 0.004) {
                $large = max($large, (float) $v);
            }
        }
        if ($large > 999999999) {
            return $no('That amount is too large. Please check the number of zeros.');
        }
        return $large > 10000000 && !$amountOk ? $no('Please check the amount.', ['confirm' => fee_money($large) . ' for one child? Please check the number of zeros. Save it like this?']) : null;
    }

    /** Whose invoices to list. */
    function fee_who_options(): array
    {
        return ['all' => 'All students', 'current' => 'Current students', 'left' => 'Students who left'];
    }

    function fee_who_sql(string $who, string $s = 's'): string
    {
        return ['current' => "$s.status = 1", 'left' => "COALESCE($s.status, 0) != 1"][$who] ?? '1 = 1';
    }

    /** The badge beside the name of a student who is no longer in the school. */
    function fee_left_badge($status): string
    {
        return (int) $status === 1 ? '' : ' <span class="badge badge-secondary">Left</span>';
    }

    /**
     * What every student still owes, seen from one term:
     * [student id => student, class, admission_no, status, earlier, now, total, from (the earlier terms, "2025/2026|3")].
     * total is the balance on the student's own page: all invoices, and the services of $currSession.
     */
    function fee_balances(PDO $pdo, string $session, int $term, string $currSession): array
    {
        $out = [];
        $add = static function (array $r, float $owed) use (&$out, $session, $term): void {
            $id = (int) $r['student_id'];
            $out[$id] ??= ['student' => (string) $r['student'], 'class' => (string) $r['class'], 'admission_no' => (string) $r['admission_no'],
                'status' => (int) $r['student_status'], 'earlier' => 0.0, 'now' => 0.0, 'total' => 0.0, 'from' => []];
            $out[$id]['total'] += $owed;
            $when = [(string) $r['session'], (int) $r['term']] <=> [$session, $term];
            if ($when === 0) {
                $out[$id]['now'] += $owed;
            } elseif ($when < 0) {
                $out[$id]['earlier'] += $owed;
                $out[$id]['from'][$r['session'] . '|' . (int) $r['term']] = true;
            }
        };
        $rows = $pdo->query("SELECT i.student_id, i.session, i.term, i.amount, i.paid_amount, i.status, CONCAT(s.firstName, ' ', s.lastName) AS student,
                s.admission_no, s.status AS student_status, c.class
            FROM fees_invoices i INNER JOIN students s ON s.id = i.student_id LEFT JOIN classes c ON c.id = s.class_id
            WHERE i.amount != 0 AND i.status NOT IN ('Paid', 'Paid (Discounted)')")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $owed = fee_invoice_owed($r);
            if ($owed > 0) {
                $add($r, $owed);
            }
        }
        foreach (service_charges($pdo, ['session' => $currSession]) as $c) {
            if ($c['owed'] > 0) {
                $add($c, $c['owed']);
            }
        }
        return $out;
    }
}

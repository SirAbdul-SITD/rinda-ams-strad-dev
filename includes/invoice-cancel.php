<?php
/**
 * Cancel an invoice that was made by mistake, and undo that.
 *
 * The invoice stays in fees_invoices, as ₦0 with the status Cancelled, so every page that adds up or lists
 * fees counts nothing for it. What it was before is kept here, one row per time it was cancelled:
 *   fee_invoice_cancellations  the amount and status before, the reason, who and when, and who put it back.
 * Only an invoice that nothing was paid on can be cancelled. fees_invoices.paid_amount is never touched.
 */

require_once __DIR__ . '/fee-ledger.php';
require_once __DIR__ . '/fee-totals.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('invoice_cancel_ensure')) {

    function invoice_cancel_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        // amount_before is a DOUBLE like fees_invoices.amount, so that exactly the same amount is put back.
        table_make($pdo, "CREATE TABLE IF NOT EXISTS fee_invoice_cancellations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_id INT NOT NULL,
            amount_before DOUBLE NOT NULL,
            status_before VARCHAR(255) NOT NULL,
            reason VARCHAR(255) NOT NULL DEFAULT '',
            parents_told TINYINT(1) NOT NULL DEFAULT 0,
            cancelled_by INT NULL,
            cancelled_by_name VARCHAR(150) NOT NULL DEFAULT '',
            cancelled_at DATETIME NOT NULL,
            undone_by INT NULL,
            undone_by_name VARCHAR(150) NULL,
            undone_at DATETIME NULL,
            KEY idx_fee_invoice_cancellations_invoice (invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $done = true;
    }

    /** Every time these invoices were cancelled, oldest first: [invoice id => rows]. Empty at a school that never cancelled one. */
    function invoice_cancel_history(PDO $pdo, array $invoiceIds): array
    {
        $out = [];
        try {
            foreach (array_chunk(array_values(array_unique(array_map('intval', $invoiceIds))), 500) as $ids) {
                $st = $pdo->prepare('SELECT * FROM fee_invoice_cancellations WHERE invoice_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id');
                $st->execute($ids);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $out[(int) $r['invoice_id']][] = $r;
                }
            }
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { // no such table yet
                error_log('invoice_cancel_history: ' . $e->getMessage());
            }
        }
        return $out;
    }

    /** The row of $history that holds now (not undone), or null. */
    function invoice_cancel_open(array $history): ?array
    {
        $last = $history ? end($history) : null;
        return $last && $last['undone_at'] === null ? $last : null;
    }

    /** The ids in "12,15,20" (or in an array), each once. */
    function invoice_cancel_ids($sent): array
    {
        $sent = is_array($sent) ? $sent : explode(',', is_scalar($sent) ? (string) $sent : '');
        $ids = array_map(static fn($v) => is_scalar($v) ? (int) $v : 0, $sent);
        return array_slice(array_values(array_unique(array_filter($ids, static fn($n) => $n > 0))), 0, 5000);
    }

    /** These invoices with the student and class, [id => row]. 'live_paid': payments in the history that are not voided. */
    function invoice_cancel_load(PDO $pdo, array $ids): array
    {
        $out = [];
        foreach (array_chunk($ids, 500) as $part) {
            $in = implode(',', array_fill(0, count($part), '?'));
            $st = $pdo->prepare("SELECT i.id, i.invoice_ref, i.student_id, i.class_id, i.type, i.amount, i.paid_amount, i.status, i.session, i.term,
                    CONCAT(s.firstName, ' ', s.lastName) AS student, c.class
                FROM fees_invoices i LEFT JOIN students s ON s.id = i.student_id LEFT JOIN classes c ON c.id = i.class_id
                WHERE i.id IN ($in) ORDER BY i.id");
            $st->execute($part);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[(int) $r['id']] = $r + ['live_paid' => 0.0];
            }
            try {
                $st = $pdo->prepare("SELECT invoice_id, SUM(amount) FROM fee_payments WHERE voided_at IS NULL AND invoice_id IN ($in) GROUP BY invoice_id");
                $st->execute($part);
                foreach ($st->fetchAll(PDO::FETCH_KEY_PAIR) as $id => $sum) {
                    $out[(int) $id]['live_paid'] = (float) $sum;
                }
            } catch (PDOException $e) {
                if ($e->getCode() !== '42S02') { // no such table yet: no payment was recorded in it
                    throw $e;
                }
            }
        }
        return $out;
    }

    /** Why this invoice (from invoice_cancel_load) cannot be cancelled and what to do first, or ''. */
    function invoice_cancel_problem(array $inv): string
    {
        if (fee_invoice_cancelled($inv)) {
            return 'It is already cancelled.';
        }
        if ($inv['live_paid'] > 0.004) {
            return fee_money($inv['live_paid']) . ' was paid on it. Open the invoice and press Cancel payment in the payment history first.';
        }
        if (fee_invoice_paid($inv) > 0.004) {
            return 'It is marked as ' . ($inv['status'] === 'Paid' ? 'paid' : fee_money(fee_invoice_paid($inv)) . ' paid') . ', from before payments were kept here. If nothing was really paid, open the invoice and set it to Unpaid under "Correct the status by hand" first.';
        }
        if ((float) $inv['amount'] == 0.0 && !fee_invoice_settled($inv)) {
            return 'There is nothing to pay on it, so there is nothing to cancel.';
        }
        return '';
    }

    /**
     * Cancel these invoices. The ones that cannot be cancelled are left as they are.
     * Returns ['done' => rows, 'left' => [[row, why], ...]]. Throws when nothing could be saved.
     */
    function invoice_cancel_run(PDO $pdo, array $ids, string $reason, bool $tell, int $userId, string $userName): array
    {
        fee_ledger_ensure($pdo); // before the transaction: making a table ends one
        invoice_cancel_ensure($pdo);
        sort($ids);
        $done = $left = [];
        $pdo->beginTransaction();
        try {
            // The rows are locked first, always in the same order, and only then read: a payment that is being
            // recorded at this moment is finished before, or finds the invoice cancelled.
            foreach (array_chunk($ids, 500) as $part) {
                $pdo->prepare('SELECT id FROM fees_invoices WHERE id IN (' . implode(',', array_fill(0, count($part), '?')) . ') ORDER BY id FOR UPDATE')->execute($part);
            }
            $keep = $pdo->prepare('INSERT INTO fee_invoice_cancellations (invoice_id, amount_before, status_before, reason, parents_told, cancelled_by, cancelled_by_name, cancelled_at)
                SELECT id, amount, status, ?, ?, ?, ?, ? FROM fees_invoices WHERE id = ?');
            $set = $pdo->prepare("UPDATE fees_invoices SET amount = 0, status = 'Cancelled', updated_by = ? WHERE id = ?");
            foreach (invoice_cancel_load($pdo, $ids) as $id => $inv) {
                $why = invoice_cancel_problem($inv);
                if ($why !== '') {
                    $left[] = [$inv, $why];
                    continue;
                }
                $keep->execute([$reason, $tell ? 1 : 0, $userId, mb_substr($userName, 0, 150), date('Y-m-d H:i:s'), $id]);
                $set->execute([$userId, $id]);
                $done[] = $inv;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        if ($done) {
            // The log line has room for a few; the table keeps all of them.
            $named = array_map(static fn($i) => sprintf('#%d (%s) %s, %s, %s %s, %s, was %s', $i['id'], $i['invoice_ref'], $i['student'] ?? 'student ' . $i['student_id'],
                $i['type'], fee_term_name((int) $i['term']), $i['session'], fee_money($i['amount']), $i['status']), array_slice($done, 0, 5));
            activity_log($pdo, 'super-admin', $userId, $userName, count($done) === 1 ? 'Invoice cancelled' : 'Invoices cancelled', 'administration/cancel-invoice.php',
                (count($done) > 1 ? count($done) . ' invoices, ' . fee_money(array_sum(array_column($done, 'amount'))) . ' in all. ' : '') . 'Reason: ' . mb_strimwidth($reason, 0, 200, '...') . '. '
                . implode('; ', $named) . (count($done) > 5 ? '; and ' . (count($done) - 5) . ' more' : ''));
            if ($tell) {
                $by = [];
                foreach ($done as $i) {
                    $by[(int) $i['student_id']][] = $i;
                }
                foreach ($by as $sid => $list) {
                    $n = count($list);
                    fee_notice_parents($pdo, $sid, $n === 1 ? (int) $list[0]['id'] : null, 'cancelled', $n === 1 ? 'An invoice was cancelled' : $n . ' invoices were cancelled',
                        fee_student_first($pdo, $sid) . ': ' . implode(', ', array_map(static fn($i) => $i['type'] . ' (' . fee_term_name((int) $i['term']) . ' ' . $i['session'] . ')', $list))
                            . '. There is nothing to pay for ' . ($n === 1 ? 'it' : 'them') . '.', false);
                }
                require_once __DIR__ . '/notices.php';
                fee_notice_phone($pdo, notice_parents($pdo, array_keys($by)), 'cancelled'); // once for each parent
            }
        }
        return ['done' => $done, 'left' => $left];
    }

    /** Another invoice of the same fee that this student has in that term, or null: putting this one back would charge it twice. */
    function invoice_cancel_twin(PDO $pdo, array $inv): ?array
    {
        // By the name on the invoice and, for a fee renamed since, by the name it has now, as Create invoices does.
        $st = $pdo->prepare('SELECT i.id, i.type, i.amount, i.paid_amount, i.status, f.type AS type_now, ' . fee_invoice_shown_sql($pdo) . ' AS shown FROM fees_invoices i
            LEFT JOIN compulsory_fees f ON f.id = i.fee_id AND f.class_id = i.class_id
            WHERE i.student_id = ? AND i.session = ? AND i.term = ? ORDER BY i.id');
        $st->execute([(int) $inv['student_id'], (string) $inv['session'], (int) $inv['term']]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        // The Islamiyyah school fee is one fee, whichever days it is for.
        $names = static fn(array $r): array => preg_replace('/^school fees \(week.*/', 'school fees', [fee_name_key($r['type']), fee_name_key($r['type_now'] ?? $r['type'])]);
        $mine = $names($inv);
        foreach ($rows as $r) {
            if ((int) $r['id'] === (int) $inv['id']) {
                $mine = $names($r);
            }
        }
        foreach ($rows as $r) {
            if ((int) $r['id'] !== (int) $inv['id'] && $r['shown'] && array_intersect($mine, $names($r))) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Put a cancelled invoice back as it was. $twinSeen: the id of the other invoice of that fee the person was shown and accepted.
     * Returns [saved, message].
     */
    function invoice_cancel_undo(PDO $pdo, int $id, int $twinSeen, int $userId, string $userName): array
    {
        fee_ledger_ensure($pdo);
        invoice_cancel_ensure($pdo);
        fee_invoice_shown_sql($pdo);
        // The same lock as for making invoices, so that nobody makes this fee again at the same moment.
        if ((int) $pdo->query("SELECT GET_LOCK('rinda_create_invoices', 20)")->fetchColumn() !== 1) {
            return [false, 'Someone else is creating invoices right now. Try again in a minute.'];
        }
        try {
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM fees_invoices WHERE id = ? FOR UPDATE')->execute([$id]);
            $inv = invoice_cancel_load($pdo, [$id])[$id] ?? null;
            $was = $inv && fee_invoice_cancelled($inv) ? invoice_cancel_open(invoice_cancel_history($pdo, [$id])[$id] ?? []) : null;
            $twin = $was ? invoice_cancel_twin($pdo, $inv) : null;
            $no = !$inv ? 'That invoice could not be found.'
                : (!fee_invoice_cancelled($inv) ? 'This invoice is not cancelled any more. Someone has already put it back.'
                : (!$was ? 'What this invoice was before is not known any more. Bill the student again instead.'
                : ($twin && (int) $twin['id'] !== $twinSeen ? 'This student now has another invoice for ' . $twin['type'] . ' in that term. Please look again.' : '')));
            if ($no !== '') {
                $pdo->rollBack();
                return [false, $no];
            }
            $pdo->prepare('UPDATE fees_invoices SET amount = ?, status = ?, updated_by = ? WHERE id = ?')->execute([$was['amount_before'], $was['status_before'], $userId, $id]);
            $pdo->prepare('UPDATE fee_invoice_cancellations SET undone_by = ?, undone_by_name = ?, undone_at = ? WHERE id = ?')
                ->execute([$userId, mb_substr($userName, 0, 150), date('Y-m-d H:i:s'), (int) $was['id']]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('invoice_cancel_undo: ' . $e->getMessage());
            return [false, 'The invoice could not be put back. Nothing was changed. Please try again.'];
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('rinda_create_invoices')")->fetchColumn();
        }
        $money = fee_money($was['amount_before']);
        activity_log($pdo, 'super-admin', $userId, $userName, 'Invoice put back', 'administration/cancel-invoice.php',
            sprintf('#%d (%s) %s, %s, %s %s: %s, status %s', $id, $inv['invoice_ref'], $inv['student'] ?? 'student ' . $inv['student_id'], $inv['type'],
                fee_term_name((int) $inv['term']), $inv['session'], $money, $was['status_before']));
        if ((int) $was['parents_told'] === 1) { // they were told that there is nothing to pay
            fee_notice_parents($pdo, (int) $inv['student_id'], $id, 'restored', 'An invoice is back',
                fee_student_first($pdo, (int) $inv['student_id']) . ': ' . $inv['type'] . ' (' . fee_term_name((int) $inv['term']) . ' ' . $inv['session'] . '), ' . $money . '. It was cancelled by mistake.');
        }
        return [true, 'The invoice is back: ' . $inv['type'] . ', ' . $money . '.'];
    }
}

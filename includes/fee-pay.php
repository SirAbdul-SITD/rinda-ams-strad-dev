<?php
/**
 * One payment for several fees of a family: saving it, cancelling it, and telling the parent once.
 * It knows no page and reads nothing from the browser, so any page can call it.
 *
 *   $r = fee_family_pay($pdo, [['kind' => 'invoice', 'id' => 12, 'amount' => 50000.0], ['kind' => 'lunch', 'id' => 5, 'amount' => 14000.0]], [
 *       'sum' => 64000.0, 'parent_id' => 7, 'method' => 'Bank transfer', 'paid_on' => '2026-11-25', 'reference' => 'TRF123', 'note' => '',
 *       'key' => $randomTextOfThisForm, 'session' => $currSession,
 *   ], ['portal' => 'super-admin', 'id' => 1, 'name' => 'Ade Bankole']);
 *   // ['ok' => bool, 'id' => receipt id, 'message' => sentence, 'again' => already saved before, 'same' => id of an equal payment]
 *   if ($r['ok'] && !$r['again']) { fee_family_tell($pdo, $SCH, $r['id'], $emailToo); }
 *
 * For each invoice it writes one row in fee_payments and the new paid amount and status, exactly as
 * super-admin/administration/fee-payment.php does. Two tables of its own keep them together:
 *   fee_family_payments       one row for each sum received (the receipt)
 *   fee_family_payment_lines  what it paid. An invoice line points to its row in fee_payments, so a payment that is
 *                             cancelled there shows as cancelled on the receipt without anything else.
 */
require_once __DIR__ . '/fee-family.php';
require_once __DIR__ . '/activity-log.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('fee_family_pay')) {

    /** Makes the tables. Never inside a transaction: making a table would save half of it. */
    function fee_pay_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        fee_ledger_ensure($pdo);
        table_make($pdo, "CREATE TABLE IF NOT EXISTS fee_family_payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            form_key VARCHAR(64) NOT NULL,
            parent_id INT NULL,
            student_id INT NULL,
            payer_name VARCHAR(200) NOT NULL DEFAULT '',
            amount DECIMAL(14,2) NOT NULL,
            method VARCHAR(30) NOT NULL DEFAULT '',
            paid_on DATE NOT NULL,
            reference VARCHAR(100) NOT NULL DEFAULT '',
            note VARCHAR(255) NOT NULL DEFAULT '',
            owed_after DECIMAL(14,2) NULL,
            recorded_by INT NULL,
            recorded_by_name VARCHAR(150) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            voided_at DATETIME NULL,
            voided_by_name VARCHAR(150) NULL,
            void_reason VARCHAR(255) NULL,
            UNIQUE KEY uq_fee_family_payments_form (form_key),
            KEY idx_fee_family_payments_parent (parent_id),
            KEY idx_fee_family_payments_student (student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS fee_family_payment_lines (
            id INT AUTO_INCREMENT PRIMARY KEY,
            family_payment_id INT NOT NULL,
            kind VARCHAR(20) NOT NULL DEFAULT 'invoice',
            item_id INT NOT NULL,
            payment_id INT NULL,
            student_id INT NOT NULL,
            student_name VARCHAR(255) NOT NULL DEFAULT '',
            class_name VARCHAR(255) NOT NULL DEFAULT '',
            label VARCHAR(255) NOT NULL DEFAULT '',
            session VARCHAR(30) NOT NULL DEFAULT '',
            term INT NOT NULL DEFAULT 0,
            amount DECIMAL(14,2) NOT NULL,
            balance_after DECIMAL(14,2) NOT NULL DEFAULT 0,
            voided_at DATETIME NULL,
            voided_by_name VARCHAR(150) NULL,
            void_reason VARCHAR(255) NULL,
            KEY idx_fee_family_lines_group (family_payment_id),
            KEY idx_fee_family_lines_payment (payment_id),
            KEY idx_fee_family_lines_item (kind, item_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $done = true;
    }

    /**
     * Inside a query: does something of this family payment still count? False when it was cancelled as a whole, and also when
     * every part of it was cancelled on its own page (as 'counts' of fee_family_load()). $f: the alias of fee_family_payments.
     */
    function fee_family_counts_sql(string $f = 'f'): string
    {
        return "($f.voided_at IS NULL AND EXISTS (SELECT 1 FROM fee_family_payment_lines ffl LEFT JOIN fee_payments ffp ON ffp.id = ffl.payment_id
            WHERE ffl.family_payment_id = $f.id AND ffl.voided_at IS NULL AND (ffl.kind <> 'invoice' OR (ffp.id IS NOT NULL AND ffp.voided_at IS NULL))))";
    }

    function fee_family_number(int $id): string
    {
        return 'FAM-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /** Table and price column of a school service, or null. */
    function fee_service_table(string $kind): ?array
    {
        return $kind === 'shuttle' ? ['shuttle_members', 'fare'] : (isset(service_kinds()[$kind]) ? [service_kinds()[$kind][1], 'fee'] : null);
    }

    /**
     * Records one sum for several fees. See the top of this file.
     * $pay: sum, parent_id (or student_id for a child without a parent), method, paid_on, reference, note, key, session (the current
     *       academic year), same_ok (an equal payment of the last hour is no mistake),
     *       inside: called as fn(PDO, receipt id) before it is saved for good; when it throws, nothing is saved.
     * Not to be called inside a transaction.
     */
    function fee_family_pay(PDO $pdo, array $lines, array $pay, array $who): array
    {
        $no = static fn(string $m, array $more = []) => $more + ['ok' => false, 'id' => 0, 'again' => false, 'same' => 0, 'message' => $m];
        $kobo = static fn($v): int => (int) round((float) $v * 100);
        $sum = $kobo($pay['sum'] ?? 0);
        $method = (string) ($pay['method'] ?? '');
        $paidOn = (string) ($pay['paid_on'] ?? '');
        $reference = mb_substr(trim((string) ($pay['reference'] ?? '')), 0, 100);
        $note = mb_substr(trim((string) ($pay['note'] ?? '')), 0, 255);
        $key = (string) ($pay['key'] ?? '');
        $parentId = (int) ($pay['parent_id'] ?? 0);
        $studentId = $parentId ? 0 : (int) ($pay['student_id'] ?? 0);
        if (!$parentId && !$studentId) {
            return $no('Choose the parent who paid.');
        }
        if ($sum <= 0) {
            return $no('Enter the sum received.');
        }
        if (!in_array($method, fee_payment_methods(), true)) {
            return $no('Choose how it was paid.');
        }
        $d = DateTime::createFromFormat('!Y-m-d', $paidOn);
        if (!$d || $d->format('Y-m-d') !== $paidOn || $paidOn > date('Y-m-d') || $paidOn < '2000-01-01') {
            return $no('Enter the date it was paid (not in the future).');
        }
        if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/D', $key)) {
            return $no('This page is out of date. Reload it and try again.');
        }
        $want = [];
        foreach ($lines as $l) {
            $k = (string) ($l['kind'] ?? '');
            $id = (int) ($l['id'] ?? 0);
            $amount = $kobo($l['amount'] ?? 0);
            if ($amount === 0) {
                continue;
            }
            if ($amount < 0 || $id <= 0 || ($k !== 'invoice' && !fee_service_table($k)) || isset($want["$k:$id"])) {
                return $no('One of the lines is not right. Reload the page and try again.');
            }
            $want["$k:$id"] = [$k, $id, $amount];
        }
        if (!$want) {
            return $no('Choose at least one fee that this money pays.');
        }
        $placed = array_sum(array_column($want, 2));
        if ($placed !== $sum) {
            $gap = fee_money(abs($sum - $placed) / 100);
            return $no($placed < $sum ? "$gap of the sum received is not placed on a fee yet. The lines must add up to the sum."
                : "The lines add up to $gap more than the sum received. The lines must add up to the sum.");
        }
        ksort($want, SORT_NATURAL); // always locked in the same order

        try {
            fee_pay_ensure($pdo);
            service_pay_ensure($pdo);
            $pdo->beginTransaction();
            $stop = static function (string $m, array $more = []) use ($pdo, $no): array {
                $pdo->rollBack();
                return $no($m, $more);
            };
            // One payment of a family at a time: a second one waits here until the first is saved.
            $st = $pdo->prepare($parentId ? "SELECT id, TRIM(CONCAT(firstName, ' ', COALESCE(lastName, ''))) AS name FROM parents WHERE id = ? FOR UPDATE"
                : "SELECT id, TRIM(CONCAT(COALESCE(firstName, ''), ' ', COALESCE(lastName, ''))) AS name FROM students WHERE id = ? FOR UPDATE");
            $st->execute([$parentId ?: $studentId]);
            $payer = $st->fetch(PDO::FETCH_ASSOC);
            if (!$payer) {
                return $stop($parentId ? 'That parent was not found.' : 'That student was not found.');
            }
            // The fees are locked too before the first ordinary read, which fixes what this transaction sees: a payment that another
            // page saves while this one waits for a fee must be seen, or it is paid twice.
            foreach ($want as [$k, $id]) {
                $k === 'invoice' ? $pdo->prepare('SELECT id FROM fees_invoices WHERE id = ? FOR UPDATE')->execute([$id]) : service_row($pdo, $k, $id, true);
            }
            $st = $pdo->prepare('SELECT id, parent_id, student_id FROM fee_family_payments WHERE form_key = ?');
            $st->execute([$key]);
            if ($old = $st->fetch(PDO::FETCH_ASSOC)) {
                $pdo->rollBack();
                return (int) $old['parent_id'] === $parentId && (int) $old['student_id'] === $studentId
                    ? ['ok' => true, 'id' => (int) $old['id'], 'again' => true, 'same' => 0, 'message' => 'This payment was already recorded.']
                    : $no('This page is out of date. Reload it and try again.');
            }
            if (empty($pay['same_ok'])) {
                $st = $pdo->prepare('SELECT id FROM fee_family_payments f WHERE ' . ($parentId ? 'parent_id' : 'student_id') . ' = ? AND amount = ? AND method = ? AND paid_on = ? AND reference = ?
                    AND ' . fee_family_counts_sql() . ' AND created_at > NOW() - INTERVAL 1 HOUR ORDER BY id DESC LIMIT 1');
                $st->execute([$parentId ?: $studentId, $sum / 100, $method, $paidOn, $reference]);
                if ($same = (int) $st->fetchColumn()) {
                    return $stop('The same payment was recorded a short while ago (receipt ' . fee_family_number($same) . '). Nothing was saved now. If this is really a second payment, tick the box below and record it again.', ['same' => $same]);
                }
            }

            // Everything this money pays, locked, with the balances of this moment.
            $rows = [];
            $changed = static fn(string $what) => $stop("The balance of $what changed while this page was open. Please check the lines and record the payment again.");
            foreach ($want as [$k, $id, $amount]) {
                if ($k === 'invoice') {
                    $st = $pdo->prepare('SELECT * FROM fees_invoices WHERE id = ? FOR UPDATE');
                    $st->execute([$id]);
                    if (!($i = $st->fetch(PDO::FETCH_ASSOC))) {
                        return $stop('One of the invoices is no longer there. Reload the page and try again.');
                    }
                    $owed = $kobo(fee_invoice_owed($i));
                    $rows[] = ['kind' => $k, 'id' => $id, 'student_id' => (int) $i['student_id'], 'label' => trim((string) $i['type']), 'session' => (string) $i['session'], 'term' => (int) $i['term'],
                        'amount' => $amount, 'owed' => $owed, 'total' => (float) $i['amount'], 'before' => fee_invoice_paid($i), 'status' => (string) $i['status'], 'ref' => (string) $i['invoice_ref']];
                    if ($amount > $owed) {
                        return $owed > 0 ? $stop(fee_money($amount / 100) . ' is more than the balance of ' . fee_money($owed / 100) . ' on ' . trim((string) $i['type']) . ', ' . fee_term_words($i['session'] . '|' . $i['term']) . '. Nothing was saved.')
                            : $changed(trim((string) $i['type']) . ', ' . fee_term_words($i['session'] . '|' . $i['term']));
                    }
                } else {
                    $m = service_row($pdo, $k, $id, true);
                    $sid = (int) ($m['student_id'] ?? 0);
                    $mine = array_filter($sid ? service_charges($pdo, ['students' => [$sid]]) : [], static fn($c) => $c['kind'] === $k && $c['id'] === $id);
                    if (!($c = reset($mine))) {
                        return $stop('One of the school services is no longer there. Reload the page and try again.');
                    }
                    $what = $c['service'] . ($c['plan'] !== '' ? ': ' . $c['plan'] : '');
                    $owed = $kobo(service_state($m)['owed']);
                    if ($owed <= 0) {
                        return $changed($what);
                    }
                    if ($amount > $owed) {
                        return $stop(fee_money($amount / 100) . ' is more than the balance of ' . fee_money($owed / 100) . " on $what, " . fee_term_words($c['session'] . '|' . $c['term']) . '. Nothing was saved.');
                    }
                    $rows[] = ['kind' => $k, 'id' => $id, 'student_id' => $sid, 'label' => $what, 'session' => $c['session'], 'term' => $c['term'], 'amount' => $amount, 'owed' => $owed, 'row' => $m];
                }
            }
            // Only children of this parent (or the one child who has none).
            $kids = $parentId ? fee_family_children($pdo, $parentId) : fee_family_children($pdo, 0, [$studentId]);
            if (array_diff(array_column($rows, 'student_id'), array_keys($kids))) {
                return $stop('One of the fees belongs to a child who is not linked to this parent. Nothing was saved.');
            }

            $pdo->prepare('INSERT INTO fee_family_payments (form_key, parent_id, student_id, payer_name, amount, method, paid_on, reference, note, recorded_by, recorded_by_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$key, $parentId ?: null, $studentId ?: null, mb_substr((string) $payer['name'], 0, 200), $sum / 100, $method, $paidOn, $reference, $note, (int) $who['id'], mb_substr((string) $who['name'], 0, 150)]);
            $family = (int) $pdo->lastInsertId();
            $addPayment = $pdo->prepare('INSERT INTO fee_payments (invoice_id, amount, method, paid_on, reference, note, recorded_by, recorded_by_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $setInvoice = $pdo->prepare('UPDATE fees_invoices SET paid_amount = ?, status = ?, updated_by = ? WHERE id = ?');
            $addLine = $pdo->prepare('INSERT INTO fee_family_payment_lines (family_payment_id, kind, item_id, payment_id, student_id, student_name, class_name, label, session, term, amount, balance_after)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $told = [];
            usort($rows, static fn($a, $b) => [$a['session'], $a['term'], $a['kind'] !== 'invoice', $a['id']] <=> [$b['session'], $b['term'], $b['kind'] !== 'invoice', $b['id']]);
            foreach ($rows as $r) {
                $paymentId = null;
                if ($r['kind'] === 'invoice') {
                    $newPaid = round($r['before'] + $r['amount'] / 100, 2);
                    $status = fee_status_for($r['total'], $newPaid, $r['status'], fee_invoice_discounted($pdo, $r['id']));
                    $addPayment->execute([$r['id'], $r['amount'] / 100, $method, $paidOn, $reference, $note, (int) $who['id'], (string) $who['name']]);
                    $paymentId = (int) $pdo->lastInsertId();
                    $setInvoice->execute([$newPaid, $status, (int) $who['id'], $r['id']]);
                } else { // in the history of the service too; 'payment_id' stays empty, that is only for invoices
                    service_add($pdo, $r['kind'], $r['row'], $r['amount'] / 100, ['family' => $family, 'method' => $method, 'paid_on' => $paidOn, 'reference' => $reference, 'note' => $note], $who);
                }
                $kid = $kids[$r['student_id']];
                $addLine->execute([$family, $r['kind'], $r['id'], $paymentId, $r['student_id'], $kid['student'], $kid['class'], mb_substr($r['label'], 0, 255), $r['session'], $r['term'],
                    $r['amount'] / 100, ($r['owed'] - $r['amount']) / 100]);
                $told[] = ($r['kind'] === 'invoice' ? '#' . $r['id'] : $r['label']) . ' ' . $kid['student'] . ' ' . fee_money($r['amount'] / 100);
            }
            $after = array_sum(array_column(fee_open_lines($pdo, (string) ($pay['session'] ?? ''), array_keys($kids)), 'owed'));
            $pdo->prepare('UPDATE fee_family_payments SET owed_after = ? WHERE id = ?')->execute([round($after, 2), $family]);
            if (isset($pay['inside'])) {
                ($pay['inside'])($pdo, $family);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('fee_family_pay: ' . $e->getMessage());
            return $no('The payment could not be saved. Nothing was recorded. Please try again.');
        }
        activity_log($pdo, (string) $who['portal'], (int) $who['id'], (string) $who['name'], 'Family payment recorded', 'administration/family-payment.php',
            sprintf('%s: %s %s on %s from %s%s for %s', fee_family_number($family), fee_money($sum / 100), $method, $paidOn, $payer['name'], $reference !== '' ? " (ref $reference)" : '', implode('; ', $told)));
        return ['ok' => true, 'id' => $family, 'again' => false, 'same' => 0, 'message' => fee_money($sum / 100) . ' recorded.'];
    }

    /**
     * Cancels everything of a family payment that still counts: the balances go back up, the rows stay, marked cancelled.
     * The same rules as "Cancel payment" on the invoice page (fee-payment.php).
     */
    function fee_family_void(PDO $pdo, int $id, string $reason, array $who): array
    {
        $no = static fn(string $m) => ['ok' => false, 'message' => $m];
        $reason = mb_substr(trim($reason), 0, 255);
        if ($reason === '') {
            return $no('Say why this payment is being cancelled.');
        }
        $name = mb_substr((string) $who['name'], 0, 150);
        try {
            fee_pay_ensure($pdo);
            service_pay_ensure($pdo);
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT * FROM fee_family_payments WHERE id = ? FOR UPDATE');
            $st->execute([$id]);
            $g = $st->fetch(PDO::FETCH_ASSOC);
            if (!$g || !empty($g['voided_at'])) {
                $pdo->rollBack();
                return $no($g ? 'This payment is already cancelled.' : 'That payment was not found.');
            }
            $st = $pdo->prepare('SELECT * FROM fee_family_payment_lines WHERE family_payment_id = ? AND voided_at IS NULL ORDER BY payment_id, id FOR UPDATE');
            $st->execute([$id]);
            $back = 0.0;
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $l) {
                if ($l['kind'] === 'invoice') { // the payment first and then the invoice, as fee-payment.php locks them
                    $p = $pdo->prepare('SELECT * FROM fee_payments WHERE id = ? FOR UPDATE');
                    $p->execute([(int) $l['payment_id']]);
                    $p = $p->fetch(PDO::FETCH_ASSOC);
                    $i = $pdo->prepare('SELECT * FROM fees_invoices WHERE id = ? FOR UPDATE');
                    $i->execute([(int) $l['item_id']]);
                    $i = $i->fetch(PDO::FETCH_ASSOC);
                    if (!$p || !$i || !empty($p['voided_at'])) {
                        continue; // this part was cancelled before
                    }
                    $paid = max(0, round(fee_invoice_paid($i) - (float) $p['amount'], 2));
                    $status = fee_status_for((float) $i['amount'], $paid, '', $i['status'] === 'Paid (Discounted)' || fee_invoice_discounted($pdo, (int) $i['id']));
                    $pdo->prepare('UPDATE fee_payments SET voided_at = NOW(), voided_by_name = ?, void_reason = ? WHERE id = ?')->execute([$name, $reason, (int) $p['id']]);
                    $pdo->prepare('UPDATE fees_invoices SET paid_amount = ?, status = ?, updated_by = ? WHERE id = ?')->execute([$paid, $status, (int) $who['id'], (int) $i['id']]);
                } elseif (!($m = service_row($pdo, (string) $l['kind'], (int) $l['item_id'], true)) || service_state($m)['paid'] <= 0) {
                    continue; // the sign-up is gone, or it was set to Unpaid before
                }
                // Only what is taken back now gets this reason; a part that was cancelled before keeps its own.
                $pdo->prepare('UPDATE fee_family_payment_lines SET voided_at = NOW(), voided_by_name = ?, void_reason = ? WHERE id = ?')->execute([$name, $reason, (int) $l['id']]);
                if ($l['kind'] !== 'invoice') {
                    if (service_pay_ensure($pdo)) { // asked before the transaction, so no table is made here
                        $pdo->prepare('UPDATE service_payments SET voided_at = ?, voided_by_name = ?, void_reason = ? WHERE family_payment_id = ? AND kind = ? AND item_id = ? AND voided_at IS NULL')
                            ->execute([date('Y-m-d H:i:s'), $name, $reason, $id, $l['kind'], (int) $l['item_id']]);
                    }
                    service_take($pdo, (string) $l['kind'], $m, (float) $l['amount']);
                }
                $back += (float) $l['amount'];
            }
            $pdo->prepare('UPDATE fee_family_payments SET voided_at = NOW(), voided_by_name = ?, void_reason = ? WHERE id = ?')->execute([$name, $reason, $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('fee_family_void: ' . $e->getMessage());
            return $no('The payment could not be cancelled. Nothing was changed. Please try again.');
        }
        activity_log($pdo, (string) $who['portal'], (int) $who['id'], (string) $who['name'], 'Family payment cancelled', 'administration/family-payment.php',
            sprintf('%s from %s, %s taken back: %s', fee_family_number($id), $g['payer_name'], fee_money($back), $reason));
        return ['ok' => true, 'message' => 'The payment is cancelled. ' . fee_money($back) . ' is owed again.'];
    }

    /** One family payment with its 'lines', each with 'void' (null, or when, by and why), and 'counts': what still counts. Null when it is not there. */
    function fee_family_load(PDO $pdo, int $id): ?array
    {
        try {
            $st = $pdo->prepare('SELECT * FROM fee_family_payments WHERE id = ?');
            $st->execute([$id]);
            if (!($g = $st->fetch(PDO::FETCH_ASSOC))) {
                return null;
            }
            $st = $pdo->prepare('SELECT l.*, p.id AS pay_id, p.voided_at AS p_at, p.voided_by_name AS p_by, p.void_reason AS p_why
                FROM fee_family_payment_lines l LEFT JOIN fee_payments p ON p.id = l.payment_id WHERE l.family_payment_id = ? ORDER BY l.id');
            $st->execute([$id]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { // no family payment was ever recorded here
                error_log('fee_family_load: ' . $e->getMessage());
            }
            return null;
        }
        $g['lines'] = [];
        $g['counts'] = 0.0;
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $l) {
            $l['void'] = null;
            if ($l['kind'] === 'invoice' && ($l['pay_id'] === null || !empty($l['p_at']))) {
                $l['void'] = ['at' => $l['p_at'], 'by' => (string) $l['p_by'], 'why' => (string) $l['p_why']];
            } elseif (!empty($l['voided_at'])) {
                $l['void'] = ['at' => $l['voided_at'], 'by' => (string) $l['voided_by_name'], 'why' => (string) $l['void_reason']];
            } elseif (!empty($g['voided_at'])) {
                $l['void'] = ['at' => $g['voided_at'], 'by' => (string) $g['voided_by_name'], 'why' => (string) $g['void_reason']];
            }
            $g['counts'] += $l['void'] ? 0 : (float) $l['amount'];
            $g['lines'][] = $l;
        }
        return $g;
    }

    /** Family payments, newest first, as fee_family_load() gives them. $find: parent (id) or student (id); empty: of everybody. */
    function fee_family_list(PDO $pdo, array $find, int $max = 50): array
    {
        try {
            $st = $pdo->prepare('SELECT id FROM fee_family_payments' . ($find ? (isset($find['parent']) ? ' WHERE parent_id = ?' : ' WHERE student_id = ?') : '') . ' ORDER BY id DESC LIMIT ' . $max);
            $st->execute($find ? [(int) reset($find)] : []);
            return array_values(array_filter(array_map(static fn($id) => fee_family_load($pdo, (int) $id), $st->fetchAll(PDO::FETCH_COLUMN))));
        } catch (Throwable $e) {
            return []; // no family payment was ever recorded here
        }
    }

    /** Which family payment each of these rows of fee_payments belongs to: [payment id => family payment id]. */
    function fee_family_of(PDO $pdo, array $paymentIds): array
    {
        $ids = implode(',', array_filter(array_map('intval', $paymentIds)));
        try {
            return $ids === '' ? [] : array_map('intval', $pdo->query("SELECT payment_id, family_payment_id FROM fee_family_payment_lines WHERE payment_id IN ($ids)")->fetchAll(PDO::FETCH_KEY_PAIR));
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Tells the parent once about the whole payment (or that it was cancelled): one line in the bell, one notice on the phone
     * without names or amounts, and one email when $email. True when an email was sent.
     */
    function fee_family_tell(PDO $pdo, array $SCH, int $id, bool $email): bool
    {
        try {
            $g = fee_family_load($pdo, $id);
            if (!$g || !(int) $g['parent_id']) {
                return false;
            }
            $st = $pdo->prepare('SELECT id, email FROM parents WHERE id = ? AND COALESCE(status, 1) = 1');
            $st->execute([(int) $g['parent_id']]);
            if (!($p = $st->fetch(PDO::FETCH_ASSOC))) {
                return false;
            }
            $void = !empty($g['voided_at']);
            $sum = (float) $g['amount'];
            if ($void) { // what was taken back now, not what was cancelled before
                $g['lines'] = array_filter($g['lines'], static fn($l) => !empty($l['voided_at']) && $l['void_reason'] === $g['void_reason']);
                $sum = array_sum(array_column($g['lines'], 'amount'));
                if (!$g['lines']) {
                    return false;
                }
            }
            $names = fee_join_names(array_column($g['lines'], 'student_name'));
            $n = count($g['lines']);
            $url = 'dashboard/family-receipt.php?id=' . $id;
            require_once __DIR__ . '/notices.php';
            // Beside the other fee news, which a school cannot switch off either; so not through notice().
            notice_keep($pdo, 'parent', [(int) $p['id']], 'fees', 'family' . $id, $void ? 'Payment cancelled' : 'Payment received', notice_line(fee_money($sum) . ' for ' . $names
                . ($void ? ' was cancelled: ' . $g['void_reason'] : ' (' . $n . ($n === 1 ? ' fee' : ' fees') . '). ' . ((float) $g['owed_after'] > 0 ? 'Still to pay: ' . fee_money($g['owed_after']) . '.' : 'Everything is paid.')), 300), $url);
            fee_notice_phone($pdo, [(int) $p['id']], $void ? 'void' : 'payment', $url);
            if (!$email || !filter_var((string) $p['email'], FILTER_VALIDATE_EMAIL)) {
                return false;
            }
            $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
            $td = '<td style="padding:6px 12px 6px 0;vertical-align:top">';
            $tr = '<td style="padding:6px 0 6px 12px;text-align:right;vertical-align:top;white-space:nowrap">';
            $rows = '';
            foreach ($g['lines'] as $l) {
                $rows .= "<tr>$td" . $h($l['student_name']) . '<br>' . $h($l['label']) . ', ' . $h(fee_term_words($l['session'] . '|' . $l['term'])) . "</td>$tr" . fee_money($l['amount'])
                    . ($void ? '' : '<br><small>' . ((float) $l['balance_after'] > 0 ? 'balance ' . fee_money($l['balance_after']) : 'fully paid') . '</small>') . '</td></tr>';
            }
            $rows .= "<tr>$td<strong>Total</strong></td>$tr<strong>" . fee_money($sum) . '</strong></td></tr>';
            $when = date('j M Y', strtotime((string) $g['paid_on']));
            $link = "<p>You can follow <a href='" . $h($SCH['parent_portal_url']) . '/' . $url . "'>this link</a> to log in and see the receipt.</p>";
            $body = "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'></head><body>" . ($void
                ? '<h2>Payment entry cancelled</h2><p>The payment of ' . fee_money($sum) . ' recorded for ' . $h($when) . ' has been cancelled by the school.</p><p>Reason: ' . $h($g['void_reason']) . '</p>'
                    . "<table>$rows</table><p>These fees are owed again. If you believe you have paid, please contact the school with your payment proof.</p>"
                : '<h2>Payment received</h2><p>Thank you. We have received ' . fee_money($g['amount']) . ' (' . $h($g['method']) . ') on ' . $h($when) . ".</p><table>$rows</table>"
                    . '<p>' . ((float) $g['owed_after'] > 0 ? 'Still to pay for your children: <strong>' . fee_money($g['owed_after']) . '</strong>.' : 'Everything is paid.') . '</p>')
                . '<p>Receipt number: ' . $h(fee_family_number($id)) . ($g['reference'] !== '' ? ', reference: ' . $h($g['reference']) : '') . "</p>$link</body></html>";
            return app_mail((string) $p['email'], ($void ? 'Payment cancelled: ' : 'Payment received: ') . fee_family_number($id), $body, 'From: ' . $SCH['mail_from'] . "\r\nContent-Type: text/html; charset=UTF-8\r\n");
        } catch (Throwable $e) {
            error_log('fee_family_tell: ' . $e->getMessage());
            return false;
        }
    }
}
require_once __DIR__ . '/service-pay.php'; // service_row(), service_add(), service_take()

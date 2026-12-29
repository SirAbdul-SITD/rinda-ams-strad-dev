<?php
/**
 * Payments of school services (breakfast, lunch, shuttle, IEP, shadow teacher): in parts, with a history that is never wiped.
 *
 * What a child was charged and has paid stays in the row of the service (lunch_members and so on: paid_amount, status,
 * payment_date), where service_charges() and every page that adds up fees reads it. This table sits beside it:
 *   service_payments   one row for each payment. A payment that was wrong is cancelled (kept, with who and why), never deleted.
 * Money that was recorded before this table was made has no row here until the next payment writes it down; service_history() gives it as 'earlier'.
 * Islamiyyah is not here: it is charged with ordinary invoices, which have their own payments (includes/fee-ledger.php).
 *
 *   $r = service_pay($pdo, 'lunch', 12, ['amount' => 20000.0, 'method' => 'Cash', 'paid_on' => '2026-11-25', 'reference' => '', 'note' => '', 'key' => $formKey, 'seen' => '0'], $who);
 *   $r = service_void($pdo, 'lunch', 12, 'p7', 'Entered twice', $who);   // one payment, or 'all': the service is unpaid again
 */
require_once __DIR__ . '/fee-ledger.php';
require_once __DIR__ . '/fee-totals.php';
require_once __DIR__ . '/fee-pay.php';
require_once __DIR__ . '/activity-log.php';

if (!function_exists('service_pay_ensure')) {

    /**
     * Makes the table; false when it is not there and cannot be made. Payments are recorded then too, only without a history.
     * Call it once before a transaction starts (making a table would save half of it); after that it only gives the answer again.
     */
    function service_pay_ensure(PDO $pdo): bool
    {
        static $there = null;
        if ($there !== null) {
            return $there;
        }
        try {
            $pdo->query('SELECT 1 FROM service_payments LIMIT 0');
            return $there = true;
        } catch (PDOException $e) {
            // not there yet
        }
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS service_payments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                form_key VARCHAR(64) NULL,
                kind VARCHAR(20) NOT NULL,
                item_id INT NOT NULL,
                student_id INT NOT NULL,
                family_payment_id INT NULL,
                amount DECIMAL(14,2) NOT NULL,
                method VARCHAR(30) NOT NULL DEFAULT '',
                paid_on DATE NULL,
                reference VARCHAR(100) NOT NULL DEFAULT '',
                note VARCHAR(255) NOT NULL DEFAULT '',
                recorded_by INT NULL,
                recorded_by_name VARCHAR(150) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                voided_at DATETIME NULL,
                voided_by_name VARCHAR(150) NULL,
                void_reason VARCHAR(255) NULL,
                UNIQUE KEY uq_service_payments_form (form_key),
                KEY idx_service_payments_item (kind, item_id),
                KEY idx_service_payments_family (family_payment_id),
                KEY idx_service_payments_student (student_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            return $there = true;
        } catch (PDOException $e) {
            error_log('service_pay_ensure: ' . $e->getMessage());
            return $there = false;
        }
    }

    /** Short names, as in service_charges(). */
    function service_pay_names(): array
    {
        return ['breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'iep' => 'IEP', 'shadow' => 'Shadow teacher', 'shuttle' => 'Shuttle'];
    }

    /** What a row of a members table is charged, has paid and owes. The rule of service_charges(). */
    function service_state(array $m): array
    {
        $amount = (float) str_replace(',', '', (string) $m['fee']);
        $settled = strncasecmp(trim((string) $m['status']), 'Paid', 4) === 0;
        $paid = (float) $m['paid_amount'] > 0 ? (float) $m['paid_amount'] : ($settled ? $amount : 0.0);
        return ['amount' => $amount, 'paid' => $paid, 'owed' => $settled ? 0.0 : max(0.0, round($amount - $paid, 2)), 'settled' => $settled];
    }

    /** One child on one service, with 'fee' for its price, or null. $lock: inside a transaction, so that nobody else changes it meanwhile. */
    function service_row(PDO $pdo, string $kind, int $id, bool $lock = false): ?array
    {
        $t = fee_service_table($kind);
        if (!$t || $id <= 0) {
            return null;
        }
        $st = $pdo->prepare("SELECT m.*, m.`{$t[1]}` AS fee FROM `{$t[0]}` m WHERE m.id = ?" . ($lock ? ' FOR UPDATE' : ''));
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** service_row() with the names of the child, the class and the plan, and what is charged, paid and owed. */
    function service_item(PDO $pdo, string $kind, int $id): ?array
    {
        if (!($m = service_row($pdo, $kind, $id))) {
            return null;
        }
        $st = $pdo->prepare('SELECT s.firstName, s.lastName, s.admission_no, s.status AS student_status, c.class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
        $st->execute([(int) $m['student_id']]);
        $s = $st->fetch(PDO::FETCH_ASSOC) ?: ['firstName' => 'Student no longer here', 'lastName' => '', 'admission_no' => '', 'student_status' => 0, 'class' => ''];
        if ($kind === 'shuttle') {
            $st = $pdo->prepare('SELECT route AS category, type AS duration FROM routes WHERE id = ?');
            $st->execute([(int) $m['route_id']]);
        } else {
            [$plans, , $col] = service_kinds()[$kind];
            $st = $pdo->prepare("SELECT category, duration FROM `$plans` WHERE id = ?");
            $st->execute([(int) $m[$col]]);
        }
        $p = $st->fetch(PDO::FETCH_ASSOC) ?: ['category' => '', 'duration' => ''];
        $long = in_array($kind, ['iep', 'shadow'], true);
        $plan = implode(', ', array_filter([trim((string) $p['category']), trim(service_duration_label($kind, $long ? $m['duration'] : $p['duration']))]));
        return service_state($m) + $s + ['kind' => $kind, 'service' => service_pay_names()[$kind], 'plan' => $plan, 'student' => trim($s['firstName'] . ' ' . $s['lastName'])] + $m;
    }

    /**
     * What was paid on a service: 'rows' oldest first, and 'earlier': the part that was recorded before a history was kept.
     * Each row has 'ref' for service_void(): p12 is a row of service_payments, f34 a family payment from before that table.
     */
    function service_history(PDO $pdo, string $kind, array $m): array
    {
        $rows = [];
        $read = static function (string $sql, array $args) use ($pdo): array {
            try {
                $st = $pdo->prepare($sql);
                $st->execute($args);
                return $st->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                if ($e->getCode() !== '42S02') { // else no such payment was ever recorded here
                    throw $e;
                }
                return [];
            }
        };
        $who = [$kind, (int) $m['id'], (int) $m['student_id']];
        foreach ($read('SELECT * FROM service_payments WHERE kind = ? AND item_id = ? AND student_id = ?', $who) as $r) {
            $rows[] = ['ref' => 'p' . $r['id']] + $r;
        }
        $known = array_filter(array_map('intval', array_column($rows, 'family_payment_id')));
        foreach ($read('SELECT l.family_payment_id, l.amount, COALESCE(l.voided_at, f.voided_at) AS voided_at, COALESCE(l.voided_by_name, f.voided_by_name) AS voided_by_name,
                COALESCE(l.void_reason, f.void_reason) AS void_reason, f.method, f.paid_on, f.reference, f.note, f.recorded_by_name, f.created_at
            FROM fee_family_payment_lines l INNER JOIN fee_family_payments f ON f.id = l.family_payment_id WHERE l.kind = ? AND l.item_id = ? AND l.student_id = ?', $who) as $r) {
            if (!in_array((int) $r['family_payment_id'], $known, true)) {
                $rows[] = ['ref' => 'f' . $r['family_payment_id'], 'id' => 0] + $r;
            }
        }
        usort($rows, static fn($a, $b) => [(string) $a['paid_on'], (string) $a['created_at'], (int) $a['id']] <=> [(string) $b['paid_on'], (string) $b['created_at'], (int) $b['id']]);
        $kept = fee_payments_total($rows);
        return ['rows' => $rows, 'kept' => $kept, 'earlier' => round(service_state($m)['paid'] - $kept, 2)];
    }

    /** The date of an old row, or null ("0000-00-00" is none). */
    function service_paid_on(array $m): ?string
    {
        $d = (string) ($m['payment_date'] ?? '');
        return $d === '' || strncmp($d, '0000', 4) === 0 ? null : substr($d, 0, 10);
    }

    /** The day the first money came in: a plan starts then, also when the rest follows later. */
    function service_first_paid(PDO $pdo, string $kind, array $m): ?string
    {
        $now = service_state($m);
        if ($now['paid'] <= 0 && !$now['settled']) {
            return null;
        }
        $days = array_filter(array_map(static fn($r) => empty($r['voided_at']) ? $r['paid_on'] : null, service_history($pdo, $kind, $m)['rows']));
        return min(array_filter(array_merge([service_paid_on($m)], $days)) ?: [null]);
    }

    function service_write(PDO $pdo, string $kind, int $id, float $paid, float $amount, ?string $date): string
    {
        $status = $paid <= 0.004 ? 'Unpaid' : ($paid + 0.004 >= $amount ? 'Paid' : 'Part Payment');
        $pdo->prepare('UPDATE `' . fee_service_table($kind)[0] . '` SET status = ?, paid_amount = ?, payment_date = ? WHERE id = ?')->execute([$status, max(0.0, $paid), $date, $id]);
        return $status;
    }

    /** Writes one payment. Inside a transaction, with the row of service_row(..., true); the caller has checked the amount. */
    function service_add(PDO $pdo, string $kind, array $m, float $amount, array $pay, array $who): array
    {
        $now = service_state($m);
        $id = 0;
        if (service_pay_ensure($pdo)) {
            $earlier = $now['paid'] > 0 ? service_history($pdo, $kind, $m)['earlier'] : 0.0;
            if ($earlier > 0.004) { // a part from before a history was kept: written down with its own date, which the row of the service has no more after this payment
                $pdo->prepare('INSERT INTO service_payments (kind, item_id, student_id, amount, paid_on, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$kind, (int) $m['id'], (int) $m['student_id'], $earlier, service_paid_on($m), 'Recorded before payment history was kept', date('Y-m-d H:i:s')]);
            }
            $pdo->prepare('INSERT INTO service_payments (form_key, kind, item_id, student_id, family_payment_id, amount, method, paid_on, reference, note, recorded_by, recorded_by_name, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$pay['key'] ?? null, $kind, (int) $m['id'], (int) $m['student_id'], $pay['family'] ?? null, $amount, $pay['method'], $pay['paid_on'], $pay['reference'], $pay['note'],
                    (int) $who['id'], mb_substr((string) $who['name'], 0, 150), date('Y-m-d H:i:s')]);
            $id = (int) $pdo->lastInsertId();
        }
        $paid = round($now['paid'] + $amount, 2);
        $date = $now['paid'] > 0 ? max((string) service_paid_on($m), $pay['paid_on']) : $pay['paid_on']; // the last payment
        return ['id' => $id, 'paid' => $paid, 'owed' => max(0.0, round($now['amount'] - $paid, 2)), 'status' => service_write($pdo, $kind, (int) $m['id'], $paid, $now['amount'], $date)];
    }

    /** Takes $sum off what was paid, after its payments were marked cancelled. Inside a transaction, with the locked row. */
    function service_take(PDO $pdo, string $kind, array $m, float $sum): array
    {
        $now = service_state($m);
        $paid = max(0.0, round($now['paid'] - $sum, 2));
        $days = array_filter(array_map(static fn($r) => empty($r['voided_at']) ? $r['paid_on'] : null, service_history($pdo, $kind, $m)['rows']));
        $date = $paid <= 0.004 ? null : ($days ? max($days) : service_paid_on($m));
        return ['paid' => $paid, 'owed' => max(0.0, round($now['amount'] - $paid, 2)), 'status' => service_write($pdo, $kind, (int) $m['id'], $paid, $now['amount'], $date)];
    }

    /**
     * Records a payment, a part or all of what is owed.
     * $in: amount (null: all that is owed), method ('' is only right with 'quick'), paid_on, reference, note, key (random text of the form),
     *      seen (what was paid when the page was opened; when that has changed since, nothing is saved).
     */
    function service_pay(PDO $pdo, string $kind, int $id, array $in, array $who): array
    {
        $no = static fn(string $m): array => ['ok' => false, 'again' => false, 'message' => $m];
        $method = (string) ($in['method'] ?? '');
        $paidOn = (string) ($in['paid_on'] ?? '');
        $key = (string) ($in['key'] ?? '');
        if (!fee_service_table($kind)) {
            return $no('That school service was not found.');
        }
        if (array_key_exists('amount', $in) && $in['amount'] !== null && $in['amount'] <= 0) {
            return $no('Enter the amount received, like 20000.');
        }
        if (!in_array($method, fee_payment_methods(), true) && !($method === '' && !empty($in['quick']))) {
            return $no('Choose how it was paid.');
        }
        $d = DateTime::createFromFormat('!Y-m-d', $paidOn);
        if (!$d || $d->format('Y-m-d') !== $paidOn || $paidOn > date('Y-m-d') || $paidOn < '2000-01-01') {
            return $no('Enter the date it was paid (not in the future).');
        }
        if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/D', $key)) {
            return $no('This page is out of date. Reload it and try again.');
        }
        try {
            $kept = service_pay_ensure($pdo);
            $pdo->beginTransaction();
            $stop = static function (string $m) use ($pdo, $no): array {
                $pdo->rollBack();
                return $no($m);
            };
            if (!($m = service_row($pdo, $kind, $id, true))) {
                return $stop('That sign-up no longer exists. It may have been removed.');
            }
            $old = false;
            if ($kept) {
                $st = $pdo->prepare('SELECT kind, item_id FROM service_payments WHERE form_key = ?');
                $st->execute([$key]);
                $old = $st->fetch(PDO::FETCH_ASSOC);
            }
            if ($old) { // a second press of the button
                $pdo->rollBack();
                return $old['kind'] === $kind && (int) $old['item_id'] === $id ? ['ok' => true, 'again' => true, 'message' => 'This payment was already recorded.'] : $no('This page is out of date. Reload it and try again.');
            }
            $now = service_state($m);
            if (isset($in['seen']) && abs((float) $in['seen'] - $now['paid']) > 0.004) {
                return $stop('Someone else changed the payments while this page was open. Nothing was saved. Please look at the history and try again.');
            }
            if ($now['owed'] <= 0) {
                if ($now['amount'] > 0 || $now['settled']) {
                    return $stop('This is already paid in full.');
                }
                $pdo->prepare('UPDATE `' . fee_service_table($kind)[0] . "` SET status = 'Paid', payment_date = ? WHERE id = ?")->execute([$paidOn, $id]); // a free place
                $done = ['paid' => 0.0, 'owed' => 0.0, 'status' => 'Paid'];
                $amount = 0.0;
            } else {
                $amount = round((float) ($in['amount'] ?? $now['owed']), 2);
                if ($amount > $now['owed'] + 0.004) {
                    return $stop(fee_money($amount) . ' is more than is still to pay: ' . fee_money($now['owed']) . '. Nothing was saved.');
                }
                $done = service_add($pdo, $kind, $m, $amount, ['key' => $key, 'method' => $method, 'paid_on' => $paidOn,
                    'reference' => mb_substr(trim((string) ($in['reference'] ?? '')), 0, 100), 'note' => mb_substr(trim((string) ($in['note'] ?? '')), 0, 255)], $who);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('service_pay: ' . $e->getMessage());
            return $no('The payment could not be saved. Nothing was recorded. Please try again.');
        }
        $it = service_item($pdo, $kind, $id) ?? ['service' => $kind, 'student' => ''];
        activity_log($pdo, (string) $who['portal'], (int) $who['id'], (string) $who['name'], 'Service payment recorded', 'administration/service-payment.php',
            sprintf('%s #%d, %s: %s%s on %s, %s left', $it['service'], $id, $it['student'], fee_money($amount), $method !== '' ? ' ' . $method : '', $paidOn, fee_money($done['owed'])));
        return $done + ['ok' => true, 'again' => false, 'amount' => $amount, 'message' => fee_money($amount) . ' recorded. ' . ($done['owed'] > 0 ? fee_money($done['owed']) . ' is still to pay.' : 'It is paid in full.')];
    }

    /**
     * Cancels one payment ($ref as in service_history(); 'e': the part from before a history was kept) or 'all' of them. The rows stay, with who and why.
     * A family receipt that paid it says cancelled too.
     */
    function service_void(PDO $pdo, string $kind, int $id, string $ref, string $reason, array $who): array
    {
        $no = static fn(string $m): array => ['ok' => false, 'message' => $m];
        $reason = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $reason)), 0, 255);
        $name = mb_substr((string) $who['name'], 0, 150);
        if ($reason === '') {
            return $no('Say why this payment is being cancelled.');
        }
        if (!fee_service_table($kind) || !preg_match('/^(all|e|[pf]\d{1,10})$/D', $ref)) {
            return $no('That payment was not found.');
        }
        $chosen = static fn(array $h): array => array_values(array_filter($h['rows'], static fn($r) => $ref === 'all' ? empty($r['voided_at']) : $r['ref'] === $ref));
        try {
            fee_pay_ensure($pdo);
            $kept = service_pay_ensure($pdo);
            $m = service_row($pdo, $kind, $id);
            // The family payment first and then the service, as fee_family_void() locks them.
            $families = array_unique(array_filter(array_map('intval', array_column($m ? $chosen(service_history($pdo, $kind, $m)) : [], 'family_payment_id'))));
            sort($families);
            $pdo->beginTransaction();
            foreach ($families as $f) {
                $pdo->prepare('SELECT id FROM fee_family_payments WHERE id = ? FOR UPDATE')->execute([$f]);
            }
            $m = service_row($pdo, $kind, $id, true);
            if (!$m) {
                $pdo->rollBack();
                return $no('That sign-up no longer exists. It may have been removed.');
            }
            $h = service_history($pdo, $kind, $m);
            $list = $chosen($h);
            $earlier = in_array($ref, ['all', 'e'], true) ? max(0.0, $h['earlier']) : 0.0;
            $free = $ref === 'all' && service_state($m)['amount'] <= 0 && service_state($m)['settled'];
            if (!$free && ((!$list && $earlier <= 0.004) || ($list && $ref !== 'all' && !empty($list[0]['voided_at'])))) {
                $pdo->rollBack();
                return $no($list ? 'This payment is already cancelled.' : 'There is no payment to cancel any more.');
            }
            $at = date('Y-m-d H:i:s');
            foreach ($list as $r) {
                if ($r['ref'][0] === 'p') {
                    $pdo->prepare('UPDATE service_payments SET voided_at = ?, voided_by_name = ?, void_reason = ? WHERE id = ? AND voided_at IS NULL')->execute([$at, $name, $reason, (int) $r['id']]);
                }
                if ((int) $r['family_payment_id']) {
                    $pdo->prepare('UPDATE fee_family_payment_lines SET voided_at = ?, voided_by_name = ?, void_reason = ? WHERE family_payment_id = ? AND kind = ? AND item_id = ? AND voided_at IS NULL')
                        ->execute([$at, $name, $reason, (int) $r['family_payment_id'], $kind, $id]);
                }
            }
            if ($kept && $earlier > 0.004) { // from before a history was kept: written down now, so that the amount and date are not lost
                $pdo->prepare('INSERT INTO service_payments (kind, item_id, student_id, amount, paid_on, note, created_at, voided_at, voided_by_name, void_reason) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$kind, $id, (int) $m['student_id'], $earlier, service_paid_on($m), 'Recorded before payment history was kept', $at, $at, $name, $reason]);
            }
            $back = $earlier + array_sum(array_map(static fn($r) => (float) $r['amount'], $list));
            $done = service_take($pdo, $kind, $m, $ref === 'all' ? service_state($m)['paid'] : $back);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('service_void: ' . $e->getMessage());
            return $no('The payment could not be cancelled. Nothing was changed. Please try again.');
        }
        $it = service_item($pdo, $kind, $id) ?? ['service' => $kind, 'student' => ''];
        activity_log($pdo, (string) $who['portal'], (int) $who['id'], (string) $who['name'], 'Service payment cancelled', 'administration/service-payment.php',
            sprintf('%s #%d, %s: %s taken back. %s', $it['service'], $id, $it['student'], fee_money($back), $reason));
        return $done + ['ok' => true, 'amount' => $back, 'reason' => $reason, 'message' => 'Cancelled. ' . fee_money($done['owed']) . ' is to be paid now.'];
    }

    /** Tells the parents about a payment ($r of service_pay) or a cancelled one ($r of service_void). True when an email was sent. */
    function service_pay_tell(PDO $pdo, array $SCH, string $kind, int $id, array $r, bool $email): bool
    {
        try {
            if (!($it = service_item($pdo, $kind, $id)) || (int) $it['student_status'] !== 1) {
                return false;
            }
            $void = isset($r['reason']);
            $first = trim((string) $it['firstName']) ?: 'Your child';
            $left = $r['owed'] > 0 ? 'Still to pay: ' . fee_money($r['owed']) . '.' : 'It is paid in full.';
            fee_notice_parents($pdo, (int) $it['student_id'], null, $kind, $it['service'] . ($void ? ': payment cancelled' : ': payment received'),
                $first . ': ' . fee_money($r['amount']) . ($void ? ' was cancelled (' . mb_strimwidth($r['reason'], 0, 120, '...') . '). ' : ' received. ') . $left);
            if (!$email) {
                return false;
            }
            $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
            $what = $h($it['service'] . ($it['plan'] !== '' ? ' (' . $it['plan'] . ')' : '')) . ' of ' . $h($it['student']) . ', ' . $h(fee_term_words($it['session'] . '|' . $it['term']));
            $body = "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'></head><body><h2>" . ($void ? 'Payment entry cancelled' : 'Payment received') . '</h2><p>'
                . ($void ? 'The payment of ' . $h(fee_money($r['amount'])) . ' for ' . $what . ' was cancelled by the school.</p><p>Reason: ' . $h($r['reason'])
                    : 'Thank you. We have received ' . $h(fee_money($r['amount'])) . ' for ' . $what . '.') . '</p><p>' . $h($left) . '</p>'
                . "<p>You can follow <a href='" . $h(rtrim((string) $SCH['parent_portal_url'], '/')) . "/dashboard/$kind.php'>this link</a> to log in and see it.</p></body></html>";
            $sent = false;
            foreach (fee_parent_emails($pdo, (int) $it['student_id']) as $to) {
                $sent = app_mail($to, ($void ? 'Payment cancelled: ' : 'Payment received: ') . $it['service'], $body, 'From: ' . $SCH['mail_from'] . "\r\nContent-Type: text/html; charset=UTF-8\r\n") || $sent;
            }
            return $sent;
        } catch (Throwable $e) {
            error_log('service_pay_tell: ' . $e->getMessage());
            return false;
        }
    }

    /** The service as fee_receipt_render() takes an invoice, or null when nothing was paid. */
    function service_receipt(PDO $pdo, string $kind, int $id): ?array
    {
        $it = service_item($pdo, $kind, $id);
        if (!$it || $it['paid'] <= 0) {
            return null;
        }
        $h = service_history($pdo, $kind, $it);
        $live = array_values(array_filter($h['rows'], static fn($r) => empty($r['voided_at'])));
        return ['id' => $id, 'number' => ['breakfast' => 'BRK', 'lunch' => 'LUN', 'iep' => 'IEP', 'shadow' => 'SHD', 'shuttle' => 'SHT'][$kind] . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
            'invoice_ref' => '', 'type' => $it['service'], 'validity' => $it['plan'], 'amount' => $it['amount'], 'paid_amount' => $it['paid'], 'status' => $it['owed'] > 0 ? 'Part Payment' : 'Paid',
            'updated_on' => service_paid_on($it), 'session' => $it['session'], 'term' => $it['term'], 'student_id' => $it['student_id'], '_payments' => $live, '_charges' => []] + $it;
    }
}

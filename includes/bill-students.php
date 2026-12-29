<?php
/**
 * Bill one child or a few: a fee from General Fees, or a one-off item (an excursion, a damaged book).
 * Used by super-admin/administration/bill-students.php; fee_new_invoices_tell() also by create-invoices.php.
 *
 * A one-off item has fee_id 0 (as hostel invoices have: no General Fee has that number) and the validity
 * One-off, so it is never taken for another fee of the class.
 */

require_once __DIR__ . '/fee-ledger.php';
require_once __DIR__ . '/fee-totals.php';
require_once __DIR__ . '/invoice-cancel.php';
require_once __DIR__ . '/school-refs.php';

if (!function_exists('bill_students_plan')) {

    /** What these students were already charged in that term: ["student|fee name" => ['n' => live invoices, 'rows' => them, 'cancelled' => id or 0]]. */
    function bill_students_billed(PDO $pdo, array $students, string $year, int $term): array
    {
        $out = [];
        foreach (array_chunk($students, 500) as $ids) {
            $st = $pdo->prepare('SELECT i.id, i.student_id, i.type, i.amount, i.paid_amount, i.status, f.type AS type_now FROM fees_invoices i
                LEFT JOIN compulsory_fees f ON f.id = i.fee_id AND f.class_id = i.class_id
                WHERE i.session = ? AND i.term = ? AND i.student_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY i.id');
            $st->execute(array_merge([$year, $term], $ids));
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                // also under the name its fee has now, as Create invoices does
                foreach (array_unique([fee_name_key($r['type']), fee_name_key($r['type_now'] ?? $r['type'])]) as $name) {
                    $b = &$out[$r['student_id'] . '|' . $name];
                    $b ??= ['n' => 0, 'rows' => [], 'cancelled' => 0];
                    if (fee_invoice_cancelled($r)) {
                        $b['cancelled'] = (int) $r['id'];
                    } else {
                        $b['n']++;
                        $b['rows'][] = $r;
                    }
                    unset($b);
                }
            }
        }
        return $out;
    }

    /**
     * Who would get what. $what: ['fee' => name in General Fees] or ['item' => name, 'amount' => money].
     * One row per student: student_id, student, admission_no, class_id, class, fee_id, type, amount,
     * 'no' (why this one cannot be billed, or ''), 'n' (live invoices of that name already), 'rows' (them), 'cancelled' (id or 0),
     * 'general' (a one-off item with the name of a General Fee of the class).
     */
    function bill_students_plan(PDO $pdo, array $students, array $what, string $year, int $term): array
    {
        $col = [1 => 'first_term', 2 => 'second_term', 3 => 'third_term'][$term];
        $key = fee_name_key($what['fee'] ?? $what['item']);
        $fees = []; // class => the fee of that name; listed twice: the first, as in Create invoices
        foreach ($pdo->query("SELECT id, type, class_id, $col AS amount FROM compulsory_fees ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $f) {
            if (fee_name_key($f['type']) === $key) {
                $fees[(int) $f['class_id']] ??= $f;
            }
        }
        $billed = bill_students_billed($pdo, $students, $year, $term);
        $out = [];
        foreach (array_chunk($students, 500) as $ids) {
            $st = $pdo->prepare("SELECT s.id AS student_id, CONCAT_WS(' ', s.firstName, s.lastName) AS student, s.admission_no, s.class_id, c.class
                FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.status = 1 AND s.id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')');
            $st->execute($ids);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $s) {
                $f = $fees[(int) $s['class_id']] ?? null;
                $class = trim((string) $s['class']) ?: 'this class';
                $r = $s + ($billed[$s['student_id'] . '|' . $key] ?? ['n' => 0, 'rows' => [], 'cancelled' => 0]) + ['no' => '', 'general' => false];
                if (isset($what['fee'])) {
                    $r += ['fee_id' => (int) ($f['id'] ?? 0), 'type' => (string) ($f['type'] ?? $what['fee']), 'amount' => (float) ($f['amount'] ?? 0)];
                    $r['no'] = !$f ? 'General Fees has no ' . $what['fee'] . ' for ' . $class . '.'
                        : ($r['amount'] <= 0 ? $r['type'] . ' is ₦0 for ' . $class . ' in ' . fee_term_name($term) . '.' : '');
                } else {
                    $r += ['fee_id' => 0, 'type' => (string) $what['item'], 'amount' => (float) $what['amount']];
                    $r['general'] = $f !== null;
                }
                $out[] = $r;
            }
        }
        usort($out, static fn($a, $b) => strnatcasecmp((string) $a['class'], (string) $b['class']) ?: strcasecmp((string) $a['student'], (string) $b['student']));
        return $out;
    }

    /**
     * What the person saw for a student: how many invoices of that name there were, and the amount. Sent back with
     * the form: when it is not the same any more (someone else was quicker, or the button was pressed twice), that student is left out.
     */
    function bill_students_seen(array $row): string
    {
        return $row['student_id'] . ':' . (int) $row['n'] . ':' . number_format((float) $row['amount'], 2, '.', '');
    }

    /**
     * Make the invoices of the students in $seen (bill_students_seen). Returns ['made' => rows, 'left' => names]. Throws when nothing was saved.
     * For club fees: $may(row) says while the lock is held if this student is still to be billed, and $done(row, invoice id) runs in the same transaction.
     */
    function bill_students_run(PDO $pdo, array $seen, array $what, string $year, int $term, int $userId, string $userName, ?callable $may = null, ?callable $done = null): array
    {
        $want = [];
        foreach ($seen as $s) {
            $want[(int) $s] = (string) $s; // "12:0:5000.00" => 12
        }
        unset($want[0]);
        fee_ledger_ensure($pdo);
        if ((int) $pdo->query("SELECT GET_LOCK('rinda_create_invoices', 20)")->fetchColumn() !== 1) {
            throw new RuntimeException('Someone else is creating invoices right now. Try again in a minute.');
        }
        try {
            $made = $left = [];
            $found = $want ? bill_students_plan($pdo, array_keys($want), $what, $year, $term) : [];
            $ins = $pdo->prepare('INSERT INTO fees_invoices (fee_id, invoice_ref, student_id, class_id, type, amount, validity, session, term, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $pdo->beginTransaction();
            foreach ($found as $r) {
                if ($r['no'] !== '' || bill_students_seen($r) !== $want[(int) $r['student_id']] || ($may && !$may($r))) {
                    $left[] = trim((string) $r['student']);
                    continue;
                }
                $ins->execute([$r['fee_id'], new_invoice_ref($pdo), (int) $r['student_id'], (int) $r['class_id'], $r['type'], $r['amount'],
                    isset($what['fee']) ? 'Per Term' : 'One-off', $year, $term, $userId]);
                if ($done) {
                    $done($r, (int) $pdo->lastInsertId());
                }
                $made[] = $r;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('rinda_create_invoices')")->fetchColumn();
        }
        for ($i = count($found); $i < count($want); $i++) {
            $left[] = 'a student who is no longer active';
        }
        if ($made) {
            $names = array_map(static fn($r) => trim((string) $r['student']) . ' ' . fee_money($r['amount']), array_slice($made, 0, 12));
            activity_log($pdo, 'super-admin', $userId, $userName, 'Students billed', 'administration/bill-students.php',
                sprintf('%d %s (%s) for %s%s, %s %s: %s%s', count($made), count($made) === 1 ? 'invoice' : 'invoices', fee_money(array_sum(array_column($made, 'amount'))), $made[0]['type'],
                    isset($what['fee']) ? '' : ' (one-off)', fee_term_name($term), $year, implode(', ', $names), count($made) > 12 ? ' and ' . (count($made) - 12) . ' more' : ''));
        }
        return ['made' => $made, 'left' => $left];
    }

    /**
     * Tell the parents about new invoices: one notice (and email) per student, listing that student's new fees, and one
     * phone notice per parent. $byStudent: [student id => ['name' => ..., 'fees' => [[type, amount], ...]]].
     * The emails go out after the page has gone back to the browser, so a big batch doesn't hold it up.
     */
    function fee_new_invoices_tell(PDO $pdo, array $SCH, array $byStudent, string $year, int $term, bool $bell, bool $mail): void
    {
        $what = fee_term_name($term) . ' ' . $year;
        $nf = static fn(float $v) => '₦' . number_format($v, 2);
        if ($bell && $byStudent) {
            foreach ($byStudent as $sid => $b) {
                $sum = array_sum(array_column($b['fees'], 1));
                fee_notice_parents($pdo, $sid, null, 'invoice', 'New invoice: ' . $what,
                    fee_student_first($pdo, $sid) . ': ' . implode(', ', array_column($b['fees'], 0)) . '. Total ' . $nf($sum) . '.', false);
            }
            require_once __DIR__ . '/notices.php';
            fee_notice_phone($pdo, notice_parents($pdo, array_keys($byStudent)), 'invoice'); // once for each parent
        }
        if (!$mail || !$byStudent) {
            return;
        }
        register_shutdown_function(static function () use ($pdo, $SCH, $byStudent, $what, $nf) {
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }
            @ignore_user_abort(true);
            @set_time_limit(0);
            $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
            $headers = 'From: ' . $SCH['mail_from'] . "\r\nContent-Type: text/html; charset=UTF-8\r\n";
            foreach ($byStudent as $sid => $b) {
                try {
                    $emails = fee_parent_emails($pdo, $sid);
                    if (!$emails) {
                        continue;
                    }
                    $rows = '';
                    foreach ($b['fees'] as [$type, $amt]) {
                        $rows .= '<tr><td style="padding:4px 12px 4px 0">' . $h($type) . '</td><td style="padding:4px 0;text-align:right">' . $nf($amt) . '</td></tr>';
                    }
                    $sum = array_sum(array_column($b['fees'], 1));
                    $body = "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'></head><body>
                        <h2>New invoice: " . $h($what) . "</h2>
                        <p>The school fees for " . $h($b['name']) . " for " . $h($what) . " are now ready.</p>
                        <table>$rows<tr><td style='padding:4px 12px 4px 0'><strong>Total</strong></td><td style='padding:4px 0;text-align:right'><strong>" . $nf($sum) . "</strong></td></tr></table>
                        <p>Please pay to " . $h($SCH['bank_sentence']) . ".</p>
                        <p>You can follow <a href='" . $h($SCH['parent_portal_url']) . "/dashboard/invoices.php'>this link</a> to log in and view all invoices.</p>
                        </body></html>";
                    foreach ($emails as $email) {
                        app_mail($email, 'New invoice: ' . $what, $body, $headers);
                    }
                } catch (Throwable $e) {
                    error_log('new invoices email: ' . $e->getMessage());
                }
            }
        });
    }
}

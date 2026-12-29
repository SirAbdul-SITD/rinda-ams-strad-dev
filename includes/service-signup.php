<?php
/**
 * Sign-ups for school services that a parent made: a parent may take back their own one on the same day, while nothing was paid.
 * One table, service_parent_signups, says which sign-ups a parent made; a sign-up by the office is not in it. A sign-up that was
 * taken back stays in it with the time. The places that save a sign-up call service_signup_note().
 */
require_once __DIR__ . '/service-pay.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('service_signup_ensure')) {
    /** Makes the table. Never inside a transaction: making a table would save half of it. */
    function service_signup_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS service_parent_signups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kind VARCHAR(20) NOT NULL,
            item_id INT NOT NULL,
            student_id INT NOT NULL,
            parent_id INT NOT NULL,
            details TEXT NULL,
            created_at DATETIME NOT NULL,
            cancelled_at DATETIME NULL,
            KEY idx_service_parent_signups_item (kind, item_id),
            KEY idx_service_parent_signups_parent (parent_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $done = true;
    }

    /** A parent has just signed a child up. When this cannot be written the sign-up still stands; only the office can take it back then. */
    function service_signup_note(PDO $pdo, string $kind, int $itemId, int $studentId, int $parentId, ?array $details = null): void
    {
        try {
            service_signup_ensure($pdo);
            $pdo->prepare('INSERT INTO service_parent_signups (kind, item_id, student_id, parent_id, details, created_at) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$kind, $itemId, $studentId, $parentId, $details === null ? null : json_encode($details), date('Y-m-d H:i:s')]);
        } catch (Throwable $e) {
            error_log('service_signup_note: ' . $e->getMessage());
        }
    }

    /**
     * The sign-ups of today that this parent made and may still take back, of their own children: rows with
     * kind, item_id, student_id, student, what (plan or class) and amount. $kind: one service, or all of them.
     */
    function service_signup_mine(PDO $pdo, int $parentId, string $kind = ''): array
    {
        try {
            $st = $pdo->prepare("SELECT g.*, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS student FROM service_parent_signups g INNER JOIN students s ON s.id = g.student_id AND s.status = 1
                WHERE g.parent_id = ? AND g.cancelled_at IS NULL AND g.created_at >= ? AND EXISTS (SELECT 1 FROM parent_student p WHERE p.parent_id = g.parent_id AND p.student_id = g.student_id AND p.status = 1) ORDER BY g.id");
            $st->execute([$parentId, date('Y-m-d') . ' 00:00:00']);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { // else no parent has signed up since this table is there
                error_log('service_signup_mine: ' . $e->getMessage());
            }
            return [];
        }
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $g) {
            if ($kind !== '' && $g['kind'] !== $kind) {
                continue;
            }
            try {
                [$why, $what, $amount] = $g['kind'] === 'islamiyyah' ? service_signup_islamiyyah($pdo, $g) : service_signup_plain($pdo, $g);
            } catch (Throwable $e) {
                error_log('service_signup_mine: ' . $e->getMessage());
                continue;
            }
            if ($why === '') {
                $out[] = ['what' => $what, 'amount' => $amount] + $g;
            }
        }
        return $out;
    }

    /** [why it can no longer be taken back or '', plan, price] of breakfast, lunch, shuttle, IEP and shadow teacher. */
    function service_signup_plain(PDO $pdo, array $g): array
    {
        $it = service_item($pdo, $g['kind'], (int) $g['item_id']);
        if (!$it || (int) $it['student_id'] !== (int) $g['student_id'] || (int) $it['parent_id'] !== (int) $g['parent_id']) {
            return ['It is no longer there. The school may have changed it.', '', 0.0];
        }
        if ($it['paid'] > 0 || $it['settled'] || service_history($pdo, $g['kind'], $it)['rows']) {
            return ['The school has already recorded a payment for it. Please ask the school.', $it['plan'], $it['amount']];
        }
        if (service_signup_slip($pdo, $g, [$g['kind'] . '-' . (int) $g['item_id']])) {
            return ['You sent the school a payment slip that may be for it. Please ask the school.', $it['plan'], $it['amount']];
        }
        return ['', $it['plan'], $it['amount']];
    }

    /** Is a slip waiting at the office that names one of these fees (lunch-5, invoice-12), or that this parent sent since without naming any? */
    function service_signup_slip(PDO $pdo, array $g, array $fees): bool
    {
        try {
            $st = $pdo->prepare("SELECT parent_id, fees, created_at FROM fee_payment_slips WHERE status = 'waiting'");
            $st->execute();
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { // else nobody ever sent one
                throw $e;
            }
            return false;
        }
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $named = json_decode((string) $s['fees'], true);
            if ($named ? array_intersect((array) $named, $fees) : (int) $s['parent_id'] === (int) $g['parent_id'] && (string) $s['created_at'] >= (string) $g['created_at']) {
                return true;
            }
        }
        return false;
    }

    /** The same for Islamiyyah, which is charged with ordinary invoices. */
    function service_signup_islamiyyah(PDO $pdo, array $g): array
    {
        require_once __DIR__ . '/invoice-cancel.php';
        $d = json_decode((string) $g['details'], true);
        $ids = invoice_cancel_ids(is_array($d) ? ($d['invoices'] ?? []) : []);
        $all = $ids ? invoice_cancel_load($pdo, $ids) : [];
        $what = (string) (reset($all)['class'] ?? '');
        $sum = (float) array_sum(array_column($all, 'amount'));
        if (!$ids || count($all) !== count($ids)) {
            return ['It is no longer there. The school may have changed it.', $what, $sum];
        }
        foreach ($all as $i) {
            $problem = invoice_cancel_problem($i);
            if ($problem !== '' || (int) $i['student_id'] !== (int) $g['student_id'] || (string) $i['status'] !== 'Unpaid') {
                return ['The school has already changed or recorded something for it. Please ask the school.', $what, $sum];
            }
        }
        if (service_signup_slip($pdo, $g, array_map(static fn($id) => 'invoice-' . $id, $ids))) {
            return ['You sent the school a payment slip that may be for it. Please ask the school.', $what, $sum];
        }
        return ['', $what, $sum];
    }

    /**
     * The parent takes back a sign-up of today ($signupId of service_signup_mine()).
     * The sign-up is taken off the list of the service, as "Remove" does in the office; the invoices of Islamiyyah are cancelled and stay on the list of cancelled ones.
     */
    function service_signup_cancel(PDO $pdo, int $signupId, int $parentId, string $parentName): array
    {
        $no = static fn(string $m): array => ['ok' => false, 'message' => $m];
        $gone = 'This sign-up can no longer be cancelled here. A sign-up can only be cancelled by the parent who made it, on the same day. Please ask the school.';
        $lock = null;
        try {
            require_once __DIR__ . '/invoice-cancel.php';
            service_signup_ensure($pdo);
            service_pay_ensure($pdo);
            fee_ledger_ensure($pdo);
            invoice_cancel_ensure($pdo);
            $st = $pdo->prepare('SELECT * FROM service_parent_signups WHERE id = ? AND parent_id = ?');
            $st->execute([$signupId, $parentId]);
            $g = $st->fetch(PDO::FETCH_ASSOC);
            if (!$g) {
                return $no($gone);
            }
            $isl = $g['kind'] === 'islamiyyah';
            // The lock of signing up, so that the office and the parent do not work on one child at the same time.
            if ($isl) {
                $st = $pdo->prepare('SELECT GET_LOCK(?, 10)');
                $st->execute(['isl_enrol_' . $g['student_id']]);
                $lock = (int) $st->fetchColumn() === 1;
            } else {
                $lock = service_lock($pdo, (int) $g['student_id']);
            }
            if (!$lock) {
                return $no('Please try again in a moment.');
            }
            $pdo->beginTransaction();
            $stop = static function (string $m) use ($pdo, $no): array {
                $pdo->rollBack();
                return $no($m);
            };
            $st = $pdo->prepare('SELECT * FROM service_parent_signups WHERE id = ? FOR UPDATE');
            $st->execute([$signupId]);
            $g = $st->fetch(PDO::FETCH_ASSOC);
            if ($g['cancelled_at'] !== null) {
                return $stop('This sign-up is already cancelled.');
            }
            // Everything is locked before the first ordinary read: that one fixes what this transaction sees, also of a payment saved while it waited.
            $d = $isl ? (json_decode((string) $g['details'], true) ?: []) : [];
            $ids = invoice_cancel_ids($d['invoices'] ?? []);
            sort($ids);
            if ($ids) {
                $pdo->prepare('SELECT id FROM fees_invoices WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id FOR UPDATE')->execute($ids);
            }
            if (!$isl) {
                service_row($pdo, $g['kind'], (int) $g['item_id'], true);
            }
            $st = $pdo->prepare('SELECT 1 FROM parent_student p INNER JOIN students s ON s.id = p.student_id AND s.status = 1 WHERE p.parent_id = ? AND p.student_id = ? AND p.status = 1 LIMIT 1');
            $st->execute([$parentId, (int) $g['student_id']]);
            if (substr((string) $g['created_at'], 0, 10) !== date('Y-m-d') || !$st->fetchColumn()) {
                return $stop($gone);
            }
            $at = date('Y-m-d H:i:s');
            if ($isl) {
                [$why, $what, $amount] = service_signup_islamiyyah($pdo, $g);
                if ($why !== '') {
                    return $stop($why);
                }
                // As invoice_cancel_run() does it, but all of them or none
                $keep = $pdo->prepare('INSERT INTO fee_invoice_cancellations (invoice_id, amount_before, status_before, reason, parents_told, cancelled_by, cancelled_by_name, cancelled_at)
                    SELECT id, amount, status, ?, 0, NULL, ?, ? FROM fees_invoices WHERE id = ?');
                $set = $pdo->prepare("UPDATE fees_invoices SET amount = 0, status = 'Cancelled' WHERE id = ?");
                foreach ($ids as $id) {
                    $keep->execute(['Cancelled by the parent on the day of the sign-up', mb_substr($parentName . ' (parent)', 0, 150), $at, $id]);
                    $set->execute([$id]);
                }
                // The second class goes back to what it was, unless the school changed it meanwhile.
                if (!empty($d['second_set'])) {
                    $pdo->prepare('UPDATE students SET `2ndClass_id` = ?, multiClass = ? WHERE id = ? AND `2ndClass_id` = ?')
                        ->execute([$d['second_before'] ?? null, $d['multi_before'] ?? 0, (int) $g['student_id'], (int) $d['class']]);
                }
                $pdo->prepare('DELETE FROM islamiyyah_members WHERE id = ? AND student_id = ?')->execute([(int) $g['item_id'], (int) $g['student_id']]);
                $name = 'Islamiyyah';
            } else {
                [$why, $what, $amount] = service_signup_plain($pdo, $g);
                if ($why !== '') {
                    return $stop($why);
                }
                $pdo->prepare('DELETE FROM `' . fee_service_table($g['kind'])[0] . '` WHERE id = ?')->execute([(int) $g['item_id']]);
                $name = service_pay_names()[$g['kind']];
            }
            $pdo->prepare('UPDATE service_parent_signups SET cancelled_at = ? WHERE id = ?')->execute([$at, $signupId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('service_signup_cancel: ' . $e->getMessage());
            return $no('The sign-up could not be cancelled. Nothing was changed. Please try again.');
        } finally {
            if ($lock) {
                if ($isl) {
                    $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute(['isl_enrol_' . $g['student_id']]);
                } else {
                    service_lock($pdo, (int) $g['student_id'], false);
                }
            }
        }
        $st = $pdo->prepare("SELECT TRIM(CONCAT(firstName, ' ', lastName)) FROM students WHERE id = ?");
        $st->execute([(int) $g['student_id']]);
        $child = (string) $st->fetchColumn();
        activity_log($pdo, 'parent', $parentId, $parentName, 'Service sign-up cancelled', 'dashboard/cancel-signup.php',
            sprintf('%s of %s%s, %s, signed up by the same parent on %s. Nothing had been paid.', $name, $child, $what !== '' ? " ($what)" : '', fee_money($amount), $g['created_at']));
        require_once __DIR__ . '/notices.php';
        // A learning support plan or support teacher says something about the child: open the page to see who.
        notice_owners($pdo, 'service_new', 'Sign-up cancelled by a parent', [(in_array($g['kind'], ['iep', 'shadow'], true) ? 'A child' : $child) . " is no longer signed up for $name. Nothing had been paid.",
            'A parent cancelled a sign-up for a school service.'], 'administration/' . $g['kind'] . '-membership.php', $g['kind'] . '-off' . $signupId);
        return ['ok' => true, 'kind' => $g['kind'], 'student_id' => (int) $g['student_id'], 'message' => "$child is no longer signed up for $name. There is nothing to pay for it."];
    }
}

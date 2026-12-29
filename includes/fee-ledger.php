<?php
/**
 * Fee invoice ledger: payment history and extra charges for fees_invoices.
 *
 * fees_invoices is the school's live history and its columns are never changed
 * here. These two tables sit beside it:
 *   fee_payments         one row per payment (instalment) towards an invoice.
 *                        A wrong entry is voided (kept, marked void), never deleted.
 *   fee_invoice_charges  one row per change to what is owed: an extra charge (positive
 *                        added_amount) or a discount (negative), keeping the
 *                        amount the invoice had before, the reason and who did it.
 *   parent_fee_notices   one row per parent per fee event (payment received or
 *                        cancelled, discount, extra charge, status corrected, new
 *                        invoice), shown in the parent portal bell until read.
 * fees_invoices.paid_amount / amount stay the totals every other page reads.
 */

require_once __DIR__ . '/table-make.php';

if (!function_exists('fee_ledger_ensure')) {

    function fee_ledger_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS fee_payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_id INT NOT NULL,
            amount DECIMAL(14,2) NOT NULL,
            method VARCHAR(30) NOT NULL DEFAULT '',
            paid_on DATE NOT NULL,
            reference VARCHAR(100) NOT NULL DEFAULT '',
            note VARCHAR(255) NOT NULL DEFAULT '',
            recorded_by INT NULL,
            recorded_by_name VARCHAR(150) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            voided_at DATETIME NULL,
            voided_by_name VARCHAR(150) NULL,
            void_reason VARCHAR(255) NULL,
            KEY idx_fee_payments_invoice (invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS fee_invoice_charges (
            id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_id INT NOT NULL,
            amount_before DECIMAL(14,2) NOT NULL,
            added_amount DECIMAL(14,2) NOT NULL,
            reason VARCHAR(255) NOT NULL DEFAULT '',
            added_by INT NULL,
            added_by_name VARCHAR(150) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_fee_invoice_charges_invoice (invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS parent_fee_notices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            parent_id INT NOT NULL,
            student_id INT NOT NULL,
            invoice_id INT NULL,
            kind VARCHAR(20) NOT NULL DEFAULT '',
            title VARCHAR(150) NOT NULL DEFAULT '',
            body VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            read_at DATETIME NULL,
            KEY idx_parent_fee_notices_parent (parent_id, read_at),
            KEY idx_parent_fee_notices_student (student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $done = true;
    }

    function fee_payment_methods(): array
    {
        return ['Bank transfer', 'Cash', 'POS', 'Cheque', 'Online', 'Other'];
    }

    function fee_term_name(int $term): string
    {
        return [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$term] ?? ($term > 0 ? 'Term ' . $term : 'No term chosen yet');
    }

    /** Payments for one invoice, oldest first (voided ones included, flagged). */
    function fee_payments_for(PDO $pdo, int $invoiceId): array
    {
        fee_ledger_ensure($pdo);
        $st = $pdo->prepare('SELECT * FROM fee_payments WHERE invoice_id = ? ORDER BY paid_on, id');
        $st->execute([$invoiceId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    function fee_charges_for(PDO $pdo, int $invoiceId): array
    {
        fee_ledger_ensure($pdo);
        $st = $pdo->prepare('SELECT * FROM fee_invoice_charges WHERE invoice_id = ? ORDER BY id');
        $st->execute([$invoiceId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Amount the invoice had before any extra charge was added. */
    function fee_original_amount(array $invoice, array $charges): float
    {
        return $charges ? (float) $charges[0]['amount_before'] : (float) $invoice['amount'];
    }

    /**
     * Total of payments that are not voided. The invoice's paid_amount can be
     * higher when money was recorded before payment history was kept (or set
     * with Change status); that part is shown as an earlier payment.
     */
    function fee_payments_total(array $payments): float
    {
        $t = 0.0;
        foreach ($payments as $p) {
            if (empty($p['voided_at'])) {
                $t += (float) $p['amount'];
            }
        }
        return round($t, 2);
    }

    /**
     * Status that follows from the totals. An invoice that had a discount and
     * is now fully paid is "Paid (Discounted)".
     */
    function fee_status_for(float $amount, float $paid, string $current, bool $discounted = false): string
    {
        if ($paid + 0.004 >= $amount && ($paid > 0.004 || $discounted)) {
            return ($discounted || $current === 'Paid (Discounted)') ? 'Paid (Discounted)' : 'Paid';
        }
        if ($paid <= 0.004) {
            return 'Unpaid';
        }
        return $current === 'Paid (Discounted)' ? $current : 'Part Payment';
    }

    /** True when a discount (a negative adjustment) has been given on the invoice. */
    function fee_invoice_discounted(PDO $pdo, int $invoiceId): bool
    {
        fee_ledger_ensure($pdo);
        $st = $pdo->prepare('SELECT 1 FROM fee_invoice_charges WHERE invoice_id = ? AND added_amount < 0 LIMIT 1');
        $st->execute([$invoiceId]);
        return (bool) $st->fetchColumn();
    }

    /** Emails of a student's active parents. */
    function fee_parent_emails(PDO $pdo, int $studentId): array
    {
        $st = $pdo->prepare('SELECT p.email FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id
            WHERE ps.student_id = ? AND ps.status = 1 AND COALESCE(p.status, 1) = 1');
        $st->execute([$studentId]);
        return array_values(array_unique(array_filter(array_column($st->fetchAll(PDO::FETCH_ASSOC), 'email'),
            fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
    }

    /**
     * Put a fee notice in the bell of every active parent of the student.
     * Best effort: a failure here never stops the fee change itself.
     * $kind: payment | void | discount | charge | status | invoice | cancelled | restored | reminder | hostel
     *        | a service (breakfast, lunch, shuttle, iep, shadow)
     * $phone false: only the bell. A run over many students calls fee_notice_phone() once at the end.
     */
    function fee_notice_parents(PDO $pdo, int $studentId, ?int $invoiceId, string $kind, string $title, string $body, bool $phone = true): int
    {
        if ($studentId <= 0) {
            return 0;
        }
        try {
            fee_ledger_ensure($pdo);
            $st = $pdo->prepare('SELECT DISTINCT ps.parent_id FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id
                INNER JOIN students s ON s.id = ps.student_id AND s.status = 1
                WHERE ps.student_id = ? AND ps.status = 1 AND COALESCE(p.status, 1) = 1');
            $st->execute([$studentId]);
            $ins = $pdo->prepare('INSERT INTO parent_fee_notices (parent_id, student_id, invoice_id, kind, title, body) VALUES (?, ?, ?, ?, ?, ?)');
            $n = 0;
            $to = $st->fetchAll(PDO::FETCH_COLUMN);
            foreach ($to as $pid) {
                $ins->execute([(int) $pid, $studentId, $invoiceId, mb_substr($kind, 0, 20), mb_substr($title, 0, 150), mb_substr($body, 0, 255)]);
                $n++;
            }
            if ($phone) {
                $url = 'dashboard/invoice.php?child=' . $studentId;
                if ($kind === 'hostel') { // no page of its own: the child's page
                    $st = $pdo->prepare('SELECT admission_no FROM students WHERE id = ?');
                    $st->execute([$studentId]);
                    $url = 'dashboard/student.php?admission_no=' . rawurlencode((string) $st->fetchColumn());
                }
                fee_notice_phone($pdo, $to, $kind, $url);
            }
            return $n;
        } catch (Throwable $e) {
            error_log('fee_notice_parents: ' . $e->getMessage());
            return 0;
        }
    }

    /** The phone half of a fee notice: never says which service, how much or which child. */
    function fee_notice_phone(PDO $pdo, array $parentIds, string $kind, string $url = 'dashboard/invoices.php'): void
    {
        require_once __DIR__ . '/push.php';
        if (in_array($kind, ['breakfast', 'lunch', 'shuttle', 'iep', 'shadow'], true)) {
            push_note($pdo, 'parent', $parentIds, 'School service', 'There is news about a school service. Open the app to see it.', 'dashboard/' . $kind . '.php', 'service', 'service');
        } elseif ($kind === 'hostel') {
            push_note($pdo, 'parent', $parentIds, 'School hostel', 'There is news from the hostel. Open the app to see it.', $url, 'hostel', 'service');
        } else {
            [$title, $text] = ['invoice' => ['New school fees', 'New invoices are ready. Open the app to see them.'],
                'cancelled' => ['School fees', 'An invoice was cancelled. Open the app to see your fees.'],
                'reminder' => ['Fee reminder', 'Please open the app to see your fees.']][$kind] ?? ['School fees', 'There is an update on your fees. Open the app to see it.'];
            push_note($pdo, 'parent', $parentIds, $title, $text, $url, 'fees', 'fees');
        }
    }

    /** First name of a student for short notice titles. */
    function fee_student_first(PDO $pdo, int $studentId): string
    {
        $st = $pdo->prepare('SELECT firstName FROM students WHERE id = ?');
        $st->execute([$studentId]);
        return trim((string) ($st->fetchColumn() ?: '')) ?: 'Your child';
    }
}

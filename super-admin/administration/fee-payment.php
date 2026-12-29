<?php
// Administration > Invoices > invoice page: record a payment, void a payment
// recorded by mistake, give a discount or add an extra charge. Payments are never deleted; a voided payment
// stays in the history with who voided it and why.
// Each change also updates the invoice's paid amount and status (one invoice, by id).
declare(strict_types=1);

require '../settings.php';
require_once __DIR__ . '/../../includes/fee-ledger.php';
require_once __DIR__ . '/../../includes/fee-totals.php';
header('Content-Type: application/json');

function pay_respond(bool $ok, string $message): void
{
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    pay_respond(false, 'Your session expired. Reload the page and try again.');
}

$action = (string) ($_POST['action'] ?? '');
$n = fn(float $v) => '₦' . number_format($v, 2);
fee_ledger_ensure($pdo);

$loadInvoice = function (int $id) use ($pdo): ?array {
    $st = $pdo->prepare("SELECT i.id, i.invoice_ref, i.student_id, i.type, i.amount, i.paid_amount, i.status, i.session, i.term,
            CONCAT(s.firstName, ' ', s.lastName) AS student
        FROM fees_invoices i LEFT JOIN students s ON s.id = i.student_id WHERE i.id = ? FOR UPDATE");
    $st->execute([$id]);
    $inv = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($inv && fee_invoice_cancelled($inv)) {
        $pdo->rollBack();
        pay_respond(false, 'This invoice was cancelled. Undo that first, on the invoice page.');
    }
    return $inv;
};

if ($action === 'record') {
    $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
    $raw = trim(str_replace(',', '', (string) ($_POST['amount'] ?? '')));
    if ($raw === '' || !is_numeric($raw) || (float) $raw <= 0) {
        pay_respond(false, 'Enter the amount received.');
    }
    $amount = round((float) $raw, 2);
    $method = (string) ($_POST['method'] ?? '');
    if (!in_array($method, fee_payment_methods(), true)) {
        pay_respond(false, 'Choose how it was paid.');
    }
    $paidOn = (string) ($_POST['paid_on'] ?? '');
    $d = DateTime::createFromFormat('!Y-m-d', $paidOn);
    if (!$d || $d->format('Y-m-d') !== $paidOn || $paidOn > date('Y-m-d')) {
        pay_respond(false, 'Enter the date it was paid (not in the future).');
    }
    $reference = mb_substr(trim((string) ($_POST['reference'] ?? '')), 0, 100);
    $note = mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 255);

    try {
        $pdo->beginTransaction();
        $inv = $loadInvoice($invoiceId);
        if (!$inv) {
            $pdo->rollBack();
            pay_respond(false, 'Invoice not found.');
        }
        $total = (float) $inv['amount'];
        $oldPaid = fee_invoice_paid($inv);
        $balance = fee_invoice_owed($inv);
        if ($balance <= 0) {
            $pdo->rollBack();
            pay_respond(false, 'This invoice has no balance left to pay.');
        }
        if ($amount > $balance + 0.004) {
            $pdo->rollBack();
            pay_respond(false, 'That is more than the balance of ' . $n($balance) . '.');
        }
        $newPaid = round($oldPaid + $amount, 2);
        $newStatus = fee_status_for($total, $newPaid, (string) $inv['status'], fee_invoice_discounted($pdo, $invoiceId));
        $pdo->prepare('INSERT INTO fee_payments (invoice_id, amount, method, paid_on, reference, note, recorded_by, recorded_by_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$invoiceId, $amount, $method, $paidOn, $reference, $note, (int) $user_id, (string) $full_name]);
        $pdo->prepare('UPDATE fees_invoices SET paid_amount = ?, status = ?, updated_by = ? WHERE id = ?')
            ->execute([$newPaid, $newStatus, (int) $user_id, $invoiceId]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('fee-payment record: ' . $e->getMessage());
        pay_respond(false, 'Could not save the payment.');
    }

    activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Fee payment recorded', 'administration/invoices.php',
        sprintf('%s %s on %s for invoice #%d (%s) %s, %s %s, %s. Paid now %s of %s, status %s -> %s',
            $n($amount), $method, $paidOn, $invoiceId, (string) $inv['invoice_ref'], (string) ($inv['student'] ?? ''), (string) $inv['type'],
            fee_term_name((int) $inv['term']), (string) $inv['session'], $n($newPaid), $n($total), (string) $inv['status'], $newStatus));

    $left = max(0, $total - $newPaid);
    // Shown at the top of the invoice page when it loads again.
    $_SESSION['payment_flash'] = ['invoice' => $invoiceId, 'text' => $n($amount) . ' recorded. ' . ($left > 0 ? 'Balance ' . $n($left) . '.' : 'This invoice is now fully paid.')];
    fee_notice_parents($pdo, (int) $inv['student_id'], $invoiceId, 'payment',
        'Payment of ' . $n($amount) . ' received',
        fee_student_first($pdo, (int) $inv['student_id']) . ', ' . $inv['type'] . ' (' . fee_term_name((int) $inv['term']) . ' ' . $inv['session'] . '). '
            . ($left > 0 ? 'Balance ' . $n($left) . '.' : 'Fully paid.'));
    if (!empty($_POST['notify'])) {
        try {
            $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
            $what = $h($inv['type']) . ' for ' . $h($inv['student'] ?? 'your child') . ', ' . $h(fee_term_name((int) $inv['term'])) . ' ' . $h($inv['session']);
            $body = "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'></head><body>
                <h2>Payment received</h2>
                <p>Thank you. We have received " . $n($amount) . " towards $what on " . $h(date('j M Y', strtotime($paidOn))) . ".</p>
                <p>" . ($left > 0 ? 'The balance still to pay is <strong>' . $n($left) . '</strong>.' : 'This invoice is now fully paid.') . "</p>
                <p>Invoice reference: " . $h($inv['invoice_ref']) . "</p>
                <p>You can follow <a href='" . $h($SCH['parent_portal_url']) . "/dashboard/invoice.php'>this link</a> to log in and view all invoices.</p>
                </body></html>";
            $headers = 'From: ' . $SCH['mail_from'] . "\r\nContent-Type: text/html; charset=UTF-8\r\n";
            foreach (fee_parent_emails($pdo, (int) $inv['student_id']) as $email) {
                app_mail($email, 'Payment received: ' . $inv['type'], $body, $headers);
            }
        } catch (Throwable $e) {
            error_log('fee-payment email: ' . $e->getMessage());
        }
    }
    pay_respond(true, 'Payment of ' . $n($amount) . ' recorded. Status: ' . $newStatus . '.');
}

if ($action === 'void') {
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $reason = mb_substr(trim((string) ($_POST['reason'] ?? '')), 0, 255);
    if ($reason === '') {
        pay_respond(false, 'Say why this payment is being voided.');
    }
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM fee_payments WHERE id = ? FOR UPDATE');
        $st->execute([$paymentId]);
        $pay = $st->fetch(PDO::FETCH_ASSOC);
        if (!$pay || !empty($pay['voided_at'])) {
            $pdo->rollBack();
            pay_respond(false, $pay ? 'That payment is already voided.' : 'Payment not found.');
        }
        $inv = $loadInvoice((int) $pay['invoice_id']);
        if (!$inv) {
            $pdo->rollBack();
            pay_respond(false, 'Invoice not found.');
        }
        $total = (float) $inv['amount'];
        $oldPaid = fee_invoice_paid($inv);
        $newPaid = max(0, round($oldPaid - (float) $pay['amount'], 2));
        // Not the old status: a discounted invoice whose payment is cancelled is owed again, so it must
        // not stay "Paid (Discounted)" (every page counts that as settled).
        $newStatus = fee_status_for($total, $newPaid, '', $inv['status'] === 'Paid (Discounted)' || fee_invoice_discounted($pdo, (int) $inv['id']));
        $pdo->prepare('UPDATE fee_payments SET voided_at = NOW(), voided_by_name = ?, void_reason = ? WHERE id = ?')
            ->execute([(string) $full_name, $reason, $paymentId]);
        $pdo->prepare('UPDATE fees_invoices SET paid_amount = ?, status = ?, updated_by = ? WHERE id = ?')
            ->execute([$newPaid, $newStatus, (int) $user_id, (int) $inv['id']]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('fee-payment void: ' . $e->getMessage());
        pay_respond(false, 'Could not void the payment.');
    }
    activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Fee payment voided', 'administration/invoices.php',
        sprintf('Voided %s paid on %s for invoice #%d (%s) %s, %s: %s. Paid now %s of %s, status %s -> %s',
            $n((float) $pay['amount']), (string) $pay['paid_on'], (int) $inv['id'], (string) $inv['invoice_ref'], (string) ($inv['student'] ?? ''),
            (string) $inv['type'], $reason, $n($newPaid), $n($total), (string) $inv['status'], $newStatus));
    $left = max(0, $total - $newPaid);
    $first = fee_student_first($pdo, (int) $inv['student_id']);
    fee_notice_parents($pdo, (int) $inv['student_id'], (int) $inv['id'], 'void',
        'Payment of ' . $n((float) $pay['amount']) . ' cancelled',
        $first . ', ' . $inv['type'] . ': ' . $reason . '. Balance now ' . $n($left) . '.');
    if (!empty($_POST['notify'])) {
        try {
            $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
            $what = $h($inv['type']) . ' for ' . $h($inv['student'] ?? 'your child') . ', ' . $h(fee_term_name((int) $inv['term'])) . ' ' . $h($inv['session']);
            $body = "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'></head><body>
                <h2>Payment entry cancelled</h2>
                <p>The payment of " . $n((float) $pay['amount']) . " recorded on " . $h(date('j M Y', strtotime((string) $pay['paid_on']))) . " towards $what has been cancelled by the school.</p>
                <p>Reason: " . $h($reason) . "</p>
                <p>" . ($left > 0 ? 'The balance to pay is now <strong>' . $n($left) . '</strong>. If you believe you have paid, please contact the school with your payment proof.' : 'Nothing more is owed on this invoice.') . "</p>
                <p>Invoice reference: " . $h($inv['invoice_ref']) . "</p>
                <p>You can follow <a href='" . $h($SCH['parent_portal_url']) . "/dashboard/invoice.php'>this link</a> to log in and view all invoices.</p>
                </body></html>";
            $headers = 'From: ' . $SCH['mail_from'] . "\r\nContent-Type: text/html; charset=UTF-8\r\n";
            foreach (fee_parent_emails($pdo, (int) $inv['student_id']) as $email) {
                app_mail($email, 'Payment cancelled: ' . $inv['type'], $body, $headers);
            }
        } catch (Throwable $e) {
            error_log('fee-payment email: ' . $e->getMessage());
        }
    }
    pay_respond(true, 'Payment voided. Status: ' . $newStatus . '.' . ($inv['status'] === 'Paid (Discounted)' && $left > 0 && !fee_invoice_discounted($pdo, (int) $inv['id']) // an old record: the discount itself was never stored
        ? ' This invoice had been settled with a discount and now has ' . $n($left) . ' to pay. If the discount still stands, enter it again.' : ''));
}

if ($action === 'discount' || $action === 'charge') {
    // Change what is owed: a discount lowers the invoice, an extra charge raises it.
    // The amount before the change, the reason and who did it are kept.
    $isDiscount = $action === 'discount';
    $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
    $raw = trim(str_replace(',', '', (string) ($_POST['amount'] ?? '')));
    if ($raw === '' || !is_numeric($raw) || (float) $raw <= 0) {
        pay_respond(false, $isDiscount ? 'Enter the discount amount.' : 'Enter the extra amount to charge.');
    }
    $change = round((float) $raw, 2);
    $reason = mb_substr(trim((string) ($_POST['reason'] ?? '')), 0, 255);
    if ($reason === '') {
        pay_respond(false, $isDiscount ? 'Say why the discount is given (e.g. sibling discount, approved by the head).' : 'Say what the extra charge is for.');
    }
    try {
        $pdo->beginTransaction();
        $inv = $loadInvoice($invoiceId);
        if (!$inv) {
            $pdo->rollBack();
            pay_respond(false, 'Invoice not found.');
        }
        $total = (float) $inv['amount'];
        $paid = fee_invoice_paid($inv);
        $balance = fee_invoice_owed($inv);
        if (!$isDiscount && fee_invoice_settled($inv) && $total - $paid > 0.004) {
            // An old record settled for less than its amount. That part was let go then: store it as
            // the discount it was, or it would come back as a debt together with the extra charge.
            $pdo->prepare('INSERT INTO fee_invoice_charges (invoice_id, amount_before, added_amount, reason, added_by, added_by_name) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$invoiceId, $total, round($paid - $total, 2), 'Settled earlier for less than the full amount', (int) $user_id, (string) $full_name]);
            $total = $paid;
        }
        if ($isDiscount && $change > $balance + 0.004) {
            $pdo->rollBack();
            pay_respond(false, $balance > 0 ? 'The discount cannot be more than the balance of ' . $n($balance) . '.' : 'This invoice has no balance left to discount.');
        }
        $newTotal = round($isDiscount ? $total - $change : $total + $change, 2);
        if ($isDiscount) {
            $newStatus = fee_status_for($newTotal, $paid, (string) $inv['status'], true);
        } else {
            // Was paid before: say more is now needed, as schools are used to seeing. (After a waiver nothing was paid: Unpaid.)
            $newStatus = ($paid > 0.004 && fee_invoice_settled($inv)) || ($paid > 0 && $paid + 0.004 >= $total)
                ? 'Additional Payment Required' : fee_status_for($newTotal, $paid, (string) $inv['status']);
        }
        $pdo->prepare('INSERT INTO fee_invoice_charges (invoice_id, amount_before, added_amount, reason, added_by, added_by_name) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$invoiceId, $total, $isDiscount ? -$change : $change, $reason, (int) $user_id, (string) $full_name]);
        // The paid amount is written too: an old Paid invoice can have none, and is no longer Paid now.
        $pdo->prepare('UPDATE fees_invoices SET amount = ?, paid_amount = ?, status = ?, updated_by = ? WHERE id = ?')
            ->execute([$newTotal, $paid, $newStatus, (int) $user_id, $invoiceId]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('fee-payment ' . $action . ': ' . $e->getMessage());
        pay_respond(false, 'Could not save the change.');
    }

    activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, $isDiscount ? 'Fee discount given' : 'Fee extra charge added', 'administration/invoices.php',
        sprintf('%s %s on invoice #%d (%s) %s, %s %s, %s: %s. Amount %s -> %s, paid %s, status %s -> %s',
            $isDiscount ? 'Discount' : 'Extra charge', $n($change), $invoiceId, (string) $inv['invoice_ref'], (string) ($inv['student'] ?? ''), (string) $inv['type'],
            fee_term_name((int) $inv['term']), (string) $inv['session'], $reason, $n($total), $n($newTotal), $n($paid), (string) $inv['status'], $newStatus));

    $left = max(0, $newTotal - $paid);
    fee_notice_parents($pdo, (int) $inv['student_id'], $invoiceId, $action,
        ($isDiscount ? 'Discount of ' : 'Extra charge of ') . $n($change) . ($isDiscount ? ' applied' : ' added'),
        fee_student_first($pdo, (int) $inv['student_id']) . ', ' . $inv['type'] . ': ' . $reason . '. '
            . ($left > 0 ? 'Balance ' . $n($left) . '.' : 'Nothing more owed.'));
    if (!empty($_POST['notify'])) {
        try {
            $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
            $what = $h($inv['type']) . ' for ' . $h($inv['student'] ?? 'your child') . ', ' . $h(fee_term_name((int) $inv['term'])) . ' ' . $h($inv['session']);
            $line = $isDiscount
                ? 'A discount of ' . $n($change) . ' has been applied to ' . $what . ' (' . $h($reason) . ').'
                : 'An extra charge of ' . $n($change) . ' has been added to ' . $what . ' (' . $h($reason) . ').';
            $body = "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'></head><body>
                <h2>" . ($isDiscount ? 'Discount applied' : 'Invoice updated') . "</h2>
                <p>$line</p>
                <p>The invoice total is now <strong>" . $n($newTotal) . '</strong>. ' . ($left > 0
                    ? 'The balance to pay is <strong>' . $n($left) . '</strong>, to ' . $h($SCH['bank_sentence']) . '.'
                    : 'Nothing more is owed on this invoice.') . "</p>
                <p>Invoice reference: " . $h($inv['invoice_ref']) . "</p>
                <p>You can follow <a href='" . $h($SCH['parent_portal_url']) . "/dashboard/invoice.php'>this link</a> to log in and view all invoices.</p>
                </body></html>";
            $headers = 'From: ' . $SCH['mail_from'] . "\r\nContent-Type: text/html; charset=UTF-8\r\n";
            foreach (fee_parent_emails($pdo, (int) $inv['student_id']) as $email) {
                app_mail($email, ($isDiscount ? 'Discount applied: ' : 'Invoice updated: ') . $inv['type'], $body, $headers);
            }
        } catch (Throwable $e) {
            error_log('fee-payment email: ' . $e->getMessage());
        }
    }
    pay_respond(true, ($isDiscount ? 'Discount of ' : 'Extra charge of ') . $n($change) . ' saved. Status: ' . $newStatus . '.');
}

pay_respond(false, 'Unknown action.');

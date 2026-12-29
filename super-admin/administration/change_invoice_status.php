<?php
// Administration > Invoices > Change status (update-invoice-status.php form).
// Updates ONE fee invoice's status and paid amount, records the change in the
// activity log (old and new values), tells the parents in the portal bell
// and, when the box is ticked, emails them.
//
// The invoice is found by its id. Older invoices made at admission share one
// reference across all of a pupil's fees and terms, so updating "by reference"
// would have changed every one of them; the id is always unique.
declare(strict_types=1);

require '../settings.php';
require_once __DIR__ . '/../../includes/fee-ledger.php';
require_once __DIR__ . '/../../includes/fee-totals.php';
header('Content-Type: application/json');

function invoice_respond(bool $ok, string $message): void
{
    // Answers given while the invoice row is locked (see below) end that transaction first.
    if (($GLOBALS['pdo'] ?? null) instanceof PDO && $GLOBALS['pdo']->inTransaction()) {
        $GLOBALS['pdo']->rollBack();
    }
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
}

const INVOICE_STATUSES = ['Unpaid', 'Part Payment', 'Paid (Discounted)', 'Paid', 'Additional Payment Required'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    invoice_respond(false, 'Your session expired. Reload the page and try again.');
}

$invoiceId = (int) ($_POST['invoice_id'] ?? 0);
$status = (string) ($_POST['status'] ?? '');
if ($invoiceId <= 0) {
    invoice_respond(false, 'Invoice not found. Go back to Student Invoices and try again.');
}
if (!in_array($status, INVOICE_STATUSES, true)) {
    invoice_respond(false, 'Choose a status.');
}

$money = function (string $key, string $label): float {
    $v = trim(str_replace(',', '', (string) ($_POST[$key] ?? '')));
    if ($v === '' || !is_numeric($v) || (float) $v < 0) {
        invoice_respond(false, "Enter the $label.");
    }
    return round((float) $v, 2);
};

$terms = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
try {
    // Read the invoice inside the transaction with its row locked, as fee-payment.php does: a
    // payment recorded from another session at the same moment is then counted once, not twice.
    fee_ledger_ensure($pdo);
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT i.id, i.invoice_ref, i.student_id, i.type, i.amount, i.paid_amount, i.status, i.session, i.term,
            CONCAT(s.firstName, ' ', s.lastName) AS student
        FROM fees_invoices i LEFT JOIN students s ON s.id = i.student_id WHERE i.id = ? FOR UPDATE");
    $stmt->execute([$invoiceId]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$invoice) {
        invoice_respond(false, 'Invoice not found.');
    }
    if (fee_invoice_cancelled($invoice)) {
        invoice_respond(false, 'This invoice was cancelled. Undo that first, on the invoice page.');
    }

    $oldAmount = (float) $invoice['amount'];
    $oldPaid = fee_invoice_paid($invoice);
    $amount = $oldAmount;
    $paid = $oldPaid;
    $additional = 0.0;

    switch ($status) {
        case 'Unpaid':
            $paid = 0;
            break;
        case 'Paid':
            $paid = $amount;
            break;
        case 'Part Payment':
            $paid = $money('paid_amount', 'total amount paid so far');
            if ($paid <= 0) {
                invoice_respond(false, 'Enter the total amount paid so far.');
            }
            if ($paid >= $amount) {
                invoice_respond(false, 'A part payment must be less than the invoice amount (₦' . number_format($amount, 2) . '). Use Paid instead.');
            }
            break;
        case 'Paid (Discounted)':
            $paid = $money('paid_amount', 'amount paid');
            if ($paid > $amount) {
                invoice_respond(false, 'The paid amount is more than the invoice amount.');
            }
            break;
        case 'Additional Payment Required':
            $additional = $money('additional_payment_amount', 'additional payment amount');
            if ($additional <= 0) {
                invoice_respond(false, 'Enter the additional payment amount.');
            }
            $amount += $additional;
            break;
    }
    $balance = $amount - $paid;

    if ($status === $invoice['status'] && abs($amount - $oldAmount) < 0.005 && abs($paid - $oldPaid) < 0.005) {
        invoice_respond(true, 'Nothing changed: the invoice is already ' . $status . '.');
    }

    $chargeReason = mb_substr(trim((string) ($_POST['charge_reason'] ?? '')), 0, 255);
    $pdo->prepare('UPDATE fees_invoices SET status = ?, amount = ?, paid_amount = ?, updated_by = ? WHERE id = ?')
        ->execute([$status, $amount, $paid, (int) $user_id, $invoiceId]);
    if ($additional > 0) {
        // Keep the amount the invoice had before this extra charge.
        $pdo->prepare('INSERT INTO fee_invoice_charges (invoice_id, amount_before, added_amount, reason, added_by, added_by_name) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$invoiceId, $oldAmount, $additional, $chargeReason, (int) $user_id, (string) $full_name]);
    }
    if ($paid - $oldPaid > 0.004) {
        // Money marked as received here also goes into the payment history.
        $pdo->prepare("INSERT INTO fee_payments (invoice_id, amount, method, paid_on, note, recorded_by, recorded_by_name) VALUES (?, ?, '', CURDATE(), ?, ?, ?)")
            ->execute([$invoiceId, round($paid - $oldPaid, 2), 'Recorded with Change status (' . $status . ')', (int) $user_id, (string) $full_name]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('change_invoice_status: ' . $e->getMessage());
    invoice_respond(false, 'Could not update the invoice.');
}

// Audit trail: what it was and what it is now.
$n = fn(float $v) => '₦' . number_format($v, 2);
activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Invoice status changed', 'administration/invoices.php',
    sprintf('Invoice #%d (%s) %s, %s %s, %s: %s, paid %s of %s -> %s, paid %s of %s',
        $invoiceId, (string) $invoice['invoice_ref'], (string) ($invoice['student'] ?? 'student ' . $invoice['student_id']), (string) $invoice['type'],
        $terms[(int) $invoice['term']] ?? 'Term ' . $invoice['term'], (string) $invoice['session'],
        (string) $invoice['status'], $n($oldPaid), $n($oldAmount), $status, $n((float) $paid), $n($amount))
    . ($additional > 0 ? ' (extra charge ' . $n($additional) . ($chargeReason !== '' ? ': ' . $chargeReason : '') . ')' : ''));

// Bell notice for the parents, and an email when the box was ticked
// (best effort; the update is already saved).
$studentId = (int) $invoice['student_id'];
fee_notice_parents($pdo, $studentId, $invoiceId, 'status', 'Invoice status: ' . $status,
    fee_student_first($pdo, $studentId) . ', ' . $invoice['type'] . ' (' . ($terms[(int) $invoice['term']] ?? '') . ' ' . $invoice['session'] . '). '
        . ($balance > 0 ? 'Balance ₦' . number_format($balance, 2) . '.' : 'Nothing more owed.'));
if ($studentId > 0 && !empty($_POST['notify'])) {
    try {
        $stmt = $pdo->prepare('SELECT p.email FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id
            WHERE ps.student_id = ? AND ps.status = 1 AND COALESCE(p.status, 1) = 1');
        $stmt->execute([$studentId]);
        $emails = array_unique(array_filter(array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'email'),
            fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));

        $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $what = $h($invoice['type']) . ' for ' . $h($invoice['student'] ?? 'your child') . ', ' . $h($terms[(int) $invoice['term']] ?? '') . ' ' . $h($invoice['session']);
        $comments = [
            'Unpaid' => "The invoice for $what is currently unpaid. Please make the payment in good time.",
            'Part Payment' => "Thank you for your part payment towards $what. To complete it, please pay the remaining balance of ₦"
                . number_format($balance, 2) . ' to ' . $h($SCH['bank_sentence']) . '.',
            'Paid (Discounted)' => "We have received your payment for $what with an approved discount. The invoice is now cleared.",
            'Paid' => "We have received the full payment for $what. The invoice has been cleared.",
            'Additional Payment Required' => "An additional amount is required to fully cover $what. Please pay ₦"
                . number_format($additional, 2) . ' to ' . $h($SCH['bank_sentence']) . ' as soon as possible.',
        ];
        $message = "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'></head><body>
            <h2>Invoice Status: " . $h($status) . "</h2>
            <p>{$comments[$status]}</p>
            <p>Invoice reference: " . $h($invoice['invoice_ref']) . "</p>
            <p>You can follow <a href='" . $h($SCH['parent_portal_url']) . "/dashboard/invoice.php'>this link</a> to log in and view all invoices.</p>
            </body></html>";
        $headers = 'From: ' . $SCH['mail_from'] . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n";
        foreach ($emails as $email) {
            app_mail($email, "Student Invoice Status: $status", $message, $headers);
        }
    } catch (PDOException $e) {
        error_log('change_invoice_status email: ' . $e->getMessage());
    }
}

invoice_respond(true, "Invoice status updated to $status.");

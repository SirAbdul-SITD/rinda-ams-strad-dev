<?php
// Administration > Invoices > Change status (update-invoice-status.php form).
// Updates a fee invoice's status and paid amount, then emails the parents.
declare(strict_types=1);

require '../settings.php';
header('Content-Type: application/json');

function invoice_respond(bool $ok, string $message): void
{
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
}

const INVOICE_STATUSES = ['Unpaid', 'Part Payment', 'Paid (Discounted)', 'Paid', 'Additional Payment Required'];

$ref = trim((string) ($_POST['ref'] ?? ''));
$status = (string) ($_POST['status'] ?? '');
$studentId = (int) ($_POST['student_id'] ?? 0);
if ($ref === '' || !in_array($status, INVOICE_STATUSES, true)) {
    invoice_respond(false, 'Choose a status.');
}

$money = function (string $key, string $label): float {
    $v = trim((string) ($_POST[$key] ?? ''));
    if ($v === '' || !is_numeric($v) || (float) $v < 0) {
        invoice_respond(false, "Enter the $label.");
    }
    return round((float) $v, 2);
};

try {
    $stmt = $pdo->prepare('SELECT amount, paid_amount FROM fees_invoices WHERE invoice_ref = ? LIMIT 1');
    $stmt->execute([$ref]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$invoice) {
        invoice_respond(false, 'Invoice reference number does not exist.');
    }

    $amount = (float) $invoice['amount'];
    $paid = (float) ($invoice['paid_amount'] ?? 0);
    $additional = 0.0;

    switch ($status) {
        case 'Unpaid':
            $paid = 0;
            break;
        case 'Paid':
            $paid = $amount;
            break;
        case 'Part Payment':
            $paid = $money('paid_amount', 'amount paid');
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

    $pdo->prepare('UPDATE fees_invoices SET status = ?, amount = ?, paid_amount = ?, updated_by = ? WHERE invoice_ref = ?')
        ->execute([$status, $amount, $paid, (int) $user_id, $ref]);
} catch (PDOException $e) {
    error_log('change_invoice_status: ' . $e->getMessage());
    invoice_respond(false, 'Could not update the invoice.');
}

// Email the student's parents (best effort; the update is already saved).
if ($studentId > 0) {
    try {
        $stmt = $pdo->prepare('SELECT p.email FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id
            WHERE ps.student_id = ? AND ps.status = 1 AND p.status = 1');
        $stmt->execute([$studentId]);
        $emails = array_filter(array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'email'),
            fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL));

        $school = $school_name !== '' ? $school_name : 'the school';
        $safeRef = htmlspecialchars($ref, ENT_QUOTES, 'UTF-8');
        $comments = [
            'Unpaid' => "Your invoice (Ref: $safeRef) is currently unpaid. Please make the payment in good time to avoid a payment default.",
            'Part Payment' => "Thank you for making a part payment towards your invoice (Ref: $safeRef). To complete it, please pay the remaining balance of ₦"
                . number_format($balance, 2) . ' to Grithall Academy Ltd, Account Number: 0003166996 at Jaiz Bank.',
            'Paid (Discounted)' => "We have received your payment for invoice (Ref: $safeRef) with an approved discount. The invoice is now cleared.",
            'Paid' => "We have received the full payment for your invoice (Ref: $safeRef). Your invoice has been cleared and its status updated to paid.",
            'Additional Payment Required' => "An additional amount is required to fully cover the invoice (Ref: $safeRef). Please pay ₦"
                . number_format($additional, 2) . ' to Grithall Academy Ltd, Account Number: 0003166996 at Jaiz Bank as soon as possible.',
        ];
        $safeStatus = htmlspecialchars($status, ENT_QUOTES, 'UTF-8');
        $safeSchool = htmlspecialchars($school, ENT_QUOTES, 'UTF-8');
        $message = "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'></head><body>
            <h2>Invoice Status: $safeStatus</h2>
            <p>{$comments[$status]}</p>
            <p>You can follow <a href='https://parent.strad.africa/dashboard/invoices.php'>this link</a> to log in and view all invoices.</p>
            <p>Thank you,<br>$safeSchool</p>
            <p style='color:#888'>This is an automated message. Please do not reply to this email.</p>
            </body></html>";
        $headers = 'From: ' . str_replace(["\r", "\n"], '', $school) . " <noreply@strad.africa>\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n";
        foreach ($emails as $email) {
            @mail($email, "Student Invoice Status: $status", $message, $headers);
        }
    } catch (PDOException $e) {
        error_log('change_invoice_status email: ' . $e->getMessage());
    }
}

invoice_respond(true, "Invoice status updated to $status.");

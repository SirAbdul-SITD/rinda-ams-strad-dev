<?php
// Administration > Invoices / Islamiyyah: "Send Reminder" emails the parent a list of
// the student's unpaid invoices (and this year's unpaid school services) and puts the reminder in the bell of the student's
// parents, then returns to the page the button was on.
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/fee-ledger.php';

$parent_id = (int) ($_POST['parent'] ?? 0);
$student_id = (int) ($_POST['student'] ?? 0);

$back = 'invoices.php';
// Go back to the page the button was on (only these pages, never an outside URL)
$ref_page = basename((string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH));
if (in_array($ref_page, ['invoices.php', 'islamiyyah.php', 'islamiyyah-membership.php'], true)) {
    $back = $ref_page;
}

function reminder_done(string $type, string $message, string $back): void
{
    $_SESSION['invoice_flash'] = ['type' => $type, 'message' => $message];
    header('Location: ' . $back);
    exit;
}

// Sending email is an action: only from the page's button (POST + session token).
if (!csrf_ok()) {
    reminder_done('error', 'Your session expired. Reload the page and press Send Reminder again.', $back);
}

if ($parent_id <= 0 || $student_id <= 0) {
    reminder_done('error', 'This student is not linked to a parent, so no reminder can be sent.', $back);
}

try {
    $stmt = $pdo->prepare('SELECT ps.parent_id FROM parent_student ps WHERE ps.parent_id = ? AND ps.student_id = ? AND ps.status = 1');
    $stmt->execute([$parent_id, $student_id]);
    if (!$stmt->fetchColumn()) {
        reminder_done('error', 'That parent is not linked to this student.', $back);
    }

    $stmt = $pdo->prepare("SELECT CONCAT(firstName, ' ', lastName) AS name, email FROM parents WHERE id = ? AND COALESCE(status, 1) = 1");
    $stmt->execute([$parent_id]);
    $parent = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT CONCAT(firstName, ' ', lastName) FROM students WHERE id = ?");
    $stmt->execute([$student_id]);
    $student = (string) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT type, amount, IFNULL(paid_amount, 0) AS paid_amount, session, term
        FROM fees_invoices
        WHERE student_id = ? AND status NOT LIKE 'Paid%' AND amount - IFNULL(paid_amount, 0) > 0.004
        ORDER BY session, term, id");
    $stmt->execute([$student_id]);
    $unpaid = $stmt->fetchAll(PDO::FETCH_ASSOC);
    require_once __DIR__ . '/../../includes/service-plans.php';
    $invoiceCount = count($unpaid);
    foreach (service_charges($pdo, ['students' => [$student_id], 'session' => (string) $curr_session]) as $c) {
        if ($c['owed'] > 0) {
            $unpaid[] = ['type' => $c['service'] . ($c['plan'] !== '' ? ' - ' . $c['plan'] : ''), 'amount' => $c['amount'], 'paid_amount' => $c['paid'], 'session' => $c['session'], 'term' => $c['term']];
        }
    }
    $services = count($unpaid) - $invoiceCount;
    $what = implode(' and ', array_filter([$invoiceCount ? $invoiceCount . ($invoiceCount === 1 ? ' invoice' : ' invoices') : '',
        $services ? $services . ($services === 1 ? ' school service' : ' school services') : '']));
} catch (PDOException $e) {
    error_log('invoice-reminder.php: ' . $e->getMessage());
    reminder_done('error', 'Could not load the invoices. Please try again.', $back);
}

if (!$parent) {
    reminder_done('error', 'That parent account is not active, so no reminder was sent.', $back);
}
if (!$unpaid) {
    reminder_done('success', "$student has no unpaid invoices or services, so no reminder was needed.", $back);
}

$terms = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
$lines = [];
$total = 0.0;
foreach ($unpaid as $inv) {
    $balance = max(0, (float) $inv['amount'] - (float) $inv['paid_amount']);
    $total += $balance;
    $lines[] = sprintf('- %s (%s, %s): NGN %s', $inv['type'], $inv['session'], $terms[(int) $inv['term']] ?? 'Term ' . $inv['term'], number_format($balance, 2));
}

// In the parents' bell on their portal, also when there is no email address to write to. It goes to every
// parent of the student, so once a day: pressing for the father and then the mother tells nobody twice.
$told = 0;
try {
    fee_ledger_ensure($pdo);
    $st = $pdo->prepare("SELECT COUNT(*) FROM parent_fee_notices WHERE student_id = ? AND parent_id = ? AND kind = 'reminder' AND created_at >= CURDATE()");
    $st->execute([$student_id, $parent_id]);
    $told = (int) $st->fetchColumn();
} catch (PDOException $e) {
    error_log('invoice-reminder.php: ' . $e->getMessage());
}
$told = $told ?: fee_notice_parents($pdo, $student_id, null, 'reminder', 'Fee reminder',
    "$student: $what" . ' still to be paid. Total outstanding ₦' . number_format($total, 2) . '.');

activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Fee reminder sent', 'administration/invoices.php',
    sprintf('Student #%d %s: %d unpaid, ₦%s outstanding', $student_id, $student, count($unpaid), number_format($total, 2)));

if (empty($parent['email']) || !filter_var($parent['email'], FILTER_VALIDATE_EMAIL)) {
    reminder_done($told ? 'success' : 'error', ($told ? "Reminder shown in the parents' notifications on their portal. No email was sent: the parent" : 'The parent')
        . ' has no valid email address on file. Update it under Academics > Parents.', $back);
}

$school = $school_name ?: 'the school';
$body = "Dear {$parent['name']},\n\n"
    . "This is a friendly reminder that the following fees for $student are still outstanding:\n\n"
    . implode("\n", $lines)
    . "\n\nTotal outstanding: NGN " . number_format($total, 2)
    . "\n\nPlease log in to your parent dashboard to view the details and make payment.\n\n$school";
$headers = "MIME-Version: 1.0\r\nContent-type: text/plain; charset=UTF-8\r\n";

if (app_mail($parent['email'], "Fee reminder for $student", $body, $headers)) {
    reminder_done('success', "Reminder sent to {$parent['name']} ({$parent['email']}).", $back);
}
error_log('invoice-reminder.php: mail() failed for parent ' . $parent_id);
reminder_done('error', ($told ? "The reminder is in the parents' notifications on their portal, but the email could not be sent." : 'The reminder could not be sent.')
    . ' Please check the server email settings and try again.', $back);

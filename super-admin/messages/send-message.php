<?php
// Messages > compose: send a message to parents, teachers, staff or students (JSON).
// Email is sent now; teachers and staff also get it in their portal inbox.
// WhatsApp and SMS are recorded for the gateway, as for parent messages.
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/messaging.php';

header('Content-Type: application/json');

function send_json(bool $ok, string $message): void
{
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(false, 'Invalid request method.');
}
if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    send_json(false, 'Invalid session. Please refresh the page and try again.');
}

$audience = (string) ($_POST['audience'] ?? '');
$subject = trim((string) ($_POST['subject'] ?? ''));
$content = trim((string) ($_POST['content'] ?? ''));
$channels = array_values(array_intersect((array) ($_POST['channels'] ?? []), ['email', 'whatsapp', 'sms']));
$to_all = ($_POST['whom'] ?? 'all') === 'all';
$ids = $to_all ? null : (array) ($_POST['recipients'] ?? []);

if (!isset(MESSAGE_AUDIENCES[$audience])) {
    send_json(false, 'Choose who the message is for.');
}
if ($subject === '' || $content === '') {
    send_json(false, 'Subject and message are required.');
}
if (!$channels) {
    send_json(false, 'Choose at least one channel.');
}
if (!$to_all && !$ids) {
    send_json(false, 'Select at least one recipient, or choose "Everyone".');
}

try {
    $people = message_recipients($pdo, $audience, $ids);
} catch (PDOException $e) {
    error_log('send-message.php: ' . $e->getMessage());
    send_json(false, 'Could not load the recipients. Please try again.');
}
if (!$people) {
    send_json(false, 'No active recipients found.');
}

$school = $school_name ?: 'the school';
$emailed = $email_failed = $no_email = $inbox = 0;

// Teachers and staff: copy into their portal inbox
if (in_array($audience, ['teachers', 'staff'], true)) {
    try {
        $ins = $pdo->prepare('INSERT INTO staff_messages (staff_id, subject, message, email_attempted, email_sent) VALUES (?, ?, ?, ?, 0)');
        foreach ($people as $p) {
            $ins->execute([(int) $p['id'], $subject, $content, in_array('email', $channels, true) ? 1 : 0]);
            $inbox++;
        }
    } catch (PDOException $e) {
        error_log('send-message.php staff_messages: ' . $e->getMessage());
    }
}

if (in_array('email', $channels, true)) {
    $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
    $safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    $safeContent = nl2br(htmlspecialchars($content, ENT_QUOTES, 'UTF-8'));
    $safeSchool = htmlspecialchars($school, ENT_QUOTES, 'UTF-8');
    foreach ($people as $p) {
        if (empty($p['email']) || !filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
            $no_email++;
            continue;
        }
        $name = htmlspecialchars((string) $p['name'], ENT_QUOTES, 'UTF-8');
        $html = "<!DOCTYPE html><html><body style='font-family:Arial,sans-serif;background:#f4f4f4;color:#333'>"
            . "<div style='background:#fff;padding:20px;margin:20px auto;border-radius:8px;max-width:600px'>"
            . "<h2 style='text-align:center'>$safeSubject</h2><p>Dear $name,</p><p>$safeContent</p>"
            . "<p style='margin-top:30px;border-top:1px solid #ddd;padding-top:15px;color:#666;text-align:center'>$safeSchool</p>"
            . "</div></body></html>";
        if (app_mail((string) $p['email'], $subject, $html, $headers)) {
            $emailed++;
        } else {
            $email_failed++;
        }
    }
}
foreach (array_intersect($channels, ['whatsapp', 'sms']) as $ch) {
    error_log(strtoupper($ch) . ' message pending for ' . count($people) . " $audience. Subject: $subject");
}

$parts = [];
if ($inbox) {
    $parts[] = "delivered to $inbox portal inbox(es)";
}
if (in_array('email', $channels, true)) {
    $parts[] = "emailed $emailed";
    if ($no_email) {
        $parts[] = "$no_email without an email address";
    }
    if ($email_failed) {
        $parts[] = "$email_failed email(s) failed";
    }
}
foreach (array_intersect($channels, ['whatsapp', 'sms']) as $ch) {
    // No SMS / WhatsApp provider is connected yet, so say so instead of claiming it was sent.
    $parts[] = ($ch === 'sms' ? 'SMS' : 'WhatsApp') . ' not sent (no provider connected)';
}
$ok = $inbox > 0 || $emailed > 0;
send_json((bool) $ok, ($ok ? 'Message sent: ' : 'Message not sent: ') . implode(', ', $parts) . '.');

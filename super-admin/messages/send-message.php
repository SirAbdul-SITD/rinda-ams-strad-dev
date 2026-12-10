<?php
// Messages > compose: send a message to parents, teachers, staff or students (JSON).
// Email is sent now; teachers and staff also get it in their portal inbox, and
// parents in theirs (parent portal > Messages). Every send is kept in message_log.
// SMS (BulkSMSNigeria) and WhatsApp (official Cloud API) go out when set up in .env.
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/messaging.php';
require_once __DIR__ . '/../../includes/messages.php';
require_once __DIR__ . '/../../includes/channels.php';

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
// Parents, teachers and staff always get it in their portal inbox; students only by email.
if (!$channels && $audience === 'students') {
    send_json(false, 'Choose at least one channel.');
}
if (in_array('sms', $channels, true) && !sms_configured()) {
    send_json(false, 'SMS is not set up yet (Settings > SMS & WhatsApp).');
}
if (in_array('whatsapp', $channels, true) && !wa_configured()) {
    send_json(false, 'WhatsApp is not set up yet (Settings > SMS & WhatsApp).');
}
$smsStyle = ($_POST['sms_style'] ?? 'short') === 'full' || $audience === 'students' ? 'full' : 'short';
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

$school = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');
$emailed = $email_failed = $no_email = $inbox = 0;
$logId = msg_log($pdo, ['type' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name], $audience, $subject, $content, $channels, count($people));

// Parents: copy into the parent portal inbox (so parents without email still get it).
if ($audience === 'parents') {
    try {
        $inbox = msg_to_parent_inbox($pdo, array_column($people, 'id'), $subject, $content, $school, $logId);
    } catch (PDOException $e) {
        error_log('send-message.php parent_messages: ' . $e->getMessage());
    }
}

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
    foreach ($people as $p) {
        if (empty($p['email']) || !filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
            $no_email++;
            continue;
        }
        $html = msg_email_html($subject, $content, (string) $p['name'], $school);
        if (app_mail((string) $p['email'], $subject, $html, $headers)) {
            $emailed++;
        } else {
            $email_failed++;
        }
    }
}
msg_log_update($pdo, $logId, $emailed, $email_failed);
@set_time_limit(0); // large SMS / WhatsApp sends
$portalUrl = (string) ($SCH['parent_portal_url'] ?? '');
$readAt = $audience === 'parents' ? ($portalUrl !== '' ? preg_replace('#^https?://#', '', rtrim($portalUrl, '/')) : 'the parent portal') : 'the staff portal';
$chanRes = chan_send($people, [
    'sms' => in_array('sms', $channels, true), 'whatsapp' => in_array('whatsapp', $channels, true),
    'sms_style' => $smsStyle, 'school' => $school, 'subject' => $subject, 'body' => $content,
    'read_at' => $readAt, 'link' => $audience === 'parents' ? $portalUrl : '',
]);
msg_log_channels($pdo, $logId, $chanRes);
msg_deliveries_save($pdo, $logId, $chanRes);

$parts = [];
if ($inbox) {
    $parts[] = "delivered to $inbox " . ($audience === 'parents' ? 'parent' : 'staff') . ' portal inbox' . ($inbox === 1 ? '' : 'es');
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
$parts = array_merge($parts, msg_channel_summary($chanRes));
$ok = $inbox > 0 || $emailed > 0 || ($chanRes['sms']['sent'] ?? 0) > 0 || ($chanRes['whatsapp']['sent'] ?? 0) > 0;
send_json((bool) $ok, ($ok ? 'Message sent: ' : 'Message not sent: ') . implode(', ', $parts) . '.');

<?php
// Messages > compose: send a message to parents, teachers, staff or students (JSON),
// now or at a set time. The sending itself is msg_dispatch() in includes/message-send.php.
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../includes/message-send.php';

header('Content-Type: application/json');

function send_json(bool $ok, string $message, array $extra = []): void
{
    echo json_encode(['success' => $ok, 'message' => $message] + $extra);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(false, 'Invalid request method.');
}
if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    send_json(false, 'Invalid session. Please refresh the page and try again.');
}

$audience = (string) ($_POST['audience'] ?? '');
$to_all = ($_POST['whom'] ?? 'all') === 'all';
$ids = $to_all ? null : (array) ($_POST['recipients'] ?? []);
// "+ Add parents of a class": parents of every pupil in those classes
if (!$to_all && $audience === 'parents' && !empty($_POST['class_ids'])) {
    $ids = array_values(array_unique(array_merge(array_map('intval', $ids), msg_class_parent_ids($pdo, (array) $_POST['class_ids']))));
}
if (!$to_all && !$ids) {
    send_json(false, 'Select at least one recipient, or choose "Everyone".');
}

$req = [
    'audience' => $audience,
    'ids' => $ids,
    'subject' => (string) ($_POST['subject'] ?? ''),
    'body' => (string) ($_POST['content'] ?? ''),
    'channels' => (array) ($_POST['channels'] ?? []),
    'sms_style' => (string) ($_POST['sms_style'] ?? 'short'),
    'force' => !empty($_POST['force']),
];
$sender = ['type' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name];
$SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');

// Quick checks before files are saved
if (!isset(MESSAGE_AUDIENCES[$audience])) {
    send_json(false, 'Choose who the message is for.');
}
if (trim($req['subject']) === '' || trim($req['body']) === '') {
    send_json(false, 'Subject and message are required.');
}

[$files, $err] = msg_attachments_store($_FILES['attachments'] ?? []);
if ($err !== '') {
    send_json(false, $err);
}
$keep = array_map('intval', (array) ($_POST['keep_attachments'] ?? []));

// Send later
$scheduleId = (int) ($_POST['schedule_id'] ?? 0);
$when = trim((string) ($_POST['send_at'] ?? ''));
if (($_POST['timing'] ?? 'now') === 'later') {
    $ts = $when !== '' ? strtotime($when) : false;
    if ($ts === false) {
        send_json(false, 'Choose the date and time to send it.');
    }
    if ($ts < time() + 60) {
        send_json(false, 'Choose a time at least a minute from now.');
    }
    msg_ensure($pdo);
    if ($scheduleId) {
        $st = $pdo->prepare("SELECT id FROM message_schedule WHERE id = ? AND status = 'pending'");
        $st->execute([$scheduleId]);
        if (!$st->fetchColumn()) {
            send_json(false, 'That scheduled message has already been sent or cancelled.');
        }
        // Attachments the editor removed
        $del = $pdo->prepare('SELECT id, file_path FROM message_files WHERE schedule_id = ? AND log_id IS NULL');
        $del->execute([$scheduleId]);
        foreach ($del->fetchAll(PDO::FETCH_ASSOC) as $a) {
            if (!in_array((int) $a['id'], $keep, true)) {
                @unlink(msg_attachment_abs($a));
                $pdo->prepare('DELETE FROM message_files WHERE id = ?')->execute([$a['id']]);
            }
        }
    }
    $id = msg_schedule_save($pdo, $req + ['attachments' => $files], $sender, date('Y-m-d H:i:00', $ts), $scheduleId);
    activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, $scheduleId ? 'update' : 'create', 'messages/compose', 'Scheduled message "' . mb_substr(trim($req['subject']), 0, 80) . '" for ' . date('j M Y H:i', $ts));
    send_json(true, 'Message scheduled for ' . date('D j M Y, g:ia', $ts) . '. You can change or cancel it under Sent messages.', ['scheduled' => $id]);
}

// Sending now an edited scheduled message: take its kept attachments with it
if ($scheduleId) {
    msg_ensure($pdo);
    $claim = $pdo->prepare("UPDATE message_schedule SET status = 'sending', updated_at = NOW() WHERE id = ? AND status = 'pending'");
    $claim->execute([$scheduleId]);
    if ($claim->rowCount() !== 1) {
        send_json(false, 'That scheduled message has already been sent or cancelled.');
    }
    $st = $pdo->prepare('SELECT id, file_path, file_name, mime, size FROM message_files WHERE schedule_id = ? AND log_id IS NULL');
    $st->execute([$scheduleId]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $a) {
        if (in_array((int) $a['id'], $keep, true)) {
            $files[] = $a;
        }
    }
}

$req['attachments'] = $files;
$res = msg_dispatch($pdo, $req, $sender, $SCH);
if ($scheduleId) {
    if ($res['code'] === 'low_balance' || !$res['log_id']) {
        $pdo->prepare("UPDATE message_schedule SET status = 'pending' WHERE id = ?")->execute([$scheduleId]); // not sent; still editable
    } else {
        $pdo->prepare('DELETE FROM message_files WHERE schedule_id = ? AND log_id IS NULL')->execute([$scheduleId]);
        $pdo->prepare("UPDATE message_schedule SET status = 'sent', log_id = ?, result = ?, updated_at = NOW() WHERE id = ?")
            ->execute([$res['log_id'], mb_substr($res['message'], 0, 500), $scheduleId]);
    }
} elseif (!$res['log_id'] && $files) {
    foreach ($files as $f) {
        @unlink(msg_attachment_abs($f)); // nothing was sent; don't keep the uploads
    }
}
send_json($res['ok'], $res['message'], ['code' => $res['code'], 'log_id' => $res['log_id']]);

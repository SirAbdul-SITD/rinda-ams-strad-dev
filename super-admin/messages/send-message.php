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
// Attachments above the server's request limit arrive as an empty form (no token, no text).
require_once __DIR__ . '/../csrf-check.php';
$tooLarge = csrf_post_too_large();
if ($tooLarge !== '') {
    send_json(false, 'The attachments are too large: this server accepts at most ' . $tooLarge . ' in one message. Remove a file or choose smaller ones and try again.');
}
if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    send_json(false, 'Invalid session. Please refresh the page and try again.');
}

$audience = (string) ($_POST['audience'] ?? '');
$to_all = ($_POST['whom'] ?? 'all') === 'all';
$ids = $to_all ? null : (array) ($_POST['recipients'] ?? []);
$later = ($_POST['timing'] ?? 'now') === 'later';
$classIds = $audience === 'parents' && !$to_all ? array_values(array_filter(array_map('intval', (array) ($_POST['class_ids'] ?? [])))) : [];
$about = $audience === 'parents' && !$to_all ? msg_about_posted($_POST['about'] ?? '') : []; // which child, for parents with more than one
// "+ Add parents of a class": parents of every pupil in those classes.
// A scheduled message to whole classes only keeps the classes, so pupils who join before it goes out are included.
if ($classIds) {
    $classParents = msg_class_parent_ids($pdo, $classIds);
    if (!$classParents && !$ids) {
        send_json(false, 'No active parents are linked to pupils in that class.');
    }
    if (!$later || $ids) {
        foreach (msg_parents_children($pdo, $classParents) as $pid => $children) { // the message is about their child in that class
            $about['child_classes'][$pid] = array_values(array_unique(array_merge($about['child_classes'][$pid] ?? [], array_intersect(array_column($children, 2), $classIds))));
        }
        $ids = array_values(array_unique(array_merge(array_map('intval', $ids), $classParents)));
        $classIds = [];
    }
}
if (!$to_all && !$ids && !$classIds) {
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
$req += $about;
if ($classIds) {
    $req['class_ids'] = $classIds; // parents worked out when it is sent
    unset($req['ids']);
}
$sender = ['type' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name];
if ((int) ($_POST['schedule_id'] ?? 0)) {
    // Editing a teacher's scheduled class message keeps who it is from in the parents' inbox
    msg_ensure($pdo);
    $st = $pdo->prepare('SELECT payload FROM message_schedule WHERE id = ?');
    $st->execute([(int) $_POST['schedule_id']]);
    $old = (array) json_decode((string) $st->fetchColumn(), true);
    if (!empty($old['inbox_from'])) {
        $req['inbox_from'] = (string) $old['inbox_from'];
    }
}
$SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');

// Quick checks before files are saved
if (!isset(MESSAGE_AUDIENCES[$audience])) {
    send_json(false, 'Choose who the message is for.');
}
if (trim($req['subject']) === '' || trim($req['body']) === '') {
    send_json(false, 'Subject and message are required.');
}
if (($bad = msg_unknown_error($req['subject'] . "\n" . $req['body'], $audience)) !== '') {
    send_json(false, $bad);
}

[$files, $err] = msg_attachments_store($_FILES['attachments'] ?? []);
if ($err !== '') {
    send_json(false, $err);
}
$keep = array_map('intval', (array) ($_POST['keep_attachments'] ?? []));

// Send later
$scheduleId = (int) ($_POST['schedule_id'] ?? 0);
$when = trim((string) ($_POST['send_at'] ?? ''));
if ($later) {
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
        msg_schedule_drop_files($pdo, $scheduleId, $keep); // attachments the editor removed
    }
    $repeat = ['repeat_every' => (string) ($_POST['repeat_every'] ?? ''), 'repeat_until' => (string) ($_POST['repeat_until'] ?? '')];
    if ($repeat['repeat_every'] !== '' && $repeat['repeat_until'] !== '' && strtotime($repeat['repeat_until']) !== false && date('Y-m-d', strtotime($repeat['repeat_until'])) < date('Y-m-d', $ts)) {
        send_json(false, 'The "repeat until" date is before the first send.');
    }
    $id = msg_schedule_save($pdo, $req + $repeat + ['attachments' => $files], $sender, date('Y-m-d H:i:00', $ts), $scheduleId);
    activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, $scheduleId ? 'update' : 'create', 'messages/compose', 'Scheduled message "' . mb_substr(trim($req['subject']), 0, 80) . '" for ' . date('j M Y H:i', $ts));
    $rep = MSG_REPEATS[$repeat['repeat_every']] ?? '';
    send_json(true, 'Message scheduled for ' . date('D j M Y, g:ia', $ts) . ($repeat['repeat_every'] !== '' && $rep ? ', then ' . strtolower($rep) . ($repeat['repeat_until'] !== '' ? ' until ' . date('j M Y', strtotime($repeat['repeat_until'])) : '') : '') . '. You can change or cancel it under Sent messages.', ['scheduled' => $id]);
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

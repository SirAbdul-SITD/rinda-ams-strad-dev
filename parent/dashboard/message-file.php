<?php
// Parent portal: download a file attached to a school message in this parent's inbox.
require('../settings.php');
require_once __DIR__ . '/../../includes/message-send.php';

msg_attachment_stream($pdo, (int) ($_GET['id'] ?? 0), function (array $a) use ($pdo, $user_id) {
    if (empty($a['log_id'])) {
        return false;
    }
    $st = $pdo->prepare('SELECT 1 FROM parent_messages WHERE parent_id = ? AND log_id = ? LIMIT 1');
    $st->execute([(int) $user_id, (int) $a['log_id']]);
    return (bool) $st->fetchColumn();
});

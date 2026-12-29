<?php
// Message a class and Message Parent: the message as one parent will see it (JSON). Sends nothing and saves nothing. A teacher only gets parents of their own classes.
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/message-preview.php';

$SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');
$from = ($_POST['send_class'] ?? '') === '1' ? 'class' : 'parent';
msg_preview_answer($pdo, $SCH, $from, (int) $user_id, (string) $full_name);

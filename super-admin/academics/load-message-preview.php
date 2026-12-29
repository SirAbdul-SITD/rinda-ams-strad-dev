<?php
// Message Parent: the message as one parent will see it (JSON). Sends nothing and saves nothing.
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/message-preview.php';

$SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');
$from = 'parent';
msg_preview_answer($pdo, $SCH, $from, null, (string) $full_name);

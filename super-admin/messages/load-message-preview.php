<?php
// Messages > compose: the message as one person will see it (JSON). Sends nothing and saves nothing.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/message-preview.php';

$SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');
msg_preview_answer($pdo, $SCH, 'compose', null);

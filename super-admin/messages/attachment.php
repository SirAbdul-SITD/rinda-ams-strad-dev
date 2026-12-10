<?php
// Messages: download a file attached to a sent or scheduled message (management only).
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/message-send.php';

msg_attachment_stream($pdo, (int) ($_GET['id'] ?? 0), fn(array $a) => true);

<?php
// Admin portal: mark the signed-in person's messages as read (JSON, used by the bell).
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/message-inbox.php';
csrf_require_json();
staff_inbox_mark_read_json($pdo, (int) $user_id);

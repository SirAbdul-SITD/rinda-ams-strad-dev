<?php
// Attachment of one of this teacher's assignments.
require('../settings.php');
require_once __DIR__ . '/../../includes/assignments.php';
asg_ensure($pdo);
$row = asg_get($pdo, (int) ($_GET['id'] ?? 0));
if (!$row || (int) $row['teacher_id'] !== (int) $user_id) {
    http_response_code(404);
    echo 'Not found.';
    exit;
}
asg_stream($row, ($_GET['download'] ?? '') === '1');

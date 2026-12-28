<?php
// Attachment of an assignment this teacher may mark.
require('../settings.php');
require_once __DIR__ . '/../../includes/assignments.php';
asg_ensure($pdo);
$row = asg_get($pdo, (int) ($_GET['id'] ?? 0));
if (!$row || !asg_teacher_can($pdo, $row, (int) $user_id)) {
    http_response_code(404);
    echo 'Not found.';
    exit;
}
asg_stream_request($pdo, $row);

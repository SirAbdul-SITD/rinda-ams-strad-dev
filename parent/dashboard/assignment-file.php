<?php
// Attachment of an assignment set for one of this parent's children's classes,
// or (?student=ID) the work this parent handed in for their own child.
require('../settings.php');
require_once __DIR__ . '/../../includes/assignments.php';
asg_ensure($pdo);
$row = asg_get($pdo, (int) ($_GET['id'] ?? 0));
$sid = (int) ($_GET['student'] ?? 0);
if (!$row || !asg_parent_can_see($pdo, (int) $user_id, $row) || ($sid && !asg_parent_child($pdo, (int) $user_id, $sid, $row))) {
    http_response_code(404);
    echo 'This file is not available.';
    exit;
}
asg_stream_request($pdo, $row);

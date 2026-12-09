<?php
// Attachment of an assignment set for one of this parent's children's classes.
require('../settings.php');
require_once __DIR__ . '/../../includes/assignments.php';
asg_ensure($pdo);
$row = asg_get($pdo, (int) ($_GET['id'] ?? 0));
if (!$row || !asg_parent_can_see($pdo, (int) $user_id, $row)) {
    http_response_code(404);
    echo 'This file is not available.';
    exit;
}
asg_stream($row, ($_GET['download'] ?? '') === '1');

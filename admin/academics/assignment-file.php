<?php
// Attachment of an assignment (admin portal: management sees every one).
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/assignments.php';
asg_ensure($pdo);
$row = asg_get($pdo, (int) ($_GET['id'] ?? 0));
if (!$row) {
    http_response_code(404);
    echo 'Not found.';
    exit;
}
asg_stream($row, ($_GET['download'] ?? '') === '1');

<?php
// Opens or downloads one learning material, after checking this person may see it.
require_once '../settings.php';
require_once __DIR__ . '/../../includes/lms-portal.php';
lms_ensure($pdo);
$row = lms_portal_file($pdo, ['kind' => 'staff', 'id' => (int) $user_id], (int) ($_GET['id'] ?? 0));
if (!$row) {
    http_response_code(404);
    echo 'File not found, or it is not shared with you.';
    exit;
}
lms_stream($row, ($_GET['download'] ?? '') === '1');

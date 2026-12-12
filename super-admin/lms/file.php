<?php
// Opens or downloads one learning material (management sees everything).
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/lms-portal.php';
lms_ensure($pdo);
$row = lms_portal_file($pdo, ['kind' => 'super-admin', 'id' => (int) $user_id], (int) ($_GET['id'] ?? 0));
if (!$row) {
    http_response_code(404);
    echo 'Material not found.';
    exit;
}
lms_stream($row, ($_GET['download'] ?? '') === '1');

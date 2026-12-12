<?php
// Opens or downloads one learning material, if it is shared with this parent's children's class.
require('../settings.php');
require_once __DIR__ . '/../../includes/lms-materials.php';
lms_ensure($pdo);

$id = (int) ($_GET['id'] ?? 0);
$rows = $id > 0 ? lms_parent_files($pdo, (int) $user_id, $id) : [];
if (!$rows) {
    http_response_code(404);
    echo 'This file is not available.';
    exit;
}
lms_stream($rows[0], !empty($_GET['download']));

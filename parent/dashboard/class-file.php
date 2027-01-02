<?php
// The file of an announcement in a class page of one of this parent's children: ?s=<subject>&id=<announcement>
require('../settings.php');
require_once __DIR__ . '/../../includes/classroom.php';
$sid = is_scalar($_GET['s'] ?? null) ? (int) $_GET['s'] : 0;
$post = isset(cr_subjects($pdo, cr_parent_classes($pdo, (int) $user_id))[$sid]) ? cr_post($pdo, $sid, is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0) : null;
if (!$post || !$post['file_path']) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('This file is not available.');
}
session_write_close();
asg_stream(['file_path' => $post['file_path'], 'attachment_name' => $post['file_name'], 'title' => 'File'], !empty($_GET['download']));

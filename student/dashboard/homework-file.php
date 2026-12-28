<?php
// The teacher's attachment of a homework set for this student's class, or with ?mine=1 the work this student handed in.
require __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/daily-lib.php';
asg_ensure($pdo);

$row = daily_homework($pdo, $student, is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0);
$mine = !empty($_GET['mine']);
$sub = $row && $mine ? asg_submission($pdo, (int) $row['id'], $user_id) : null;
if (!$row || ($mine ? !$sub : empty($row['file_path']))) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('This file is not available.');
}
session_write_close(); // other pages do not wait for a slow download
if ($mine) {
    lms_stream(['file_path' => $sub['file_path'], 'file_name' => $sub['file_name'], 'title' => $row['title'], 'type' => 'document'], !empty($_GET['download']), true);
}
asg_stream($row, !empty($_GET['download']));

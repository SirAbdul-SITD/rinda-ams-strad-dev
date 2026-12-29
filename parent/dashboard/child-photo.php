<?php
// The small photo of the parent's own child, for the lists on Home, Results and Fees. ?id= the child, &v= changes with the photo.
require_once '../settings.php';
session_write_close(); // the other pictures of the page need not wait
require_once __DIR__ . '/../../includes/person-picture.php';
require_once __DIR__ . '/../../includes/small-picture.php';

$st = $pdo->prepare('SELECT s.photo FROM students s INNER JOIN parent_student p ON p.student_id = s.id AND p.parent_id = ? AND p.status = 1 WHERE s.id = ? AND s.status = 1 LIMIT 1');
$st->execute([(int) $user_id, is_string($_GET['id'] ?? null) ? (int) $_GET['id'] : 0]);
$file = person_photo((string) $st->fetchColumn());
if ($file === '') {
    http_response_code(404);
    exit;
}
$path = school_logo_root() . '/uploads/student-profiles/' . $file;
$small = small_picture($path, 112);
header_remove('Pragma');
header_remove('Expires');
header('Cache-Control: private, max-age=86400');
header('Content-Type: ' . ($small !== null ? 'image/jpeg' : (@getimagesize($path)['mime'] ?? 'application/octet-stream')));
$small !== null ? print $small : readfile($path);

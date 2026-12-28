<?php
// A student's photo, from this portal's own folder: on its own web address the uploads folder cannot be reached.
require __DIR__ . '/settings.php';
$p = is_string($_GET['f'] ?? null) ? $_GET['f'] : '';
$file = dirname(__DIR__) . '/uploads/student-profiles/' . $p;
if (basename($p) !== $p || !preg_match('/\.(jpe?g|png|gif|webp)$/i', $p, $m) || !is_file($file)) {
    http_response_code(404);
    exit;
}
session_write_close();
header('Content-Type: image/' . str_replace('jpg', 'jpeg', strtolower($m[1])));
header('Cache-Control: private, max-age=3600');
readfile($file);

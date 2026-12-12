<?php
// A document an applicant uploaded on the public admissions form (school staff only).
require_once __DIR__ . '/../settings.php';
$st = $pdo->prepare('SELECT filename FROM application_uploads WHERE id = ?');
$st->execute([(int) ($_GET['id'] ?? 0)]);
$name = basename((string) $st->fetchColumn());
$path = __DIR__ . '/../../application/uploads/' . $name;
if ($name === '' || !is_file($path)) {
    http_response_code(404);
    echo 'Not found.';
    exit;
}
$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
    'gif' => 'image/gif', 'webp' => 'image/webp'];
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
// Anything else is sent as a download, never shown in the browser.
$inline = isset($types[$ext]) && empty($_GET['download']);
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"');
header('Content-Length: ' . filesize($path));
readfile($path);

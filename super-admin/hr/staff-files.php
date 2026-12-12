<?php
// HR > Staff: photo and documents for one staff member.
//   POST action=photo|photo_remove|docs|doc_delete (with csrf_token, staff_id) -> back to staff.php
//   GET  ?doc=<id>[&view=1] -> gives out the file (documents are not reachable by URL)
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../includes/staff-files.php';

$uid = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $doc = staff_doc_get($pdo, (int) ($_GET['doc'] ?? 0));
    $path = $doc ? staff_doc_path($doc) : '';
    if (!$doc || !is_file($path)) {
        http_response_code(404);
        exit('Document not found.');
    }
    // Pictures and PDFs can open in the browser; everything else downloads.
    $inline = !empty($_GET['view']) && in_array($doc['mime'], ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true);
    $name = preg_replace('/[^\w .()-]+/u', '_', (string) $doc['original_name']) ?: 'document';
    header('Content-Type: ' . $doc['mime']);
    header('X-Content-Type-Options: nosniff');
    if ($doc['mime'] !== 'application/pdf') { // the browser's PDF viewer needs its own scripts
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
    }
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode((string) $doc['original_name']));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}

$staffId = (int) ($_POST['staff_id'] ?? 0);
$back = 'staff.php?id=' . $staffId;
$flash = function (string $type, string $msg, string $anchor) use ($back): void {
    $_SESSION['staff_files_flash'] = [$type, $msg];
    header('Location: ' . $back . '#' . $anchor);
    exit;
};

$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    // Also lands here when the upload was bigger than the server's post_max_size (PHP then drops the whole form).
    $_SESSION['staff_files_flash'] = ['danger', 'The form expired or the files were too large for the server. Please try again.'];
    header('Location: ' . ($staffId > 0 ? $back : 'staffs.php'));
    exit;
}
$st = $pdo->prepare('SELECT id FROM staffs WHERE id = ?');
$st->execute([$staffId]);
if (!$st->fetchColumn()) {
    header('Location: staffs.php');
    exit;
}

switch ($_POST['action'] ?? '') {
    case 'photo':
        $r = staff_photo_save($pdo, $staffId, $_FILES['photo'] ?? null);
        $flash($r['ok'] ? 'success' : 'danger', $r['message'], 'photo');
        // no break: $flash exits
    case 'photo_remove':
        staff_photo_remove($pdo, $staffId);
        $flash('success', 'Photo removed.', 'photo');
    case 'docs':
        $files = staff_files_list($_FILES['documents'] ?? null);
        if (!$files) {
            $flash('danger', 'Choose at least one file to upload.', 'documents');
        }
        $title = count($files) === 1 ? (string) ($_POST['title'] ?? '') : '';
        $ok = 0;
        $errors = [];
        foreach ($files as $f) {
            $r = staff_doc_save($pdo, $staffId, $f, $title, $uid);
            $r['ok'] ? $ok++ : $errors[] = $r['message'];
        }
        $msg = $ok ? $ok . ' document' . ($ok === 1 ? '' : 's') . ' uploaded.' : '';
        if ($errors) {
            $msg .= ($msg ? ' ' : '') . 'Not uploaded: ' . implode(' ', $errors);
        }
        $flash($errors ? ($ok ? 'warning' : 'danger') : 'success', $msg, 'documents');
    case 'doc_delete':
        $doc = staff_doc_get($pdo, (int) ($_POST['doc_id'] ?? 0));
        if ($doc && (int) $doc['staff_id'] === $staffId) {
            staff_doc_delete($pdo, $doc);
            $flash('success', 'Deleted ' . $doc['title'] . '.', 'documents');
        }
        $flash('danger', 'That document was not found.', 'documents');
    default:
        header('Location: ' . $back);
        exit;
}

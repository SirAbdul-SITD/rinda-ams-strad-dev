<?php
// Replace the school logo used by every portal (sidebars, login pages,
// report cards, browser tab icons). Each portal keeps its own copy of
// logo.jpg (the parent portal runs on its own subdomain), so the new image
// is written over every copy. The first upload keeps the original in
// uploads/school/logo-original.jpg so it can be restored.
require_once '../settings.php';
require_once __DIR__ . '/../../includes/school-logo.php';
require_once __DIR__ . '/../csrf-check.php';

$back = static function (string $type, string $message): void {
    $_SESSION['school_settings_flash'] = ['type' => $type, 'message' => $message, 'at' => 'logo'];
    header('Location: index.php#logo');
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
    // An image above the server's upload limit arrives empty: say that, not "session expired".
    $back('danger', csrf_post_too_large() !== '' ? 'The image is too large. Please use one under 5 MB.' : 'Your session expired. Please try again.');
}

if (demo_on()) {
    $back('danger', 'Turn the demo school off first. Your own logo is set aside while it is on.');
}
if (demo_site()) { // a switch-off that was cut short may have left the demo crest in place
    require_once __DIR__ . '/../../includes/demo-data/swap.php';
    demo_logo_swap(false);
}

$root = school_logo_root();
$backup = $root . '/uploads/school/logo-original.jpg';

if (($_POST['action'] ?? '') === 'restore') {
    if (!is_file($backup)) {
        $back('warning', 'The original logo is already in use.');
    }
    $jpeg = file_get_contents($backup);
} else {
    $file = $_FILES['logo'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $back('danger', 'Choose an image to upload.');
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > 5 * 1024 * 1024) {
        $back('danger', 'The image is too large. Please use one under 5 MB.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        $back('danger', 'The upload failed. Please try again.');
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
        $back('danger', 'Please upload a JPG, PNG, GIF or WebP image.');
    }
    if ($info[0] < 64 || $info[1] < 64) {
        $back('danger', 'The image is too small. Please use one at least 64 × 64 pixels (ideally square, 512 × 512 or larger).');
    }
    $jpeg = school_logo_to_jpeg((string) file_get_contents($file['tmp_name']));
    if ($jpeg === null) {
        $back('danger', 'That image could not be read. Please try another file.');
    }
}

// Keep the original once, before anything is overwritten.
if (!is_dir(dirname($backup))) {
    @mkdir(dirname($backup), 0755, true);
}
if (($_POST['action'] ?? '') !== 'restore' && !is_file($backup) && is_file($root . '/logo.jpg')) {
    if (!@copy($root . '/logo.jpg', $backup)) {
        $back('danger', 'Could not keep a backup of the current logo (uploads/school is not writable), so nothing was changed.');
    }
}

$failed = [];
foreach (array_merge(school_logo_files(), ['uploads/school/logo.jpg']) as $rel) {
    $path = $root . '/' . $rel;
    if (!is_dir(dirname($path))) {
        continue; // portal not deployed on this server
    }
    $tmp = $path . '.tmp' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, $jpeg) === false || !@rename($tmp, $path)) {
        @unlink($tmp);
        $failed[] = $rel;
    }
}

if (($_POST['action'] ?? '') === 'restore' && !$failed) {
    @unlink($backup);
}

if ($failed) {
    $back('warning', 'The logo was updated, but these copies could not be written (check the folder permissions on the server): ' . implode(', ', $failed));
}
$back('success', ($_POST['action'] ?? '') === 'restore'
    ? 'The original logo has been restored.'
    : 'Logo updated across all portals. If you still see the old one, refresh the page (Ctrl+F5).');

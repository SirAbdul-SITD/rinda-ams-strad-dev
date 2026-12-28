<?php
/**
 * Pictures of test questions. They are kept with the other e-learning uploads (super-admin/lms/uploads/cbt/), under a name nobody can
 * guess and closed to the web, and are only sent by a page that has checked who is asking.
 * Every picture is drawn again (hidden data such as the place it was taken is gone) and made small enough for a phone connection.
 */
declare(strict_types=1);

require_once __DIR__ . '/lms-materials.php';
require_once __DIR__ . '/cbt.php';

/** Saves the uploaded picture; returns its stored path, or null when none was chosen. */
function cbt_image_save(?array $file): ?string
{
    if (!$file || !is_int($file['error'] ?? null) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new CbtError(in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'The picture is larger than this server accepts.' : 'The picture could not be uploaded. Please try again.');
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        throw new CbtError('The picture is too large (10 MB at most).');
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
        throw new CbtError('Please choose a picture: JPG, PNG, GIF or WEBP.');
    }
    if ($info[0] * $info[1] > 24000000) {
        throw new CbtError('The picture has too many dots. Please make it smaller first.');
    }
    @ini_set('memory_limit', '256M'); // a phone photo opened up takes about 100 MB
    if (!function_exists('imagecreatefromstring')) {
        throw new CbtError('This server cannot take pictures yet: ask your web host to switch on the PHP extension "gd". Save the question without the picture for now.');
    }
    if (!($img = @imagecreatefromstring((string) file_get_contents($file['tmp_name'])))) {
        throw new CbtError('This picture could not be read. Please try another one.');
    }
    $jpg = $info[2] === IMAGETYPE_JPEG;
    if ($jpg) {
        require_once __DIR__ . '/student-photo.php';
        $img = student_photo_orient($img, $file['tmp_name']);
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $f = min(1, 1200 / max($w, $h));
    $out = imagecreatetruecolor(max(1, (int) round($w * $f)), max(1, (int) round($h * $f)));
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // see-through diagrams stay readable on a dark page
    imagecopyresampled($out, $img, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
    $path = cbt_image_path($jpg ? 'jpg' : 'png');
    $to = lms_abs_path($path);
    if (!($jpg ? imagejpeg($out, $to, 82) : imagepng($out, $to, 9))) {
        lms_delete_file($path);
        throw new CbtError('The picture could not be saved on the server.');
    }
    return $path;
}

/** A new place for a picture. */
function cbt_image_path(string $ext): string
{
    $dir = lms_ensure_dir('cbt');
    if (!is_file($dir . '.htaccess')) {
        file_put_contents($dir . '.htaccess', "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
    }
    return 'cbt/q_' . bin2hex(random_bytes(16)) . '.' . $ext;
}

function cbt_image_copy(?string $stored): ?string
{
    $from = (string) $stored !== '' ? lms_abs_path($stored) : '';
    if ($from === '' || !is_file($from)) {
        return null;
    }
    $path = cbt_image_path(pathinfo($from, PATHINFO_EXTENSION));
    return copy($from, lms_abs_path($path)) ? $path : null;
}

/** Only ever removes a file of its own folder. */
function cbt_image_delete(?string $stored): void
{
    if (preg_match('#^cbt/q_[0-9a-f]{32}\.(jpg|png)$#', (string) $stored)) {
        lms_delete_file($stored);
    }
}

/** Sends the picture of a question the caller has already checked, and ends the page. */
function cbt_image_send(?array $question): void
{
    if (!$question || (string) $question['image'] === '') {
        http_response_code(404);
        exit('Not found.');
    }
    lms_stream(['file_path' => $question['image'], 'title' => 'question', 'type' => 'image']);
}

/** The question, if its picture may be shown to this student: only when it is in a test they have started. */
function cbt_image_for_student(PDO $pdo, array $student, int $questionId): ?array
{
    $q = cbt_rows($pdo, 'SELECT * FROM cbt_questions WHERE id = ? AND approved = 1', [$questionId])[0] ?? null;
    foreach ($q ? cbt_attempts($pdo, $student, (int) $q['test_id']) : [] as $a) {
        if (in_array($questionId, cbt_layout_of($a)['q'], true)) {
            return $q;
        }
    }
    return null;
}

<?php
/**
 * Saves an uploaded student profile photo.
 *
 * - Checks the real file type (not the name the phone gave it).
 * - iPhone HEIC/HEIF photos are converted to JPG. The browser normally does
 *   this before upload (includes/js/photo-dropzone.js); this server step is
 *   the backup for when it didn't, using Imagick or the ImageMagick /
 *   heif-convert command if the host has one.
 * - Every image is re-encoded with GD (strips hidden data), turned upright
 *   and shrunk to at most 1200px, then saved as uploads/student-profiles/<id>.<ext>.
 * - The student's old photo file is removed when the name changes, and
 *   students.photo is updated.
 *
 * Options: 'from_disk' => true when $file['tmp_name'] is a file already on the
 * server (Settings > Student photos converting old HEIC photos), and
 * 'keep_old_in' => a folder to move the old photo into instead of deleting it.
 *
 * Returns ['ok' => bool, 'message' => string, 'filename' => ?string, 'status' => int].
 */

const STUDENT_PHOTO_MAX_BYTES = 10 * 1024 * 1024;
const STUDENT_PHOTO_MAX_SIDE = 1200;

function student_photo_dir(): string
{
    return __DIR__ . '/../uploads/student-profiles';
}

function student_photo_fail(string $message, int $status = 422): array
{
    return ['ok' => false, 'message' => $message, 'filename' => null, 'status' => $status];
}

/** True when the file is HEIC/HEIF, by its content. */
function student_photo_is_heic(string $path, string $mime): bool
{
    if (in_array($mime, ['image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence'], true)) {
        return true;
    }
    $head = @file_get_contents($path, false, null, 0, 32);
    if ($head === false || strlen($head) < 12 || substr($head, 4, 4) !== 'ftyp') {
        return false;
    }
    $brands = ['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'mif1', 'msf1'];
    // Major brand, then the compatible brands after the version field.
    $list = [substr($head, 8, 4)];
    for ($i = 16; $i + 4 <= strlen($head); $i += 4) {
        $list[] = substr($head, $i, 4);
    }
    foreach ($list as $b) {
        if (in_array($b, $brands, true)) {
            return true;
        }
    }
    return false;
}

function student_photo_can_exec(): bool
{
    if (!function_exists('exec')) {
        return false;
    }
    $off = array_map('trim', explode(',', (string) ini_get('disable_functions')));
    return !in_array('exec', $off, true);
}

/** Convert a HEIC file to a JPG file. Returns false if this server can't. */
function student_photo_heic_to_jpg(string $src, string $dest): bool
{
    if (class_exists('Imagick')) {
        try {
            if (in_array('HEIC', \Imagick::queryFormats('HEIC'), true)) {
                $im = new \Imagick();
                $im->readImage('heic:' . $src);
                $im->setIteratorIndex(0);
                if (method_exists($im, 'autoOrient')) {
                    $im->autoOrient();
                }
                $im->setImageFormat('jpeg');
                $im->setImageCompressionQuality(90);
                $ok = $im->writeImage('jpeg:' . $dest);
                $im->clear();
                if ($ok && is_file($dest) && filesize($dest) > 0) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            error_log('[student-photo] Imagick HEIC convert failed: ' . $e->getMessage());
        }
    }

    if (!student_photo_can_exec()) {
        return false;
    }
    $s = escapeshellarg($src);
    $sh = escapeshellarg('heic:' . $src . '[0]');
    $d = escapeshellarg($dest);
    $dj = escapeshellarg('jpeg:' . $dest);
    $tries = [
        "magick $sh -auto-orient -quality 90 $dj",
        "convert $sh -auto-orient -quality 90 $dj",
        "heif-convert -q 90 $s $d",
    ];
    foreach ($tries as $cmd) {
        $out = [];
        $code = 1;
        @exec($cmd . ' 2>&1', $out, $code);
        clearstatcache(true, $dest);
        if ($code === 0 && is_file($dest) && filesize($dest) > 0) {
            return true;
        }
        @unlink($dest);
    }
    return false;
}

/** Turn a JPEG upright using its EXIF orientation tag. */
function student_photo_orient($img, string $path)
{
    if (!function_exists('exif_read_data')) {
        return $img;
    }
    $exif = @exif_read_data($path);
    $o = (int) ($exif['Orientation'] ?? 1);
    $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    if ($rot !== 0) {
        $r = imagerotate($img, $rot, 0);
        if ($r !== false) {
            imagedestroy($img);
            $img = $r;
        }
    }
    return $img;
}

function student_photo_save(PDO $pdo, int $studentId, $file, array $opt = []): array
{
    $fromDisk = !empty($opt['from_disk']);
    if ($studentId < 1) {
        return student_photo_fail('Invalid target student. Reload the page and try again.');
    }
    if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size'])) {
        return student_photo_fail('No file uploaded.', 400);
    }
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        $e = (int) $file['error'];
        if ($e === UPLOAD_ERR_INI_SIZE || $e === UPLOAD_ERR_FORM_SIZE) {
            return student_photo_fail('File too large for this server.', 413);
        }
        return student_photo_fail('Upload failed (code: ' . $e . ').', 400);
    }
    $tmp = (string) $file['tmp_name'];
    $size = (int) $file['size'];
    if ($size <= 0 || $size > STUDENT_PHOTO_MAX_BYTES) {
        return student_photo_fail('File too large. Max 10MB.', 413);
    }
    if (!$fromDisk && !is_uploaded_file($tmp) && PHP_SAPI !== 'cli') {
        return student_photo_fail('No file uploaded.', 400);
    }

    $chk = $pdo->prepare('SELECT photo FROM students WHERE id = ? LIMIT 1');
    $chk->execute([$studentId]);
    $row = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return student_photo_fail('Student not found.', 404);
    }
    $oldPhoto = (string) ($row['photo'] ?? '');

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) ($finfo->file($tmp) ?: '');

    $work = $tmp;
    $cleanup = [];
    if (student_photo_is_heic($tmp, $mime)) {
        $jpg = tempnam(sys_get_temp_dir(), 'heic') . '.jpg';
        $cleanup[] = $jpg;
        if (!student_photo_heic_to_jpg($tmp, $jpg)) {
            foreach ($cleanup as $c) {
                @unlink($c);
            }
            return student_photo_fail(
                'This is an iPhone HEIC photo and this server cannot convert it. '
                . 'Please try again in Chrome, Edge or Safari (they convert it automatically), '
                . 'or set the iPhone camera to "Most Compatible" and retake the photo.'
            );
        }
        $work = $jpg;
        $mime = 'image/jpeg';
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($allowed[$mime])) {
        foreach ($cleanup as $c) {
            @unlink($c);
        }
        return student_photo_fail('Only JPG, PNG, WEBP, GIF or iPhone HEIC photos are allowed.');
    }
    $ext = $allowed[$mime];

    $dir = student_photo_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return student_photo_fail('Server storage not available.', 500);
    }
    $dir = realpath($dir) ?: $dir;
    if (!is_writable($dir)) {
        return student_photo_fail('Upload folder not writable.', 500);
    }

    $saved = false;
    $newName = null;
    if (function_exists('imagecreatefromstring')) {
        $data = @file_get_contents($work);
        $img = $data === false ? false : @imagecreatefromstring($data);
        if ($img === false) {
            foreach ($cleanup as $c) {
                @unlink($c);
            }
            return student_photo_fail('That file could not be read as a picture.');
        }
        if ($mime === 'image/jpeg') {
            $img = student_photo_orient($img, $work);
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, STUDENT_PHOTO_MAX_SIDE / max($w, $h, 1));
        if ($scale < 1) {
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $small = imagecreatetruecolor($nw, $nh);
            imagealphablending($small, false);
            imagesavealpha($small, true);
            imagecopyresampled($small, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $small;
        }
        if ($ext === 'webp' && !function_exists('imagewebp')) {
            $ext = 'png';
        }
        $newName = $studentId . '.' . $ext;
        $tmpOut = $dir . DIRECTORY_SEPARATOR . '.' . $newName . '.' . bin2hex(random_bytes(4));
        if ($ext === 'jpg') {
            $saved = imagejpeg($img, $tmpOut, 85);
        } elseif ($ext === 'png') {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $saved = imagepng($img, $tmpOut, 6);
        } elseif ($ext === 'webp') {
            $saved = imagewebp($img, $tmpOut, 85);
        } else {
            $saved = imagegif($img, $tmpOut);
        }
        imagedestroy($img);
        $saved = $saved && @rename($tmpOut, $dir . DIRECTORY_SEPARATOR . $newName);
        if (!$saved) {
            @unlink($tmpOut);
        }
    } else {
        $newName = $studentId . '.' . $ext;
        $dest = $dir . DIRECTORY_SEPARATOR . $newName;
        $saved = ($work === $tmp && !$fromDisk) ? @move_uploaded_file($tmp, $dest) : @copy($work, $dest);
    }
    foreach ($cleanup as $c) {
        @unlink($c);
    }
    if (!$saved) {
        return student_photo_fail('Failed to save file.', 500);
    }
    @chmod($dir . DIRECTORY_SEPARATOR . $newName, 0644);

    $pdo->prepare('UPDATE students SET photo = ? WHERE id = ? LIMIT 1')->execute([$newName, $studentId]);

    // Remove this student's previous photo (e.g. the old .heic) when the name changed.
    // Only files named "<id>.<ext>", so shared default pictures are never touched.
    // 1.jpeg / 2.jpeg are the default boy/girl pictures and are always kept.
    if ($oldPhoto !== '' && $oldPhoto !== $newName
        && !in_array(strtolower($oldPhoto), ['1.jpeg', '2.jpeg'], true)
        && preg_match('/^' . $studentId . '\.[A-Za-z0-9]{2,5}$/', $oldPhoto)) {
        $oldPath = $dir . DIRECTORY_SEPARATOR . $oldPhoto;
        if (is_file($oldPath)) {
            $keep = (string) ($opt['keep_old_in'] ?? '');
            if ($keep !== '' && (is_dir($keep) || @mkdir($keep, 0755, true))) {
                @rename($oldPath, rtrim($keep, '/\\') . DIRECTORY_SEPARATOR . $oldPhoto);
            } else {
                @unlink($oldPath);
            }
        }
    }

    return ['ok' => true, 'message' => 'Profile photo updated.', 'filename' => $newName, 'status' => 200];
}

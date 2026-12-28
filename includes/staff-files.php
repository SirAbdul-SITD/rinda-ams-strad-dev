<?php
/**
 * Staff photos and staff documents (HR).
 *
 * Photos: uploads/staff-profiles/<staff id>_<time>.jpg, named in staffs.profile_image
 *   (the same column and folder the staff portal's Edit Profile uses). Only real
 *   pictures are accepted; each is re-encoded (strips hidden data), turned upright,
 *   shrunk to at most 800px and saved as JPG.
 *
 * Documents: uploads/staff-documents/<staff id>/<random>.<ext>, one row each in
 *   staff_documents. The folder is closed to the web (.htaccess); files are only
 *   given out by super-admin/hr/staff-files.php to signed-in super-admins.
 */

const STAFF_PHOTO_MAX_BYTES = 10 * 1024 * 1024;
const STAFF_PHOTO_MAX_SIDE = 800;
const STAFF_DOC_MAX_BYTES = 10 * 1024 * 1024;

/** Document types kept, by real content type => extension. */
const STAFF_DOC_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
];

if (!function_exists('staff_files_root')) {

    function staff_files_root(): string
    {
        return dirname(__DIR__) . '/uploads';
    }

    function staff_files_fail(string $message): array
    {
        return ['ok' => false, 'message' => $message];
    }

    /** A PHP upload limit in words, e.g. "2 MB". */
    function staff_files_ini_size(string $setting): string
    {
        $raw = trim((string) ini_get($setting));
        $unit = strtoupper(substr($raw, -1));
        return (float) $raw . ' ' . (['K' => 'KB', 'M' => 'MB', 'G' => 'GB'][$unit] ?? 'bytes');
    }

    /** What is wrong with one uploaded file from $_FILES, or null when it is fine. */
    function staff_files_check_upload($file, int $maxBytes): ?string
    {
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return 'No file was chosen.';
        }
        $err = (int) ($file['error'] ?? -1);
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            return 'The file is too large: this server accepts files up to ' . staff_files_ini_size('upload_max_filesize') . '.';
        }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            return 'The upload did not complete. Please try again.';
        }
        if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
            return 'The file is too large. Max ' . (int) ($maxBytes / 1048576) . 'MB.';
        }
        return null;
    }

    // ---------------------------------------------------------------- photos

    /** Image URL for a staff member: their photo, or the male/female default. */
    function staff_photo_src(array $staff, string $up = '../../'): string
    {
        $img = basename((string) ($staff['profile_image'] ?? ''));
        if ($img !== '' && is_file(staff_files_root() . '/staff-profiles/' . $img)) {
            return $up . 'uploads/staff-profiles/' . rawurlencode($img);
        }
        return $up . 'uploads/staff-profiles/' . ((($staff['gender'] ?? '') === 'Female') ? 2 : 1) . '.jpeg';
    }

    /** Old photo files are only deleted when they follow our own naming, never the shared defaults. */
    function staff_photo_is_own_file(string $name, int $staffId): bool
    {
        return (bool) preg_match('/^' . $staffId . '_\d+\.(jpe?g|png|webp|gif)$/i', $name);
    }

    /** Save an uploaded photo for a staff member. Returns ['ok', 'message', 'filename']. */
    function staff_photo_save(PDO $pdo, int $staffId, $file): array
    {
        if ($problem = staff_files_check_upload($file, STAFF_PHOTO_MAX_BYTES)) {
            return staff_files_fail($problem);
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            return staff_files_fail('Please choose a JPG, PNG, WEBP or GIF picture.');
        }
        if (!function_exists('imagecreatefromstring')) {
            return staff_files_fail('The server cannot process pictures (PHP GD is missing).');
        }
        $img = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
        if ($img === false) {
            return staff_files_fail('That picture could not be read. Please try another one.');
        }

        // Turn phone photos upright.
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file['tmp_name']);
            $turn = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
            if ($turn) {
                $r = imagerotate($img, $turn, 0);
                if ($r !== false) {
                    imagedestroy($img);
                    $img = $r;
                }
            }
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, STAFF_PHOTO_MAX_SIDE / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // transparent areas become white
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);

        $dir = staff_files_root() . '/staff-profiles';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            imagedestroy($out);
            return staff_files_fail('Server storage is not available.');
        }
        $name = $staffId . '_' . time() . '.jpg';
        $ok = imagejpeg($out, $dir . '/' . $name, 85);
        imagedestroy($out);
        if (!$ok) {
            return staff_files_fail('The picture could not be saved.');
        }
        @chmod($dir . '/' . $name, 0644);

        $st = $pdo->prepare('SELECT profile_image FROM staffs WHERE id = ?');
        $st->execute([$staffId]);
        $old = basename((string) $st->fetchColumn());
        $pdo->prepare('UPDATE staffs SET profile_image = ? WHERE id = ?')->execute([$name, $staffId]);
        if ($old !== '' && $old !== $name && staff_photo_is_own_file($old, $staffId)) {
            @unlink($dir . '/' . $old);
        }
        return ['ok' => true, 'message' => 'Photo updated.', 'filename' => $name];
    }

    /** Remove a staff member's photo (they go back to the default picture). */
    function staff_photo_remove(PDO $pdo, int $staffId): void
    {
        $st = $pdo->prepare('SELECT profile_image FROM staffs WHERE id = ?');
        $st->execute([$staffId]);
        $old = basename((string) $st->fetchColumn());
        $pdo->prepare('UPDATE staffs SET profile_image = NULL WHERE id = ?')->execute([$staffId]);
        if ($old !== '' && staff_photo_is_own_file($old, $staffId)) {
            @unlink(staff_files_root() . '/staff-profiles/' . $old);
        }
    }

    // ------------------------------------------------------------- documents

    function staff_docs_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS staff_documents (
            id INT AUTO_INCREMENT PRIMARY KEY,
            staff_id INT NOT NULL,
            title VARCHAR(150) NOT NULL DEFAULT '',
            original_name VARCHAR(255) NOT NULL DEFAULT '',
            filename VARCHAR(100) NOT NULL,
            mime VARCHAR(120) NOT NULL DEFAULT '',
            size INT NOT NULL DEFAULT 0,
            uploaded_by INT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_staff_documents_staff (staff_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $done = true;
    }

    function staff_docs_dir(int $staffId): string
    {
        return staff_files_root() . '/staff-documents/' . $staffId;
    }

    /** Make sure the documents folder exists and is closed to the web. */
    function staff_docs_prepare_dir(int $staffId): bool
    {
        $base = staff_files_root() . '/staff-documents';
        if (!is_dir($base) && !@mkdir($base, 0755, true)) {
            return false;
        }
        if (!is_file($base . '/.htaccess')) {
            @file_put_contents($base . '/.htaccess', "# Files are only given out through super-admin/hr/staff-files.php.\n"
                . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
        }
        $dir = staff_docs_dir($staffId);
        return is_dir($dir) || @mkdir($dir, 0755, true);
    }

    /** Save one uploaded document. Returns ['ok', 'message', 'id']. */
    function staff_doc_save(PDO $pdo, int $staffId, $file, string $title = '', ?int $uploadedBy = null): array
    {
        staff_docs_ensure($pdo);
        $orig = mb_substr(trim(basename(str_replace('\\', '/', (string) ($file['name'] ?? '')))), 0, 255);
        $label = $orig !== '' ? '"' . $orig . '": ' : '';
        if ($problem = staff_files_check_upload($file, STAFF_DOC_MAX_BYTES)) {
            return staff_files_fail($label . $problem);
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        // Some servers report .docx/.xlsx as a plain zip: accept it when the name says so.
        if ($mime === 'application/zip' || $mime === 'application/octet-stream') {
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            $byExt = ['docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
            if ($mime === 'application/zip' && isset($byExt[$ext])) {
                $mime = $byExt[$ext];
            }
        }
        if (!isset(STAFF_DOC_TYPES[$mime])) {
            return staff_files_fail($label . 'only PDF, Word, Excel, JPG, PNG or WEBP files are allowed.');
        }
        if (!staff_docs_prepare_dir($staffId)) {
            return staff_files_fail('Server storage is not available.');
        }
        $name = bin2hex(random_bytes(12)) . '.' . STAFF_DOC_TYPES[$mime];
        $path = staff_docs_dir($staffId) . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            return staff_files_fail($label . 'could not be saved.');
        }
        @chmod($path, 0644);
        $title = mb_substr(trim($title), 0, 150);
        if ($title === '') {
            $title = mb_substr(pathinfo($orig, PATHINFO_FILENAME) ?: 'Document', 0, 150);
        }
        $pdo->prepare('INSERT INTO staff_documents (staff_id, title, original_name, filename, mime, size, uploaded_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$staffId, $title, $orig !== '' ? $orig : $name, $name, $mime, (int) $file['size'], $uploadedBy]);
        return ['ok' => true, 'message' => 'Saved ' . $title . '.', 'id' => (int) $pdo->lastInsertId()];
    }

    /**
     * $_FILES['x'] with multiple="multiple" comes as arrays of names, types, ...
     * Returns one array per file, skipping empty slots.
     */
    function staff_files_list($multi): array
    {
        if (!is_array($multi) || !isset($multi['name'])) {
            return [];
        }
        if (!is_array($multi['name'])) {
            return ($multi['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$multi];
        }
        $out = [];
        foreach ($multi['name'] as $i => $n) {
            if (($multi['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = ['name' => $n, 'type' => $multi['type'][$i] ?? '', 'tmp_name' => $multi['tmp_name'][$i] ?? '',
                'error' => $multi['error'][$i] ?? -1, 'size' => $multi['size'][$i] ?? 0];
        }
        return $out;
    }

    function staff_docs_list(PDO $pdo, int $staffId): array
    {
        staff_docs_ensure($pdo);
        $_SESSION['staff_files_last'] = $staffId; // whose page is open, see staff_files_endpoint()
        $st = $pdo->prepare('SELECT * FROM staff_documents WHERE staff_id = ? ORDER BY created_at DESC, id DESC');
        $st->execute([$staffId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    function staff_doc_get(PDO $pdo, int $docId): ?array
    {
        staff_docs_ensure($pdo);
        $st = $pdo->prepare('SELECT * FROM staff_documents WHERE id = ?');
        $st->execute([$docId]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    function staff_doc_path(array $doc): string
    {
        return staff_docs_dir((int) $doc['staff_id']) . '/' . basename((string) $doc['filename']);
    }

    function staff_doc_delete(PDO $pdo, array $doc): void
    {
        $pdo->prepare('DELETE FROM staff_documents WHERE id = ?')->execute([(int) $doc['id']]);
        @unlink(staff_doc_path($doc));
    }

    function staff_doc_size(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }

    /**
     * The photo/documents request handler shared by super-admin/hr/staff-files.php and
     * admin/academics/staff-files.php (each checks who may use it first).
     *   POST action=photo|photo_remove|docs|doc_delete (csrf_token, staff_id) -> back to staff.php
     *   GET  ?doc=<id>[&view=1] -> gives out the file (documents are not reachable by URL)
     */
    function staff_files_endpoint(PDO $pdo): void
    {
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
            $msg = 'The form expired. Please try again.';
            if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                // Bigger than the server's post_max_size: PHP drops the whole form, staff_id included.
                $msg = 'That upload is too large: this server accepts at most ' . staff_files_ini_size('post_max_size')
                    . ' at a time. Please choose smaller files, or send them one by one.';
                $staffId = (int) ($_SESSION['staff_files_last'] ?? 0);
                $back = 'staff.php?id=' . $staffId;
            }
            $_SESSION['staff_files_flash'] = ['danger', $msg];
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
    }
}

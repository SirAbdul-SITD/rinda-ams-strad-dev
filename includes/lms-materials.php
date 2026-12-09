<?php
/**
 * E-Learning materials: who can see an uploaded file, and serving it.
 *
 * Each file has one audience (files.audience):
 *   management  school management only (super admin and admin portals); a
 *               teacher who uploads it still sees their own file
 *   teachers    management and every teacher in the staff portal
 *   parents     the above, plus parents whose child is in the file's class
 *               (parent portal > Learning Materials)
 * Rows from before this column existed have audience NULL and are treated as
 * "teachers", which is what teachers could already see.
 *
 * Files are always served through a PHP page that checks the audience
 * (lms_stream), never by a guessable link to the file.
 */

require_once __DIR__ . '/../super-admin/lms/upload-paths.php';

if (!function_exists('lms_ensure')) {
    define('LMS_AUDIENCES', ['management', 'teachers', 'parents']);
    define('LMS_MAX_BYTES', 100 * 1024 * 1024);
    define('LMS_EXTENSIONS', [
        'video' => ['mp4', 'webm', 'ogg', 'ogv', 'mov', 'avi', 'mkv', 'm4v', '3gp'],
        'audio' => ['mp3', 'wav', 'oga', 'm4a', 'aac'],
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'rtf', 'odt', 'ods', 'odp'],
    ]);

    /** Adds the audience columns (also done by the migration). */
    function lms_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done || (($_SESSION['lms_schema_v'] ?? 0) === 1)) {
            return;
        }
        $has = function (string $col) use ($pdo): bool {
            $st = $pdo->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'files' AND COLUMN_NAME = ?");
            $st->execute([$col]);
            return (bool) $st->fetchColumn();
        };
        if (!$has('audience')) {
            $pdo->exec("ALTER TABLE files ADD COLUMN audience ENUM('management','teachers','parents') NULL DEFAULT NULL");
        }
        if (!$has('uploader_type')) {
            $pdo->exec('ALTER TABLE files ADD COLUMN uploader_type VARCHAR(20) NULL DEFAULT NULL');
        }
        // Old rows: anything already offered to parents stays with parents; the
        // rest stays visible to teachers, as it was before.
        $pdo->exec("UPDATE files SET audience = IF(for_parents = 1, 'parents', 'teachers') WHERE audience IS NULL");
        $done = true;
        $_SESSION['lms_schema_v'] = 1;
    }

    function lms_audience(?string $a): string
    {
        return in_array($a, LMS_AUDIENCES, true) ? $a : 'teachers';
    }

    /** Short label for a badge. */
    function lms_audience_label(?string $a): string
    {
        return ['management' => 'Management only', 'teachers' => 'Teachers', 'parents' => 'Teachers & parents'][lms_audience($a)];
    }

    function lms_audience_badge(?string $a): string
    {
        $a = lms_audience($a);
        $tone = ['management' => 'secondary', 'teachers' => 'info', 'parents' => 'success'][$a];
        $icon = ['management' => 'lock', 'teachers' => 'users', 'parents' => 'home'][$a];
        return '<span class="badge badge-' . $tone . '"><span class="fe fe-' . $icon . ' mr-1"></span>' . lms_audience_label($a) . '</span>';
    }

    /** Old columns kept in step for anything that still reads them. */
    function lms_legacy_columns(string $a): array
    {
        return [
            'permission' => $a === 'management' ? 'private' : 'public',
            'for_teachers' => $a === 'management' ? 0 : 1,
            'for_parents' => $a === 'parents' ? 1 : 0,
            'for_students' => 0,
        ];
    }

    /**
     * The "Who can see this?" radios. $uploader is 'management' or 'staff'
     * (a teacher's "management only" still includes themselves).
     */
    function lms_audience_field(string $selected = 'teachers', string $uploader = 'management', string $name = 'audience'): string
    {
        $selected = lms_audience($selected);
        $opts = [
            'management' => [$uploader === 'staff' ? 'Only me and school management' : 'School management only', 'Teachers will not see it.'],
            'teachers' => ['Teachers', 'Every teacher can see it in the staff portal.'],
            'parents' => ['Teachers and parents', 'Parents of pupils in the selected class can also see and download it.'],
        ];
        $html = '<fieldset class="form-group mb-3"><legend class="col-form-label pt-0">Who can see this?</legend>';
        foreach ($opts as $v => [$label, $help]) {
            $id = $name . '_' . $v;
            $html .= '<div class="custom-control custom-radio mb-2">'
                . '<input type="radio" class="custom-control-input" id="' . $id . '" name="' . $name . '" value="' . $v . '"' . ($v === $selected ? ' checked' : '') . ' required>'
                . '<label class="custom-control-label" for="' . $id . '"><strong>' . htmlspecialchars($label) . '</strong>'
                . '<span class="d-block small text-muted">' . htmlspecialchars($help) . '</span></label></div>';
        }
        return $html . '</fieldset>';
    }

    /** SQL condition (on alias f) for what a teacher may see; bind the staff id once. */
    function lms_staff_condition(): string
    {
        return "(COALESCE(f.audience, 'teachers') IN ('teachers', 'parents') OR (f.uploader_type = 'staff' AND f.uploaded_by = ?))";
    }

    function lms_staff_can_see(array $row, int $staffId): bool
    {
        return lms_audience($row['audience'] ?? null) !== 'management'
            || (($row['uploader_type'] ?? '') === 'staff' && (int) $row['uploaded_by'] === $staffId);
    }

    /** A teacher may change or delete only what they uploaded. */
    function lms_staff_owns(array $row, int $staffId): bool
    {
        return ($row['uploader_type'] ?? '') === 'staff' && (int) $row['uploaded_by'] === $staffId;
    }

    /** Trimmed class names of a parent's active children. */
    function lms_parent_classes(PDO $pdo, int $parentId): array
    {
        $st = $pdo->prepare("SELECT DISTINCT TRIM(c.class) FROM parent_student p
            JOIN students s ON s.id = p.student_id JOIN classes c ON c.id = s.class_id
            WHERE p.parent_id = ? AND p.status = 1 AND s.status = 1");
        $st->execute([$parentId]);
        return array_values(array_filter($st->fetchAll(PDO::FETCH_COLUMN)));
    }

    /** Files a parent may see: audience "parents" and one of their children's classes (or no class = whole school). */
    function lms_parent_files(PDO $pdo, int $parentId, ?int $onlyId = null): array
    {
        $classes = lms_parent_classes($pdo, $parentId);
        if (!$classes) {
            return [];
        }
        $in = implode(',', array_fill(0, count($classes), '?'));
        $sql = "SELECT f.* FROM files f WHERE f.audience = 'parents'
                  AND (f.class IS NULL OR TRIM(f.class) = '' OR TRIM(f.class) IN ($in))"
            . ($onlyId ? ' AND f.id = ?' : '') . ' ORDER BY f.class, f.subject, f.uploaded_at DESC';
        $st = $pdo->prepare($sql);
        $st->execute(array_merge($classes, $onlyId ? [$onlyId] : []));
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Where the file is on disk ('' if missing). Handles the older staff-portal locations too. */
    function lms_file_abs(array $row): string
    {
        $abs = lms_abs_path($row['file_path'] ?? '');
        if ($abs !== '' && is_file($abs)) {
            return $abs;
        }
        $base = basename(str_replace('\\', '/', (string) ($row['file_path'] ?? '')));
        if ($base !== '' && $base[0] !== '.') {
            foreach (['staffs/resources/upload', 'staffs/curriculum/upload', 'admin/resources/upload', 'admin/curriculum/upload'] as $dir) {
                $p = dirname(__DIR__) . '/' . $dir . '/' . $base;
                if (is_file($p)) {
                    return $p;
                }
            }
        }
        return '';
    }

    function lms_human_size($bytes): string
    {
        $b = (float) $bytes;
        foreach (['B', 'KB', 'MB', 'GB'] as $u) {
            if ($b < 1024 || $u === 'GB') {
                return ($u === 'B' ? (int) $b : number_format($b, 1)) . ' ' . $u;
            }
            $b /= 1024;
        }
        return '';
    }

    function lms_type_icon(?string $type): string
    {
        return ['video' => 'film', 'audio' => 'music', 'image' => 'image', 'document' => 'file-text'][$type] ?? 'file';
    }

    /**
     * Sends a file the caller has already checked access to. Pictures, PDFs,
     * audio, video and plain text open in the browser unless $download; other
     * types always download. Supports byte ranges so videos can be scrubbed.
     */
    function lms_stream(array $row, bool $download = false): void
    {
        $path = (string) ($row['file_path'] ?? '');
        if (preg_match('#^https?://#i', $path)) {
            header('Location: ' . $path);
            exit;
        }
        $abs = lms_file_abs($row);
        if ($abs === '') {
            http_response_code(404);
            echo 'This file is missing from the server. Please tell the school.';
            exit;
        }
        $mime = (function_exists('finfo_open') ? (string) finfo_file(finfo_open(FILEINFO_MIME_TYPE), $abs) : '') ?: 'application/octet-stream';
        $inlineOk = preg_match('#^(image/(jpeg|png|gif|webp|bmp)|video/|audio/|application/pdf$|text/plain$)#', $mime);
        $name = (string) ($row['file_name'] ?? '') ?: basename($abs);
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        if (!preg_match('/\.' . preg_quote($ext, '/') . '$/i', $name) && $ext !== '') {
            $name .= '.' . $ext;
        }
        $nice = trim(preg_replace('/[^\w .()-]+/u', '_', (string) ($row['title'] ?? '') ?: pathinfo($name, PATHINFO_FILENAME)));
        $nice = ($nice !== '' ? $nice : 'file') . ($ext !== '' ? '.' . $ext : '');
        $size = filesize($abs);
        $start = 0;
        $end = $size - 1;
        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', (string) $_SERVER['HTTP_RANGE'], $m) && $size > 0) {
            if ($m[1] === '' && $m[2] !== '') {
                $start = max(0, $size - (int) $m[2]);
            } else {
                $start = (int) $m[1];
                $end = $m[2] !== '' ? min((int) $m[2], $size - 1) : $end;
            }
            if ($start > $end || $start >= $size) {
                http_response_code(416);
                header("Content-Range: bytes */$size");
                exit;
            }
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$size");
        }
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . ($inlineOk ? $mime : 'application/octet-stream'));
        header('X-Content-Type-Options: nosniff');
        header('Accept-Ranges: bytes');
        header('Content-Length: ' . ($end - $start + 1));
        header('Cache-Control: private, max-age=3600');
        header('Content-Disposition: ' . ($download || !$inlineOk ? 'attachment' : 'inline') . '; filename="' . addcslashes($nice, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($nice));
        $fh = fopen($abs, 'rb');
        fseek($fh, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($fh)) {
            $chunk = fread($fh, (int) min(1048576, $left));
            echo $chunk;
            flush();
            $left -= strlen($chunk);
        }
        fclose($fh);
        exit;
    }

    /**
     * Saves an uploaded file and its row. $uploaderType: 'super-admin', 'admin'
     * or 'staff'. Returns the new id; throws RuntimeException with a message for
     * the person uploading.
     */
    function lms_save_upload(PDO $pdo, ?array $file, array $post, string $uploaderType, int $uploaderId): int
    {
        lms_ensure($pdo);
        $title = mb_substr(trim((string) ($post['name'] ?? '')), 0, 255);
        if ($title === '') {
            throw new RuntimeException('Please enter a title.');
        }
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Please choose a file to upload.');
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException("The file is larger than the server's upload limit.");
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The file could not be uploaded (error ' . (int) $file['error'] . '). Please try again.');
        }
        if ($file['size'] > LMS_MAX_BYTES) {
            throw new RuntimeException('File is too large. Maximum size is 100MB.');
        }
        try {
            $ext = lms_check_upload_name((string) $file['name']);
        } catch (Exception $e) {
            throw new RuntimeException($e->getMessage());
        }
        $category = 'other';
        foreach (LMS_EXTENSIONS as $cat => $exts) {
            if (in_array($ext, $exts, true)) {
                $category = $cat;
            }
        }
        if ($ext === 'ogg') {
            $category = 'video';
        }
        if ($category === 'other') {
            throw new RuntimeException('Upload a video, audio, picture or document (for example mp4, mp3, jpg, pdf, docx, pptx).');
        }
        $audience = lms_audience((string) ($post['audience'] ?? ''));
        $class = mb_substr(trim((string) ($post['class'] ?? '')), 0, 100);
        $subject = mb_substr(trim((string) ($post['subject'] ?? '')), 0, 255);
        if ($audience === 'parents' && $class === '') {
            throw new RuntimeException('Choose the class whose parents should see this.');
        }
        $folderId = ($post['folder'] ?? '') !== '' ? (int) $post['folder'] : null;
        $sub = $uploaderType === 'staff' ? 'staff' : '';
        if ($folderId) {
            $st = $pdo->prepare('SELECT name FROM folders WHERE id = ?');
            $st->execute([$folderId]);
            $fname = $st->fetchColumn();
            if ($fname === false) {
                throw new RuntimeException('The selected folder no longer exists.');
            }
            try {
                $sub = lms_clean_folder_name((string) $fname);
            } catch (Exception $e) {
                $sub = '';
            }
        }
        try {
            $dir = lms_ensure_dir($sub);
        } catch (Exception $e) {
            throw new RuntimeException($e->getMessage());
        }
        $unique = uniqid('file_', true) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . $unique)) {
            throw new RuntimeException('Failed to save the uploaded file on the server.');
        }
        $rel = ($sub === '' ? '' : $sub . '/') . $unique;
        $legacy = lms_legacy_columns($audience);
        try {
            $pdo->prepare('INSERT INTO files (title, file_name, file_path, type, size, folder, uploaded_by, uploader_type, permission,
                    class, subject, audience, for_teachers, for_parents, for_students)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$title, basename((string) $file['name']), $rel, $category, (int) $file['size'], $folderId, $uploaderId, $uploaderType,
                    $legacy['permission'], $class ?: null, $subject ?: null, $audience, $legacy['for_teachers'], $legacy['for_parents'], 0]);
        } catch (Throwable $e) {
            lms_delete_file($rel);
            throw $e;
        }
        return (int) $pdo->lastInsertId();
    }

    /** Change title / class / subject / audience. */
    function lms_update(PDO $pdo, int $id, array $post): void
    {
        $title = mb_substr(trim((string) ($post['title'] ?? '')), 0, 255);
        if ($title === '') {
            throw new RuntimeException('The title cannot be empty.');
        }
        $audience = lms_audience((string) ($post['audience'] ?? ''));
        $class = mb_substr(trim((string) ($post['class'] ?? '')), 0, 100);
        if ($audience === 'parents' && $class === '') {
            throw new RuntimeException('Choose the class whose parents should see this.');
        }
        $legacy = lms_legacy_columns($audience);
        $pdo->prepare('UPDATE files SET title = ?, class = ?, subject = ?, audience = ?, permission = ?, for_teachers = ?, for_parents = ?, for_students = 0 WHERE id = ?')
            ->execute([$title, $class ?: null, mb_substr(trim((string) ($post['subject'] ?? '')), 0, 255) ?: null, $audience,
                $legacy['permission'], $legacy['for_teachers'], $legacy['for_parents'], $id]);
    }

    /** Delete the row and the file behind it. */
    function lms_delete(PDO $pdo, array $row): void
    {
        $pdo->prepare('DELETE FROM files WHERE id = ?')->execute([(int) $row['id']]);
        $abs = lms_file_abs($row);
        if ($abs !== '') {
            @unlink($abs);
        }
    }
}

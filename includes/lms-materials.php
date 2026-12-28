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
 * Beside that, the uploader may tick "Also show to students" (files.for_students):
 * the students of the file's class then see it in the student portal, whatever
 * the audience is. The tick is only offered while the student portal is on.
 *
 * Rows from before this column existed have audience NULL and are treated as
 * "teachers", which is what teachers could already see.
 *
 * Files are always served through a PHP page that checks the audience
 * (lms_stream), never by a guessable link to the file.
 */

require_once __DIR__ . '/../super-admin/lms/upload-paths.php';

if (!function_exists('lms_ensure')) {
    define('LMS_AUDIENCES', ['management', 'teachers', 'parents']);
    // What a material can be: an uploaded file (video/audio/image/document),
    // a web link (e.g. YouTube) or a note written on the page.
    define('LMS_TYPE_NAMES', ['document' => 'Documents', 'video' => 'Videos', 'audio' => 'Audio', 'image' => 'Pictures', 'link' => 'Links', 'note' => 'Written notes']);
    define('LMS_MAX_BYTES', 100 * 1024 * 1024);
    define('LMS_EXTENSIONS', [
        'video' => ['mp4', 'webm', 'ogg', 'ogv', 'mov', 'avi', 'mkv', 'm4v', '3gp'],
        'audio' => ['mp3', 'wav', 'oga', 'm4a', 'aac'],
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'rtf', 'odt', 'ods', 'odp'],
    ]);

    /**
     * Adds the audience / term / week / topic columns (also done by the
     * migration) and moves materials from the older Audio, Documents, Video and
     * Notes tables into `files`, so everything lives in one library.
     */
    function lms_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done || (($_SESSION['lms_schema_v'] ?? 0) === 3)) {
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
        foreach ([
            'description' => 'TEXT NULL', 'content' => 'MEDIUMTEXT NULL', 'topic' => 'VARCHAR(255) NULL',
            'term' => 'TINYINT NULL', 'week' => 'TINYINT NULL', 'legacy_src' => 'VARCHAR(20) NULL', 'legacy_id' => 'INT NULL',
        ] as $col => $def) {
            if (!$has($col)) {
                $pdo->exec("ALTER TABLE files ADD COLUMN `$col` $def");
            }
        }
        $type = (string) $pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'files' AND COLUMN_NAME = 'type'")->fetchColumn();
        if (strpos($type, "'note'") === false) {
            $pdo->exec("ALTER TABLE files MODIFY type ENUM('image','video','audio','document','link','note','other') DEFAULT 'other'");
        }
        if (!$pdo->query("SHOW INDEX FROM files WHERE Key_name = 'uq_legacy'")->fetch()) {
            $pdo->exec('ALTER TABLE files ADD UNIQUE KEY uq_legacy (legacy_src, legacy_id)');
        }
        lms_migrate_legacy($pdo);
        $done = true;
        $_SESSION['lms_schema_v'] = 3;
    }

    /**
     * Copies rows from the old per-type tables into `files` once (INSERT IGNORE
     * on legacy_src + legacy_id). The old tables are left as they are.
     */
    function lms_migrate_legacy(PDO $pdo): void
    {
        $exists = fn(string $t) => (bool) $pdo->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $pdo->quote($t))->fetchColumn();
        $imgs = "'jpg','jpeg','png','gif','webp','bmp'";
        if ($exists('lms_audio')) {
            $pdo->exec("INSERT IGNORE INTO files (title, file_name, file_path, type, size, folder, uploader_type, permission, subject, topic, audience,
                    for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
                SELECT a.title, SUBSTRING_INDEX(a.file_path, '/', -1), a.file_path, 'audio', a.size, a.folder_id, 'super-admin',
                    IF(a.status = 'published', 'public', 'private'), NULLIF(a.subject, ''), NULLIF(a.topic, ''),
                    IF(a.status = 'published', 'teachers', 'management'), IF(a.status = 'published', 1, 0), 0, 0,
                    COALESCE(a.created_at, NOW()), 'lms_audio', a.id
                FROM lms_audio a");
        }
        if ($exists('lms_documents')) {
            $pdo->exec("INSERT IGNORE INTO files (title, file_name, file_path, type, size, folder, uploaded_by, uploader_type, permission, class, subject,
                    audience, for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
                SELECT d.title, d.file_name, d.file_path,
                    IF(LOWER(SUBSTRING_INDEX(d.file_name, '.', -1)) IN ($imgs), 'image', 'document'),
                    d.file_size, d.folder_id, d.added_by, 'super-admin', 'public', NULLIF(d.class, ''), NULLIF(d.subject, ''),
                    'teachers', 1, 0, 0, COALESCE(d.date, NOW()), 'lms_documents', d.id
                FROM lms_documents d");
        }
        $hasCol = fn(string $t, string $c) => (bool) $pdo->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = "
            . $pdo->quote($t) . ' AND COLUMN_NAME = ' . $pdo->quote($c))->fetchColumn();
        if ($exists('videos') && $hasCol('videos', 'extension') && !$hasCol('videos', 'youtube_url')) {
            // First-version videos table: the file is videos/<title>.<extension>.
            $pdo->exec("INSERT IGNORE INTO files (title, file_name, file_path, type, uploader_type, permission, class, subject,
                    audience, for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
                SELECT v.title, CONCAT(v.title, IF(v.extension <> '', CONCAT('.', v.extension), '')), CONCAT('videos/', v.title, IF(v.extension <> '', CONCAT('.', v.extension), '')),
                    'video', 'super-admin', 'public', NULLIF(v.class, ''), NULLIF(v.subject, ''),
                    'teachers', 1, 0, 0, COALESCE(v.date, NOW()), 'videos', v.id
                FROM videos v");
        }
        if ($exists('videos') && $hasCol('videos', 'youtube_url')) {
            // The Video page also wrote a copy into files; skip those.
            $pdo->exec("INSERT IGNORE INTO files (title, file_name, file_path, type, folder, uploader_type, permission, class, subject, description,
                    audience, for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
                SELECT v.title, v.title, v.youtube_url, IF(v.youtube_url REGEXP '^https?://', 'link', 'video'), v.folder_id, 'super-admin',
                    IF(v.status = 'published', 'public', 'private'), NULLIF(v.class, ''), NULLIF(v.subject, ''), NULLIF(v.description, ''),
                    IF(v.status = 'published', 'teachers', 'management'), IF(v.status = 'published', 1, 0), 0, 0,
                    COALESCE(v.created_at, NOW()), 'videos', v.id
                FROM videos v
                WHERE v.youtube_url <> '' AND NOT EXISTS (SELECT 1 FROM files f WHERE f.file_path = v.youtube_url AND f.legacy_src IS NULL)");
        }
        if ($exists('lms_notes')) {
            $pdo->exec("INSERT IGNORE INTO files (title, file_name, file_path, type, uploaded_by, uploader_type, permission, topic, content,
                    audience, for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
                SELECT n.title, n.title, '', 'note', n.created_by, 'super-admin', 'public', NULLIF(NULLIF(n.folder, ''), 'General'), n.content,
                    'teachers', 1, 0, 0, COALESCE(n.created_at, NOW()), 'lms_notes', n.id
                FROM lms_notes n");
        }
        // Staff portal Assessments > Materials kept its own table; teachers only.
        if ($exists('materials')) {
            $desc = $pdo->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'materials' AND COLUMN_NAME = 'description'")->fetchColumn()
                ? "NULLIF(m.description, '')" : 'NULL';
            $pdo->exec("INSERT IGNORE INTO files (title, file_name, file_path, type, uploaded_by, uploader_type, permission, class, subject, description,
                    audience, for_teachers, for_parents, for_students, uploaded_at, legacy_src, legacy_id)
                SELECT m.title, m.file_path, m.file_path,
                    CASE WHEN LOWER(SUBSTRING_INDEX(m.file_path, '.', -1)) IN ($imgs) THEN 'image'
                         WHEN LOWER(SUBSTRING_INDEX(m.file_path, '.', -1)) IN ('mp4','avi','mov','webm','mkv') THEN 'video'
                         WHEN LOWER(SUBSTRING_INDEX(m.file_path, '.', -1)) IN ('mp3','wav','ogg','m4a') THEN 'audio'
                         ELSE 'document' END,
                    m.uploaded_by, 'staff', 'public', c.class, TRIM(s.subject), $desc,
                    'teachers', 1, 0, 0, COALESCE(m.uploaded_at, NOW()), 'materials', m.id
                FROM materials m LEFT JOIN classes c ON c.id = m.class_id LEFT JOIN subjects s ON s.id = m.subject_id");
        }
        // Folders become the topic, so nothing is lost when folders go away.
        if ($exists('folders')) {
            $pdo->exec("UPDATE files f JOIN folders d ON d.id = f.folder SET f.topic = d.name WHERE (f.topic IS NULL OR f.topic = '')");
        }
        // Links saved by the old Video page are links, not video files.
        $pdo->exec("UPDATE files SET type = 'link' WHERE type IN ('video', 'other') AND file_path REGEXP '^https?://'");
    }

    /** Only simple formatting from written notes: no scripts, styles or attributes. */
    function lms_safe_html(?string $html): string
    {
        $html = (string) $html;
        if (!preg_match('/<[a-z][\s\S]*>/i', $html)) {
            return nl2br(htmlspecialchars($html, ENT_QUOTES, 'UTF-8'));
        }
        $html = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\1>#is', '', $html);
        $html = strip_tags($html, '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><h5><h6><table><thead><tbody><tr><th><td><blockquote><hr>');
        return preg_replace('#<(/?)([a-z0-9]+)\b[^>]*>#i', '<$1$2>', $html);
    }

    /** Term (1-3) and week (1-15) from a form, or null. */
    function lms_term_week(array $post): array
    {
        $t = (int) ($post['term'] ?? 0);
        $w = (int) ($post['week'] ?? 0);
        return [$t >= 1 && $t <= 3 ? $t : null, $w >= 1 && $w <= 15 ? $w : null];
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

    /** Old columns kept in step for anything that still reads them. (for_students is the uploader's own choice: lms_students_choice) */
    function lms_legacy_columns(string $a): array
    {
        return [
            'permission' => $a === 'management' ? 'private' : 'public',
            'for_teachers' => $a === 'management' ? 0 : 1,
            'for_parents' => $a === 'parents' ? 1 : 0,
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

    /** 1 or 0 as ticked in "Also show to students", or $now when the form did not offer it (student portal off). */
    function lms_students_choice(array $post, int $now = 0): int
    {
        return isset($post['students_asked']) ? (int) !empty($post['for_students']) : $now;
    }

    /**
     * Adds "Also show to students" after each "Who can see this?" of the add and edit forms, which are made by
     * includes/lms-portal.php. Changes nothing while the student portal is off.
     */
    function lms_students_field(PDO $pdo, string $html): string
    {
        require_once __DIR__ . '/student-portal.php';
        if (!sp_ready($pdo)) {
            return $html;
        }
        $on = array_flip($pdo->query('SELECT id FROM files WHERE for_students = 1')->fetchAll(PDO::FETCH_COLUMN));
        $draft = !empty($_SESSION['lms_draft_students']); // the add form comes back after a mistake in it
        unset($_SESSION['lms_draft_students']);
        $id = 0; // of the material whose edit form this is; 0 in the add form
        return preg_replace_callback('#<input type="hidden" name="id" value="(\d+)">|<legend[^>]*>Who can see this\?</legend>.*?</fieldset>#s', static function (array $m) use (&$id, $on, $draft): string {
            if (isset($m[1])) {
                $id = (int) $m[1];
                return $m[0];
            }
            return $m[0] . '<div class="form-group mb-3"><input type="hidden" name="students_asked" value="1"><div class="custom-control custom-checkbox">'
                . '<input type="checkbox" class="custom-control-input" id="forStudents' . $id . '" name="for_students" value="1"' . (($id ? isset($on[$id]) : $draft) ? ' checked' : '') . '>'
                . '<label class="custom-control-label" for="forStudents' . $id . '"><strong>Also show to students</strong>'
                . '<span class="d-block small text-muted">Students of the selected class see it in the student portal. With no class selected, every student sees it.</span></label></div></div>';
        }, $html) ?? $html;
    }

    /** Files a student may see: those shown to students, of the student's own classes or of no class (whole school). */
    function lms_student_files(PDO $pdo, array $student, ?int $onlyId = null): array
    {
        $st = $pdo->prepare("SELECT f.* FROM files f WHERE f.for_students = 1
                AND (f.class IS NULL OR TRIM(f.class) = '' OR TRIM(f.class) IN (SELECT TRIM(c.class) FROM classes c WHERE c.id IN (?, ?)))"
            . ($onlyId !== null ? ' AND f.id = ?' : '') . ' ORDER BY f.subject, f.uploaded_at DESC, f.id DESC');
        $st->execute(array_merge([(int) $student['class_id'], (int) $student['2ndClass_id']], $onlyId !== null ? [$onlyId] : []));
        return $st->fetchAll(PDO::FETCH_ASSOC);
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
        // The old file manager kept each folder beside the code (super-admin/lms/<Folder>/<file>)
        // while storing "<Folder>/<file>". Look there too, but only inside a sub-folder and
        // never for anything that could be a script.
        $rel = lms_rel_path($row['file_path'] ?? '');
        if ($abs !== '' && strpos($rel, '/') !== false && strpos($rel, 'uploads/') !== 0
            && !preg_match('#(^|/)\.|\.(php\d?|phtml|pht|phar|inc|cgi|pl|py|sh|htaccess)$#i', $rel)) {
            $old = dirname(rtrim(LMS_UPLOAD_DIR, '/')) . '/' . $rel;
            if (is_file($old)) {
                return $old;
            }
        }
        $base = basename(str_replace('\\', '/', (string) ($row['file_path'] ?? '')));
        if ($base !== '' && $base[0] !== '.') {
            foreach (['staffs/lms/uploads', 'staffs/resources/upload', 'staffs/curriculum/upload', 'admin/resources/upload', 'admin/curriculum/upload'] as $dir) {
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
        return ['video' => 'film', 'audio' => 'music', 'image' => 'image', 'document' => 'file-text', 'link' => 'link', 'note' => 'edit-3'][$type] ?? 'file';
    }

    /**
     * Sends a file the caller has already checked access to. Pictures, PDFs,
     * audio, video and plain text open in the browser unless $download; other
     * types always download. Supports byte ranges so videos can be scrubbed.
     * $private: the browser keeps no copy (a student's own work on a shared computer).
     */
    function lms_stream(array $row, bool $download = false, bool $private = false): void
    {
        $path = (string) ($row['file_path'] ?? '');
        if (($row['type'] ?? '') === 'note') {
            $t = htmlspecialchars((string) $row['title'], ENT_QUOTES, 'UTF-8');
            $body = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
                . "<title>$t</title><style>body{font-family:system-ui,Arial,sans-serif;max-width:760px;margin:24px auto;padding:0 16px;line-height:1.6;color:#222}"
                . 'h1{font-size:1.5rem}.meta{color:#777;font-size:.9rem;margin-bottom:1.5rem}table{border-collapse:collapse}td,th{border:1px solid #ccc;padding:4px 8px}</style></head><body>'
                . "<h1>$t</h1><div class=\"meta\">" . htmlspecialchars(implode(' · ', array_filter([trim((string) ($row['class'] ?? '')), trim((string) ($row['subject'] ?? '')), trim((string) ($row['topic'] ?? ''))], fn($x) => $x !== '')), ENT_QUOTES, 'UTF-8') . '</div>'
                . lms_safe_html($row['content'] ?? '') . '</body></html>';
            header('Content-Type: text/html; charset=UTF-8');
            header('X-Content-Type-Options: nosniff');
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
            if ($download) {
                header('Content-Disposition: attachment; filename="' . addcslashes(preg_replace('/[^\w .()-]+/u', '_', (string) $row['title']) ?: 'note', '"\\') . '.html"');
            }
            echo $body;
            exit;
        }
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
        if ($ext === 'txt' && filesize($abs) <= 1048576 && mb_check_encoding((string) file_get_contents($abs), 'UTF-8')) {
            // Always plain text, also when an answer about HTML looks like a web page; and letters like ọ come out right.
            $inlineOk = true;
            $mime = 'text/plain; charset=utf-8';
        }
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
        header('Cache-Control: ' . ($private ? 'private, no-store' : 'private, max-age=3600'));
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
        $_SESSION['lms_draft_students'] = lms_students_choice($post); // for lms_students_field when the form comes back
        $title = mb_substr(trim((string) ($post['name'] ?? '')), 0, 255);
        if ($title === '') {
            throw new RuntimeException('Please enter a title.');
        }
        $kind = (string) ($post['kind'] ?? 'file');
        if ($kind === 'link' || $kind === 'note') {
            return lms_save_entry($pdo, $kind, $title, $post, $uploaderType, $uploaderId);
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
        [$term, $week] = lms_term_week($post);
        try {
            $pdo->prepare('INSERT INTO files (title, file_name, file_path, type, size, folder, uploaded_by, uploader_type, permission,
                    class, subject, audience, for_teachers, for_parents, for_students, topic, term, week, description)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$title, basename((string) $file['name']), $rel, $category, (int) $file['size'], $folderId, $uploaderId, $uploaderType,
                    $legacy['permission'], $class ?: null, $subject ?: null, $audience, $legacy['for_teachers'], $legacy['for_parents'], lms_students_choice($post),
                    lms_field($post, 'topic', 255), $term, $week, lms_field($post, 'description', 2000)]);
        } catch (Throwable $e) {
            lms_delete_file($rel);
            throw $e;
        }
        unset($_SESSION['lms_draft_students']);
        return (int) $pdo->lastInsertId();
    }

    function lms_field(array $post, string $key, int $max): ?string
    {
        $v = mb_substr(trim((string) ($post[$key] ?? '')), 0, $max);
        return $v === '' ? null : $v;
    }

    /** A web link or written note (no file on disk). */
    function lms_save_entry(PDO $pdo, string $kind, string $title, array $post, string $uploaderType, int $uploaderId): int
    {
        $audience = lms_audience((string) ($post['audience'] ?? ''));
        $class = lms_field($post, 'class', 100);
        if ($audience === 'parents' && $class === null) {
            throw new RuntimeException('Choose the class whose parents should see this.');
        }
        $url = '';
        $content = null;
        if ($kind === 'link') {
            $url = trim((string) ($post['url'] ?? ''));
            if (!preg_match('#^https?://#i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Enter a full web address starting with https:// (for example a YouTube link).');
            }
        } else {
            $content = trim((string) ($post['content'] ?? ''));
            if ($content === '') {
                throw new RuntimeException('Write the note before saving.');
            }
        }
        $legacy = lms_legacy_columns($audience);
        [$term, $week] = lms_term_week($post);
        $pdo->prepare('INSERT INTO files (title, file_name, file_path, type, size, uploaded_by, uploader_type, permission, class, subject,
                audience, for_teachers, for_parents, for_students, topic, term, week, description, content)
                VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$title, $title, mb_substr($url, 0, 2000), $kind, $uploaderId, $uploaderType, $legacy['permission'], $class,
                lms_field($post, 'subject', 255), $audience, $legacy['for_teachers'], $legacy['for_parents'], lms_students_choice($post),
                lms_field($post, 'topic', 255), $term, $week, lms_field($post, 'description', 2000), $content]);
        unset($_SESSION['lms_draft_students']);
        return (int) $pdo->lastInsertId();
    }

    /** Change title / class / subject / audience / shown to students. */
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
        // Check the address or the text first, so a mistake there changes nothing.
        $st = $pdo->prepare('SELECT type, for_students FROM files WHERE id = ?');
        $st->execute([$id]);
        [$type, $students] = $st->fetch(PDO::FETCH_NUM) ?: ['', 0];
        $url = trim((string) ($post['url'] ?? ''));
        if ($type === 'link' && isset($post['url']) && (!preg_match('#^https?://#i', $url) || !filter_var($url, FILTER_VALIDATE_URL))) {
            throw new RuntimeException('Enter a full web address starting with https://.');
        }
        if ($type === 'note' && isset($post['content']) && trim((string) $post['content']) === '') {
            throw new RuntimeException('The note cannot be empty.');
        }
        $legacy = lms_legacy_columns($audience);
        [$term, $week] = lms_term_week($post);
        $pdo->prepare('UPDATE files SET title = ?, class = ?, subject = ?, audience = ?, permission = ?, for_teachers = ?, for_parents = ?, for_students = ?,
                topic = ?, term = ?, week = ?, description = ? WHERE id = ?')
            ->execute([$title, $class ?: null, mb_substr(trim((string) ($post['subject'] ?? '')), 0, 255) ?: null, $audience,
                $legacy['permission'], $legacy['for_teachers'], $legacy['for_parents'], lms_students_choice($post, (int) $students),
                lms_field($post, 'topic', 255), $term, $week, lms_field($post, 'description', 2000), $id]);
        if ($type === 'link' && isset($post['url'])) {
            $pdo->prepare('UPDATE files SET file_path = ? WHERE id = ?')->execute([mb_substr($url, 0, 2000), $id]);
        } elseif ($type === 'note' && isset($post['content'])) {
            $pdo->prepare('UPDATE files SET content = ? WHERE id = ?')->execute([trim((string) $post['content']), $id]);
        }
    }

    /** Delete the row and the file behind it. */
    function lms_delete(PDO $pdo, array $row): void
    {
        $pdo->prepare('DELETE FROM files WHERE id = ?')->execute([(int) $row['id']]);
        // Moved from an old table: remove it there too, or it would be copied back.
        $src = (string) ($row['legacy_src'] ?? '');
        if (in_array($src, ['lms_audio', 'lms_documents', 'videos', 'lms_notes'], true)) {
            $pdo->prepare("DELETE FROM `$src` WHERE id = ?")->execute([(int) $row['legacy_id']]);
        }
        if (($row['type'] ?? '') === 'link') {
            try { // the old Video page kept a second copy of each link
                $pdo->prepare('DELETE FROM videos WHERE youtube_url = ?')->execute([(string) $row['file_path']]);
            } catch (Throwable $e) {
            }
        }
        if (in_array($row['type'] ?? '', ['link', 'note'], true)) {
            return;
        }
        $abs = lms_file_abs($row);
        if ($abs !== '' && strpos((string) realpath($abs), DIRECTORY_SEPARATOR . 'demo-files' . DIRECTORY_SEPARATOR) === false) { // the demo school's samples stay
            @unlink($abs);
        }
    }
}

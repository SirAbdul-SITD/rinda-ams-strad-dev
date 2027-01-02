<?php
/**
 * Classroom style: one page for each subject of a class, bringing together the announcements, homework, materials, tests and
 * online classes that are already in Rinda. Settings > Classroom; everything is off until a school turns it on.
 *
 * Nothing is copied: each part is read with the same rules as its own page (asg_for_student, lms_student_files, cbt_for_student,
 * oc_for_student), so a class page never shows a person more than they could already open. Only announcements, comments and
 * "when did this student last look" are kept here. Turning it off hides the pages and deletes nothing.
 *
 * Settings (app_settings): cr_on, cr_classes ('all' or a list of class ids), cr_ask, cr_parents, cr_comments.
 * An item: key ('hw5'), kind, at (time), title, sub, icon, tone, badge [text, colour] | null, href, out (opens beside the portal),
 *          due (time to do it by | null), todo, live, week, topic, post (the row) | null.
 */
declare(strict_types=1);

require_once __DIR__ . '/student-portal.php';
require_once __DIR__ . '/online-classes.php';
require_once __DIR__ . '/assignments.php';
require_once __DIR__ . '/lms-materials.php';
require_once __DIR__ . '/form-tools.php';

if (!function_exists('cr_ready')) {
    define('CR_VERSION', '1');
    define('CR_POST_MAX', 4000);
    define('CR_COMMENT_MAX', 500);
    define('CR_HOURLY', 20); // comments of one student
    define('CR_SHOWN', 30);
    define('CR_TABLES', [
        "CREATE TABLE IF NOT EXISTS class_posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  class_id INT NOT NULL,
  staff_id INT NOT NULL,
  author VARCHAR(150) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  file_path VARCHAR(255) NULL,
  file_name VARCHAR(255) NULL,
  comments_off TINYINT(1) NOT NULL DEFAULT 0,
  session VARCHAR(20) NULL,
  term INT NULL,
  created_at DATETIME NOT NULL,
  edited_at DATETIME NULL,
  deleted_at DATETIME NULL,
  deleted_by VARCHAR(150) NULL,
  KEY idx_subject (subject_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "CREATE TABLE IF NOT EXISTS class_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  student_id INT NULL,
  staff_id INT NULL,
  author VARCHAR(150) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  deleted_at DATETIME NULL,
  deleted_by VARCHAR(150) NULL,
  KEY idx_post (post_id, id),
  KEY idx_student (student_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "CREATE TABLE IF NOT EXISTS class_visits (
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  seen_at DATETIME NOT NULL,
  PRIMARY KEY (student_id, subject_id),
  KEY idx_subject (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "CREATE TABLE IF NOT EXISTS class_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  item VARCHAR(20) NOT NULL DEFAULT '',
  student_id INT NOT NULL,
  staff_id INT NOT NULL,
  asked_at DATETIME NOT NULL,
  KEY idx_subject (subject_id, item),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    ]);

    /** What a person did wrong, in words for them. */
    class CrError extends RuntimeException
    {
    }

    // ---------- Settings ----------

    function cr_ensure(PDO $pdo): void
    {
        if ((sp_settings($pdo)['cr_tables'] ?? '') === CR_VERSION) {
            return;
        }
        foreach (CR_TABLES as $sql) {
            table_make($pdo, $sql);
        }
        sp_save($pdo, 'cr_tables', CR_VERSION);
    }

    /** Has the school turned classroom style on? */
    function cr_ready($pdo): bool
    {
        if (!$pdo instanceof PDO || (sp_settings($pdo)['cr_on'] ?? '') !== '1') {
            return false;
        }
        try {
            cr_ensure($pdo);
            return true;
        } catch (Throwable $e) {
            error_log('classroom tables: ' . $e->getMessage());
            return false;
        }
    }

    /** One of 'ask', 'parents', 'comments'. Questions go through Student messages, so they need that part of the student portal. */
    function cr_option(PDO $pdo, string $name): bool
    {
        return (sp_settings($pdo)['cr_' . $name] ?? '') === '1' && ($name !== 'ask' || sp_feature($pdo, 'messages'));
    }

    /** The chosen class ids, or null for all. */
    function cr_classes(PDO $pdo): ?array
    {
        return (sp_settings($pdo)['cr_classes'] ?? 'all') === 'all' ? null : sp_list($pdo, 'cr_classes');
    }

    function cr_class_on(PDO $pdo, int $classId): bool
    {
        $c = cr_classes($pdo);
        return $c === null || in_array($classId, $c, true);
    }

    /** Active subjects of these classes that have a class page: [subject id => id, subject, class_id, class, teachers (names)]. */
    function cr_subjects(PDO $pdo, array $classIds): array
    {
        $classIds = array_filter(array_unique(array_map('intval', $classIds)), static fn($c) => $c > 0 && cr_class_on($pdo, $c));
        if (!$classIds || !cr_ready($pdo)) {
            return [];
        }
        $in = implode(',', $classIds);
        $out = [];
        foreach ($pdo->query("SELECT s.id, TRIM(s.subject) AS subject, s.class_id, TRIM(c.class) AS class FROM subjects s JOIN classes c ON c.id = s.class_id
                WHERE s.status = 1 AND c.status = 1 AND s.class_id IN ($in) ORDER BY c.section_id, c.class, s.subject") as $s) {
            $out[(int) $s['id']] = ['id' => (int) $s['id'], 'subject' => $s['subject'], 'class_id' => (int) $s['class_id'], 'class' => $s['class'], 'teachers' => []];
        }
        foreach ($pdo->query("SELECT s.id, t.id AS staff, TRIM(CONCAT(t.first_name, ' ', t.last_name)) AS name FROM subjects s JOIN staffs t ON t.status = 1
                AND (t.id = s.assigned OR EXISTS (SELECT 1 FROM assigned_subjects x WHERE x.subject_id = s.id AND x.teacher_id = t.id))
                WHERE s.status = 1 AND s.class_id IN ($in) ORDER BY t.id = s.assigned DESC, t.id") as $t) {
            if (isset($out[(int) $t['id']])) {
                $out[(int) $t['id']]['teachers'][(int) $t['staff']] = $t['name'];
            }
        }
        return $out;
    }

    function cr_student_subjects(PDO $pdo, array $student): array
    {
        return cr_subjects($pdo, oc_student_classes($student));
    }

    /** The subjects a teacher may look after (the rule of homework). 'mine' = teaches it; the others are of their own class. */
    function cr_staff_subjects(PDO $pdo, int $staffId): array
    {
        $may = array_column(asg_subjects($pdo, $staffId), 'class_id', 'id');
        $mine = array_flip(array_column(asg_subjects($pdo, $staffId, true), 'id'));
        $out = array_intersect_key(cr_subjects($pdo, $may), $may);
        foreach ($out as $id => &$s) {
            $s['mine'] = isset($mine[$id]);
        }
        return $out;
    }

    /** The menu item for students and parents (only where there is a page to open). */
    function cr_menu($pdo, string $href, array $classIds, array $more = []): array
    {
        return cr_ready($pdo) && array_filter($classIds, static fn($c) => cr_class_on($pdo, (int) $c)) ? [['label' => 'My classes', 'href' => $href, 'icon' => 'grid'] + $more] : [];
    }

    /** Class ids of a parent's children, for the menu. */
    function cr_parent_classes(PDO $pdo, int $parentId): array
    {
        if (!cr_ready($pdo) || !cr_option($pdo, 'parents')) {
            return [];
        }
        $out = [];
        foreach (oc_children($pdo, $parentId) as $k) {
            array_push($out, ...oc_student_classes($k));
        }
        return array_unique($out);
    }

    // ---------- Announcements and comments ----------

    /** Plain text ready to keep: no control characters or ones that turn the reading direction round. */
    function cr_clean($raw, int $max, string $what): string
    {
        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
            throw new CrError('That text could not be read. Please type it again.');
        }
        $t = str_replace(["\r\n", "\r"], "\n", $raw);
        $t = (string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F]|[\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $t);
        $t = trim((string) preg_replace('/\n{3,}/', "\n\n", $t));
        if (preg_replace('/[\p{Z}\p{C}]+/u', '', $t) === '') {
            throw new CrError('Write ' . $what . ' first.');
        }
        if (mb_strlen($t) > $max) {
            throw new CrError('That is too long: ' . number_format(mb_strlen($t)) . ' characters. The most is ' . number_format($max) . '.');
        }
        return $t;
    }

    /** Announcements of these subjects, newest first, each with 'comments' (how many stand). $old: also of earlier school years. $gone: also removed ones. */
    function cr_posts(PDO $pdo, array $subjectIds, bool $old = false, bool $gone = false): array
    {
        $ids = array_map('intval', $subjectIds);
        if (!$ids) {
            return [];
        }
        [$session] = asg_current_term($pdo);
        $st = $pdo->prepare('SELECT p.*, (SELECT COUNT(*) FROM class_comments c WHERE c.post_id = p.id AND c.deleted_at IS NULL) AS comments
            FROM class_posts p WHERE p.subject_id IN (' . implode(',', $ids) . ')' . ($gone ? '' : ' AND p.deleted_at IS NULL')
            . ($old ? '' : " AND (p.session IS NULL OR p.session = '' OR p.session = ?)") . ' ORDER BY p.created_at DESC, p.id DESC LIMIT 1000');
        $st->execute($old ? [] : [$session]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** One announcement of this subject, as in cr_posts(). */
    function cr_post(PDO $pdo, int $subjectId, int $id, bool $old = false, bool $gone = false): ?array
    {
        foreach ($id > 0 ? cr_posts($pdo, [$subjectId], $old, $gone) : [] as $p) {
            if ((int) $p['id'] === $id) {
                return $p;
            }
        }
        return null;
    }

    /** May students write under it, and read what others wrote? */
    function cr_comments_open(PDO $pdo, array $post): bool
    {
        return cr_option($pdo, 'comments') && !$post['comments_off'] && !$post['deleted_at'];
    }

    function cr_comments(PDO $pdo, int $postId, bool $gone = false): array
    {
        $st = $pdo->prepare('SELECT * FROM class_comments WHERE post_id = ?' . ($gone ? '' : ' AND deleted_at IS NULL') . ' ORDER BY id');
        $st->execute([$postId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** "Amina M." : what classmates see. */
    function cr_short_name(array $student): string
    {
        $last = trim((string) $student['lastName']);
        return trim(trim((string) $student['firstName']) . ($last !== '' ? ' ' . mb_strtoupper(mb_substr($last, 0, 1)) . '.' : ''));
    }

    /** Makes or changes an announcement. Returns its id. $subject: a row of cr_staff_subjects(). */
    function cr_save_post(PDO $pdo, array $subject, int $staffId, string $name, array $in, ?array $file, ?array $old = null): int
    {
        $body = cr_clean($in['body'] ?? '', CR_POST_MAX, 'your announcement');
        $off = empty($in['comments']) && isset($in['comments_asked']) ? 1 : (isset($in['comments_asked']) ? 0 : (int) ($old['comments_off'] ?? 0));
        $path = $old['file_path'] ?? null;
        $label = $old['file_name'] ?? null;
        if (!empty($in['remove_file'])) {
            $path = $label = null;
        }
        $now = date('Y-m-d H:i:s');
        if (!$old) { // a second tap on Post
            $st = $pdo->prepare('SELECT id FROM class_posts WHERE subject_id = ? AND staff_id = ? AND deleted_at IS NULL AND created_at > ? AND BINARY body = ? LIMIT 1');
            $st->execute([$subject['id'], $staffId, date('Y-m-d H:i:s', time() - 120), $body]);
            if ($twice = $st->fetchColumn()) {
                return (int) $twice;
            }
        }
        $new = null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if (($problem = upload_problem($file, ASG_MAX_BYTES)) !== null) {
                throw new CrError($problem);
            }
            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new CrError('The file could not be uploaded. Please try again.');
            }
            try {
                $ext = lms_check_upload_name((string) $file['name']);
                $dir = lms_ensure_dir('assignments');
            } catch (Exception $e) {
                throw new CrError($e->getMessage());
            }
            $new = 'assignments/' . uniqid('post_', true) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $dir . basename($new))) {
                throw new CrError('The file could not be kept on the server. Please try again.');
            }
            $path = $new;
            $label = mb_substr(basename(str_replace('\\', '/', (string) $file['name'])), 0, 255);
        }
        try {
            if ($old) {
                $changed = $body !== $old['body'] || $path !== $old['file_path'];
                $pdo->prepare('UPDATE class_posts SET body = ?, file_path = ?, file_name = ?, comments_off = ?, edited_at = ? WHERE id = ? AND deleted_at IS NULL')
                    ->execute([$body, $path, $label, $off, $changed ? $now : $old['edited_at'], (int) $old['id']]);
                $id = (int) $old['id'];
            } else {
                [$session, $term] = asg_current_term($pdo);
                $pdo->prepare('INSERT INTO class_posts (subject_id, class_id, staff_id, author, body, file_path, file_name, comments_off, session, term, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$subject['id'], $subject['class_id'], $staffId, mb_substr($name, 0, 150), $body, $path, $label, $off, $session ?: null, $term ?: null, $now]);
                $id = (int) $pdo->lastInsertId();
            }
        } catch (Throwable $e) {
            if ($new) {
                lms_delete_file($new);
            }
            throw $e;
        }
        if (!empty($old['file_path']) && $old['file_path'] !== $path) {
            lms_delete_file($old['file_path']);
        }
        if (!$old) {
            cr_tell_new($pdo, $subject, $id, $name);
        }
        return $id;
    }

    /** A new announcement: the students, and the parents when they may see the pages. Never with its text. */
    function cr_tell_new(PDO $pdo, array $subject, int $id, string $name): void
    {
        try {
            $q = '?s=' . $subject['id'] . '&post=' . $id;
            $text = [$name . ' posted in ' . $subject['subject'] . ', ' . $subject['class'] . '.', 'Open the app to read it.'];
            sp_push($pdo, $subject['class_id'], 'New announcement', $text, 'dashboard/class.php' . $q, 'class_post', 'post' . $id);
            if (cr_option($pdo, 'parents')) {
                require_once __DIR__ . '/notices.php';
                notice($pdo, 'class_post_parent', 'parent', notice_parents($pdo, oc_class_students($pdo, $subject['class_id'])), 'New announcement', $text, 'dashboard/class-pages.php' . $q, 'post' . $id);
            }
        } catch (Throwable $e) {
            error_log('classroom notice: ' . $e->getMessage()); // the announcement itself is kept
        }
    }

    /** Takes an announcement away from everybody. The words stay for the school office; the file goes. */
    function cr_remove_post(PDO $pdo, array $post, string $by): void
    {
        $pdo->prepare('UPDATE class_posts SET deleted_at = ?, deleted_by = ?, file_path = NULL, file_name = NULL WHERE id = ? AND deleted_at IS NULL')
            ->execute([date('Y-m-d H:i:s'), mb_substr($by, 0, 150), (int) $post['id']]);
        if (!empty($post['file_path'])) {
            lms_delete_file($post['file_path']);
        }
        require_once __DIR__ . '/notices.php';
        foreach (['class_post' => ['students'], 'class_post_parent' => ['parents'], 'class_reply' => ['students'], 'class_comment' => ['staffs']] as $kind => $who) {
            notice_withdraw($pdo, $kind, 'post' . (int) $post['id'], $who);
        }
    }

    /** Keeps a comment of a student ($student) or a teacher ($staffId). The caller has checked that they may see the post. */
    function cr_add_comment(PDO $pdo, array $subject, array $post, $raw, string $name, ?array $student, ?int $staffId = null): void
    {
        if (!cr_comments_open($pdo, $post)) {
            throw new CrError('Comments are closed here.');
        }
        $body = cr_clean($raw, CR_COMMENT_MAX, 'your comment');
        $col = $student ? 'student_id' : 'staff_id';
        $who = $student ? (int) $student['id'] : (int) $staffId;
        $st = $pdo->prepare("SELECT COUNT(*) FROM class_comments WHERE post_id = ? AND $col = ? AND created_at > ? AND BINARY body = ? AND deleted_at IS NULL");
        $st->execute([(int) $post['id'], $who, date('Y-m-d H:i:s', time() - 120), $body]);
        if ($st->fetchColumn()) {
            return; // a second tap on Send
        }
        if ($student) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM class_comments WHERE student_id = ? AND created_at > ?');
            $st->execute([$who, date('Y-m-d H:i:s', time() - 3600)]);
            if ((int) $st->fetchColumn() >= CR_HOURLY) {
                throw new CrError('You have written ' . CR_HOURLY . ' comments in the last hour. Please wait a while, then send this one.');
            }
        }
        $pdo->prepare("INSERT INTO class_comments (post_id, $col, author, body, created_at) VALUES (?, ?, ?, ?, ?)")
            ->execute([(int) $post['id'], $who, mb_substr($name, 0, 150), $body, date('Y-m-d H:i:s')]);
        try {
            require_once __DIR__ . '/notices.php';
            $q = '?s=' . $subject['id'] . '&post=' . (int) $post['id'];
            $where = $subject['subject'] . ', ' . $subject['class'];
            if ($student) {
                $own = isset(cr_staff_subjects($pdo, (int) $post['staff_id'])[$subject['id']]); // the writer may have left the class since
                $to = $own ? [(int) $post['staff_id']] : array_keys($subject['teachers']);
                notice($pdo, 'class_comment', 'staff', $to, 'New comments', [$where . ': ' . $name . ' wrote under ' . ($own ? 'your' : 'an') . ' announcement.', 'Open the app to read them.'],
                    ['staffs' => 'academics/class-pages.php' . $q, 'admin' => 'academics/class-pages.php' . $q], 'post' . (int) $post['id']);
            } else {
                $st = $pdo->prepare('SELECT DISTINCT student_id FROM class_comments WHERE post_id = ? AND student_id IS NOT NULL AND deleted_at IS NULL');
                $st->execute([(int) $post['id']]);
                $ids = array_intersect(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)), oc_class_students($pdo, $subject['class_id']));
                sp_push($pdo, array_values($ids), 'Your teacher answered', [$name . ' wrote a comment in ' . $subject['subject'] . '.', 'Open the app to read it.'], 'dashboard/class.php' . $q, 'class_reply', 'post' . (int) $post['id']);
            }
        } catch (Throwable $e) {
            error_log('classroom comment notice: ' . $e->getMessage());
        }
    }

    /** Takes a comment off the page; the office still sees it. $studentId: only their own. */
    function cr_remove_comment(PDO $pdo, int $postId, int $id, string $by, ?int $studentId = null): bool
    {
        $st = $pdo->prepare('UPDATE class_comments SET deleted_at = ?, deleted_by = ? WHERE id = ? AND post_id = ? AND deleted_at IS NULL' . ($studentId ? ' AND student_id = ?' : ''));
        $st->execute(array_merge([date('Y-m-d H:i:s'), mb_substr($by, 0, 150), $id, $postId], $studentId ? [$studentId] : []));
        return $st->rowCount() > 0;
    }

    /** The teacher who gets this student's question about a subject: [id, name], or null when nobody of the subject can answer. */
    function cr_asks(PDO $pdo, array $student, array $subject, int $first = 0): ?array
    {
        if (!cr_option($pdo, 'ask')) {
            return null;
        }
        require_once __DIR__ . '/student-messages.php';
        static $can = [];
        $can[(int) $student['id']] ??= smsg_teachers($pdo, $student);
        $ok = array_intersect_key($subject['teachers'], $can[(int) $student['id']]);
        if (!$ok) {
            return null;
        }
        $id = isset($ok[$first]) ? $first : array_key_first($ok);
        return [$id, $ok[$id]];
    }

    /** Sends the question as a private message, so the teacher answers in the inbox they already use and the office can read it. */
    function cr_ask(PDO $pdo, array $student, array $subject, ?array $item, $raw, string $name): string
    {
        $to = cr_asks($pdo, $student, $subject, (int) ($item['post']['staff_id'] ?? 0));
        if (!$to) {
            throw new CrError('Questions are closed at the moment.');
        }
        [$text, $wrong] = smsg_clean($raw);
        if ($wrong !== '') {
            throw new CrError($wrong);
        }
        if (smsg_too_many($pdo, (int) $student['id'])) {
            throw new CrError('You have sent ' . SMSG_HOURLY . ' messages in the last hour. Please wait a while, then send this one.');
        }
        $about = 'About ' . $subject['subject'] . ($item ? ': ' . mb_strimwidth((string) preg_replace('/\s+/u', ' ', $item['title']), 0, 90, '…') : '');
        if (smsg_send($pdo, [(int) $student['id']], $to[0], true, $name, $about . "\n" . $text)) {
            $pdo->prepare('INSERT INTO class_questions (subject_id, item, student_id, staff_id, asked_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([$subject['id'], $item['key'] ?? '', (int) $student['id'], $to[0], date('Y-m-d H:i:s')]);
        }
        return $to[1];
    }

    // ---------- What is on a class page ----------

    function cr_item(string $key, string $kind, int $at, string $title, string $sub, string $icon, string $href, array $more = []): array
    {
        return $more + ['key' => $key, 'kind' => $kind, 'at' => $at, 'title' => $title, 'sub' => $sub, 'icon' => $icon, 'href' => $href, 'tone' => '', 'badge' => null, 'out' => false,
            'due' => null, 'todo' => false, 'live' => false, 'week' => null, 'topic' => '', 'post' => null];
    }

    function cr_post_item(array $p): array
    {
        return cr_item('post' . (int) $p['id'], 'post', (int) strtotime((string) $p['created_at']), mb_strimwidth(trim((string) preg_replace('/\s+/u', ' ', $p['body'])), 0, 110, '…'), $p['author'], 'message-square', '', ['post' => $p]);
    }

    function cr_num($n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    }

    /** Materials of a subject among $files; those of no class are for every class. */
    function cr_files(array $files, array $subject): array
    {
        $low = static fn($v): string => mb_strtolower(trim((string) $v));
        return array_filter($files, static fn($f) => $low($f['subject']) === $low($subject['subject']) && in_array($low($f['class']), ['', $low($subject['class'])], true));
    }

    function cr_file_item(array $f, string $href, int $term): array
    {
        $one = ['document' => 'Document', 'video' => 'Video', 'audio' => 'Audio', 'image' => 'Picture', 'link' => 'Website', 'note' => 'Note'];
        $sub = implode(' · ', array_filter([$one[$f['type']] ?? 'File', trim((string) $f['topic']), in_array($f['type'], ['link', 'note'], true) || !$f['size'] ? '' : lms_human_size($f['size'])]));
        return cr_item('file' . (int) $f['id'], 'material', (int) strtotime((string) $f['uploaded_at']), (string) $f['title'], $sub, lms_type_icon($f['type']), $href,
            ['out' => !in_array($f['type'], ['note', 'video', 'audio', 'image'], true), 'week' => $f['week'] && (!$f['term'] || (int) $f['term'] === $term) ? (int) $f['week'] : null, 'topic' => trim((string) $f['topic'])]);
    }

    /** Online classes worth a line: on now, the next one, and past ones with a recording or notes. $rows: public rows, any order. */
    function cr_online_items(array $rows, string $href): array
    {
        usort($rows, static fn($a, $b) => $a['starts_at'] <=> $b['starts_at']);
        $out = [];
        $next = false;
        foreach ($rows as $r) {
            $live = in_array($r['state'], ['open', 'live'], true);
            $over = $r['state'] === 'ended';
            if ($r['state'] === 'cancelled' || ($over && !$r['recording'] && !$r['notes']) || (!$over && !$live && $next)) {
                continue;
            }
            $next = $next || (!$over && !$live);
            $what = implode(' and ', array_filter([$r['recording'] ? 'recording' : '', $r['notes'] ? 'notes' : '']));
            $out[] = cr_item('oc' . $r['id'], 'online', $over ? $r['starts_at'] : min(time(), (int) ($r['made'] ?? $r['starts_at'])), $r['title'],
                $over ? 'Online class · ' . $what : 'Online class · ' . oc_when($r['starts_at']), 'video', $href,
                ['tone' => $live ? 'accent' : '', 'badge' => $live ? ['On now', 'success'] : null, 'live' => $live, 'todo' => $live, 'due' => $over ? null : $r['starts_at']]);
        }
        return $out;
    }

    /**
     * Everything one student has in these subjects: [subject id => items, newest first]. $subjects: rows of cr_student_subjects().
     * $parent: as the parent of this child sees it (no tests, materials for parents, links to the parent portal).
     */
    function cr_student_items(PDO $pdo, array $student, array $subjects, int $parent = 0): array
    {
        $out = array_fill_keys(array_keys($subjects), []);
        $kid = (int) $student['id'];
        $try = static function (string $what, callable $f): void { // a part that fails leaves the others standing
            try {
                $f();
            } catch (Throwable $e) {
                error_log("classroom $what: " . $e->getMessage());
            }
        };
        [, $term] = asg_current_term($pdo);
        $try('posts', static function () use ($pdo, $subjects, &$out): void {
            foreach (cr_posts($pdo, array_keys($subjects)) as $p) {
                $out[(int) $p['subject_id']][] = cr_post_item($p);
            }
        });
        $try('homework', static function () use ($pdo, $student, $kid, $parent, &$out): void {
            asg_ensure($pdo);
            foreach (asg_for_student($pdo, $student) as $a) {
                if (!isset($out[(int) $a['subject_id']])) {
                    continue;
                }
                $marked = $a['my_score'] !== null;
                $in = $a['sub_id'] || in_array($a['my_status'], ['done', 'late', 'excused'], true);
                $late = !$marked && !$in && $a['due_date'] && $a['due_date'] < date('Y-m-d');
                $out[(int) $a['subject_id']][] = cr_item('hw' . (int) $a['id'], 'homework', (int) strtotime((string) ($a['created_at'] ?? '')), (string) $a['title'],
                    $marked ? 'Homework · ' . cr_num($a['my_score']) . ' of ' . cr_num($a['max_score']) : ($in ? 'Homework' : 'Homework · ' . lcfirst(asg_due($a['due_date'])[0])), 'clipboard',
                    $parent ? 'assignments.php?show=all#hw-' . (int) $a['id'] . '-' . $kid : 'homework.php#hw' . (int) $a['id'],
                    ['tone' => $marked || $in ? 'ok' : 'accent', 'badge' => $marked ? ['Marked', 'success'] : ($in ? ['Handed in', 'success'] : ($late ? ['Late', 'danger'] : ['To do', 'warning'])),
                        'todo' => !$marked && !$in && $a['my_status'] !== 'missing', 'due' => $a['due_date'] ? (int) strtotime($a['due_date'] . ' 23:59:59') : null]);
            }
        });
        $try('materials', static function () use ($pdo, $student, $subjects, $parent, $term, &$out): void {
            lms_ensure($pdo);
            $files = $parent ? lms_parent_files($pdo, $parent) : lms_student_files($pdo, $student);
            foreach ($subjects as $id => $s) {
                foreach (cr_files($files, $s) as $f) {
                    $out[$id][] = cr_file_item($f, ($parent ? 'material-file.php?id=' : 'material.php?id=') . (int) $f['id'], (int) $term);
                }
            }
        });
        if (!$parent && sp_feature($pdo, 'tests')) {
            $try('tests', static function () use ($pdo, $student, $kid, &$out): void {
                require_once __DIR__ . '/cbt.php';
                $allowed = sp_results_allowed($pdo, $kid);
                foreach (cbt_for_student($pdo, $student) as $state => $list) {
                    foreach ($list as $t) {
                        if (!isset($out[(int) $t['subject_id']])) {
                            continue;
                        }
                        $practice = $t['kind'] === 'practice';
                        $name = $practice ? 'Practice test' : 'Test';
                        $made = (int) strtotime((string) $t['created_at']);
                        $more = ['tone' => 'accent'];
                        $sub = $name;
                        $href = 'tests.php';
                        if ($state === 'open') {
                            $href = 'test.php?id=' . (int) $t['id'];
                            $sub .= ($t['closes_at'] !== null ? ' · closes ' . cbt_when($t['closes_at']) : ' · open now');
                            $more += ['badge' => $practice ? null : ['To do', 'warning'], 'todo' => !$practice, 'due' => $t['closes_at'] !== null ? (int) $t['closes_at'] : null];
                        } elseif ($state === 'upcoming') {
                            $sub .= ' · opens ' . cbt_when($t['opens_at']);
                        } else {
                            $r = !$t['missed'] && ($allowed || $practice) ? cbt_result($pdo, $t['attempt']) : null;
                            $sub .= $r ? ' · you scored ' . cbt_num($r['score']) . ' of ' . cbt_num($r['max']) : ($t['missed'] ? ' · closed' : ' · handed in');
                            $more = ['tone' => $t['missed'] ? '' : 'ok', 'badge' => $t['missed'] ? ['Not taken', 'secondary'] : ['Done', 'success']];
                        }
                        $out[(int) $t['subject_id']][] = cr_item('test' . (int) $t['id'], 'test', $t['opens_at'] !== null && $state !== 'upcoming' ? max($made, (int) $t['opens_at']) : $made, (string) $t['title'], $sub, 'edit-3', $href, $more);
                    }
                }
            });
        }
        if (oc_ready($pdo)) {
            $try('online classes', static function () use ($pdo, $student, $subjects, $kid, $parent, &$out): void {
                $of = [];
                foreach (oc_rows($pdo, 'SELECT id, subject_id, created_at FROM online_classes WHERE subject_id IN (' . oc_marks($subjects) . ')', array_keys($subjects)) as $r) {
                    $of[(int) $r['id']] = [(int) $r['subject_id'], (int) strtotime((string) $r['created_at'])];
                }
                $all = oc_for_student($pdo, $student);
                $by = [];
                foreach (array_merge($all['today'], $all['next'], $all['past']) as $r) {
                    if (isset($of[$r['id']])) {
                        $by[$of[$r['id']][0]][] = $r + ['made' => $of[$r['id']][1]];
                    }
                }
                foreach ($by as $id => $rows) {
                    array_push($out[$id], ...cr_online_items($rows, 'online-classes.php' . ($parent ? '#child' . $kid : '')));
                }
            });
        }
        return array_map('cr_sort', $out);
    }

    /** What a teacher or the office sees on the page of one subject: the same things, with how far the class is. $viewer as in student-school.php. */
    function cr_school_items(PDO $pdo, array $viewer, array $subject, bool $old = false): array
    {
        $to = ['staff' => ['../assessments/assignments.php', '../resources/file.php', '../assessments/tests.php', 'online-classes.php'],
            'admin' => ['assignments.php', '../resources/file.php', 'tests.php', 'online-classes.php'],
            'super-admin' => ['assignments.php', 'file.php', 'tests.php', 'online-classes.php']][$viewer['kind']];
        [$session, $term] = asg_current_term($pdo);
        $id = $subject['id'];
        $mine = static fn($staffId): bool => $viewer['office'] || (int) $staffId === $viewer['id']; // tests and online classes open only for their own teacher
        $out = [];
        foreach (cr_posts($pdo, [$id], $old, $viewer['office']) as $p) {
            $out[] = cr_post_item($p);
        }
        $this_ = static fn($r): bool => $old || (string) ($r['session'] ?? '') === '' || $r['session'] === $session;
        $try = static function (string $what, callable $f): void {
            try {
                $f();
            } catch (Throwable $e) {
                error_log("classroom $what: " . $e->getMessage());
            }
        };
        $try('homework', static function () use ($pdo, $id, $to, $this_, $viewer, &$out): void {
            asg_ensure($pdo);
            foreach (array_filter(asg_list($pdo, ['subject_id' => $id]), $this_) as $a) {
                $all = (int) $a['pupils'];
                $in = min($all, max((int) $a['handed_in'], (int) $a['marked']));
                $out[] = cr_item('hw' . (int) $a['id'], 'homework', (int) strtotime((string) ($a['created_at'] ?? '')), (string) $a['title'], 'Homework · ' . lcfirst(asg_due($a['due_date'])[0]) . " · $in of $all handed in",
                    'clipboard', $viewer['office'] || asg_teacher_can($pdo, $a, $viewer['id']) ? $to[0] . '?id=' . (int) $a['id'] : '', ['tone' => 'accent', 'due' => $a['due_date'] ? (int) strtotime($a['due_date'] . ' 23:59:59') : null, 'part' => $all ? (int) round($in / $all * 100) : 0]);
            }
        });
        $try('materials', static function () use ($pdo, $subject, $to, $term, $viewer, &$out): void {
            lms_ensure($pdo);
            $st = $pdo->prepare("SELECT * FROM files WHERE (for_students = 1 OR audience = 'parents') AND TRIM(subject) = ? ORDER BY uploaded_at DESC");
            $st->execute([$subject['subject']]);
            foreach (cr_files($st->fetchAll(PDO::FETCH_ASSOC), $subject) as $f) {
                if (!$viewer['office'] && !lms_staff_can_see($f, $viewer['id'])) {
                    continue;
                }
                $i = cr_file_item($f, $to[1] . '?id=' . (int) $f['id'], (int) $term);
                $out[] = ['sub' => $i['sub'] . ($f['for_students'] ? '' : ' · parents only'), 'out' => true] + $i;
            }
        });
        if (sp_feature($pdo, 'tests')) {
            $try('tests', static function () use ($pdo, $subject, $id, $to, $this_, $mine, $viewer, &$out): void {
                require_once __DIR__ . '/cbt.php';
                foreach (array_filter(cbt_list($pdo, ['class_id' => $subject['class_id'], 'subject' => $subject['subject']]), $this_) as $t) {
                    if ((int) $t['subject_id'] !== $id) {
                        continue;
                    }
                    $state = cbt_state($t);
                    if ($state === 'draft' && !$mine($t['teacher_id'])) {
                        continue;
                    }
                    $made = (int) strtotime((string) $t['created_at']);
                    $n = (int) $t['started'];
                    $out[] = cr_item('test' . (int) $t['id'], 'test', $t['opens_at'] !== null && $state !== 'upcoming' ? max($made, min(time(), (int) $t['opens_at'])) : $made, (string) $t['title'],
                        ($t['kind'] === 'practice' ? 'Practice test' : 'Test') . ' · ' . ($state === 'upcoming' ? 'opens ' . cbt_when($t['opens_at']) : ($state === 'draft' ? ($viewer['office'] ? 'not open to students yet' : 'only you see it until you open it') : $n . ($n === 1 ? ' student has' : ' students have') . ' taken it')),
                        'edit-3', $mine($t['teacher_id']) ? $to[2] . '?id=' . (int) $t['id'] : '', ['tone' => $state === 'closed' ? 'ok' : 'accent', 'badge' => ['draft' => ['Draft', 'secondary'], 'open' => ['Open', 'success'], 'upcoming' => null, 'closed' => null][$state]]);
                }
            });
        }
        if (oc_ready($pdo)) {
            $try('online classes', static function () use ($pdo, $id, $to, $session, $old, $mine, &$out): void {
                $rows = $who = [];
                foreach (oc_select($pdo, "o.subject_id = ? AND o.status = 'on'" . ($old ? '' : ' AND (o.session IS NULL OR o.session = ? OR o.ends_at > ?)'), $old ? [$id] : [$id, $session, time()]) as $r) {
                    $who[(int) $r['id']] = $r['teacher_id'];
                    $rows[] = ['made' => (int) strtotime((string) $r['created_at'])] + oc_public($r, time(), false);
                }
                foreach (cr_online_items($rows, $to[3]) as $i) {
                    $n = (int) substr($i['key'], 2);
                    $out[] = ['href' => $mine($who[$n]) ? $to[3] . '?id=' . $n : ''] + $i;
                }
            });
        }
        return cr_sort($out);
    }

    /** Newest first. */
    function cr_sort(array $items): array
    {
        usort($items, static fn($a, $b) => [$b['live'], $b['at'], $b['key']] <=> [$a['live'], $a['at'], $a['key']]);
        return $items;
    }

    /** For Classwork: [['title' => 'Week 11: Simple interest', 'items' => []], ...], newest week first. Announcements are not work. */
    function cr_weeks(PDO $pdo, array $subject, array $items): array
    {
        static $start = null;
        [$session, $term] = asg_current_term($pdo);
        if ($start === null) {
            try {
                $st = $pdo->prepare('SELECT start_date FROM academic_terms WHERE session = ? AND term_id = ?');
                $st->execute([$session, $term]);
                $start = (int) strtotime((string) ($st->fetchColumn() ?: '')) ?: 0;
            } catch (Throwable $e) {
                $start = 0; // no dates of terms at this school
            }
        }
        $topics = [];
        try {
            $st = $pdo->prepare('SELECT week, topic FROM scheme_of_work WHERE class_id = ? AND subject_id = ? AND term = ?');
            $st->execute([$subject['class_id'], $subject['id'], (int) $term]);
            $topics = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable $e) {
            // no scheme of work
        }
        $out = [];
        foreach ($items as $i) {
            if ($i['kind'] === 'post') {
                continue;
            }
            $week = $i['week'];
            if ($week === null && $start && $i['at'] >= $start) {
                $week = intdiv(intdiv($i['at'] - $start, 86400), 7) + 1;
                $week = $week <= 15 ? $week : null;
            }
            if ($week !== null) {
                $k = $start ? $start + ($week - 1) * 604800 : PHP_INT_MAX - 100 + $week;
                $out[$k]['title'] ??= 'Week ' . $week . (trim((string) ($topics[$week] ?? '')) !== '' ? ': ' . trim($topics[$week]) : '');
            } else {
                $k = (int) strtotime('monday this week', $i['at']);
                $out[$k]['title'] ??= 'Week of ' . date(date('Y', $k) === date('Y') ? 'j F' : 'j F Y', $k);
            }
            $out[$k]['items'][] = $i;
        }
        krsort($out);
        return array_values($out);
    }

    // ---------- New, seen, next lesson ----------

    /** When the student last opened each class page: [subject id => time]. */
    function cr_seen(PDO $pdo, int $studentId): array
    {
        $st = $pdo->prepare('SELECT subject_id, seen_at FROM class_visits WHERE student_id = ?');
        $st->execute([$studentId]);
        return array_map('strtotime', $st->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /** Reading one announcement, from its notice: it counts as seen when no older one still waits. */
    function cr_saw_post(PDO $pdo, int $studentId, array $post): void
    {
        $seen = cr_seen($pdo, $studentId)[(int) $post['subject_id']] ?? 0;
        $at = (int) strtotime((string) $post['created_at']);
        $newer = false;
        foreach ($at > $seen ? cr_posts($pdo, [(int) $post['subject_id']]) : [] as $p) {
            $t = (int) strtotime((string) $p['created_at']);
            if ($t < $at && $t > max($seen, time() - 7 * 86400)) {
                return;
            }
            $newer = $newer || $t > $at;
        }
        if ($at > $seen) {
            cr_saw($pdo, $studentId, (int) $post['subject_id'], $newer ? $at : time());
        }
    }

    function cr_saw(PDO $pdo, int $studentId, int $subjectId, ?int $at = null): void
    {
        if (defined('EARLY_PAGE')) {
            return; // made ready before the tap: nobody has looked yet
        }
        try {
            $pdo->prepare('INSERT INTO class_visits (student_id, subject_id, seen_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE seen_at = VALUES(seen_at)')->execute([$studentId, $subjectId, date('Y-m-d H:i:s', $at ?? time())]);
        } catch (Throwable $e) {
            error_log('classroom visit: ' . $e->getMessage());
        }
    }

    /** How many items came since the last look (a page never opened: of the last 7 days). */
    function cr_new(array $items, ?int $seen): int
    {
        $from = $seen ?? time() - 7 * 86400;
        return count(array_filter($items, static fn($i) => $i['at'] > $from && $i['at'] <= time()));
    }

    /** For the number on the menu: announcements the student has not seen. */
    function cr_unseen_posts(PDO $pdo, array $student): int
    {
        $classes = array_filter(oc_student_classes($student), static fn($c) => cr_class_on($pdo, $c));
        if (!$classes || !cr_ready($pdo)) {
            return 0;
        }
        [$session] = asg_current_term($pdo);
        $st = $pdo->prepare('SELECT COUNT(*) FROM class_posts p JOIN subjects s ON s.id = p.subject_id AND s.status = 1 LEFT JOIN class_visits v ON v.subject_id = p.subject_id AND v.student_id = ?
            WHERE s.class_id IN (' . implode(',', $classes) . ") AND p.deleted_at IS NULL AND (p.session IS NULL OR p.session = '' OR p.session = ?) AND p.created_at > COALESCE(v.seen_at, ?)");
        $st->execute([(int) $student['id'], $session, date('Y-m-d H:i:s', time() - 7 * 86400)]);
        return (int) $st->fetchColumn();
    }

    /** "today, 11:20am" of the next lesson of each subject of a class: [subject id => text]. */
    function cr_next_lessons(PDO $pdo, int $classId): array
    {
        $out = [];
        try {
            require_once __DIR__ . '/timetable.php';
            $periods = timetable_periods($pdo);
            $grid = timetable_grid($pdo, 'class_id', $classId);
            for ($d = 0; $d < 8 && $grid; $d++) {
                $at = strtotime("+$d days");
                foreach ($periods as $p) {
                    $x = $grid[(int) date('N', $at)][(int) $p['id']] ?? null;
                    if ($x && $x['subject_id'] && !isset($out[(int) $x['subject_id']]) && ($d > 0 || date('H:i:s') < $p['end_time'])) {
                        $out[(int) $x['subject_id']] = ($d === 0 ? 'today' : ($d === 1 ? 'tomorrow' : date('l', $at))) . ', ' . timetable_time($p['start_time']);
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('classroom timetable: ' . $e->getMessage());
        }
        return $out;
    }
}

<?php
/**
 * Online classes: Rinda keeps the plan, the notices and who joined; the video itself runs in Google Meet, Zoom or any other
 * service behind an https link. Off until the school turns it on in Settings > Online classes (app_settings: oc_on, oc_tables);
 * its two tables are made then. Works with the student portal on or off. Every moment is in seconds, from time().
 *
 * THE MEETING LINK never goes into a page, a list or a notice. Students and parents get it only as the answer to the Join button:
 * oc_join() checks the class, the child and the clock, notes who joined, and gives the link to oc_go(). No row that these pages
 * receive has it, only 'host' ("meet.google.com") to show beside the button.
 *
 * FOR THE STUDENT AND PARENT PAGES. First: if (!oc_ready($pdo)) go home. $student is the row of student/settings.php, or oc_child().
 *   oc_for_student($pdo, $student)       ['first' => row|null (on now, else the next one), 'today' => [], 'next' => [], 'past' => []]
 *   oc_for_parent($pdo, $parentId)       the same for each child who is at the school: [student id => ['child' => row, 'classes' => as above]]
 *   oc_child($pdo, $parentId, $id)       the child's row if it is this parent's own, else null
 *   oc_join($pdo, $student, $id, $parentId = 0)   the link, and the join is noted (by the student, or by this parent for the child).
 *                                        Throws OcError with the text to show. Call it only for a POST with a good form token, then:
 *   oc_go($link)                         sends the browser there and ends. Put the button in <form method="post" target="_blank" rel="noopener noreferrer">.
 *   oc_soon($pdo, $student)              rows that are on now or start within the hour (home page, number on the menu)
 *   oc_bell_lines($rows)                 those rows as lines for student_news()['items']
 *   oc_bell_parent($pdo, $parentId)      the same as items for parent_notif_items(), for all children
 * Each class row: id, title, subject, class, teacher, starts_at, ends_at, minutes, host, weekly (bool), joined (bool),
 *   state     soon | open (may join, not started) | live | ended | cancelled
 *   can       may join now          opens_at, opens_in   when Join starts to work, and in how many seconds (0 = already)
 *   ends_in   seconds until the end when nobody can join any more (0 = over)
 *   recording, recording_host, notes   only after the end, null when the teacher added none
 * Time as text: oc_when($at).
 */
declare(strict_types=1);

require_once __DIR__ . '/student-portal.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('oc_ready')) {
    /** A refusal whose text may be shown to the person. */
    class OcError extends RuntimeException
    {
    }

    /** Counted up when OC_TABLES changes. */
    define('OC_VERSION', '1');
    /** Join works from this many seconds before the start. */
    define('OC_EARLY', 600);
    /** A weekly class can be planned for this many weeks. */
    define('OC_WEEKS', 16);
    /** In the demo every class opens this page, so that a visitor's link is never opened by another visitor. */
    define('OC_DEMO_LINK', 'https://meet.google.com/');

    /**
     * status: on | cancelled. Classes of one weekly plan have the same series_id (the id of the first one).
     * roster: the students of the class at the first join, so that a later change of class does not alter who was expected.
     * parent_id 0 = the student joined, else this parent joined for the child.
     */
    define('OC_TABLES', [
        "CREATE TABLE IF NOT EXISTS online_classes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  series_id INT NULL,
  class_id INT NOT NULL,
  subject_id INT NOT NULL,
  teacher_id INT NULL,
  title VARCHAR(200) NOT NULL,
  starts_at INT NOT NULL,
  ends_at INT NOT NULL,
  minutes INT NOT NULL,
  link VARCHAR(500) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'on',
  recording VARCHAR(500) NULL,
  notes TEXT NULL,
  roster TEXT NULL,
  session VARCHAR(20) NULL,
  created_by VARCHAR(150) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_class (class_id, starts_at),
  KEY idx_teacher (teacher_id, starts_at),
  KEY idx_series (series_id),
  KEY idx_ends (ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "CREATE TABLE IF NOT EXISTS online_class_joins (
  online_class_id INT NOT NULL,
  student_id INT NOT NULL,
  parent_id INT NOT NULL DEFAULT 0,
  first_at INT NOT NULL,
  last_at INT NOT NULL,
  times INT NOT NULL DEFAULT 1,
  PRIMARY KEY (online_class_id, student_id, parent_id),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    ]);

    /** Makes the two tables where they are missing. */
    function oc_ensure(PDO $pdo): void
    {
        if ((sp_settings($pdo)['oc_tables'] ?? '') === OC_VERSION) {
            return;
        }
        foreach (OC_TABLES as $sql) {
            table_make($pdo, $sql);
        }
        sp_save($pdo, 'oc_tables', OC_VERSION);
    }

    /** Has the school turned online classes on? */
    function oc_ready($pdo): bool
    {
        if (!$pdo instanceof PDO || (sp_settings($pdo)['oc_on'] ?? '') !== '1') {
            return false;
        }
        try {
            oc_ensure($pdo);
            return true;
        } catch (Throwable $e) {
            error_log('online classes tables: ' . $e->getMessage());
            return false;
        }
    }

    /** The menu item for a portal; none while the feature is off. Used in the menus as ...oc_menu($GLOBALS['pdo'] ?? null, 'dashboard/online-classes.php') */
    function oc_menu($pdo, string $href, array $more = []): array
    {
        return oc_ready($pdo) ? [['label' => 'Online classes', 'href' => $href, 'icon' => 'video'] + $more] : [];
    }

    function oc_rows(PDO $pdo, string $sql, array $args = []): array
    {
        $st = $pdo->prepare($sql);
        $st->execute($args);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** "?, ?, ?" */
    function oc_marks(array $a): string
    {
        return implode(', ', array_fill(0, count($a), '?'));
    }

    // ---------- Links ----------

    /** The link as it is stored, or an OcError that says what is wrong. $what: 'meeting' or 'recording'. */
    function oc_link($v, string $what = 'meeting'): string
    {
        $s = is_string($v) ? trim($v) : '';
        if ($s === '') {
            throw new OcError("Paste the $what link.");
        }
        if (strlen($s) > 500) {
            throw new OcError("The $what link is too long. Paste only the link itself.");
        }
        if (preg_match('/\s/', $s)) {
            throw new OcError("Paste only the $what link, without other words or spaces.");
        }
        if (preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+/~i', $s)) { // Google Meet copies it as meet.google.com/abc-defg-hij
            $s = 'https://' . $s;
        }
        if (stripos($s, 'https://') !== 0) {
            throw new OcError("The $what link must start with https://");
        }
        $u = parse_url($s);
        $host = strtolower((string) ($u['host'] ?? ''));
        if (!preg_match('/^[\x21-\x7E]+$/', $s) || preg_match('/["<>\\\\^`{|}]/', $s) || !$u || isset($u['user']) || isset($u['pass']) || !in_array($u['port'] ?? 443, [443], true)
            || strlen($host) > 253 || !preg_match('/^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+(xn--[a-z0-9-]{2,59}|[a-z]{2,63})$/', $host)
            || preg_match('/(^|\.)(localhost|local|internal|intranet|lan|home|corp|arpa|test|invalid|onion)$/', $host)) {
            throw new OcError("That is not a $what link we can use. Copy it again from Google Meet, Zoom or Teams.");
        }
        $own = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
        if ($host === $own) {
            throw new OcError("That is a page of this website, not a $what link.");
        }
        if (trim($u['path'] ?? '', '/') === '' && !isset($u['query']) && !isset($u['fragment'])) {
            throw new OcError("That is only the front page of $host. Copy the full $what link.");
        }
        return 'https://' . $host . substr($s, strlen('https://') + strlen((string) $u['host']) + (isset($u['port']) ? strlen(':' . $u['port']) : 0));
    }

    function oc_host(?string $link): string
    {
        return strtolower((string) parse_url((string) $link, PHP_URL_HOST));
    }

    /** Must every class open the demo link now? */
    function oc_demo(): bool
    {
        return demo_active() || demo_on();
    }

    /** Sends the browser to a checked link, without telling that site where it came from, and ends. */
    function oc_go(string $link): void
    {
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
        header('Location: ' . $link, true, 303);
        exit;
    }

    // ---------- Time ----------

    /** "today, 4:00pm", "Thu 26 Nov, 4:00pm" */
    function oc_when($at): string
    {
        $at = (int) $at;
        $day = date('Y-m-d', $at);
        return ($day === date('Y-m-d') ? 'today' : ($day === date('Y-m-d', strtotime('tomorrow')) ? 'tomorrow' : date(substr($day, 0, 4) === date('Y') ? 'D j M' : 'D j M Y', $at))) . date(', g:ia', $at);
    }

    /** soon | open | live | ended | cancelled */
    function oc_state(array $r, ?int $now = null): string
    {
        $now ??= time();
        if ($r['status'] !== 'on') {
            return 'cancelled';
        }
        if ($now >= (int) $r['ends_at']) {
            return 'ended';
        }
        return $now >= (int) $r['starts_at'] ? 'live' : ($now >= (int) $r['starts_at'] - OC_EARLY ? 'open' : 'soon');
    }

    /** The same clock time $weeks weeks and $days days later. */
    function oc_later(int $at, int $weeks, int $days = 0): int
    {
        return (new DateTime(date('Y-m-d H:i:s', $at)))->modify('+' . (7 * $weeks + $days) . ' days')->getTimestamp();
    }

    // ---------- Reading ----------

    /** Classes with the names of subject, class and teacher. Has the link: only for the school's side and for the functions here. */
    function oc_select(PDO $pdo, string $where, array $args = [], string $order = 'o.starts_at, o.id'): array
    {
        return oc_rows($pdo, "SELECT o.*, TRIM(s.subject) AS subject, TRIM(c.class) AS class, TRIM(CONCAT(t.first_name, ' ', t.last_name)) AS teacher
            FROM online_classes o LEFT JOIN subjects s ON s.id = o.subject_id LEFT JOIN classes c ON c.id = o.class_id LEFT JOIN staffs t ON t.id = o.teacher_id
            WHERE $where ORDER BY $order", $args);
    }

    function oc_get(PDO $pdo, int $id): ?array
    {
        return $id > 0 ? (oc_select($pdo, 'o.id = ?', [$id])[0] ?? null) : null;
    }

    /** Own class and second class, like the rest of the portal. */
    function oc_student_classes(array $student): array
    {
        return array_values(array_unique(array_filter([(int) $student['class_id'], (int) ($student['2ndClass_id'] ?? 0)])));
    }

    /** What students and parents may know of a class. */
    function oc_public(array $r, int $now, bool $joined): array
    {
        $state = oc_state($r, $now);
        $over = $state === 'ended';
        $rec = $over && (string) $r['recording'] !== '' ? (oc_demo() ? OC_DEMO_LINK : $r['recording']) : null;
        return ['id' => (int) $r['id'], 'title' => $r['title'], 'subject' => (string) $r['subject'], 'class' => (string) $r['class'], 'teacher' => (string) $r['teacher'],
            'starts_at' => (int) $r['starts_at'], 'ends_at' => (int) $r['ends_at'], 'minutes' => (int) $r['minutes'], 'host' => oc_host(oc_demo() ? OC_DEMO_LINK : $r['link']), 'weekly' => $r['series_id'] !== null, 'joined' => $joined,
            'state' => $state, 'can' => $state === 'open' || $state === 'live', 'opens_at' => (int) $r['starts_at'] - OC_EARLY, 'opens_in' => max(0, (int) $r['starts_at'] - OC_EARLY - $now), 'ends_in' => max(0, (int) $r['ends_at'] - $now),
            'recording' => $rec, 'recording_host' => $rec === null ? null : oc_host($rec), 'notes' => $over && trim((string) $r['notes']) !== '' ? $r['notes'] : null];
    }

    /** Public rows of a student for a condition. */
    function oc_list(PDO $pdo, array $student, string $where, array $args, string $order = 'o.starts_at, o.id'): array
    {
        $classes = oc_student_classes($student);
        if (!$classes) {
            return [];
        }
        $rows = oc_select($pdo, 'o.class_id IN (' . oc_marks($classes) . ") AND $where", array_merge($classes, $args), $order);
        if (!$rows) {
            return [];
        }
        $ids = array_map('intval', array_column($rows, 'id'));
        $in = array_flip(array_column(oc_rows($pdo, 'SELECT DISTINCT online_class_id FROM online_class_joins WHERE student_id = ? AND online_class_id IN (' . oc_marks($ids) . ')', array_merge([(int) $student['id']], $ids)), 'online_class_id'));
        $now = time();
        return array_map(static fn($r) => oc_public($r, $now, isset($in[$r['id']])), $rows);
    }

    /** See the top of this file. 'past' has the newest 60 of this school year; a cancelled class is left out once its time is over. */
    function oc_for_student(PDO $pdo, array $student, bool $past = true): array
    {
        $out = ['first' => null, 'today' => [], 'next' => [], 'past' => []];
        if (!oc_ready($pdo)) {
            return $out;
        }
        $tomorrow = strtotime('tomorrow');
        foreach (oc_list($pdo, $student, 'o.ends_at > ?', [time()], 'o.starts_at, o.id LIMIT 300') as $r) {
            $out[$r['starts_at'] < $tomorrow ? 'today' : 'next'][] = $r;
            if ($r['state'] !== 'cancelled') {
                $out['first'] ??= $r;
            }
        }
        $out['past'] = !$past ? [] : oc_list($pdo, $student, "o.ends_at <= ? AND o.status = 'on' AND (o.session IS NULL OR o.session = ? OR o.starts_at > ?)", [time(), oc_session($pdo), time() - 30 * 86400], 'o.starts_at DESC, o.id DESC LIMIT 60');
        return $out;
    }

    /** On now, or starting within the hour. */
    function oc_soon(PDO $pdo, array $student): array
    {
        return oc_ready($pdo) ? oc_list($pdo, $student, "o.status = 'on' AND o.ends_at > ? AND o.starts_at <= ?", [time(), time() + 3600]) : [];
    }

    /** The parent's own children who are at the school: [student id => row]. */
    function oc_children(PDO $pdo, int $parentId): array
    {
        return array_column(oc_rows($pdo, "SELECT DISTINCT s.id, s.firstName, s.lastName, s.admission_no, s.photo, s.gender, s.status, s.class_id, s.`2ndClass_id`, TRIM(c.class) AS class
            FROM students s JOIN parent_student p ON p.student_id = s.id AND p.parent_id = ? AND p.status = 1 LEFT JOIN classes c ON c.id = s.class_id
            WHERE s.status = 1 ORDER BY s.firstName, s.id", [$parentId]), null, 'id');
    }

    function oc_child(PDO $pdo, int $parentId, int $studentId): ?array
    {
        return oc_children($pdo, $parentId)[$studentId] ?? null;
    }

    /** $past = false: without the classes that are over, for pages that do not show them. */
    function oc_for_parent(PDO $pdo, int $parentId, bool $past = true): array
    {
        return oc_ready($pdo) ? array_map(static fn($kid) => ['child' => $kid, 'classes' => oc_for_student($pdo, $kid, $past)], oc_children($pdo, $parentId)) : [];
    }

    function oc_bell_text(array $r): string
    {
        return ($r['state'] === 'live' ? 'On now, until ' . date('g:ia', $r['ends_at']) : 'Starts ' . oc_when($r['starts_at'])) . ($r['teacher'] !== '' ? ' · ' . $r['teacher'] : '');
    }

    function oc_bell_lines(array $rows): array
    {
        return array_map(static fn($r) => ['video', $r['can'] ? 'danger' : 'warning', 'Online class: ' . ($r['subject'] ?: $r['title']), oc_bell_text($r), 'online-classes.php#class' . $r['id']], $rows);
    }

    function oc_bell_parent(PDO $pdo, int $parentId): array
    {
        $out = [];
        foreach (oc_ready($pdo) ? oc_children($pdo, $parentId) : [] as $kid) {
            foreach (oc_soon($pdo, $kid) as $r) {
                $out[] = ['level' => $r['can'] ? 'danger' : 'warning', 'icon' => 'video', 'href' => 'online-classes.php#class' . $r['id'] . '-' . (int) $kid['id'], 'when' => null,
                    'title' => trim($kid['firstName'] . ': online class, ' . ($r['subject'] ?: $r['title'])), 'text' => oc_bell_text($r)];
            }
        }
        return $out;
    }

    // ---------- Joining ----------

    /** Checks everything, notes the join and gives the link. $parentId: this parent joins for the child $student. */
    function oc_join(PDO $pdo, array $student, int $id, int $parentId = 0): string
    {
        $kid = (int) ($student['id'] ?? 0);
        if (!oc_ready($pdo)) {
            throw new OcError('Online classes are not open at the moment.');
        }
        if ($kid <= 0 || (int) ($student['status'] ?? 0) !== 1 || ($parentId !== 0 && !oc_child($pdo, $parentId, $kid))) {
            throw new OcError('You cannot join this class.');
        }
        $r = oc_get($pdo, $id);
        if (!$r || !in_array((int) $r['class_id'], oc_student_classes($student), true)) {
            throw new OcError('This online class was not found.');
        }
        $now = time();
        $state = oc_state($r, $now);
        if ($state === 'cancelled') {
            throw new OcError('This online class was cancelled.');
        }
        if ($state === 'ended') {
            throw new OcError('This online class is over.');
        }
        if ($state === 'soon') {
            throw new OcError('It is too early. You can join from ' . oc_when((int) $r['starts_at'] - OC_EARLY) . '.');
        }
        $link = oc_demo() ? OC_DEMO_LINK : oc_link($r['link']);
        if ($r['roster'] === null) {
            $pdo->prepare('UPDATE online_classes SET roster = ? WHERE id = ? AND roster IS NULL')->execute([json_encode(oc_class_students($pdo, (int) $r['class_id'])), $id]);
        }
        $pdo->prepare('INSERT INTO online_class_joins (online_class_id, student_id, parent_id, first_at, last_at, times) VALUES (?, ?, ?, ?, ?, 1)
            ON DUPLICATE KEY UPDATE last_at = VALUES(last_at), times = times + 1')->execute([$id, $kid, $parentId, $now, $now]);
        return $link;
    }

    /** Ids of the students of a class now. */
    function oc_class_students(PDO $pdo, int $classId): array
    {
        return array_map('intval', array_column(oc_rows($pdo, 'SELECT id FROM students WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?)', [$classId, $classId]), 'id'));
    }

    /** Who was expected and who joined: [class id => ['ids' => student ids (still in the school's records), 'joined' => [student id => true]]]. */
    function oc_expected(PDO $pdo, array $rows): array
    {
        $out = $now = [];
        if (!$rows) {
            return $out;
        }
        foreach ($rows as $r) {
            $list = json_decode((string) $r['roster'], true);
            if (!is_array($list) && oc_state($r) === 'ended') { // nobody joined: keep who was in the class, for after the children move up
                $list = $now[(int) $r['class_id']] ??= oc_class_students($pdo, (int) $r['class_id']);
                $pdo->prepare('UPDATE online_classes SET roster = ? WHERE id = ? AND roster IS NULL')->execute([json_encode($list), (int) $r['id']]);
            }
            $out[(int) $r['id']] = ['ids' => is_array($list) ? array_map('intval', $list) : ($now[(int) $r['class_id']] ??= oc_class_students($pdo, (int) $r['class_id'])), 'joined' => []];
        }
        foreach (oc_rows($pdo, 'SELECT DISTINCT online_class_id, student_id FROM online_class_joins WHERE online_class_id IN (' . oc_marks($out) . ')', array_keys($out)) as $j) {
            $out[(int) $j['online_class_id']]['joined'][(int) $j['student_id']] = true;
        }
        $all = [];
        foreach ($out as &$o) {
            $o['ids'] = array_values(array_unique(array_merge($o['ids'], array_keys($o['joined']))));
            $all += array_flip($o['ids']);
        }
        unset($o);
        $here = [];
        foreach (array_chunk(array_keys($all), 1000) as $ids) {
            $here += array_flip(array_column(oc_rows($pdo, 'SELECT id FROM students WHERE id IN (' . oc_marks($ids) . ')', $ids), 'id'));
        }
        foreach ($out as &$o) {
            $o['ids'] = array_values(array_filter($o['ids'], static fn($i) => isset($here[$i])));
            $o['joined'] = array_intersect_key($o['joined'], $here);
        }
        return $out;
    }

    /** Every expected student, by name: id, name, admission_no, class, photo, own (first, last, times or null), parents (the same with name). */
    function oc_sheet(PDO $pdo, array $r): array
    {
        $id = (int) $r['id'];
        $ids = oc_expected($pdo, [$r])[$id]['ids'];
        if (!$ids) {
            return [];
        }
        $out = [];
        foreach (oc_rows($pdo, "SELECT s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.admission_no, s.photo, TRIM(c.class) AS class FROM students s LEFT JOIN classes c ON c.id = s.class_id
                WHERE s.id IN (" . oc_marks($ids) . ') ORDER BY s.firstName, s.lastName, s.id', $ids) as $s) {
            $out[(int) $s['id']] = $s + ['own' => null, 'parents' => []];
        }
        foreach (oc_rows($pdo, "SELECT j.*, TRIM(CONCAT_WS(' ', p.firstName, p.lastName)) AS name FROM online_class_joins j LEFT JOIN parents p ON p.id = j.parent_id WHERE j.online_class_id = ? ORDER BY j.first_at", [$id]) as $j) {
            $k = (int) $j['student_id'];
            if (isset($out[$k])) {
                $x = ['first' => (int) $j['first_at'], 'last' => (int) $j['last_at'], 'times' => (int) $j['times'], 'name' => (string) $j['name']];
                (int) $j['parent_id'] === 0 ? $out[$k]['own'] = $x : $out[$k]['parents'][] = $x;
            }
        }
        return $out;
    }

    // ---------- Making and changing (the school's side) ----------

    function oc_session(PDO $pdo): ?string
    {
        $s = trim((string) (oc_rows($pdo, 'SELECT curr_session FROM general_settings LIMIT 1')[0]['curr_session'] ?? ''));
        return $s !== '' ? mb_substr($s, 0, 20) : null;
    }

    /** Subjects this person may set a class for, by id ($staffId null = the office): the same rule as online tests, in every class of the school. */
    function oc_subjects(PDO $pdo, ?int $staffId): array
    {
        require_once __DIR__ . '/assignments.php';
        return array_column(asg_subjects($pdo, $staffId), null, 'id');
    }

    /** Text from a form, checked. $lines: may have line breaks. */
    function oc_text($v, int $max, string $name, bool $lines = false): string
    {
        $s = is_string($v) && mb_check_encoding($v, 'UTF-8') ? $v : '';
        $s = trim($lines ? (string) preg_replace('/[^\P{C}\n]/u', '', str_replace("\r", '', $s)) : (string) preg_replace('/[\s\p{C}]+/u', ' ', $s));
        if (mb_strlen($s) > $max) {
            throw new OcError(ucfirst($name) . " is too long ($max letters at most).");
        }
        return $s;
    }

    function oc_date($v, string $format, string $name): DateTime
    {
        $d = is_string($v) ? DateTime::createFromFormat('!' . $format, $v) : false;
        if (!$d || $d->format($format) !== $v) {
            throw new OcError("Please check $name.");
        }
        return $d;
    }

    /** Classes of the same teacher or the same class at these times ([[start, end], ...]), but not those in $not. */
    function oc_clashes(PDO $pdo, array $times, int $classId, ?int $teacherId, array $not = []): array
    {
        $all = oc_select($pdo, "o.status = 'on' AND (o.class_id = ? OR o.teacher_id = ?) AND o.starts_at < ? AND o.ends_at > ?", [$classId, $teacherId ?? -1, max(array_column($times, 1)), max(time(), min(array_column($times, 0)))]);
        return array_values(array_filter($all, static function ($o) use ($times, $not): bool {
            foreach (in_array((int) $o['id'], $not, true) ? [] : $times as [$a, $b]) {
                if ((int) $o['starts_at'] < $b && (int) $o['ends_at'] > $a) {
                    return true;
                }
            }
            return false;
        }));
    }

    /** This class and the later ones of its weekly plan that are neither over nor cancelled. */
    function oc_following(PDO $pdo, array $r): array
    {
        return $r['series_id'] === null ? [$r] : oc_select($pdo, "o.series_id = ? AND o.starts_at >= ? AND o.status = 'on' AND o.ends_at > ?", [(int) $r['series_id'], (int) $r['starts_at'], time()]);
    }

    /**
     * Sets a class, or a weekly row of them, or changes one ($old) or that one and the following ($rest).
     * $in: title, subject_id, teacher_id (office only, 0 = the subject's teacher), date, time, minutes, until ('' = once), meet_link (when changing, '' = as it is).
     * Returns ['id' => 0, 'clash' => rows] and saves nothing when there is another class at that time and $anyway is false; else ['id', 'n' => how many classes, 'clash' => []].
     * The notices go out from here. $admin: staff id of the admin who does it, who is not told about it.
     */
    function oc_save(PDO $pdo, array $in, ?int $staffId, string $by, ?array $old = null, bool $rest = false, bool $anyway = false, int $admin = 0): array
    {
        $now = time();
        if ($old && ($old['status'] !== 'on' || $now >= (int) $old['ends_at'])) {
            throw new OcError($old['status'] !== 'on' ? 'This class was cancelled.' : 'This class is over, so its plan stays as it was.');
        }
        $title = oc_text($in['title'] ?? '', 200, 'the title');
        if ($title === '') {
            throw new OcError('Give the class a title.');
        }
        if (preg_match('~https?:|www\.|meet\.google|zoom\.us|teams\.(microsoft|live)~i', $title)) {
            throw new OcError('Put the link in its own box, not in the title: everyone can read the title.');
        }
        $subjectId = (int) (is_scalar($in['subject_id'] ?? 0) ? $in['subject_id'] ?? 0 : 0);
        $subject = oc_subjects($pdo, $staffId)[$subjectId] ?? null;
        if (!$subject && !($old && $subjectId === (int) $old['subject_id'])) {
            throw new OcError($staffId === null ? 'Choose a subject.' : 'Choose one of your subjects.');
        }
        $classId = $old ? (int) $old['class_id'] : (int) $subject['class_id'];
        if ($old && $subject && (int) $subject['class_id'] !== $classId) {
            throw new OcError('A class that is set stays with its students. For other students, cancel it and set a new one.');
        }
        $minutes = is_string($in['minutes'] ?? null) && ctype_digit($in['minutes']) ? (int) $in['minutes'] : 0;
        if ($minutes < 5 || $minutes > 300) {
            throw new OcError('The length must be between 5 and 300 minutes.');
        }
        $teacher = $staffId;
        if ($staffId === null) {
            $teacher = (int) (is_scalar($in['teacher_id'] ?? 0) ? $in['teacher_id'] ?? 0 : 0) ?: asg_subject_teacher($pdo, $subjectId);
            if ($teacher && $teacher !== (int) ($old['teacher_id'] ?? 0) && !oc_rows($pdo, 'SELECT 1 FROM staffs WHERE id = ? AND status = 1', [$teacher])) {
                throw new OcError('Choose the teacher again.');
            }
        }
        if ($old && $now >= (int) $old['starts_at']) {
            $start = (int) $old['starts_at']; // it is on: only its end can still move
            if ($start + 60 * $minutes <= $now) {
                throw new OcError('The class would already be over. Give it more minutes.');
            }
        } else {
            oc_date($in['date'] ?? '', 'Y-m-d', 'the date');
            oc_date($in['time'] ?? '', 'H:i', 'the start time');
            $start = strtotime($in['date'] . ' ' . $in['time']);
            if ($start < $now - 600 || $start + 60 * $minutes <= $now) {
                throw new OcError('That time has passed. Choose a later one.');
            }
            if ($start > $now + 366 * 86400) {
                throw new OcError('Choose a date within one year from today.');
            }
        }
        if (oc_demo()) {
            $link = OC_DEMO_LINK;
        } else {
            $link = $old && trim((string) (is_string($in['meet_link'] ?? '') ? $in['meet_link'] ?? '' : '')) === '' ? null : oc_link($in['meet_link'] ?? '');
        }

        // [id or null => start]
        $starts = [];
        if (!$old) {
            $until = (string) (is_string($in['until'] ?? '') ? $in['until'] ?? '' : '');
            $weeks = 0;
            if ($until !== '') {
                oc_date($until, 'Y-m-d', 'the last date');
                $weeks = (int) floor((int) (new DateTime(date('Y-m-d', $start)))->diff(new DateTime($until))->format('%r%a') / 7);
                if ($weeks < 1) {
                    throw new OcError('The last date must be at least one week after the first class. For one class, do not repeat it.');
                }
                if ($weeks >= OC_WEEKS) {
                    throw new OcError('A class can repeat for ' . OC_WEEKS . ' weeks at most: until ' . date('j M Y', oc_later($start, OC_WEEKS - 1)) . '.');
                }
            }
            for ($w = 0; $w <= $weeks; $w++) {
                $starts[] = oc_later($start, $w);
            }
            if (oc_rows($pdo, "SELECT 1 FROM online_classes WHERE class_id = ? AND subject_id = ? AND teacher_id <=> ? AND starts_at = ? AND title = ? AND status = 'on' LIMIT 1", [$classId, $subjectId, $teacher, $start, $title])) {
                throw new OcError('This class is already set.'); // Save pressed twice
            }
            $changed = [];
        } else {
            $changed = $rest ? oc_following($pdo, $old) : [$old];
            $days = (int) (new DateTime(date('Y-m-d', (int) $old['starts_at'])))->diff(new DateTime(date('Y-m-d', $start)))->format('%r%a');
            $clock = date(' H:i', $start);
            foreach ($changed as $o) {
                $starts[] = $start === (int) $old['starts_at'] ? (int) $o['starts_at'] : ((int) $o['id'] === (int) $old['id'] ? $start : strtotime(date('Y-m-d', oc_later((int) $o['starts_at'], 0, $days)) . $clock));
            }
        }
        $moved = !$old || $start !== (int) $old['starts_at'] || $minutes !== (int) $old['minutes'] || $teacher !== ($old['teacher_id'] === null ? null : (int) $old['teacher_id']);
        if ($moved && !$anyway && ($clash = oc_clashes($pdo, array_map(static fn($s) => [$s, $s + 60 * $minutes], $starts), $classId, $teacher, array_map('intval', array_column($changed, 'id'))))) {
            return ['id' => 0, 'n' => count($starts), 'clash' => $clash];
        }

        $at = date('Y-m-d H:i:s', $now);
        $pdo->beginTransaction();
        try {
            if ($old) {
                $id = (int) $old['id'];
                $st = $pdo->prepare("UPDATE online_classes SET title = ?, subject_id = ?, teacher_id = ?, starts_at = ?, ends_at = ?, minutes = ?, link = COALESCE(?, link), updated_at = ? WHERE id = ? AND status = 'on'");
                foreach ($changed as $i => $o) {
                    $st->execute([$title, $subjectId, $teacher, $starts[$i], $starts[$i] + 60 * $minutes, $minutes, $link, $at, (int) $o['id']]);
                    if ($starts[$i] !== (int) $o['starts_at']) { // moved after Join had opened: those joins were for a class that was not held
                        $pdo->prepare('DELETE FROM online_class_joins WHERE online_class_id = ? AND last_at < ?')->execute([(int) $o['id'], $starts[$i] - OC_EARLY]);
                        $pdo->prepare('UPDATE online_classes SET roster = NULL WHERE id = ? AND NOT EXISTS (SELECT 1 FROM online_class_joins j WHERE j.online_class_id = online_classes.id)')->execute([(int) $o['id']]);
                    }
                }
            } else {
                $id = 0;
                $st = $pdo->prepare('INSERT INTO online_classes (series_id, class_id, subject_id, teacher_id, title, starts_at, ends_at, minutes, link, session, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $session = oc_session($pdo);
                foreach ($starts as $s) {
                    $st->execute([$id ?: null, $classId, $subjectId, $teacher, $title, $s, $s + 60 * $minutes, $minutes, $link, $session, mb_substr($by, 0, 150), $at, $at]);
                    $id = $id ?: (int) $pdo->lastInsertId();
                }
                if (count($starts) > 1) {
                    $pdo->prepare('UPDATE online_classes SET series_id = ? WHERE id = ?')->execute([$id, $id]);
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        $new = oc_get($pdo, $id);
        if (!$old || $moved || $title !== $old['title'] || $subjectId !== (int) $old['subject_id']) {
            oc_tell($pdo, $new, $old ? 'changed' : 'set', count($starts), $staffId, $admin);
        } elseif ($link !== null && $link !== $old['link'] && in_array(oc_state($new), ['open', 'live'], true)) {
            oc_tell($pdo, $new, 'link', 1, $staffId, $admin); // some may already be waiting in the old meeting
        }
        if ($old && $staffId === null && (int) $old['teacher_id'] && $teacher !== (int) $old['teacher_id'] && $admin !== (int) $old['teacher_id']) {
            oc_tell_teacher($pdo, $id, (int) $old['teacher_id'], 'Another teacher takes your online class now.', ($old['subject'] ?: 'Online class') . ", {$old['class']}, " . date('D j M, g:ia', (int) $old['starts_at']) . ': another teacher takes it now.');
        }
        return ['id' => $id, 'n' => count($starts), 'clash' => []];
    }

    /** Cancels a class, or that one and the following. Returns how many. */
    function oc_cancel(PDO $pdo, array $r, bool $rest, ?int $staffId, int $admin = 0): int
    {
        if ($r['status'] !== 'on' || time() >= (int) $r['ends_at']) {
            throw new OcError($r['status'] !== 'on' ? 'This class is already cancelled.' : 'This class is over.');
        }
        $ids = array_map('intval', array_column($rest ? oc_following($pdo, $r) : [$r], 'id'));
        $pdo->prepare("UPDATE online_classes SET status = 'cancelled', updated_at = ? WHERE status = 'on' AND id IN (" . oc_marks($ids) . ')')->execute(array_merge([date('Y-m-d H:i:s')], $ids));
        oc_tell($pdo, $r, 'cancelled', count($ids), $staffId, $admin);
        return count($ids);
    }

    /** After the class: the recording and notes everyone in the class can see. */
    function oc_after(PDO $pdo, array $r, array $in): void
    {
        if (oc_state($r) !== 'ended') {
            throw new OcError('You can add this when the class is over.');
        }
        $notes = oc_text($in['notes'] ?? '', 5000, 'the text', true);
        $rec = $r['recording'];
        if (!oc_demo()) {
            $rec = is_string($in['recording_link'] ?? null) && trim($in['recording_link']) !== '' ? oc_link($in['recording_link'], 'recording') : null;
        }
        $pdo->prepare('UPDATE online_classes SET recording = ?, notes = ?, updated_at = ? WHERE id = ?')->execute([$rec, $notes !== '' ? $notes : null, date('Y-m-d H:i:s'), (int) $r['id']]);
        $new = array_filter(['recording' => $rec && (string) $r['recording'] === '', 'notes' => $notes !== '' && trim((string) $r['notes']) === '']);
        if ($new) { // the first time only; parents where the students have no portal of their own
            try {
                require_once __DIR__ . '/notices.php';
                $text = ($r['subject'] ?: $r['title']) . ", {$r['class']}, " . date('D j M', (int) $r['starts_at']) . ': the ' . implode(' and the ', array_keys($new)) . (count($new) > 1 || isset($new['notes']) ? ' are' : ' is') . ' ready.';
                $students = sp_class_students($pdo, (int) $r['class_id']);
                notice($pdo, 'online_class_after', $students ? 'student' : 'parent', $students ?: oc_parents($pdo, (int) $r['class_id']), 'After the online class', $text, 'dashboard/online-classes.php', 'oc' . (int) $r['id']);
            } catch (Throwable $e) {
                error_log('oc_after notice: ' . $e->getMessage());
            }
        }
    }

    /** Active parents of the class's active students. */
    function oc_parents(PDO $pdo, int $classId): array
    {
        return array_column(oc_rows($pdo, 'SELECT DISTINCT p.parent_id FROM parent_student p JOIN students s ON s.id = p.student_id AND s.status = 1 JOIN parents x ON x.id = p.parent_id AND COALESCE(x.status, 1) = 1
            WHERE p.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?)', [$classId, $classId]), 'parent_id');
    }

    /** A notice to the students who can sign in, to the parents, and to the teacher when the office did it ($admin: not to themself). Never the link or a name. */
    function oc_tell(PDO $pdo, array $r, string $what, int $n, ?int $staffId, int $admin = 0): void
    {
        try {
            require_once __DIR__ . '/notices.php';
            $subject = $r['subject'] ?: 'Online class';
            $title = ['set' => 'New online class', 'changed' => 'Online class changed', 'cancelled' => 'Online class cancelled', 'link' => 'Online class: join again'][$what];
            $text = $what === 'link' ? "$subject, {$r['class']}: the teacher changed the meeting. Press Join again."
                : "$subject, {$r['class']}: " . date('D j M, g:ia', (int) $r['starts_at']) // not "today": it may be read tomorrow
                     . ($n > 1 ? ($what === 'cancelled' ? ' and the following weeks' : ', then every week') : '');
            $ref = 'oc' . (int) $r['id'];
            sp_push($pdo, (int) $r['class_id'], $title, $text, 'dashboard/online-classes.php', 'online_class', $ref);
            notice($pdo, 'online_class', 'parent', oc_parents($pdo, (int) $r['class_id']), $title, $text, 'dashboard/online-classes.php', $ref);
            if ($staffId === null && (int) $r['teacher_id'] && (int) $r['teacher_id'] !== $admin) {
                oc_tell_teacher($pdo, (int) $r['id'], (int) $r['teacher_id'], $text, $text, $title);
            }
        } catch (Throwable $e) {
            error_log('oc_tell: ' . $e->getMessage()); // a notice never stops the page that sends it
        }
    }

    function oc_tell_teacher(PDO $pdo, int $id, int $teacherId, string $phone, string $bell, string $title = 'Online class changed'): void
    {
        try {
            require_once __DIR__ . '/notices.php';
            if (oc_rows($pdo, 'SELECT 1 FROM staffs WHERE id = ? AND status = 1', [$teacherId])) {
                notice($pdo, 'online_class', 'staff', [$teacherId], $title, [$bell, $phone], ['staffs' => 'academics/online-classes.php', 'admin' => 'academics/online-classes.php'], 'oc' . $id);
            }
        } catch (Throwable $e) {
            error_log('oc_tell_teacher: ' . $e->getMessage());
        }
    }
}

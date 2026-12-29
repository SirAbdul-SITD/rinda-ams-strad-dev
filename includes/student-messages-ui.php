<?php
/**
 * Student messages on the school's side.
 * Staff: an inbox by student, answers, a message to one student or to a whole class they teach.
 * Admin and owner: read every conversation (each one opened is written in the activity log), never write, and never change what counts as read.
 * An admin who also teaches answers their own students in the admin portal too (?student=12), as in the staff portal.
 */
declare(strict_types=1);

require_once __DIR__ . '/student-messages.php';

/** Text and problem of a message that was not sent, for the page that is shown again. */
function smsg_failed(?string $text = null, string $error = ''): array
{
    static $kept = ['', ''];
    return $text === null ? $kept : $kept = [$text, $error];
}

/** A student as the messages show them, or null. */
function smsg_student(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT s.id, s.firstName, s.lastName, s.admission_no, s.class_id, s.`2ndClass_id`, s.status, s.photo, TRIM(c.class) AS class, a.student_id AS has_pin, a.blocked
        FROM students s LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN student_accounts a ON a.student_id = s.id WHERE s.id = ?');
    $st->execute([$id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Why this teacher may not write to the student now, or ''. */
function smsg_closed(PDO $pdo, ?array $s, int $staffId): string
{
    if (!$s || (int) $s['status'] !== 1 || !isset(sp_teachers($pdo, $s)[$staffId])) {
        return 'You no longer teach this student, so you can read these messages but not answer.';
    }
    if (!$s['has_pin'] || $s['blocked'] || !in_array((int) $s['class_id'], sp_classes($pdo), true)) {
        return 'This student cannot sign in to the student portal at the moment, so new messages cannot reach them.';
    }
    return '';
}

/** The classes a teacher may write to: [class id => ['class', 'what', 'students' => [id => name], 'left' => how many cannot sign in]]. */
function smsg_groups(PDO $pdo, int $staffId): array
{
    require_once dirname(__DIR__) . '/staffs/assessments/staff-scope.php';
    $ids = array_values(array_unique(staff_class_ids($pdo, $staffId)));
    if (!$ids) {
        return [];
    }
    $in = implode(',', $ids);
    $own = sp_own_classes($pdo, $staffId);
    $st = $pdo->prepare("SELECT s.class_id, TRIM(s.subject) AS subject FROM subjects s WHERE s.status = 1 AND s.class_id IN ($in)
        AND (s.assigned = ? OR s.id IN (SELECT x.subject_id FROM assigned_subjects x WHERE x.teacher_id = ?)) ORDER BY s.subject");
    $st->execute([$staffId, $staffId]);
    $subjects = $st->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
    $on = array_flip(sp_classes($pdo));
    $out = [];
    foreach (array_intersect_key(sp_all_classes($pdo), array_flip($ids)) as $id => $c) {
        $out[$id] = ['class' => $c['class'], 'what' => in_array($id, $own, true) ? 'whole class' : implode(', ', array_unique($subjects[$id] ?? [])), 'students' => [], 'left' => 0];
    }
    foreach ($pdo->query("SELECT s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.class_id, s.`2ndClass_id` AS second, a.student_id AS has_pin, a.blocked
            FROM students s LEFT JOIN student_accounts a ON a.student_id = s.id WHERE s.status = 1 AND (s.class_id IN ($in) OR s.`2ndClass_id` IN ($in)) ORDER BY s.firstName, s.lastName, s.id") as $s) {
        if (!isset($on[(int) $s['class_id']])) {
            continue; // the portal is not open for their class
        }
        foreach (array_unique([(int) $s['class_id'], (int) $s['second']]) as $id) {
            if (!isset($out[$id])) {
                continue;
            }
            if ($s['has_pin'] && !$s['blocked']) {
                $out[$id]['students'][(int) $s['id']] = $s['name'];
            } else {
                $out[$id]['left']++;
            }
        }
    }
    return array_filter($out, static fn($g) => $g['students'] || $g['left']);
}

function smsg_ui_post(PDO $pdo, array $viewer): void
{
    require_once __DIR__ . '/keep-message.php';
    keep_message_guard();
    $own = $viewer['kind'] === 'admin' && is_string($_POST['to'] ?? null) && ($_POST['to'][0] ?? '') === 's'; // smsg_closed() lets only a teacher of the student write
    if ($viewer['office'] && !$own) {
        sp_back($viewer['self'], 'The school office can read these messages but not write in them.', 'danger');
    }
    [$text, $error] = smsg_clean($_POST['body'] ?? '');
    $to = is_string($_POST['to'] ?? null) ? $_POST['to'] : '';
    $id = (int) substr($to, 1);
    $ids = [];
    $class = '';
    if (($to[0] ?? '') === 'c') {
        $group = smsg_groups($pdo, $viewer['id'])[$id] ?? null;
        $ids = array_keys($group['students'] ?? []);
        $class = $group['class'] ?? '';
        $error = $ids ? $error : 'Choose one of your own classes.';
    } elseif (($to[0] ?? '') === 's') {
        $closed = smsg_closed($pdo, smsg_student($pdo, $id), $viewer['id']);
        $ids = [$id];
        $error = $closed ?: $error;
    } else {
        $error = 'Choose who the message is for.';
    }
    if ($error === '') {
        try {
            $n = smsg_send($pdo, $ids, $viewer['id'], false, $viewer['name'], $text, $class !== '');
        } catch (Throwable $e) {
            error_log('student messages: ' . $e->getMessage());
            smsg_failed($text, 'The message could not be sent. Please try again.');
            return;
        }
        keep_message_sent();
        if ($class === '') {
            header('Location: ' . $viewer['self'] . '?student=' . $id, true, 303);
            exit;
        }
        if ($n) {
            sp_log($pdo, $viewer, 'Message sent to students', $class . ': ' . $n . ($n === 1 ? ' student' : ' students'));
        }
        sp_back($viewer['self'], $n ? 'Sent to ' . $n . ($n === 1 ? ' student' : ' students') . ' of ' . $class . '. Each answer comes to you alone.' : 'That message was already sent.');
    }
    smsg_failed($text, $error); // the page is shown again with the text still in the box
}

function smsg_ui_html(PDO $pdo, array $viewer): string
{
    $GLOBALS['spScripts'] = smsg_script();
    if ($viewer['kind'] === 'admin' && isset($_GET['student'])) {
        return smsg_style() . smsg_staff_talk($pdo, $viewer);
    }
    if ($viewer['office']) {
        return smsg_style() . (isset($_GET['open']) ? smsg_office_talk($pdo, $viewer) : smsg_office_list($pdo, $viewer));
    }
    return smsg_style() . (isset($_GET['new']) ? smsg_staff_new($pdo, $viewer) : (isset($_GET['student']) ? smsg_staff_talk($pdo, $viewer) : smsg_staff_inbox($pdo, $viewer)));
}

/** Links to the other pages of a list. $url: the address up to the page number. */
function smsg_pages(int $page, int $pages, string $url): string
{
    if ($pages < 2) {
        return '';
    }
    $link = static fn(int $n, string $text, bool $on): string => $on ? '<a class="btn btn-secondary" href="' . sp_h($url . $n) . '">' . $text . '</a>' : '<span></span>';
    return '<nav class="d-flex align-items-center justify-content-between mb-4" aria-label="Pages">' . $link($page - 1, 'Newer', $page > 1) . '<span class="text-muted">Page ' . $page . ' of ' . $pages . '</span>' . $link($page + 1, 'Older', $page < $pages) . '</nav>';
}

// ---------- Staff ----------

function smsg_staff_inbox(PDO $pdo, array $viewer): string
{
    $self = $viewer['self'];
    $talks = array_filter(smsg_list($pdo, 'staff', $viewer['id']), static fn($t) => $t['own']);
    $new = count(array_filter($talks, static fn($t) => $t['unread'] > 0));
    $out = '<div class="phead"><div><h1 class="page-title">Student messages</h1><p>' . ($new ? '<strong>' . $new . ($new === 1 ? ' student is' : ' students are') . ' waiting for you.</strong> ' : '')
        . 'Only between you and your own students. The school office can read them.</p></div><div class="phead-actions"><a class="btn btn-primary" href="' . sp_h($self) . '?new=1"><i class="fe fe-edit" aria-hidden="true"></i> New message</a></div></div>';
    $per = 40;
    $pages = max(1, (int) ceil(count($talks) / $per));
    $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    $shown = array_slice($talks, ($page - 1) * $per, $per, true);
    $out .= '<section class="block"><header class="block-head"><h2>Conversations</h2></header>';
    if ($shown) {
        $who = [];
        foreach ($pdo->query("SELECT s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.photo, TRIM(c.class) AS class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id IN (" . implode(',', array_keys($shown)) . ')') as $s) {
            $who[(int) $s['id']] = $s;
        }
        $out .= '<div class="rows">';
        foreach ($shown as $id => $t) {
            $s = $who[$id] ?? ['name' => 'Former student', 'class' => '', 'photo' => ''];
            $out .= '<a href="' . sp_h($self) . '?student=' . $id . '">' . ui_avatar($s['name'], sp_photo($s)) . '<span class="row-main"><strong>' . sp_h($s['name']) . '</strong><small>' . sp_h((string) $s['class']) . '</small><small>'
                . sp_h(smsg_short($t['last'], false)) . '</small></span>' . smsg_right($t['last']['created_at'], $t['unread']) . '</a>';
        }
        $out .= '</div>';
    } else {
        $out .= ui_empty('No conversations yet', 'When a student writes to you, or you write to one student, it shows here.', 'message-circle');
    }
    $out .= '</section>' . smsg_pages($page, $pages, $self . '?page=');

    $all = isset($_GET['groups']);
    $st = $pdo->prepare('SELECT MIN(m.id) AS id, MIN(m.body) AS body, MIN(m.created_at) AS created_at, COUNT(*) AS n, COUNT(m.read_at) AS seen, GROUP_CONCAT(DISTINCT TRIM(c.class) ORDER BY c.class SEPARATOR \', \') AS class
        FROM student_messages m LEFT JOIN students s ON s.id = m.student_id LEFT JOIN classes c ON c.id = s.class_id WHERE m.staff_id = ? AND m.batch IS NOT NULL GROUP BY m.batch ORDER BY id DESC' . ($all ? '' : ' LIMIT 11'));
    $st->execute([$viewer['id']]);
    if ($sent = $st->fetchAll(PDO::FETCH_ASSOC)) {
        $more = !$all && count($sent) > 10;
        $out .= '<section class="block" id="groups"><header class="block-head"><h2>Sent to a whole class</h2>' . ($more ? '<a href="' . sp_h($self) . '?groups=1#groups">Show all</a>' : '') . '</header>';
        foreach ($more ? array_slice($sent, 0, 10) : $sent as $b) {
            $out .= '<details class="fold px-4"><summary><span class="row-main"><strong>' . sp_h((string) $b['class']) . '</strong><small class="d-block text-muted">' . sp_h(mb_strimwidth((string) preg_replace('/\s+/u', ' ', $b['body']), 0, 90, '…'))
                . '</small><small class="d-block text-muted">' . sp_h(smsg_when($b['created_at'])) . ' · Read by ' . (int) $b['seen'] . ' of ' . (int) $b['n'] . '</small></span></summary><div class="smsg-text pb-2">'
                . sp_h($b['body']) . '</div></details>';
        }
        $out .= '</section>';
    }
    return $out;
}

function smsg_staff_talk(PDO $pdo, array $viewer): string
{
    $id = (int) $_GET['student'];
    $s = smsg_student($pdo, $id);
    $closed = smsg_closed($pdo, $s, $viewer['id']);
    $thread = smsg_thread($pdo, $id, $viewer['id'], isset($_GET['all']));
    if (!$thread['rows'] && $closed !== '') {
        sp_back($viewer['self'], 'You can write only to your own students who use the student portal.', 'warning');
    }
    smsg_mark_read($pdo, $id, $viewer['id'], false, $thread['rows']); // before the menu counts what is new
    [$draft, $error] = smsg_failed();
    $name = $s ? trim($s['firstName'] . ' ' . $s['lastName']) : 'Former student';
    return '<div class="phead"><div><h1 class="page-title">' . sp_h($name) . '</h1><p>' . sp_h(trim(($s['class'] ?? '') . ' · ' . ($s['admission_no'] ?? ''), ' ·')) . '</p></div><div class="phead-actions"><a class="btn btn-secondary" href="' . sp_h($viewer['self']) . '">All messages</a></div></div>'
        . '<div class="alert alert-info" role="note"><i class="fe fe-eye" aria-hidden="true"></i> The school office can read these messages.</div><section class="block">'
        . ($thread['rows'] ? smsg_thread_html($thread, 'staff', $viewer['self'] . '?student=' . $id . '&all=1') : ui_empty('No messages yet', 'Write the first one below.', 'message-circle'))
        . ($closed === '' ? smsg_form('Your message', $draft, $error, '<input type="hidden" name="to" value="s' . $id . '">') : '<p class="smsg-note">' . sp_h($closed) . '</p>') . '</section>';
}

function smsg_staff_new(PDO $pdo, array $viewer): string
{
    $groups = smsg_groups($pdo, $viewer['id']);
    $can = array_filter($groups, static fn($g) => (bool) $g['students']);
    $out = '<div class="phead"><div><h1 class="page-title">New message</h1><p>To one of your students, or to everyone in a class you teach. Answers come to you alone.</p></div><div class="phead-actions"><a class="btn btn-secondary" href="' . sp_h($viewer['self']) . '">All messages</a></div></div><section class="block">';
    if (!$can) {
        return $out . ui_empty('No students to write to', $groups ? 'Your students do not have a PIN for the student portal yet.' : 'The student portal is not open for a class you teach.', 'users') . '</section>';
    }
    [$draft, $error] = smsg_failed();
    $chosen = is_string($_POST['to'] ?? null) ? $_POST['to'] : '';
    $option = static fn(string $value, string $text, string $ask = ''): string => '<option value="' . $value . '"' . ($ask !== '' ? ' data-ask="' . sp_h($ask) . '"' : '') . ($value === $chosen ? ' selected' : '') . '>' . sp_h($text) . '</option>';
    $whole = $each = '';
    $left = [];
    foreach ($groups as $id => $g) {
        $n = count($g['students']);
        if ($n) {
            $whole .= $option('c' . $id, $g['class'] . ': ' . $g['what'] . ' (' . $n . ($n === 1 ? ' student)' : ' students)'), 'Send this to ' . ($n === 1 ? 'the 1 student' : 'all ' . $n . ' students') . ' of ' . $g['class'] . '?');
            $each .= '<optgroup label="' . sp_h($g['class']) . '">';
            foreach ($g['students'] as $sid => $name) {
                $each .= $option('s' . $sid, $name);
            }
            $each .= '</optgroup>';
        }
        if ($g['left']) {
            $left[] = $g['class'] . ' (' . $g['left'] . ')';
        }
    }
    return $out . smsg_form('Message', $draft, $error, '<div class="form-group"><label for="smsgTo">To</label><select class="custom-select" id="smsgTo" name="to" required><option value="">Choose a class or a student</option><optgroup label="Everyone in a class">'
        . $whole . '</optgroup>' . $each . '</select>' . ($left ? '<small class="text-muted d-block mt-2">Students who cannot sign in yet are left out: ' . sp_h(implode(', ', $left)) . '.</small>' : '') . '</div>') . '</section>';
}

// ---------- School office: reading only ----------

/** What the office typed in the filters, checked. */
function smsg_filters(): array
{
    $get = static fn(string $k): string => is_string($_GET[$k] ?? null) && mb_check_encoding($_GET[$k], 'UTF-8') ? trim(mb_substr($_GET[$k], 0, 100)) : '';
    $date = static fn(string $v): string => preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : '';
    return ['who' => $get('who'), 'text' => $get('text'), 'teacher' => (int) $get('teacher') ?: '', 'class' => (int) $get('class') ?: '', 'from' => $date($get('from')), 'to' => $date($get('to'))];
}

function smsg_office_list(PDO $pdo, array $viewer): string
{
    $f = smsg_filters();
    $like = static fn(string $s): string => '%' . addcslashes($s, '%_\\') . '%';
    $where = ['1 = 1'];
    $args = [];
    foreach (preg_split('/\s+/u', $f['who'], -1, PREG_SPLIT_NO_EMPTY) as $word) {
        $where[] = "CONCAT_WS(' ', s.firstName, s.lastName, s.admission_no) LIKE ?";
        $args[] = $like($word);
    }
    if ($f['teacher']) {
        $where[] = 'm.staff_id = ?';
        $args[] = $f['teacher'];
    }
    if ($f['class']) {
        $where[] = '(s.class_id = ? OR s.`2ndClass_id` = ?)';
        array_push($args, $f['class'], $f['class']);
    }
    if ($f['text'] !== '') {
        $where[] = 'm.body LIKE ?';
        $args[] = $like($f['text']);
    }
    if ($f['from'] !== '') {
        $where[] = 'm.created_at >= ?';
        $args[] = $f['from'] . ' 00:00:00';
    }
    if ($f['to'] !== '') {
        $where[] = 'm.created_at < ?';
        $args[] = date('Y-m-d 00:00:00', strtotime($f['to'] . ' +1 day'));
    }
    $from = 'FROM student_messages m LEFT JOIN students s ON s.id = m.student_id WHERE ' . implode(' AND ', $where);
    $st = $pdo->prepare("SELECT COUNT(DISTINCT m.student_id, m.staff_id) $from");
    $st->execute($args);
    $total = (int) $st->fetchColumn();
    $per = 40;
    $pages = max(1, (int) ceil($total / $per));
    $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    $st = $pdo->prepare("SELECT x.*, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS student, s.photo, TRIM(c.class) AS class, TRIM(CONCAT(t.first_name, ' ', t.last_name)) AS teacher
        FROM (SELECT m.student_id, m.staff_id, MAX(m.id) AS last_id, MAX(m.created_at) AS last_at, COUNT(*) AS n $from GROUP BY m.student_id, m.staff_id ORDER BY last_id DESC LIMIT $per OFFSET " . (($page - 1) * $per) . ") x
        LEFT JOIN students s ON s.id = x.student_id LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN staffs t ON t.id = x.staff_id ORDER BY x.last_id DESC");
    $st->execute($args);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    $pick = static function (array $list, $now): string {
        $o = '<option value="">All</option>';
        foreach ($list as $id => $name) {
            $o .= '<option value="' . (int) $id . '"' . ((int) $id === (int) $now ? ' selected' : '') . '>' . sp_h($name) . '</option>';
        }
        return $o;
    };
    $teachers = $pdo->query("SELECT t.id, TRIM(CONCAT(t.first_name, ' ', t.last_name)) AS name FROM staffs t WHERE t.id IN (SELECT staff_id FROM student_messages) ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR);
    $on = array_filter(sp_all_classes($pdo), static fn($c) => $c['on']);
    $field = static fn(string $k, string $label, string $input, string $wide = ''): string => '<div class="form-group' . $wide . '"><label for="f-' . $k . '">' . $label . '</label>' . $input . '</div>';
    $input = static fn(string $k, string $type, string $hint = ''): string => '<input class="form-control" type="' . $type . '" id="f-' . $k . '" name="' . $k . '" value="' . sp_h($f[$k]) . '"' . ($hint !== '' ? ' placeholder="' . $hint . '"' : '') . '>';
    $filtered = (bool) array_filter($f);
    $self = $viewer['self'];
    $out = '<div class="phead"><div><h1 class="page-title">Student messages</h1><p>Every conversation between students and their teachers, for reading only. Each one you open is written in the activity log.</p></div></div>'
        . '<section class="block"><form class="block-body pt-3" method="get"><div class="smsg-filter">'
        . $field('who', 'Student', $input('who', 'search', 'Name or admission no.'), ' is-wide')
        . $field('text', 'Words in a message', $input('text', 'search'), ' is-wide')
        . $field('teacher', 'Teacher', '<select class="custom-select" id="f-teacher" name="teacher">' . $pick($teachers, $f['teacher']) . '</select>')
        . $field('class', 'Class', '<select class="custom-select" id="f-class" name="class">' . $pick(array_column($on, 'class', 'id'), $f['class']) . '</select>')
        . $field('from', 'From', $input('from', 'date')) . $field('to', 'To', $input('to', 'date'))
        . '<div class="is-wide"><button class="btn btn-primary">Search</button>' . ($filtered ? ' <a class="btn btn-secondary" href="' . sp_h($self) . '">Clear</a>' : '') . '</div></div></form></section>'
        . '<section class="block"><header class="block-head"><h2>' . number_format($total) . ($total === 1 ? ' conversation' : ' conversations') . '</h2></header>';
    if (!$rows) {
        return $out . ($filtered ? ui_empty('Nothing matches', 'Try fewer words or other dates.', 'search') : ui_empty('No messages yet', 'Messages between students and their teachers show here.', 'message-circle')) . '</section>';
    }
    $keep = http_build_query(array_filter($f + ['page' => $page > 1 ? $page : '']));
    $search = $f['text'] !== '' || $f['from'] !== '' || $f['to'] !== '';
    $out .= '<div class="rows">';
    foreach ($rows as $r) {
        $name = $r['student'] ?: 'Former student';
        $out .= '<a href="' . sp_h($self . '?open=' . (int) $r['student_id'] . '-' . (int) $r['staff_id'] . ($keep !== '' ? '&' . $keep : '') . ($search ? '#m' . (int) $r['last_id'] : '')) . '">' . ui_avatar($name, sp_photo($r)) . '<span class="row-main"><strong>' . sp_h($name)
            . '</strong><small>' . sp_h(trim(($r['class'] ?? '') . ' · with ' . ($r['teacher'] ?: 'a former teacher'), ' ·')) . '</small></span><span class="smsg-right"><small class="text-muted">' . sp_h(smsg_when($r['last_at'])) . '</small><small class="text-muted">'
            . (int) $r['n'] . ($search ? ' found' : ((int) $r['n'] === 1 ? ' message' : ' messages')) . '</small></span></a>';
    }
    return $out . '</div></section>' . smsg_pages($page, $pages, $self . '?' . http_build_query(array_filter($f)) . (array_filter($f) ? '&' : '') . 'page=');
}

function smsg_office_talk(PDO $pdo, array $viewer): string
{
    $back = $viewer['self'] . '?' . http_build_query(array_filter(smsg_filters() + ['page' => (int) ($_GET['page'] ?? 0)]));
    [$sid, $tid] = array_map('intval', explode('-', (is_string($_GET['open']) ? $_GET['open'] : '') . '-'));
    $thread = smsg_thread($pdo, $sid, $tid, true);
    if (!$thread['rows']) {
        sp_back($back, 'That conversation was not found.', 'warning');
    }
    $s = smsg_student($pdo, $sid);
    $st = $pdo->prepare("SELECT TRIM(CONCAT(first_name, ' ', last_name)) FROM staffs WHERE id = ?");
    $st->execute([$tid]);
    $teacher = $st->fetchColumn() ?: 'a former teacher';
    $name = $s ? trim($s['firstName'] . ' ' . $s['lastName']) : 'Former student';
    sp_log($pdo, $viewer, 'Read a student conversation', "student #$sid with $teacher (staff #$tid)");
    $pins = $s && (int) $s['status'] === 1 && in_array((int) $s['class_id'], sp_classes($pdo), true);
    return '<div class="phead"><div><h1 class="page-title">' . sp_h($name) . ' and ' . sp_h($teacher) . '</h1><p>' . sp_h(trim(($s['class'] ?? '') . ' · ' . ($s['admission_no'] ?? ''), ' ·')) . '</p></div><div class="phead-actions"><a class="btn btn-secondary" href="' . sp_h($back) . '">Back to the list</a>'
        . ($viewer['kind'] === 'admin' && $tid === $viewer['id'] ? '<a class="btn btn-primary" href="' . sp_h($viewer['self']) . '?student=' . $sid . '">Answer</a>' : '')
        . ($pins ? '<a class="btn btn-secondary" href="student-pins.php?class=' . (int) $s['class_id'] . '">Open or close the student\'s account</a>' : '') . '</div></div>'
        . '<section class="block">' . smsg_thread_html($thread, 'office') . '<p class="smsg-note">For reading only. That you opened this conversation is written in the activity log.</p></section>';
}

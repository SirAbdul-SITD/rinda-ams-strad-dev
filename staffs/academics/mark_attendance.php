<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require('../settings.php');
require_once __DIR__ . '/../../includes/attendance-register.php'; // late, excused and reasons
require_once __DIR__ . '/../../includes/result-lock.php'; // attendance_lock_why()
$page_title = 'Mark Student Attendance - Rinda AMS';
include 'header.php';

// Fetch classes assigned to this staff
$user_id = $_SESSION['user_id'];
$classes = [];
$stmt = $pdo->prepare('SELECT DISTINCT c.id, c.class, c.section_id + 0 AS sec FROM classes c INNER JOIN assigned_classes a ON c.id = a.class_id WHERE a.teacher_id = ? AND c.status = 1 ORDER BY sec, c.class');
$stmt->execute([$user_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Only the classes this teacher is assigned to.
$classIds = array_map('intval', array_column($classes, 'id'));
$today = date('Y-m-d');
$validDate = function ($d) use ($today) {
    $dt = DateTime::createFromFormat('Y-m-d', (string) $d);
    return ($dt && $dt->format('Y-m-d') === $d && $d <= $today) ? $d : null;
};

/** Is there a mark of this class for this day already? Then it may be corrected, whatever the day is. */
function attendance_marked(PDO $pdo, int $classId, string $date): bool
{
    $st = $pdo->prepare('SELECT 1 FROM attendance WHERE class_id = ? AND date = ? LIMIT 1');
    $st->execute([$classId, $date]);
    return (bool) $st->fetchColumn();
}

/**
 * Can this day be marked? ['no' => why not, or '', 'ask' => why the teacher should say yes first, or ''].
 * No: before the academic year begins. Ask: Saturday, Sunday, a holiday in the school calendar, or a day between two terms.
 */
function attendance_day(PDO $pdo, string $session, string $date): array
{
    $day = date('l, j F Y', strtotime($date));
    $terms = [];
    $start = '';
    try {
        $st = $pdo->prepare("SELECT term_id, start_date, end_date FROM academic_terms WHERE session = ? AND start_date > '1000-01-01' AND end_date >= start_date ORDER BY start_date");
        $st->execute([$session]);
        $terms = $st->fetchAll(PDO::FETCH_ASSOC);
        $st = $pdo->prepare('SELECT start_date FROM sessions WHERE session = ?');
        $st->execute([$session]);
        $t = strtotime((string) $st->fetchColumn());
        $start = $t && $t > 0 ? date('Y-m-d', $t) : '';
    } catch (PDOException $e) {
        // the dates are not set up on this database
    }
    // Without a start of the year, only the First Term's date can stand in for it.
    if ($terms && ($start === '' ? (int) $terms[0]['term_id'] === 1 : $terms[0]['start_date'] < $start)) {
        $start = $terms[0]['start_date'];
    }
    if ($start !== '' && $date < $start) {
        return ['no' => "$day is before the academic year $session begins (" . date('j M Y', strtotime($start)) . '), so it cannot be marked. If that date is wrong, ask the school office to correct it.', 'ask' => ''];
    }
    $why = [];
    $n = (int) date('N', strtotime($date));
    if ($n > 5) {
        $why[] = 'This is a ' . ($n === 6 ? 'Saturday' : 'Sunday') . '.';
    }
    try {
        $st = $pdo->prepare("SELECT title FROM academic_calendar WHERE event_type = 'holiday' AND start_date <= ? AND COALESCE(end_date, start_date) >= ? ORDER BY start_date DESC LIMIT 1");
        $st->execute([$date, $date]);
        $holiday = $st->fetchColumn();
        if ($holiday !== false) {
            $why[] = 'The school calendar has a holiday on this day: ' . trim((string) $holiday) . '.';
        }
    } catch (PDOException $e) {
        $holiday = false; // no calendar on this database
    }
    if ($terms && $holiday === false && !array_filter($terms, fn($t) => $date >= $t['start_date'] && $date <= $t['end_date'])) {
        $why[] = 'This day is not in any term.';
    }
    return ['no' => '', 'ask' => implode(' ', $why)];
}

/** What was saved: how many, who was absent, and the next class still to mark that day. $n: how many of each state. */
function attendance_saved_html(PDO $pdo, array $classes, int $classId, string $date, array $n, int $skipped, array $absentIds, int $kept = 0): string
{
    $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $names = [];
    if ($absentIds) {
        $st = $pdo->prepare('SELECT firstName, lastName FROM students WHERE id IN (' . implode(',', array_fill(0, count($absentIds), '?')) . ') ORDER BY firstName, lastName');
        $st->execute($absentIds);
        $names = array_map(fn($r) => trim($r['firstName'] . ' ' . $r['lastName']), $st->fetchAll(PDO::FETCH_ASSOC));
    }
    $className = array_column($classes, 'class', 'id')[$classId] ?? '';
    $html = '<div class="alert alert-success"><strong>Attendance saved for ' . $h($className) . ', ' . date('l, j F Y', strtotime($date)) . '.</strong><br>'
        . att_count_text($n) . ($names ? ': ' . $h(implode(', ', $names)) : '') . '.'
        . ($skipped ? ' ' . $skipped . ' entr' . ($skipped === 1 ? 'y was' : 'ies were') . ' skipped.' : '')
        . ($kept ? '<br>This day was changed after you opened this page. You had not touched ' . ($kept === 1 ? 'one of those marks, so it was' : $kept . ' of those marks, so they were') . ' kept as saved before. Please check the list.' : '');
    // The teacher's next class, in the order of the Class box, with pupils and no marks for that day.
    $st = $pdo->prepare('SELECT EXISTS (SELECT 1 FROM students s WHERE s.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?))
        AND NOT EXISTS (SELECT 1 FROM attendance a WHERE a.class_id = ? AND a.date = ?)');
    foreach ($classes as $c) {
        $st->execute([$c['id'], $c['id'], $c['id'], $date]);
        if ((int) $c['id'] !== $classId && $st->fetchColumn()) {
            $html .= '<div class="mt-2"><a class="btn btn-secondary" href="mark_attendance.php?class_id=' . (int) $c['id'] . '&amp;attendance_date=' . $h($date) . '">Mark ' . $h($c['class']) . ' next</a></div>';
            break;
        }
    }
    return $html . '</div>';
}

/**
 * Students away on this day: id => ['absent' or 'excused', class], and those who came late: id => ['late', class].
 * A child in two classes is absent when one of them says so. Null: not known, so nobody is told.
 */
function attendance_absent_today(PDO $pdo, array $ids, string $day): ?array
{
    if (!$ids) {
        return [];
    }
    try {
        $st = $pdo->prepare('SELECT a.student_id, a.class_id, a.status, TRIM(c.class) AS class FROM attendance a LEFT JOIN classes c ON c.id = a.class_id
            WHERE a.date = ? AND a.student_id IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY a.id');
        $st->execute([$day]);
        $notes = [];
        if (att_notes_ready($pdo)) {
            $more = $pdo->prepare('SELECT student_id, class_id, kind, reason FROM attendance_notes WHERE `date` = ? AND student_id IN (' . implode(',', array_map('intval', $ids)) . ')');
            $more->execute([$day]);
            foreach ($more->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $notes[(int) $r['student_id']][(int) $r['class_id']] = $r;
            }
        }
    } catch (Throwable $e) {
        error_log('attendance_absent_today: ' . $e->getMessage());
        return null;
    }
    $last = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $last[(int) $r['student_id']][(int) $r['class_id']] = $r; // the newest mark of a class, as the pages show it
    }
    $out = [];
    $rank = ['present' => 0, 'late' => 1, 'excused' => 2, 'absent' => 3];
    foreach ($last as $sid => $marks) {
        foreach ($marks as $r) {
            $state = strtolower(att_state((string) $r['status'], $notes[$sid][(int) $r['class_id']] ?? null));
            if ($rank[$state] > $rank[$out[$sid][0] ?? 'present']) {
                $out[$sid] = [$state, (string) $r['class']];
            }
        }
    }
    return $out;
}

/**
 * Parents hear when a child became absent today, and when that was put right. Saving the same marks again says nothing.
 * An excused child is no surprise to the parents: they get a calm line, and nothing at all is said about coming late.
 */
function attendance_tell_parents(PDO $pdo, array $before, array $now, string $day, bool $cleared = false): void
{
    require_once __DIR__ . '/../../includes/parent-notify.php';
    $tell = static fn(int $sid, string $title, string $text) => child_notice($pdo, 'child_absent', $sid, $title, $text, 'There is attendance news from the school.',
        'dashboard/attendance.php?child=' . $sid, $sid . '-' . $day);
    foreach ($before + $now as $sid => $x) {
        $was = $before[$sid][0] ?? 'present';
        [$is, $class] = $now[$sid] ?? ['present', ''];
        $away = in_array($was, ['absent', 'excused'], true);
        if ($is === $was) {
            continue;
        }
        if ($is === 'absent') {
            $tell($sid, 'Attendance', '{name} was marked absent today' . ($class !== '' ? ' in ' . $class : '') . '. If this is a surprise, call the school.');
        } elseif ($is === 'excused') {
            $tell($sid, $away ? 'Attendance updated' : 'Attendance', 'The school has excused {name} for today. There is nothing you need to do. If your child should be in school, call the school.');
        } elseif ($away && $is === 'late') {
            $tell($sid, 'Attendance updated', '{name} is in school today and came late.');
        } elseif ($away) {
            $tell($sid, 'Attendance corrected', $cleared ? 'The absence marked for {name} today was a mistake and has been taken away.' : '{name} was marked present today. The earlier mark was a mistake.');
        }
    }
}

/** The marks of a class on one day: [student id => [state, reason, who marked it]]. */
function attendance_of_day(PDO $pdo, int $classId, string $date): array
{
    $st = $pdo->prepare('SELECT student_id, status, marked_by FROM attendance WHERE class_id = ? AND date = ? ORDER BY id');
    $st->execute([$classId, $date]);
    $notes = att_notes($pdo, 'class', $classId, $date, $date);
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { // the newest, should a day have been saved twice
        $note = $notes[(int) $r['student_id']][$classId][$date] ?? null;
        $out[(int) $r['student_id']] = [att_state((string) $r['status'], $note), att_reason((string) $r['status'], $note), (int) $r['marked_by']];
    }
    return $out;
}

// Handle attendance submission
$message = '';
$seen = is_string($_POST['seen'] ?? null) ? json_decode($_POST['seen'], true) : null; // the marks as they were when the page was opened
$unsaved = $unsavedWhy = []; // what was ticked and typed, when it could not be saved
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'clear_day') {
    // A day marked by mistake: takes this class's marks of that day away again.
    $class_id = (int) ($_POST['class_id'] ?? 0);
    $clear = $validDate(is_string($_POST['attendance_date'] ?? null) ? $_POST['attendance_date'] : '');
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
        $message = '<div class="alert alert-danger">Your session expired and nothing was cleared. Please try again.</div>';
    } elseif (!in_array($class_id, $classIds, true) || $clear === null) {
        $message = '<div class="alert alert-danger">You can only clear a day of your own classes.</div>';
    } elseif (($closed = attendance_lock_why($pdo, $class_id, $clear)) !== null) {
        $message = '<div class="alert alert-danger">Nothing was cleared. ' . ui_e($closed) . '</div>';
    } elseif (attendance_day($pdo, (string) $curr_session, $clear)['no'] !== '') {
        $message = '<div class="alert alert-danger">That day belongs to an earlier academic year, so it cannot be cleared.</div>';
    } else {
        $name = (string) (array_column($classes, 'class', 'id')[$class_id] ?? '');
        $nice = date('l, j F Y', strtotime($clear));
        try {
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM classes WHERE id = ? FOR UPDATE')->execute([$class_id]); // one person at a time for this class
            $notes = att_notes($pdo, 'class', $class_id, $clear, $clear);
            $st = $pdo->prepare("SELECT a.student_id, a.status, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name FROM attendance a LEFT JOIN students s ON s.id = a.student_id
                WHERE a.class_id = ? AND a.date = ? ORDER BY name FOR UPDATE");
            $st->execute([$class_id, $clear]);
            $had = $st->fetchAll(PDO::FETCH_ASSOC);
            $ids = array_values(array_unique(array_map('intval', array_column($had, 'student_id'))));
            $before = $clear === $today ? attendance_absent_today($pdo, $ids, $today) : null;
            $pdo->prepare('DELETE FROM attendance WHERE class_id = ? AND date = ?')->execute([$class_id, $clear]);
            att_notes_clear($pdo, $class_id, $clear);
            $pdo->commit();
            if ($had) {
                $absent = array_unique(array_column(array_filter($had, fn($r) => $r['status'] === 'Absent'), 'name', 'student_id'));
                $states = array_map(fn($r) => att_state((string) $r['status'], $notes[(int) $r['student_id']][$class_id][$clear] ?? null), array_column($had, null, 'student_id'));
                $kept = att_count_text(array_count_values($states)) . ($absent ? ': ' . implode(', ', $absent) : '');
                activity_log($pdo, 'staffs', (int) $user_id, trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '')) ?: null,
                    'Attendance day cleared', 'academics/mark_attendance.php', "$name, $nice. It said $kept.");
            }
            if ($before && ($now = attendance_absent_today($pdo, $ids, $today)) !== null) {
                attendance_tell_parents($pdo, $before, $now, $today, true);
            }
            $message = '<div class="alert alert-success">' . ($had ? 'The attendance of ' . ui_e($name) . ' on ' . $nice . ' was cleared.' : 'Nothing was marked for ' . ui_e($name) . ' on ' . $nice . '.') . '</div>';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('mark_attendance clear: ' . $e->getMessage());
            $message = '<div class="alert alert-danger">The day was not cleared. Please try again.</div>';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['class_id'], $_POST['attendance_date'], $_POST['attendance'])) {
    $class_id = (int) $_POST['class_id'];
    $attendance_date = $validDate((string) $_POST['attendance_date']);
    $attendance = is_array($_POST['attendance']) ? $_POST['attendance'] : []; // [student_id => Present, Late, Absent or Excused]
    $reasons = array_map('att_reason_clean', is_array($_POST['reason'] ?? null) ? $_POST['reason'] : []); // [student_id => why]
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
        $message = '<div class="alert alert-danger">Your session expired and attendance was not saved. Your marks are still here: press Save attendance again.</div>';
    } elseif (!in_array($class_id, $classIds, true)) {
        $message = '<div class="alert alert-danger">You can only mark attendance for your own classes.</div>';
    } elseif ($attendance_date === null) {
        $message = '<div class="alert alert-danger">Choose a valid date (today or earlier).</div>';
    } elseif (($closed = attendance_lock_why($pdo, $class_id, $attendance_date)) !== null) {
        $message = '<div class="alert alert-danger">Attendance was not saved. ' . ui_e($closed) . '</div>';
    } elseif (!attendance_marked($pdo, $class_id, $attendance_date) && ($check = attendance_day($pdo, (string) $curr_session, $attendance_date)) && ($check['no'] !== '' || ($check['ask'] !== '' && empty($_POST['day_ok'])))) {
        $message = '<div class="alert alert-danger">' . ui_e($check['no'] !== '' ? $check['no'] : 'Attendance is not saved yet. ' . $check['ask'] . ' If the class had school, tick the box below and save again.') . '</div>';
    } else {
        // Students actually in this class (main or second class).
        $in = $pdo->prepare('SELECT id FROM students WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?)');
        $in->execute([$class_id, $class_id]);
        $classStudents = array_map('intval', $in->fetchAll(PDO::FETCH_COLUMN));
        $find = $pdo->prepare('SELECT student_id, id FROM attendance WHERE class_id = ? AND date = ?');
        $upd = $pdo->prepare('UPDATE attendance SET status = ?, marked_by = ? WHERE id = ?');
        $ins = $pdo->prepare('INSERT INTO attendance (student_id, class_id, date, status, marked_by) VALUES (?, ?, ?, ?, ?)');
        $skipped = $kept = 0; $absentIds = [];
        $saved = array_fill_keys(array_keys(ATT_STATES), 0);
        try {
            foreach ($attendance as $student_id => $state) {
                if (in_array($state, ['Late', 'Excused'], true) || ($state === 'Absent' && ($reasons[$student_id] ?? '') !== '')) {
                    att_notes_ensure($pdo); // before the transaction
                    break;
                }
            }
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM classes WHERE id = ? FOR UPDATE')->execute([$class_id]); // the teacher and the assistant may save at the same time
            $before = $attendance_date === $today ? attendance_absent_today($pdo, $classStudents, $today) : null;
            $find->execute([$class_id, $attendance_date]);
            $rows = $find->fetchAll(PDO::FETCH_COLUMN | PDO::FETCH_GROUP); // every row of that day, should it have been saved twice
            $current = is_array($seen) ? attendance_of_day($pdo, $class_id, $attendance_date) : [];
            $touched = array_flip(array_map('intval', explode(',', is_string($_POST['touched'] ?? null) ? $_POST['touched'] : ''))); // tapped by hand, also when tapped back
            foreach ($attendance as $student_id => $state) {
                $student_id = (int) $student_id;
                if (!in_array($student_id, $classStudents, true) || !is_string($state) || !isset(ATT_STATES[$state])) {
                    $skipped++;
                    continue;
                }
                $reason = $state === 'Present' ? '' : ($reasons[$student_id] ?? '');
                // A mark the sender did not touch stays as it was saved meanwhile (by the assistant, or by the same teacher in another tab).
                $other = $current[$student_id] ?? null;
                if ($other && !isset($touched[$student_id]) && [$other[0], $other[1]] !== [$state, $reason] && ($seen[$student_id] ?? ['Present', '']) === [$state, $reason]) {
                    [$state, $reason] = $other;
                    $kept++;
                }
                // Re-saving the same day updates that day's mark instead of adding another row.
                $status = ATT_STATES[$state];
                foreach ($rows[$student_id] ?? [] as $row) {
                    $upd->execute([$status, $user_id, $row]);
                }
                if (empty($rows[$student_id])) {
                    $ins->execute([$student_id, $class_id, $attendance_date, $status, $user_id]);
                }
                att_note_save($pdo, $student_id, $class_id, $attendance_date, $state, $reason, (int) $user_id);
                $saved[$state]++;
                if ($status === 'Absent') {
                    $absentIds[] = $student_id;
                }
            }
            $pdo->commit();
            if ($before !== null && ($now = attendance_absent_today($pdo, $classStudents, $today)) !== null) {
                attendance_tell_parents($pdo, $before, $now, $today);
            }
            $message = attendance_saved_html($pdo, $classes, $class_id, $attendance_date, $saved, $skipped, $absentIds, $kept);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('mark_attendance: ' . $e->getMessage());
            $message = '<div class="alert alert-danger">Attendance was not saved. Please press Save attendance again.</div>';
        }
    }
    if (strpos($message, 'alert-danger') !== false) {
        $unsaved = $attendance;
        $unsavedWhy = $reasons;
    }
}

// Fetch students for selected class
$students = [];
$asked = isset($_POST['class_id'], $_POST['attendance_date']) ? $_POST : $_GET; // after saving, stay on the class and day just saved
$selClass = (int) ($asked['class_id'] ?? (count($classIds) === 1 ? $classIds[0] : 0)); // the only class needs no choice
$selDate = $validDate((string) ($asked['attendance_date'] ?? '')) ?? $today;
if ($selClass && in_array($selClass, $classIds, true)) {
    $stmt = $pdo->prepare('SELECT id, firstName, lastName FROM students WHERE (class_id = ? OR `2ndClass_id` = ?) AND status = 1 ORDER BY firstName, lastName');
    $stmt->execute([$selClass, $selClass]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// Marks already saved for this class and day: the form starts from them. (It used to start
// with everyone Present, so opening a marked day and saving turned the absents into Present.)
$marked = $students ? attendance_of_day($pdo, $selClass, $selDate) : [];
$dayCheck = $students && !$marked ? attendance_day($pdo, (string) $curr_session, $selDate) : ['no' => '', 'ask' => ''];
$closed = $students ? attendance_lock_why($pdo, $selClass, $selDate) : null; // a day of an earlier term that the owner closed
$nowCount = [];
foreach ($students as $i => $student) {
    $sid = (int) $student['id'];
    $state = $unsaved[$sid] ?? $marked[$sid][0] ?? 'Present';
    $students[$i]['state'] = $state = is_string($state) && isset(ATT_STATES[$state]) ? $state : 'Present';
    $students[$i]['reason'] = $unsaved ? ($unsavedWhy[$sid] ?? '') : ($marked[$sid][1] ?? '');
    $nowCount[$state] = ($nowCount[$state] ?? 0) + 1;
}
?>
<style>
  .att-help{color:var(--text-2)}
  .att-rows{list-style:none;margin:0;padding:0;border:1px solid var(--border);border-radius:var(--r-lg) var(--r-lg) 0 0;background:var(--surface);overflow:hidden}
  .att-rows li{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem 1rem;padding:.5rem 1rem;border-top:1px solid var(--border)}
  .att-rows li:first-child{border-top:0}
  .att-name{flex:1 1 8rem;min-width:0;font-weight:500;overflow-wrap:anywhere}
  .att-rows .att-switch{flex:none;width:24rem}
  .att-rows .att-switch span{min-height:44px;padding:0 .25rem}
  .att-switch i{font-style:normal}
  .att-switch input[value="Late"]:checked+span{background:var(--warn-bg);color:var(--warn-text);box-shadow:inset 0 0 0 2px var(--warn)}
  .att-switch input[value="Excused"]:checked+span{background:var(--info-bg);color:var(--info-text);box-shadow:inset 0 0 0 2px var(--info-text)}
  .att-rows li[data-state="Late"]{box-shadow:inset 4px 0 0 var(--warn)}
  .att-rows li[data-state="Absent"]{box-shadow:inset 4px 0 0 var(--bad);background:var(--bad-bg)}
  .att-rows li[data-state="Excused"]{box-shadow:inset 4px 0 0 var(--info-text)}
  .att-why{flex:0 0 100%;display:flex;justify-content:flex-end}
  .att-why input{max-width:24rem;min-height:44px}
  .att-rows li[data-state="Present"] .att-why{display:none}
  @media (max-width:767.98px){
    .att-rows li{gap:.5rem;padding:.375rem .75rem}
    .att-rows .att-switch{width:11.75rem}
    .att-switch i{display:none}
    .att-switch span{font-size:1rem;font-weight:600}
    .att-why input{max-width:none}
    .att-bar .att-count{flex:1 1 0;min-width:0}
  }
</style>
<noscript><style>.att-rows li .att-why{display:flex!important}</style></noscript>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="phead">
          <h2 class="page-title">Mark Student Attendance</h2>
          <div class="phead-actions"><a href="attendance-register.php<?= $selClass && $students ? '?class_id=' . $selClass . '&amp;period=' . substr($selDate, 0, 7) : '' ?>" class="btn btn-secondary">Register</a><a href="view_attendance.php<?= $selClass && $students ? '?class_id=' . $selClass : '' ?>" class="btn btn-secondary">View attendance</a></div>
        </div>
        <?= $message ?>
        <?php if (!$classes): ?>
        <section class="block"><?= ui_empty('You are not a class teacher yet', 'Attendance is marked by the class teacher or assistant. Ask the school office to add you to your class.', 'users', '<a class="btn btn-primary" href="support.php">Ask the school</a>') ?></section>
        <?php else: ?>
        <form method="get" class="mb-4" id="attPick">
          <div class="form-row align-items-end">
            <div class="form-group col-md-4">
              <?php if (count($classes) === 1 && $selClass === $classIds[0]): ?>
              <strong><?= ui_e($classes[0]['class']) ?></strong><input type="hidden" id="class_id" name="class_id" value="<?= $selClass ?>">
              <?php else: ?>
              <label for="class_id">Class</label>
              <select class="form-control" id="class_id" name="class_id" required>
                <option value="">-- Select Class --</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= (int) $c['id'] ?>" <?= $selClass === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['class']) ?></option>
                <?php endforeach; ?>
              </select>
              <?php endif; ?>
            </div>
            <div class="form-group col-md-3">
              <label for="attendance_date">Date</label>
              <input type="date" class="form-control" id="attendance_date" name="attendance_date" value="<?= htmlspecialchars($selDate) ?>" max="<?= htmlspecialchars((string) $today, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
          </div>
        </form>
        <?php endif; ?>
        <?php if ($closed !== null): ?>
        <?php if (strpos($message, 'alert-danger') === false): echo result_lock_note($closed); endif; ?>
        <p><a class="btn btn-secondary" href="<?= $marked ? 'view_attendance.php?class_id=' . $selClass . '&amp;date=' . ui_e($selDate) : 'attendance-register.php?class_id=' . $selClass . '&amp;period=' . substr($selDate, 0, 7) ?>"><?= $marked ? 'See the marks of this day' : 'See the register' ?></a></p>
        <?php elseif ($students && $dayCheck['no'] !== ''): ?>
        <?php if (strpos($message, 'alert-danger') === false): ?><div class="alert alert-warning"><?= ui_e($dayCheck['no']) ?></div><?php endif; ?>
        <?php elseif ($students): ?>
        <form method="post" id="attForm"<?= $unsaved ? ' data-unsaved="1"' : '' ?>>
          <input type="hidden" name="class_id" value="<?= $selClass ?>">
          <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($selDate) ?>">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="seen" value="<?= ui_e(json_encode($unsaved && is_array($seen) ? $seen : (object) array_map(static fn($m) => [$m[0], $m[1]], $marked), JSON_UNESCAPED_UNICODE)) ?>">
          <input type="hidden" name="touched" value="<?= $unsaved && is_string($_POST['touched'] ?? null) ? ui_e($_POST['touched']) : '' ?>">
          <p class="text-muted">Marking attendance for <strong><?= htmlspecialchars(date('l, j F Y', strtotime($selDate))) ?></strong>.<?php if ($marked): ?> This day has already been marked: the saved marks are shown, and saving again updates them.<?php endif; ?></p>
          <?php if ($dayCheck['ask'] !== ''): ?>
          <div class="alert alert-warning">
            <p class="mb-2"><strong><?= ui_e($dayCheck['ask']) ?></strong> Mark it only if the class had school.</p>
            <div class="custom-control custom-checkbox">
              <input type="checkbox" class="custom-control-input" id="dayOk" name="day_ok" value="1" required<?= !empty($_POST['day_ok']) && $unsaved ? ' checked' : '' ?>>
              <label class="custom-control-label" for="dayOk">Yes, the class had school on this day</label>
            </div>
          </div>
          <?php endif; ?>
          <p class="att-help">Everyone is present until you tap something else. <b>L</b> is late, <b>A</b> is absent, <b>E</b> is excused: away for a reason the school accepts. Parents can read the reason you type.</p>
          <ul class="att-rows">
            <?php foreach ($students as $student): $sid = (int) $student['id']; $who = ui_e($student['firstName'] . ' ' . $student['lastName']); ?>
            <li data-state="<?= $student['state'] ?>">
              <span class="att-name"><?= $who ?></span>
              <div class="att-switch" role="radiogroup" aria-label="<?= $who ?>">
                <?php foreach (ATT_STATES as $state => $kept): ?>
                <label title="<?= $state ?>"><input type="radio" name="attendance[<?= $sid ?>]" value="<?= $state ?>" aria-label="<?= $state ?>"<?= $student['state'] === $state ? ' checked' : '' ?>><span><?= $state[0] ?><i><?= substr($state, 1) ?></i></span></label>
                <?php endforeach; ?>
              </div>
              <div class="att-why"><input type="text" class="form-control" name="reason[<?= $sid ?>]" value="<?= ui_e($student['reason']) ?>" maxlength="<?= ATT_REASON_MAX ?>" list="attReasons" autocomplete="off" enterkeyhint="done" aria-label="Reason for <?= $who ?>, if you know it" placeholder="Reason (you can leave it empty)"></div>
            </li>
            <?php endforeach; ?>
          </ul>
          <datalist id="attReasons"><?php foreach (['Sick', 'Hospital visit', 'Traffic', 'Heavy rain', 'Travelled', 'Family event', 'Parent asked for leave'] as $why): ?><option value="<?= $why ?>"><?php endforeach; ?></datalist>
          <div class="form-actions att-bar">
            <p class="att-count" id="attCount" role="status"><?= att_count_text($nowCount) ?></p>
            <button type="submit" class="btn btn-primary">Save attendance</button>
          </div>
        </form>
        <?php if ($marked && attendance_day($pdo, (string) $curr_session, $selDate)['no'] === ''): ?>
        <form method="post" id="attClear" class="mt-3">
          <input type="hidden" name="action" value="clear_day">
          <input type="hidden" name="class_id" value="<?= $selClass ?>">
          <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($selDate) ?>">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          <button type="submit" class="btn btn-link text-danger px-0">Clear this day</button>
          <span class="text-muted small ml-2">For a day marked by mistake.</span>
        </form>
        <?php endif; ?>
        <?php elseif ($selClass): ?>
          <div class="alert alert-warning">No students found for this class.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<script>
(function () {
  var form = document.getElementById('attForm'), pick = document.getElementById('attPick'), count = document.getElementById('attCount');
  var changed = !!form && form.hasAttribute('data-unsaved');
  if (pick) {
    ['class_id', 'attendance_date'].forEach(function (name) {
      var box = pick.elements[name], before = box.value;
      box.addEventListener('change', function () {
        if (!pick.elements.class_id.value || !pick.elements.attendance_date.value) return;
        if (changed && !confirm('The attendance you marked is not saved yet. Leave without saving?')) { box.value = before; return; }
        changed = false;
        pick.submit();
      });
    });
  }
  if (!form) return;
  function tally() {
    var n = { Present: 0, Late: 0, Absent: 0, Excused: 0 };
    form.querySelectorAll('.att-rows li').forEach(function (row) {
      var on = row.querySelector('.att-switch input:checked');
      if (!on) return;
      row.setAttribute('data-state', on.value);
      n[on.value]++;
    });
    count.textContent = (n.Present + n.Late) + ' present' + (n.Late ? ' (' + n.Late + ' late)' : '') + ', ' + (n.Absent + n.Excused) + ' absent' + (n.Excused ? ' (' + n.Excused + ' excused)' : '');
  }
  function touch(e) { // remembers which children were changed by hand
    var id = /\[(\d+)\]$/.exec(e.target.name || ''), box = form.elements.touched;
    if (id && (',' + box.value + ',').indexOf(',' + id[1] + ',') < 0) box.value += (box.value ? ',' : '') + id[1];
    changed = true;
  }
  form.addEventListener('change', function (e) { touch(e); tally(); });
  form.addEventListener('input', touch);
  form.addEventListener('keydown', function (e) { // Enter in a reason closes the keyboard, it does not save the class
    if (e.key === 'Enter' && e.target.type === 'text') { e.preventDefault(); e.target.blur(); }
  });
  var clear = document.getElementById('attClear');
  if (clear) clear.addEventListener('submit', function (e) {
    if (!confirm(<?= json_encode('Clear the attendance of ' . (array_column($classes, 'class', 'id')[$selClass] ?? 'the class') . ' on ' . date('l, j F Y', strtotime($selDate)) . '? Everyone marked on that day loses the mark.', JSON_HEX_TAG | JSON_HEX_AMP) ?>)) { e.preventDefault(); return; }
    changed = false;
  });
  form.addEventListener('submit', function (e) {
    if (navigator.onLine === false) {
      e.preventDefault();
      alert('No internet connection. Attendance is not saved yet. Keep this page open and save again when you are back online.');
      return;
    }
    e.preventDefault(); // first ask whether we are still signed in: a sign-in page would lose the marks
    fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (r) {
      if (!r.ok || r.redirected) throw 0;
      changed = false;
      form.submit();
    }).catch(function () {
      alert('Attendance is not saved yet. Check your connection, or sign in again in another tab. Keep this page open, then press Save attendance again.');
    });
  });
  window.addEventListener('beforeunload', function (e) { if (changed) { e.preventDefault(); e.returnValue = ''; } });
  window.addEventListener('pageshow', tally); // the browser may put the ticks back when you return to this page
})();
</script>
<?php include 'footer.php'; ?> 
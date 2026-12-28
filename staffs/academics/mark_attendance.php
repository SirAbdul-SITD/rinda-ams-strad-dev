<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require('../settings.php');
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

/** What was saved: how many, who was absent, and the next class still to mark that day. */
function attendance_saved_html(PDO $pdo, array $classes, int $classId, string $date, int $saved, int $skipped, array $absentIds): string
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
        . ($saved - count($absentIds)) . ' present, ' . count($absentIds) . ' absent' . ($names ? ': ' . $h(implode(', ', $names)) : '') . '.'
        . ($skipped ? ' ' . $skipped . ' entr' . ($skipped === 1 ? 'y was' : 'ies were') . ' skipped.' : '');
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

/** Students marked absent on this day: id => class. A child in two classes is absent when one of them says so. Null: not known, so nobody is told. */
function attendance_absent_today(PDO $pdo, array $ids, string $day): ?array
{
    if (!$ids) {
        return [];
    }
    try {
        $st = $pdo->prepare('SELECT a.student_id, a.class_id, a.status, TRIM(c.class) AS class FROM attendance a LEFT JOIN classes c ON c.id = a.class_id
            WHERE a.date = ? AND a.student_id IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY a.id');
        $st->execute([$day]);
    } catch (Throwable $e) {
        error_log('attendance_absent_today: ' . $e->getMessage());
        return null;
    }
    $last = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $last[(int) $r['student_id']][(int) $r['class_id']] = $r; // the newest mark of a class, as the pages show it
    }
    $out = [];
    foreach ($last as $sid => $marks) {
        foreach ($marks as $r) {
            if ($r['status'] === 'Absent') {
                $out[$sid] = (string) $r['class'];
            }
        }
    }
    return $out;
}

/** Parents hear when a child became absent today, and when that was put right. Saving the same marks again says nothing. */
function attendance_tell_parents(PDO $pdo, array $before, array $now, string $day, bool $cleared = false): void
{
    require_once __DIR__ . '/../../includes/parent-notify.php';
    $tell = static fn(int $sid, string $title, string $text) => child_notice($pdo, 'child_absent', $sid, $title, $text, 'There is attendance news from the school.',
        'dashboard/attendance.php?child=' . $sid, $sid . '-' . $day);
    foreach (array_diff_key($now, $before) as $sid => $class) {
        $tell($sid, 'Attendance', '{name} was marked absent today' . ($class !== '' ? ' in ' . $class : '') . '. If this is a surprise, call the school.');
    }
    foreach (array_diff_key($before, $now) as $sid => $class) {
        $tell($sid, 'Attendance corrected', $cleared ? 'The absence marked for {name} today was a mistake and has been taken away.' : '{name} was marked present today. The earlier mark was a mistake.');
    }
}

// Handle attendance submission
$message = '';
$unsaved = []; // what was ticked, when it could not be saved
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'clear_day') {
    // A day marked by mistake: takes this class's marks of that day away again.
    $class_id = (int) ($_POST['class_id'] ?? 0);
    $clear = $validDate(is_string($_POST['attendance_date'] ?? null) ? $_POST['attendance_date'] : '');
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
        $message = '<div class="alert alert-danger">Your session expired and nothing was cleared. Please try again.</div>';
    } elseif (!in_array($class_id, $classIds, true) || $clear === null) {
        $message = '<div class="alert alert-danger">You can only clear a day of your own classes.</div>';
    } elseif (attendance_day($pdo, (string) $curr_session, $clear)['no'] !== '') {
        $message = '<div class="alert alert-danger">That day belongs to an earlier academic year, so it cannot be cleared.</div>';
    } else {
        $name = (string) (array_column($classes, 'class', 'id')[$class_id] ?? '');
        $nice = date('l, j F Y', strtotime($clear));
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare("SELECT a.student_id, a.status, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name FROM attendance a LEFT JOIN students s ON s.id = a.student_id
                WHERE a.class_id = ? AND a.date = ? ORDER BY name FOR UPDATE");
            $st->execute([$class_id, $clear]);
            $had = $st->fetchAll(PDO::FETCH_ASSOC);
            $ids = array_values(array_unique(array_map('intval', array_column($had, 'student_id'))));
            $before = $clear === $today ? attendance_absent_today($pdo, $ids, $today) : null;
            $pdo->prepare('DELETE FROM attendance WHERE class_id = ? AND date = ?')->execute([$class_id, $clear]);
            $pdo->commit();
            if ($had) {
                $absent = array_unique(array_column(array_filter($had, fn($r) => $r['status'] === 'Absent'), 'name', 'student_id'));
                $kept = (count($ids) - count($absent)) . ' present, ' . count($absent) . ' absent' . ($absent ? ': ' . implode(', ', $absent) : '');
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
    $attendance = is_array($_POST['attendance']) ? $_POST['attendance'] : []; // [student_id => status]
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
        $message = '<div class="alert alert-danger">Your session expired and attendance was not saved. Your marks are still here: press Save attendance again.</div>';
    } elseif (!in_array($class_id, $classIds, true)) {
        $message = '<div class="alert alert-danger">You can only mark attendance for your own classes.</div>';
    } elseif ($attendance_date === null) {
        $message = '<div class="alert alert-danger">Choose a valid date (today or earlier).</div>';
    } elseif (!attendance_marked($pdo, $class_id, $attendance_date) && ($check = attendance_day($pdo, (string) $curr_session, $attendance_date)) && ($check['no'] !== '' || ($check['ask'] !== '' && empty($_POST['day_ok'])))) {
        $message = '<div class="alert alert-danger">' . ui_e($check['no'] !== '' ? $check['no'] : 'Attendance is not saved yet. ' . $check['ask'] . ' If the class had school, tick the box below and save again.') . '</div>';
    } else {
        // Students actually in this class (main or second class).
        $in = $pdo->prepare('SELECT id FROM students WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?)');
        $in->execute([$class_id, $class_id]);
        $classStudents = array_map('intval', $in->fetchAll(PDO::FETCH_COLUMN));
        $find = $pdo->prepare('SELECT id FROM attendance WHERE student_id = ? AND class_id = ? AND date = ? ORDER BY id LIMIT 1');
        $upd = $pdo->prepare('UPDATE attendance SET status = ?, marked_by = ? WHERE student_id = ? AND class_id = ? AND date = ?');
        $ins = $pdo->prepare('INSERT INTO attendance (student_id, class_id, date, status, marked_by) VALUES (?, ?, ?, ?, ?)');
        $saved = 0; $skipped = 0; $absentIds = [];
        try {
            $before = $attendance_date === $today ? attendance_absent_today($pdo, $classStudents, $today) : null;
            $pdo->beginTransaction();
            foreach ($attendance as $student_id => $status) {
                $student_id = (int) $student_id;
                if (!in_array($student_id, $classStudents, true) || !in_array($status, ['Present', 'Absent'], true)) {
                    $skipped++;
                    continue;
                }
                // Re-saving the same day updates that day's mark instead of adding another row.
                $find->execute([$student_id, $class_id, $attendance_date]);
                $existing = $find->fetchColumn();
                if ($existing) {
                    $upd->execute([$status, $user_id, $student_id, $class_id, $attendance_date]); // every row of that day, should it have been saved twice
                } else {
                    $ins->execute([$student_id, $class_id, $attendance_date, $status, $user_id]);
                }
                $saved++;
                if ($status === 'Absent') {
                    $absentIds[] = $student_id;
                }
            }
            $pdo->commit();
            if ($before !== null && ($now = attendance_absent_today($pdo, $classStudents, $today)) !== null) {
                attendance_tell_parents($pdo, $before, $now, $today);
            }
            $message = attendance_saved_html($pdo, $classes, $class_id, $attendance_date, $saved, $skipped, $absentIds);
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
    }
}

// Fetch students for selected class
$students = [];
$asked = isset($_POST['class_id'], $_POST['attendance_date']) ? $_POST : $_GET; // after saving, stay on the class and day just saved
$selClass = (int) ($asked['class_id'] ?? 0);
$selDate = $validDate((string) ($asked['attendance_date'] ?? '')) ?? $today;
if ($selClass && in_array($selClass, $classIds, true)) {
    $stmt = $pdo->prepare('SELECT id, firstName, lastName FROM students WHERE (class_id = ? OR `2ndClass_id` = ?) AND status = 1 ORDER BY firstName, lastName');
    $stmt->execute([$selClass, $selClass]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// Marks already saved for this class and day: the form starts from them. (It used to start
// with everyone Present, so opening a marked day and saving turned the absents into Present.)
$marked = [];
if ($students) {
    $stmt = $pdo->prepare('SELECT student_id, status FROM attendance WHERE class_id = ? AND date = ? ORDER BY id');
    $stmt->execute([$selClass, $selDate]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $marked[(int) $r['student_id']] = $r['status'];
    }
}
$dayCheck = $students && !$marked ? attendance_day($pdo, (string) $curr_session, $selDate) : ['no' => '', 'ask' => ''];
$absentNow = 0;
foreach ($students as $i => $student) {
    $sid = (int) $student['id'];
    $students[$i]['absent'] = ($unsaved[$sid] ?? $marked[$sid] ?? '') === 'Absent';
    $absentNow += (int) $students[$i]['absent'];
}
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="phead">
          <h2 class="page-title">Mark Student Attendance</h2>
          <div class="phead-actions"><a href="view_attendance.php<?= $selClass && $students ? '?class_id=' . $selClass : '' ?>" class="btn btn-secondary">View attendance</a></div>
        </div>
        <?= $message ?>
        <?php if (!$classes): ?>
        <section class="block"><?= ui_empty('You are not a class teacher yet', 'Attendance is marked by the class teacher or assistant. Ask the school office to add you to your class.', 'users', '<a class="btn btn-primary" href="support.php">Ask the school</a>') ?></section>
        <?php else: ?>
        <form method="get" class="mb-4" id="attPick">
          <div class="form-row align-items-end">
            <div class="form-group col-md-4">
              <label for="class_id">Class</label>
              <select class="form-control" id="class_id" name="class_id" required>
                <option value="">-- Select Class --</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= (int) $c['id'] ?>" <?= $selClass === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['class']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-3">
              <label for="attendance_date">Date</label>
              <input type="date" class="form-control" id="attendance_date" name="attendance_date" value="<?= htmlspecialchars($selDate) ?>" max="<?= htmlspecialchars((string) $today, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
          </div>
        </form>
        <?php endif; ?>
        <?php if ($students && $dayCheck['no'] !== ''): ?>
        <?php if (strpos($message, 'alert-danger') === false): ?><div class="alert alert-warning"><?= ui_e($dayCheck['no']) ?></div><?php endif; ?>
        <?php elseif ($students): ?>
        <form method="post" id="attForm"<?= $unsaved ? ' data-unsaved="1"' : '' ?>>
          <input type="hidden" name="class_id" value="<?= $selClass ?>">
          <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($selDate) ?>">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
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
          <table class="table table-bordered table-stack is-pairs no-fold att-list">
            <thead>
              <tr>
                <th>Student Name</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($students as $student): ?>
                <?php $who = htmlspecialchars($student['firstName'] . ' ' . $student['lastName']); $field = 'attendance[' . (int) $student['id'] . ']'; ?>
                <tr<?= $student['absent'] ? ' class="is-absent"' : '' ?>>
                  <td><?= $who ?></td>
                  <td>
                    <div class="att-switch" role="radiogroup" aria-label="<?= $who ?>">
                      <label><input type="radio" name="<?= $field ?>" value="Present"<?= $student['absent'] ? '' : ' checked' ?>><span>Present</span></label>
                      <label><input type="radio" name="<?= $field ?>" value="Absent"<?= $student['absent'] ? ' checked' : '' ?>><span>Absent</span></label>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div class="form-actions att-bar">
            <p class="att-count" id="attCount" role="status"><?= count($students) - $absentNow ?> present, <?= $absentNow ? '<b>' . $absentNow . ' absent</b>' : '0 absent' ?></p>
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
    var absent = 0, rows = form.querySelectorAll('.att-switch');
    rows.forEach(function (row) {
      var off = row.querySelector('input[value="Absent"]').checked;
      row.closest('tr').classList.toggle('is-absent', off);
      absent += off ? 1 : 0;
    });
    count.innerHTML = (rows.length - absent) + ' present, ' + (absent ? '<b>' + absent + ' absent</b>' : '0 absent');
  }
  form.addEventListener('change', function () { changed = true; tally(); });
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
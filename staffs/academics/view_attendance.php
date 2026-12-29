<?php
require('../settings.php');
require_once __DIR__ . '/../../includes/attendance-register.php'; // late, excused and reasons
$page_title = 'View Student Attendance - Rinda AMS';

// Only the classes this teacher is assigned to (the list the Class box shows).
// Checked here, before the page and the export links below read class_id.
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT DISTINCT c.id, c.class, c.section_id + 0 AS sec FROM classes c INNER JOIN assigned_classes a ON c.id = a.class_id WHERE a.teacher_id = ? AND c.status = 1 ORDER BY sec, c.class');
$stmt->execute([$user_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
$notOwnClass = false;
if (!isset($_GET['class_id']) && count($classes) === 1) {
    $_GET['class_id'] = (int) $classes[0]['id']; // the only class needs no choice
}
if (isset($_GET['class_id']) && $_GET['class_id'] !== '') {
    $reqClassId = is_scalar($_GET['class_id']) ? (int) $_GET['class_id'] : 0;
    if (in_array($reqClassId, array_map('intval', array_column($classes, 'id')), true)) {
        $_GET['class_id'] = $reqClassId;
    } else {
        unset($_GET['class_id']);
        $notOwnClass = true;
    }
}

// Export links that still point at this page (view_attendance.php?class_id=..&export_all=1) are
// answered by the export file, which sends an Excel file. The class was checked above.
if (isset($_GET['class_id']) && (!empty($_GET['export_student']) || !empty($_GET['export_all']))) {
    $to = 'export_attendance.php?class_id=' . (int) $_GET['class_id'];
    if (!empty($_GET['export_student']) && is_scalar($_GET['export_student'])) {
        $to .= '&export_student=' . (int) $_GET['export_student'];
    }
    header('Location: ' . $to);
    exit;
}

// Handle class filter
$class_id = isset($_GET['class_id']) ? $_GET['class_id'] : '';
$students = [];
$attendance_records = [];
if ($class_id) {
    // Fetch students in class
    $stmt = $pdo->prepare('SELECT id, firstName, lastName FROM students WHERE (class_id = ? OR `2ndClass_id` = ?) AND status = 1 ORDER BY firstName, lastName');
    $stmt->execute([$class_id, $class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Fetch attendance records for students in class
    $student_ids = array_column($students, 'id');
    if ($student_ids) {
        $in = str_repeat('?,', count($student_ids) - 1) . '?';
        // Marks for this class, plus those from a class the pupil was in before a move. Marks from
        // the pupil's other current class (Islamiyyah) belong to that class's own list.
        $stmt = $pdo->prepare("SELECT DISTINCT a.student_id, a.date, a.status FROM attendance a INNER JOIN students s ON s.id = a.student_id
            WHERE a.student_id IN ($in) AND (a.class_id = ? OR (s.class_id = ? AND a.class_id <> COALESCE(s.`2ndClass_id`, 0)))
            ORDER BY a.date DESC, a.student_id ASC");
        $stmt->execute(array_merge($student_ids, [$class_id, $class_id]));
        $attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (att_notes_ready($pdo)) { // the same marks' notes: this class's own come last and win
            $stmt = $pdo->prepare("SELECT n.student_id, n.date, n.kind, n.reason FROM attendance_notes n INNER JOIN students s ON s.id = n.student_id
                WHERE n.student_id IN ($in) AND (n.class_id = ? OR (s.class_id = ? AND n.class_id <> COALESCE(s.`2ndClass_id`, 0))) ORDER BY n.class_id = ?");
            $stmt->execute(array_merge($student_ids, [$class_id, $class_id, $class_id]));
            $notes = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $n) {
                $notes[$n['student_id']][$n['date']][ATT_STATES[ucfirst($n['kind'])] ?? ''] = $n;
            }
            foreach ($attendance_records as $i => $r) {
                $note = $notes[$r['student_id']][$r['date']][$r['status']] ?? null;
                $attendance_records[$i]['state'] = att_state((string) $r['status'], $note);
                $attendance_records[$i]['reason'] = att_reason((string) $r['status'], $note);
            }
        }
    }
}

// What to show: one day (the latest marked one unless a day is asked for) or every day, and everyone or only the absent.
$today = date('Y-m-d');
$asked = is_string($_GET['date'] ?? null) ? DateTime::createFromFormat('!Y-m-d', $_GET['date']) : false;
$asked = $asked && $asked->format('Y-m-d') === $_GET['date'] && $_GET['date'] <= $today ? $_GET['date'] : '';
$allDays = $asked === '' && ($_GET['days'] ?? '') === 'all';
$day = $asked ?: ($attendance_records ? (string) $attendance_records[0]['date'] : ''); // newest first
$onlyAbsent = !empty($_GET['absent']);
$shown = $allDays ? $attendance_records : array_filter($attendance_records, fn($r) => $r['date'] === $day);
$statuses = array_count_values(array_map(fn($r) => (string) $r['status'], $shown));
$states = array_count_values(array_map(fn($r) => (string) ($r['state'] ?? $r['status']), $shown));
if ($onlyAbsent) {
    $shown = array_filter($shown, fn($r) => $r['status'] === 'Absent');
}
$names = [];
foreach ($students as $s) {
    $names[(int) $s['id']] = $s['firstName'] . ' ' . $s['lastName'];
}
$className = (string) (array_column($classes, 'class', 'id')[(int) $class_id] ?? '');
if (isset($_GET['download']) && $shown) { // the list as it is shown, as an Excel file
    require_once __DIR__ . '/../../includes/sheet-excel.php';
    sheet_excel('Attendance ' . $className . ($allDays ? '' : ' ' . $day) . '.xlsx', ['Student Name', 'Date', 'Status', 'Reason'],
        array_map(static fn($r) => [trim($names[(int) $r['student_id']] ?? ''), sheet_day($r['date']), (string) ($r['state'] ?? $r['status']), (string) ($r['reason'] ?? '')], array_values($shown)));
}
include 'header.php';
$niceDay = $day !== '' ? date('l, j F Y', strtotime($day)) : '';
require_once __DIR__ . '/../../includes/result-lock.php';
$closed = $class_id && $asked && !$notOwnClass ? attendance_lock_why($pdo, (int) $class_id, $asked) : null;
$markUrl = 'mark_attendance.php?class_id=' . (int) $class_id . ($asked && $closed === null ? '&attendance_date=' . $asked : '');
$url = fn(array $change) => 'view_attendance.php?' . http_build_query(array_filter($change + [
    'class_id' => (int) $class_id, 'date' => $asked, 'days' => $allDays ? 'all' : '', 'absent' => $onlyAbsent ? 1 : '',
], fn($v) => $v !== '')); // the class was checked above
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="phead">
          <h2 class="page-title">View Student Attendance</h2>
          <?php if ($classes && (!$class_id || $statuses)): /* without marks, the button is in the page itself */ ?><div class="phead-actions"><a href="attendance-register.php<?= $class_id ? '?class_id=' . (int) $class_id . ($day !== '' ? '&amp;period=' . substr($day, 0, 7) : '') : '' ?>" class="btn btn-secondary">Register</a><a href="<?= ui_e($class_id ? $markUrl : 'mark_attendance.php') ?>" class="btn btn-secondary">Mark attendance</a></div><?php endif; ?>
        </div>
        <?php if ($notOwnClass): ?>
          <div class="alert alert-danger">You can only view attendance for your own classes.</div>
        <?php endif; ?>
        <?php if (!$classes): ?>
        <section class="block"><?= ui_empty('You are not a class teacher yet', 'Attendance is kept by the class teacher or assistant. Ask the school office to add you to your class.', 'users', '<a class="btn btn-primary" href="support.php">Ask the school</a>') ?></section>
        <?php else: ?>
        <form method="get" id="attFilter">
          <?php if ($onlyAbsent): ?><input type="hidden" name="absent" value="1"><?php endif; ?>
          <?php if ($allDays): ?><input type="hidden" name="days" value="all"><?php endif; ?>
          <div class="form-row align-items-end">
            <div class="form-group col-md-4">
              <?php if (count($classes) === 1 && $class_id): ?>
              <strong><?= ui_e($className) ?></strong><input type="hidden" id="class_id" name="class_id" value="<?= (int) $class_id ?>">
              <?php else: ?>
              <label for="class_id">Class</label>
              <select class="form-control" id="class_id" name="class_id" required>
                <option value="">-- Select Class --</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= (int) $c['id'] ?>" <?= ($class_id == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['class']) ?></option>
                <?php endforeach; ?>
              </select>
              <?php endif; ?>
            </div>
            <?php if ($attendance_records || $asked): ?>
            <div class="form-group col-md-3">
              <label for="date">Day</label>
              <input type="date" class="form-control" id="date" name="date" value="<?= $allDays ? '' : ui_e($day) ?>" max="<?= $today ?>"<?= $asked ? ' data-asked="1"' : '' ?>>
            </div>
            <?php endif; ?>
          </div>
        </form>
        <?php if ($class_id && !$students): ?>
          <div class="alert alert-warning">No students found for this class.</div>
        <?php elseif ($class_id && !$attendance_records): ?>
          <section class="block"><?= ui_empty('No attendance marked for ' . $className . ' yet', 'Mark the class once and it shows here.', 'calendar', '<a class="btn btn-primary" href="' . ui_e($markUrl) . '">Mark attendance</a>') ?></section>
        <?php elseif ($class_id): ?>
          <div class="chips">
            <a class="chip" href="<?= ui_e($url(['days' => ''])) ?>"<?= $allDays ? '' : ' aria-current="true"' ?>>One day</a>
            <a class="chip" href="<?= ui_e($url(['days' => 'all', 'date' => ''])) ?>"<?= $allDays ? ' aria-current="true"' : '' ?>>All days</a>
            <a class="chip" href="<?= ui_e($url(['absent' => $onlyAbsent ? '' : 1])) ?>"<?= $onlyAbsent ? ' aria-current="true"' : '' ?>><?= $onlyAbsent ? '<i class="fe fe-check" aria-hidden="true"></i>' : '' ?>Absent only</a>
          </div>
          <?php if (!$statuses): ?>
          <section class="block"><?= ui_empty('No attendance marked on ' . $niceDay, $className . ' has no attendance for this day.', 'calendar', $closed !== null ? '' : '<a class="btn btn-primary" href="' . ui_e($markUrl) . '">Mark this day</a>') ?></section>
          <?php else: ?>
          <div class="phead mb-3">
            <div>
              <h3 class="h5 mb-0"><?php
                echo att_count_text($states);
              ?></h3>
              <p class="mb-0"><?= ui_e($className) ?>, <?php $dayCount = count(array_unique(array_column($attendance_records, 'date'))); echo $allDays ? 'all days (' . $dayCount . ' day' . ($dayCount === 1 ? '' : 's') . ' marked)' : $niceDay; ?></p>
            </div>
            <div class="dropdown">
              <button type="button" class="btn btn-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fe fe-download" aria-hidden="true"></i> Download</button>
              <div class="dropdown-menu dropdown-menu-right">
                <a class="dropdown-item" href="export_attendance.php?class_id=<?= (int) $class_id ?>">Whole class, all days (Excel)</a>
                <?php if ($shown): ?>
                <div class="dropdown-divider"></div>
                <h6 class="dropdown-header">Only the list on this page</h6>
                <a class="dropdown-item" href="<?= ui_e($url(['download' => 1])) ?>">Excel</a>
                <?php foreach (['pdf' => 'PDF', 'print' => 'Print', 'copy' => 'Copy'] as $kind => $label): ?>
                <button type="button" class="dropdown-item" data-export="<?= $kind ?>"><?= $label ?></button>
                <?php endforeach; endif; ?>
              </div>
            </div>
          </div>
          <?php if (!$shown): ?>
          <section class="block"><?= ui_empty('Nobody was absent', $allDays ? 'No absence is recorded for ' . $className . '.' : 'Everyone marked in ' . $className . ' was present on ' . $niceDay . '.', 'check') ?></section>
          <?php else: ?>
          <div class="card shadow mb-4">
            <div class="card-body">
              <table id="attendanceTable" class="table table-bordered table-striped" data-title="Student Name">
                <thead>
                  <tr>
                    <th>Student Name</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th>Export</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($shown as $record): ?>
                    <tr>
                      <td><?= htmlspecialchars($names[(int) $record['student_id']] ?? '') ?></td>
                      <td data-order="<?= htmlspecialchars($record['date']) ?>"><?= date('D j M Y', strtotime($record['date'])) ?></td>
                      <?php $state = (string) ($record['state'] ?? $record['status']); ?>
                      <td><span class="badge badge-<?= att_tone($state) ?>"><?= htmlspecialchars($state) ?></span></td>
                      <td><?= htmlspecialchars($record['reason'] ?? '') ?></td>
                      <td><a href="export_attendance.php?class_id=<?= (int) $class_id ?>&amp;export_student=<?= (int) $record['student_id'] ?>" class="btn btn-sm btn-outline-primary" title="This pupil's attendance on all days">Export</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
          <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<script src="../js/jquery.min.js"></script>
<script src="../js/jquery.dataTables.min.js"></script>
<script src="../js/dataTables.bootstrap4.min.js"></script>
<script>
$(function () {
  // Another class starts at its own latest day, unless the teacher chose the day.
  $('#attFilter').on('change', 'select, input', function () {
    var date = $('#date');
    if (!$('#class_id').val()) return;
    if (this.id === 'class_id' && !date.data('asked')) date.prop('disabled', true);
    this.form.submit();
  });

  if (!$('#attendanceTable').length) return;
  var allDays = <?= $allDays ? 'true' : 'false' ?>;
  var table = $('#attendanceTable').DataTable({
    pageLength: 50,
    lengthMenu: [[50, 100, -1], [50, 100, 'All']],
    order: allDays ? [[1, 'desc'], [0, 'asc']] : [[0, 'asc']]
  });

  // Same rule as sheet_cell() (includes/spreadsheet.php): a name that starts with = + - @
  // must not run as a formula when the copied rows are pasted into Excel.
  // Dates go out as 2026-12-27, so that a spreadsheet can sort them.
  var plainCell = function (data, row, column, node) {
    return node.getAttribute('data-order') || node.textContent.replace(/\s+/g, ' ').trim();
  };
  var safeCell = function (data, row, column, node) {
    var text = plainCell(data, row, column, node);
    return (/^[=+\-@]/.test(text) && isNaN(Number(text))) ? "'" + text : text;
  };
  var columns = [0, 1, 2, 3], fileName = <?= json_encode('Attendance ' . $className . ($allDays ? '' : ' ' . $day), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var kinds = {
    copy: { extend: 'copy', exportOptions: { columns: columns, format: { body: safeCell } } },
    pdf: { extend: 'pdf', filename: fileName, title: fileName, exportOptions: { columns: columns } },
    print: { extend: 'print', title: fileName, exportOptions: { columns: columns } }
  };
  // The export tools are large, so they are fetched when a download is asked for.
  var dt = 'https://cdn.datatables.net/buttons/2.3.6/js/', cf = 'https://cdnjs.cloudflare.com/ajax/libs/';
  var base = [dt + 'dataTables.buttons.min.js', dt + 'buttons.html5.min.js', dt + 'buttons.print.min.js'];
  var extra = { pdf: [cf + 'pdfmake/0.1.53/pdfmake.min.js', cf + 'pdfmake/0.1.53/vfs_fonts.js'] };
  var got = {};
  function load(files) {
    return files.reduce(function (before, file) {
      return before.then(function () {
        return got[file] || $.ajax({ url: file, dataType: 'script', cache: true, timeout: 30000 }).then(function () { got[file] = true; });
      });
    }, $.when());
  }
  $('[data-export]').on('click', function () {
    var kind = $(this).data('export');
    load((extra[kind] || []).concat(base)).then(function () {
      var group = new $.fn.dataTable.Buttons(table, { buttons: [kinds[kind]] });
      group.s.buttons[0].node.click();
    }, function () {
      alert('The download could not start. Check your connection, or use one of the Excel downloads.');
    });
  });
});
</script>
<?php include 'footer.php'; ?>

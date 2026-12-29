<?php
// Academics > Student > Attendance: the days a student was marked present or absent
// (marked by class teachers in the staff portal), week by week for the chosen term.
// Same as the super-admin page.
require_once '../settings.php';
require_once __DIR__ . '/../../includes/attendance-register.php'; // late, excused and reasons

$pageTitle = 'Student Attendance';
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// ?id= (student profile link); ?admission_no= and the old ?reg= also work
$student = null;
try {
    if (!empty($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT s.id, s.admission_no, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class
            FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?");
        $stmt->execute([(int) $_GET['id']]);
    } else {
        $stmt = $pdo->prepare("SELECT s.id, s.admission_no, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class
            FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?");
        require_once __DIR__ . '/../../includes/student-number.php';
        $stmt->execute([student_id_by_number($pdo, $_GET['admission_no'] ?? $_GET['reg'] ?? '')]);
    }
    $student = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (PDOException $e) {
    error_log('admin attendance.php: ' . $e->getMessage());
}
if (!$student) {
    header('Location: students.php');
    exit;
}

// Date range: the chosen term from the academic calendar, else the last 14 weeks
$terms = [];
try {
    $stmt = $pdo->prepare('SELECT term_id, start_date, end_date FROM academic_terms WHERE session = ? ORDER BY term_id');
    $stmt->execute([$curr_session]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $t) {
        $terms[(int) $t['term_id']] = $t;
    }
} catch (PDOException $e) {
    // calendar not set up on this database
}
$chosen = (int) ($_GET['term'] ?? $term);
if (isset($terms[$chosen])) {
    $from = $terms[$chosen]['start_date'];
    $to = $terms[$chosen]['end_date'];
} else {
    $to = date('Y-m-d');
    $from = date('Y-m-d', strtotime('monday this week -13 weeks'));
}

$records = $detail = []; // [date => Present or Absent] and [date => Late or Excused, reason]
try {
    $stmt = $pdo->prepare('SELECT a.date, a.status, a.class_id FROM attendance a INNER JOIN students s ON s.id = a.student_id
        WHERE a.student_id = ? AND a.date BETWEEN ? AND ? ORDER BY a.date, (a.class_id = s.class_id)');
    $stmt->execute([(int) $student['id'], $from, $to]);
    $notes = att_notes($pdo, 'student', (int) $student['id'], $from, $to)[(int) $student['id']] ?? [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $records[$r['date']] = $r['status']; // a pupil in two classes: the main class's mark is shown
        $note = $notes[(int) $r['class_id']][$r['date']] ?? null;
        $detail[$r['date']] = [att_state($r['status'], $note), att_reason($r['status'], $note)];
    }
} catch (PDOException $e) {
    error_log('admin attendance.php records: ' . $e->getMessage());
}
$present = count(array_filter($records, fn($s) => $s === 'Present'));
$absent = count($records) - $present;
$late = count(array_filter($detail, fn($x) => $x[0] === 'Late'));
$excused = count(array_filter($detail, fn($x) => $x[0] === 'Excused'));
$listed = array_reverse(array_filter($detail, fn($x) => $x[0] !== 'Present'), true); // newest first
$rate = $records ? round($present / count($records) * 100) : null;

// Weeks (Monday to Friday, and the weekend when it was marked) covering the range
$dayCount = array_filter(array_keys($records), fn($d) => (int) date('N', strtotime($d)) > 5) ? 7 : 5;
$weeks = [];
$monday = strtotime('monday this week', strtotime($from));
$end = strtotime($to);
for ($w = $monday, $n = 1; $w <= $end && $n <= 20; $w = strtotime('+1 week', $w), $n++) {
    $days = [];
    for ($d = 0; $d < $dayCount; $d++) {
        $days[] = date('Y-m-d', strtotime("+$d day", $w));
    }
    $weeks[$n] = $days;
}
$dayNames = array_slice(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], 0, $dayCount);
$termNames = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];

require __DIR__ . '/../includes/page-top.php';
?>
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="row align-items-center my-3">
          <div class="col">
            <a href="student.php?admission_no=<?= rawurlencode((string) $student['admission_no']) ?>" class="text-muted small"><span class="fe fe-arrow-left mr-1"></span>Student profile</a>
            <h2 class="page-title mb-0 mt-1"><?= $h($student['full_name']) ?>'s Class Attendance</h2>
            <p class="text-muted mb-0"><?= $h($student['class'] ?? '') ?> &middot; <?= $h(date('j M Y', strtotime($from))) ?> – <?= $h(date('j M Y', strtotime($to))) ?></p>
          </div>
          <?php if ($terms): ?>
            <div class="col-auto">
              <form method="get" class="form-inline">
                <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                <select name="term" class="custom-select" onchange="this.form.submit()">
                  <?php foreach ($terms as $tid => $t): ?>
                    <option value="<?= $tid ?>"<?= $tid === $chosen ? ' selected' : '' ?>><?= $h($termNames[$tid] ?? "Term $tid") ?> <?= $h($curr_session) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </div>
          <?php endif; ?>
        </div>

        <div class="row">
          <div class="col-md-4 mb-3"><div class="card shadow"><div class="card-body"><small class="text-muted">Present</small><h3 class="mb-0 text-success"><?= htmlspecialchars((string) $present, ENT_QUOTES, 'UTF-8') ?></h3><?php if ($late): ?><small class="text-muted"><?= $late ?> of them late</small><?php endif; ?></div></div></div>
          <div class="col-md-4 mb-3"><div class="card shadow"><div class="card-body"><small class="text-muted">Absent</small><h3 class="mb-0 text-danger"><?= htmlspecialchars((string) $absent, ENT_QUOTES, 'UTF-8') ?></h3><?php if ($excused): ?><small class="text-muted"><?= $excused ?> of them excused</small><?php endif; ?></div></div></div>
          <div class="col-md-4 mb-3"><div class="card shadow"><div class="card-body"><small class="text-muted">Attendance rate</small><h3 class="mb-0"><?= $rate === null ? '—' : $rate . '%' ?></h3></div></div></div>
        </div>

        <div class="card shadow mb-4">
          <div class="card-body table-responsive">
            <?php if (!$records): ?>
              <p class="text-muted mb-3">No attendance has been marked for this student in this period yet.</p>
            <?php endif; ?>
            <table class="table table-bordered text-center mb-0">
              <thead>
                <tr>
                  <th class="text-left">Day \ Week</th>
                  <?php foreach ($weeks as $n => $days): ?>
                    <th title="Week of <?= $h(date('j M', strtotime($days[0]))) ?>"><?= $n ?><br><small class="text-muted"><?= $h(date('j M', strtotime($days[0]))) ?></small></th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($dayNames as $i => $dayName): ?>
                  <tr>
                    <td class="text-left"><?= htmlspecialchars((string) $dayName, ENT_QUOTES, 'UTF-8') ?></td>
                    <?php foreach ($weeks as $days): ?>
                      <?php $date = $days[$i]; $st = $records[$date] ?? null; [$state, $reason] = $detail[$date] ?? ['', '']; ?>
                      <td title="<?= $h(date('D j M Y', strtotime($date))) ?><?= $st ? ': ' . $h($state . ($reason !== '' ? ', ' . $reason : '')) : '' ?>">
                        <?php if ($state === 'Late'): ?>
                          <span class="fe fe-clock text-warning" aria-label="Late"></span>
                        <?php elseif ($state === 'Excused'): ?>
                          <span class="fe fe-minus-circle text-info" aria-label="Excused"></span>
                        <?php elseif ($st === 'Present'): ?>
                          <span class="fe fe-check-circle text-success" aria-label="Present"></span>
                        <?php elseif ($st === 'Absent'): ?>
                          <span class="fe fe-x-circle text-danger" aria-label="Absent"></span>
                        <?php else: ?>
                          <span class="text-muted">·</span>
                        <?php endif; ?>
                      </td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <small class="text-muted d-block mt-2">
              <span class="fe fe-check-circle text-success"></span> Present &nbsp;
              <span class="fe fe-x-circle text-danger"></span> Absent &nbsp;
              <?php if ($late): ?><span class="fe fe-clock text-warning"></span> Late (counted as present) &nbsp;<?php endif; ?>
              <?php if ($excused): ?><span class="fe fe-minus-circle text-info"></span> Excused (counted as absent) &nbsp;<?php endif; ?>
              <span class="text-muted">·</span> Not marked
            </small>
          </div>
        </div>
        <?php if ($listed): ?>
        <section class="block">
          <header class="block-head"><h2>Late and absent days</h2></header>
          <div class="rows">
            <?php foreach ($listed as $date => [$state, $reason]): ?>
            <div><span class="row-main"><strong><?= $h(date('D j M Y', strtotime($date))) ?></strong><?php if ($reason !== ''): ?><small><?= $h($reason) ?></small><?php endif; ?></span><span class="badge badge-<?= att_tone($state) ?>"><?= $h($state) ?></span></div>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php require __DIR__ . '/../includes/page-bottom.php';

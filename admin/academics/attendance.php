<?php
// Academics > Student > Attendance: the days a student was marked present or absent
// (marked by class teachers in the staff portal), week by week for the chosen term.
// Same as the super-admin page.
require_once '../settings.php';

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
            FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.admission_no = ?");
        $stmt->execute([(string) ($_GET['admission_no'] ?? $_GET['reg'] ?? '')]);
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

$records = [];
try {
    $stmt = $pdo->prepare('SELECT a.date, a.status FROM attendance a INNER JOIN students s ON s.id = a.student_id
        WHERE a.student_id = ? AND a.date BETWEEN ? AND ? ORDER BY a.date, (a.class_id = s.class_id)');
    $stmt->execute([(int) $student['id'], $from, $to]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $records[$r['date']] = $r['status']; // a pupil in two classes: the main class's mark is shown
    }
} catch (PDOException $e) {
    error_log('admin attendance.php records: ' . $e->getMessage());
}
$present = count(array_filter($records, fn($s) => $s === 'Present'));
$absent = count($records) - $present;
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

$sidebarFile = __DIR__ . '/sidebar.php';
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
          <div class="col-md-4 mb-3"><div class="card shadow"><div class="card-body"><small class="text-muted">Present</small><h3 class="mb-0 text-success"><?= htmlspecialchars((string) $present, ENT_QUOTES, 'UTF-8') ?></h3></div></div></div>
          <div class="col-md-4 mb-3"><div class="card shadow"><div class="card-body"><small class="text-muted">Absent</small><h3 class="mb-0 text-danger"><?= htmlspecialchars((string) $absent, ENT_QUOTES, 'UTF-8') ?></h3></div></div></div>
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
                      <?php $date = $days[$i]; $st = $records[$date] ?? null; ?>
                      <td title="<?= $h(date('D j M Y', strtotime($date))) ?><?= $st ? ': ' . $h($st) : '' ?>">
                        <?php if ($st === 'Present'): ?>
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
              <span class="text-muted">·</span> Not marked
            </small>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php require __DIR__ . '/../includes/page-bottom.php';

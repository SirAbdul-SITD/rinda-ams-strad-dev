<?php
// Academics dashboard: students and classes at a glance, today's attendance,
// admissions, gaps to fix (no class teacher, no subject teacher, no parent
// linked), recent students and upcoming birthdays.
declare(strict_types=1);

$pageTitle  = 'Academics Dashboard';
$activePage = 'dashboard';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';

$h = 'dash_h';

// ---- Students
$genderRows = dash_rows($pdo, "SELECT LOWER(COALESCE(gender, '')) AS g, COUNT(*) AS n FROM students WHERE status = 1 GROUP BY LOWER(COALESCE(gender, ''))");
$students = (int) array_sum(array_column($genderRows, 'n'));
$boys = $girls = 0;
foreach ($genderRows as $r) {
    if ($r['g'] === 'male') $boys = (int) $r['n'];
    if ($r['g'] === 'female') $girls = (int) $r['n'];
}
$unset = $students - $boys - $girls;
$genderNote = $boys + $girls > 0
    ? number_format($boys) . ' boys · ' . number_format($girls) . ' girls' . ($unset > 0 ? ' · ' . number_format($unset) . ' not set' : '')
    : 'Active students';

// ---- Classes, with their size and class teacher
$classRows = dash_rows($pdo,
    "SELECT c.id, c.class,
            (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.status = 1) AS students,
            (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.status = 1 AND LOWER(s.gender) = 'male') AS boys,
            (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.status = 1 AND LOWER(s.gender) = 'female') AS girls,
            (SELECT GROUP_CONCAT(CONCAT(st.first_name, ' ', st.last_name) ORDER BY a.pos SEPARATOR ', ')
               FROM assigned_classes a JOIN staffs st ON st.id = a.teacher_id WHERE a.class_id = c.id) AS teachers
       FROM classes c WHERE c.status = 1 ORDER BY c.section_id + 0, c.class");
$classes = count($classRows);
$noTeacher = count(array_filter($classRows, fn($c) => !$c['teachers']));

// ---- Subjects (the teacher is subjects.assigned)
$subjects = dash_int($pdo, 'SELECT COUNT(*) FROM subjects WHERE status = 1');
$subjectsNoTeacher = dash_int($pdo,
    'SELECT COUNT(*) FROM subjects sb LEFT JOIN staffs st ON st.id = sb.assigned WHERE sb.status = 1 AND st.id IS NULL');

// ---- Parents
$parents = dash_int($pdo, 'SELECT COUNT(*) FROM parents WHERE COALESCE(status, 1) = 1');
$noParent = dash_int($pdo,
    'SELECT COUNT(*) FROM students s WHERE s.status = 1 AND NOT EXISTS (SELECT 1 FROM parent_student ps WHERE ps.student_id = s.id AND ps.status = 1)');
$noClass = dash_int($pdo, 'SELECT COUNT(*) FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.status = 1 AND c.id IS NULL');

// ---- Attendance today (marked by class teachers in the staff portal)
$today = dash_rows($pdo, 'SELECT status, COUNT(*) AS n, COUNT(DISTINCT class_id) AS classes FROM attendance WHERE date = CURDATE() GROUP BY status');
$present = $absent = 0;
foreach ($today as $r) {
    if ($r['status'] === 'Present') $present = (int) $r['n'];
    if ($r['status'] === 'Absent') $absent = (int) $r['n'];
}
$classesMarked = dash_int($pdo, 'SELECT COUNT(DISTINCT class_id) FROM attendance WHERE date = CURDATE()');
$lastMarked = dash_val($pdo, 'SELECT MAX(date) FROM attendance');
$markedPct = $present + $absent > 0 ? round($present / ($present + $absent) * 100, 1) : null;

// ---- Admissions ("Initiated" = form started but not sent, "Submitted" = waiting for review)
$apps = ['Initiated' => 0, 'Submitted' => 0, 'Admitted' => 0];
foreach (dash_rows($pdo, 'SELECT status, COUNT(*) AS n FROM applications GROUP BY status') as $r) {
    if (isset($apps[$r['status']])) $apps[$r['status']] = (int) $r['n'];
}
$waiting = dash_rows($pdo,
    "SELECT a.ref, a.student_firstName, a.student_lastName, a.apply_datetime, a.created_at, c.class
       FROM applications a LEFT JOIN classes c ON c.id = a.class_id
      WHERE a.status = 'Submitted' ORDER BY a.id DESC LIMIT 5");

// ---- Recent students and birthdays
$recent = dash_rows($pdo,
    "SELECT s.admission_no, s.firstName, s.lastName, s.join_date, c.class
       FROM students s LEFT JOIN classes c ON c.id = s.class_id
      WHERE s.status = 1 ORDER BY s.id DESC LIMIT 6");
$birthdays = dash_rows($pdo,
    "SELECT s.admission_no, s.firstName, s.lastName, s.dob, c.class,
            DATEDIFF(DATE_ADD(s.dob, INTERVAL (YEAR(CURDATE()) - YEAR(s.dob) + (DATE_FORMAT(s.dob, '%m%d') < DATE_FORMAT(CURDATE(), '%m%d'))) YEAR), CURDATE()) AS days
       FROM students s LEFT JOIN classes c ON c.id = s.class_id
      WHERE s.status = 1 AND s.dob IS NOT NULL AND s.dob > '1900-01-01'
     HAVING days BETWEEN 0 AND 13 ORDER BY days LIMIT 6");

// ---- Needs attention
$attention = [];
require_once __DIR__ . '/../../includes/parent-requests.php';
if ($asks = parent_requests_waiting($pdo)) {
    $attention[] = ['level' => 'warning', 'icon' => 'user-plus', 'href' => 'parent-requests.php', 'text' => dash_plural($asks, 'parent asks', 'parents ask') . ' to link a child'];
}
if ($apps['Submitted'] > 0) {
    $attention[] = ['level' => 'warning', 'icon' => 'file-plus', 'href' => 'applications.php',
        'text' => dash_plural($apps['Submitted'], 'application') . ' waiting for review'];
}
if ($noClass > 0) {
    $attention[] = ['level' => 'warning', 'icon' => 'users', 'href' => 'class_management.php',
        'text' => dash_plural($noClass, 'active student') . ' with no class'];
}
if ($noTeacher > 0) {
    $attention[] = ['level' => 'info', 'icon' => 'user-x', 'href' => 'classes.php',
        'text' => dash_plural($noTeacher, 'class', 'classes') . ' without a class teacher'];
}
if ($subjectsNoTeacher > 0) {
    $attention[] = ['level' => 'info', 'icon' => 'book', 'href' => 'subjects.php',
        'text' => dash_plural($subjectsNoTeacher, 'subject') . ' without a teacher'];
}
if ($noParent > 0) {
    $attention[] = ['level' => 'info', 'icon' => 'link', 'href' => 'parents.php',
        'text' => dash_plural($noParent, 'student') . ' with no parent linked (they can\'t use the parent portal)'];
}
$periods = dash_val($pdo, 'SELECT COUNT(*) FROM timetable_periods');
if ($periods !== null && (int) $periods === 0) {
    $attention[] = ['level' => 'info', 'icon' => 'clock', 'href' => 'timetable.php?view=periods', 'text' => 'Timetable periods are not set up'];
}

$extraHead = dash_css();
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header('Academics', date('l, j F Y') . ' · ' . dash_term_label((int) ($term ?? 1), (string) ($curr_session ?? ''))) ?>

        <div class="stats is-4">
          <?= dash_kpi('Students', number_format($students), $genderNote, 'users', 'info', 'students.php') ?>
          <?= dash_kpi('Classes', number_format($classes), $noTeacher ? dash_plural($noTeacher, 'class', 'classes') . ' without a teacher' : 'All have a class teacher', 'layers', 'success', 'classes.php') ?>
          <?= dash_kpi('Subjects', number_format($subjects), $subjectsNoTeacher ? dash_plural($subjectsNoTeacher, 'subject') . ' without a teacher' : 'All have a teacher', 'book', 'primary', 'subjects.php') ?>
          <?= dash_kpi('Parents', number_format($parents), $noParent ? dash_plural($noParent, 'student') . ' not linked' : 'Every student is linked', 'user-check', 'warning', 'parents.php') ?>
        </div>

        <div class="stats is-4">
          <?= dash_kpi('Present today', $markedPct === null ? '—' : $markedPct . '%',
              $present + $absent > 0 ? "$present present · $absent absent · " . dash_plural($classesMarked, 'class', 'classes') . ' marked'
                  : ($lastMarked ? 'Not marked today · last ' . date('j M Y', strtotime((string) $lastMarked)) : 'No attendance marked yet'),
              'check-square', 'success', '', $markedPct) ?>
          <?= dash_kpi('Applications to review', number_format($apps['Submitted']), number_format($apps['Initiated']) . ' started but not sent', 'file-plus', $apps['Submitted'] ? 'warning' : 'success', 'applications.php') ?>
          <?= dash_kpi('Admitted', number_format($apps['Admitted']), 'From online applications', 'award', 'primary', 'admissions.php') ?>
          <?= dash_kpi('No class', number_format($noClass), 'Active students without a class', 'alert-circle', $noClass ? 'danger' : 'success', 'class_management.php') ?>
        </div>

        <div class="row">
          <?= dash_attention($attention) ?>
          <?= dash_quick([
              ['admit_student.php', 'user-plus', 'Admit student', 'text-success'],
              ['import-students.php', 'upload', 'Import students', 'text-info'],
              ['promotion.php', 'trending-up', 'Promote', 'text-primary'],
              ['timetable.php', 'clock', 'Timetable', 'text-warning'],
              ['id-cards.php', 'credit-card', 'ID cards', 'text-primary'],
              ['class_management.php', 'shuffle', 'Class management', 'text-secondary'],
              ['parents.php', 'user-check', 'Parents', 'text-success'],
              ['applications.php', 'inbox', 'Applications', 'text-danger'],
          ]) ?>
        </div>

        <div class="row">
          <?= dash_card_open('Students per class', 'col-lg-7', 'classes.php', 'All classes') ?>
            <div class="card-body">
              <?php if ($classRows): ?>
                <div class="chart-box" style="height: <?= max(220, 26 * count($classRows) + 60) ?>px"><canvas id="classChart"></canvas></div>
              <?php else: ?>
                <p class="text-muted mb-0">No classes yet.</p>
              <?php endif; ?>
            </div>
          <?= dash_card_close() ?>

          <?= dash_card_open('Class teachers', 'col-lg-5', 'classes.php', 'Assign') ?>
            <div class="table-responsive">
              <table class="table table-sm table-hover mb-0 no-stack wrap-cells">
                <thead><tr><th>Class</th><th class="text-right">Students</th><th>Class teacher</th></tr></thead>
                <tbody>
                  <?php if (!$classRows): ?><tr><td colspan="3" class="text-center text-muted py-3">No classes yet.</td></tr><?php endif; ?>
                  <?php foreach ($classRows as $c): ?>
                    <tr>
                      <td><?= $h($c['class']) ?></td>
                      <td class="text-right"><?= (int) $c['students'] ?></td>
                      <td class="text-truncate" style="max-width: 200px"><?= $c['teachers'] ? $h($c['teachers']) : '<span class="text-warning">Not assigned</span>' ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?= dash_card_close() ?>
        </div>

        <div class="row">
          <?= dash_card_open('Applications waiting', 'col-lg-4', 'applications.php', 'All applications') ?>
            <div class="list-group list-group-flush">
              <?php if (!$waiting) echo dash_empty('No applications waiting for review.'); ?>
              <?php foreach ($waiting as $a):
                  $when = $a['apply_datetime'] ?: $a['created_at'];
                  echo dash_row(trim($a['student_firstName'] . ' ' . $a['student_lastName']) ?: 'Unnamed applicant',
                      ($a['class'] ? 'For ' . $a['class'] : 'Class not chosen') . ($when ? ' · ' . date('j M', strtotime((string) $when)) : ''),
                      '<span class="fe fe-chevron-right text-muted"></span>', 'application-status.php?ref=' . rawurlencode((string) $a['ref']));
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>

          <?= dash_card_open('Recently added students', 'col-lg-4', 'students.php', 'All students') ?>
            <div class="list-group list-group-flush">
              <?php if (!$recent) echo dash_empty('No students yet.'); ?>
              <?php foreach ($recent as $s):
                  echo dash_row($s['firstName'] . ' ' . $s['lastName'], trim(($s['class'] ?? 'No class') . ' · ' . $s['admission_no'], ' ·'),
                      $s['join_date'] ? '<small class="text-muted">' . $h(date('j M Y', strtotime((string) $s['join_date']))) . '</small>' : '',
                      'student.php?admission_no=' . rawurlencode((string) $s['admission_no']));
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>

          <?= dash_card_open('Birthdays in the next two weeks', 'col-lg-4') ?>
            <div class="list-group list-group-flush">
              <?php if (!$birthdays) echo dash_empty('No birthdays in the next two weeks.'); ?>
              <?php foreach ($birthdays as $b):
                  $d = (int) $b['days'];
                  $next = date('Y-m-d', strtotime("+$d days"));
                  echo dash_row($b['firstName'] . ' ' . $b['lastName'], (string) ($b['class'] ?? ''),
                      '<small class="' . ($d === 0 ? 'text-success font-weight-bold' : 'text-muted') . '">' . ($d === 0 ? 'Today' : ($d === 1 ? 'Tomorrow' : 'In ' . $d . ' days')) . '</small>',
                      'student.php?admission_no=' . rawurlencode((string) $b['admission_no']), dash_date_badge($next));
              endforeach; ?>
            </div>
          <?= dash_card_close() ?>
        </div>

      </div>
    </div>
  </div>
</main>
<?php
$chart = [
    'labels' => array_column($classRows, 'class'),
    'boys' => array_map('intval', array_column($classRows, 'boys')),
    'girls' => array_map('intval', array_column($classRows, 'girls')),
    'other' => array_map(fn($c) => (int) $c['students'] - (int) $c['boys'] - (int) $c['girls'], $classRows),
];
$extraScripts = dash_chart_js() . '<script>(function(){var d=' . dash_json($chart) . ';'
    . "DashChart.bar('classChart', d.labels, ["
    . "{label:'Boys', data:d.boys, backgroundColor:chartColors[0]},"
    . "{label:'Girls', data:d.girls, backgroundColor:chartColors[4]},"
    . "{label:'Not set', data:d.other, backgroundColor:colors.mutedColor}], {horizontal:true, stacked:true});})();</script>";
require_once __DIR__ . '/../includes/foot.php';

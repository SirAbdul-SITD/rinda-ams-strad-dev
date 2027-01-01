<?php
// Academics dashboard (admin portal): students and classes at a glance, today's
// attendance, gaps to fix (no class teacher, no subject teacher, no parent linked),
// recent students and upcoming birthdays. Same figures as the super-admin dashboard.
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../super-admin/includes/dash.php';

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
$disabled = dash_int($pdo, 'SELECT COUNT(*) FROM students WHERE status <> 1');

// ---- Classes with size and class teacher (one pass over students, not one query per class)
$sizes = [];
foreach (dash_rows($pdo, "SELECT class_id, COUNT(*) AS n, SUM(LOWER(gender) = 'male') AS boys, SUM(LOWER(gender) = 'female') AS girls
    FROM students WHERE status = 1 GROUP BY class_id") as $r) {
    $sizes[(string) $r['class_id']] = $r;
}
$teachersBy = [];
foreach (dash_rows($pdo, "SELECT a.class_id, GROUP_CONCAT(CONCAT(st.first_name, ' ', st.last_name) ORDER BY a.pos SEPARATOR ', ') AS t
    FROM assigned_classes a JOIN staffs st ON st.id = a.teacher_id GROUP BY a.class_id") as $r) {
    $teachersBy[(string) $r['class_id']] = $r['t'];
}
$classRows = [];
foreach (dash_rows($pdo, 'SELECT id, class FROM classes WHERE status = 1 ORDER BY section_id + 0, class') as $c) {
    $k = (string) $c['id'];
    $classRows[] = ['id' => $c['id'], 'class' => $c['class'], 'students' => (int) ($sizes[$k]['n'] ?? 0),
        'boys' => (int) ($sizes[$k]['boys'] ?? 0), 'girls' => (int) ($sizes[$k]['girls'] ?? 0), 'teachers' => $teachersBy[$k] ?? ''];
}
$classes = count($classRows);
$noTeacher = count(array_filter($classRows, fn($c) => !$c['teachers']));

// ---- Subjects, staff, parents
$subjects = dash_int($pdo, 'SELECT COUNT(*) FROM subjects WHERE status = 1');
$subjectsNoTeacher = dash_int($pdo,
    'SELECT COUNT(*) FROM subjects sb LEFT JOIN staffs st ON st.id = sb.assigned WHERE sb.status = 1 AND st.id IS NULL');
$staff = dash_int($pdo, 'SELECT COUNT(*) FROM staffs WHERE status = 1');
$parents = dash_int($pdo, 'SELECT COUNT(*) FROM parents WHERE COALESCE(status, 1) = 1');
$noParent = dash_int($pdo,
    'SELECT COUNT(*) FROM students s WHERE s.status = 1 AND NOT EXISTS (SELECT 1 FROM parent_student ps WHERE ps.student_id = s.id AND ps.status = 1)');
$noClass = dash_int($pdo, 'SELECT COUNT(*) FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.status = 1 AND c.id IS NULL');

// ---- Attendance today (marked by class teachers in the staff portal)
$present = $absent = 0;
foreach (dash_rows($pdo, 'SELECT status, COUNT(*) AS n FROM attendance WHERE date = CURDATE() GROUP BY status') as $r) {
    if ($r['status'] === 'Present') $present = (int) $r['n'];
    if ($r['status'] === 'Absent') $absent = (int) $r['n'];
}
$classesMarked = dash_int($pdo, 'SELECT COUNT(DISTINCT class_id) FROM attendance WHERE date = CURDATE()');
$lastMarked = dash_val($pdo, 'SELECT MAX(date) FROM attendance');
$markedPct = $present + $absent > 0 ? round($present / ($present + $absent) * 100, 1) : null;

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
if ($noClass > 0) {
    $attention[] = ['level' => 'warning', 'icon' => 'users', 'href' => 'class_management.php', 'text' => dash_plural($noClass, 'active student') . ' with no class'];
}
if ($noTeacher > 0) {
    $attention[] = ['level' => 'info', 'icon' => 'user-x', 'href' => 'all-classes.php', 'text' => dash_plural($noTeacher, 'class', 'classes') . ' without a class teacher'];
}
if ($subjectsNoTeacher > 0) {
    $attention[] = ['level' => 'info', 'icon' => 'book', 'href' => 'all-subjects.php', 'text' => dash_plural($subjectsNoTeacher, 'subject') . ' without a teacher'];
}
if ($noParent > 0) {
    $attention[] = ['level' => 'info', 'icon' => 'link', 'href' => 'parents.php', 'text' => dash_plural($noParent, 'student') . ' with no parent linked (they can\'t use the parent portal)'];
}

$pageTitle = 'Academics Dashboard';
$extraHead = dash_css();
require __DIR__ . '/../includes/page-top.php';
?>
<div class="container-fluid">
  <div class="row justify-content-center">
    <div class="col-12">
      <?= ui_hero(ui_greeting() . ', ' . trim(explode(' ', trim((string) ($full_name ?? '')))[0]),
          date('l, j F Y') . ' · ' . dash_term_label((int) ($term ?? 1), (string) ($curr_session ?? '')),
          '<a class="btn btn-primary" href="all-students.php"><i class="fe fe-users" aria-hidden="true"></i> All students</a>'
          . '<a class="btn" href="../assessments/index.php"><i class="fe fe-edit-3" aria-hidden="true"></i> Assessments</a>') ?>
      <div class="stats is-4 has-phone-home">
        <?= dash_kpi('Students', number_format($students), $genderNote, 'users', 'info', 'all-students.php') ?>
        <?= dash_kpi('Present today', $markedPct === null ? 'Not marked' : $markedPct . '%',
            $present + $absent > 0 ? "$present present · $absent absent · " . dash_plural($classesMarked, 'class', 'classes') . ' marked'
                : ($lastMarked ? 'Last marked ' . date('j M Y', strtotime((string) $lastMarked)) : 'No attendance marked yet'),
            'check-square', 'success', '', $markedPct) ?>
        <?= dash_kpi('Classes', number_format($classes), $noTeacher ? dash_plural($noTeacher, 'class', 'classes') . ' without a teacher' : 'All have a class teacher', 'layers', 'success', 'all-classes.php') ?>
        <?= dash_kpi('Parents', number_format($parents), $noParent ? dash_plural($noParent, 'student') . ' not linked' : 'Every student is linked', 'user-check', 'warning', 'parents.php') ?>
      </div>

      <?= ui_phone_home([
          ['Present today', $markedPct === null ? 'Not marked' : $markedPct . '%',
              $present + $absent > 0 ? dash_plural($absent, 'student') . ' absent' : ($lastMarked ? 'Last marked ' . date('j M Y', strtotime((string) $lastMarked)) : 'No attendance marked yet'), 'See classes', 'all-classes.php'],
          ['Students', number_format($students), 'In ' . dash_plural($classes, 'class', 'classes'), 'All students', 'all-students.php'],
          ['Parents', number_format($parents), $noParent ? dash_plural($noParent, 'student') . ' not linked' : 'Every student is linked', 'All parents', 'parents.php'],
      ], [
          ['all-students.php', 'users', 'Students'],
          ['../assessments/index.php', 'edit-3', 'Marks'],
          ['../resources/index.php', 'book-open', 'Lessons'],
          ['../profile/messages.php', 'mail', 'Messages'],
      ]) ?>

      <?php require_once __DIR__ . '/../../includes/notice-board.php'; echo notice_board_card($pdo, 'staffs'); ?>

      <div class="row">
        <?= dash_attention($attention) ?>
        <?= dash_quick([
            ['all-students.php', 'users', 'All students', 'text-info'],
            ['all-classes.php', 'home', 'All classes', 'text-success'],
            ['all-subjects.php', 'book', 'All subjects', 'text-primary'],
            ['class_management.php', 'shuffle', 'Class management', 'text-secondary'],
            ['parents.php', 'user-check', 'Parents', 'text-success'],
            ['add_parent.php', 'user-plus', 'Add parent', 'text-warning'],
            ['staffs.php', 'briefcase', 'Staff', 'text-primary'],
            ['disable-student.php', 'slash', 'Disable students', 'text-danger'],
        ]) ?>
      </div>

      <div class="stats">
        <?= dash_kpi('Subjects', number_format($subjects), $subjectsNoTeacher ? dash_plural($subjectsNoTeacher, 'subject') . ' without a teacher' : 'All have a teacher', 'book', 'primary', 'all-subjects.php') ?>
        <?= dash_kpi('Staff', number_format($staff), 'Active staff', 'briefcase', 'primary', 'staffs.php') ?>
        <?= dash_kpi('Disabled', number_format($disabled), 'Students switched off', 'slash', 'secondary', 'disable-student.php') ?>
      </div>

      <div class="row">
        <?= dash_card_open('Students per class', 'col-lg-7', 'all-classes.php', 'All classes') ?>
          <div class="card-body">
            <?php if ($classRows): ?>
              <div class="chart-box" style="height: <?= max(220, 26 * count($classRows) + 60) ?>px"><canvas id="classChart"></canvas></div>
            <?php else: ?>
              <p class="text-muted mb-0">No classes yet.</p>
            <?php endif; ?>
          </div>
        <?= dash_card_close() ?>

        <?= dash_card_open('Class teachers', 'col-lg-5', 'all-classes.php', 'Assign') ?>
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0 no-stack">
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
        <?= dash_card_open('Recently added students', 'col-lg-6', 'all-students.php', 'All students') ?>
          <div class="list-group list-group-flush">
            <?php if (!$recent) echo dash_empty('No students yet.'); ?>
            <?php foreach ($recent as $s):
                echo dash_row($s['firstName'] . ' ' . $s['lastName'], trim(($s['class'] ?? 'No class') . ' · ' . $s['admission_no'], ' ·'),
                    $s['join_date'] ? '<small class="text-muted">' . $h(date('j M Y', strtotime((string) $s['join_date']))) . '</small>' : '',
                    'student.php?admission_no=' . rawurlencode((string) $s['admission_no']));
            endforeach; ?>
          </div>
        <?= dash_card_close() ?>

        <?= dash_card_open('Birthdays in the next two weeks', 'col-lg-6') ?>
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
require __DIR__ . '/../includes/page-bottom.php';

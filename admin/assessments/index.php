<?php
// Assessments dashboard (admin portal, same as super-admin): how far marks entry and report-card details have got
// for a term, class by class, plus every subject with its teacher (assign or
// change the teacher here, or open a subject to enter marks).
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../super-admin/includes/dash.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
require_once __DIR__ . '/../../includes/subject-teacher.php';
require_once __DIR__ . '/../../includes/result-marks.php';

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$h = 'dash_h';

// ---- Remove a subject's teacher (marks are not touched)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'unassign') {
    $msg = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    if (hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        try {
            $subjectId = (int) ($_POST['subject'] ?? 0);
            $sub = $pdo->prepare('SELECT subject FROM subjects WHERE id = ?');
            $sub->execute([$subjectId]);
            $subjectName = $sub->fetchColumn();
            if ($subjectName === false) {
                $msg = ['type' => 'danger', 'message' => 'Subject not found.'];
            } elseif (subject_teacher_clear($pdo, $subjectId, (int) ($user_id ?? 0)) < 1) {
                $msg = ['type' => 'warning', 'message' => trim((string) $subjectName) . ' has no teacher.'];
            } else {
                $msg = ['type' => 'success', 'message' => 'Teacher removed from ' . trim((string) $subjectName) . '.'];
            }
        } catch (Throwable $e) {
            error_log('assessments remove teacher: ' . $e->getMessage());
            $msg = ['type' => 'danger', 'message' => 'Could not remove the teacher. Please try again.'];
        }
    }
    $_SESSION['assess_flash'] = $msg;
    header('Location: index.php' . (isset($_GET['t']) ? '?t=' . rawurlencode((string) $_GET['t']) : ''));
    exit;
}

// ---- Assign (or change) a subject teacher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign') {
    $ok = hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''));
    $subjectId = (int) ($_POST['subject'] ?? 0);
    $teacherId = (int) ($_POST['teacher'] ?? 0);
    $msg = ['type' => 'danger', 'message' => 'Your session expired. Please try again.'];
    if ($ok) {
        try {
            $sub = $pdo->prepare('SELECT subject FROM subjects WHERE id = ? AND status = 1');
            $sub->execute([$subjectId]);
            $subjectName = $sub->fetchColumn();
            $tch = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) FROM staffs WHERE id = ? AND status = 1");
            $tch->execute([$teacherId]);
            $teacherName = $tch->fetchColumn();
            if ($subjectName === false || $teacherName === false) {
                $msg = ['type' => 'danger', 'message' => 'Choose a subject and a teacher.'];
            } else {
                subject_teacher_set($pdo, $subjectId, $teacherId, (int) ($user_id ?? 0));
                $msg = ['type' => 'success', 'message' => trim((string) $teacherName) . ' now teaches ' . trim((string) $subjectName) . '.'];
            }
        } catch (Throwable $e) {
            error_log('assessments assign teacher: ' . $e->getMessage());
            $msg = ['type' => 'danger', 'message' => 'Could not save the teacher. Please try again.'];
        }
    }
    $_SESSION['assess_flash'] = $msg;
    header('Location: index.php' . (isset($_GET['t']) ? '?t=' . rawurlencode((string) $_GET['t']) : ''));
    exit;
}
$flash = $_SESSION['assess_flash'] ?? null;
unset($_SESSION['assess_flash']);

// ---- Term picker: the current term plus every term that has marks
$currSession = (string) ($curr_session ?? '');
$currTerm = (int) ($term ?? 1);
$terms = dash_rows($pdo, 'SELECT DISTINCT session, term FROM assessment_marks ORDER BY session DESC, term DESC');
$keys = array_map(fn($r) => $r['session'] . '|' . (int) $r['term'], $terms);
if (!in_array("$currSession|$currTerm", $keys, true)) {
    array_unshift($terms, ['session' => $currSession, 'term' => $currTerm]);
    array_unshift($keys, "$currSession|$currTerm");
}
$pick = (string) ($_GET['t'] ?? '');
if (!in_array($pick, $keys, true)) {
    $pick = "$currSession|$currTerm";
}
[$viewSession, $viewTerm] = explode('|', $pick);
$viewTerm = (int) $viewTerm;

// ---- Subjects with their teacher and whether marks exist for the chosen term
// Students marked per subject: one pass over the term's marks instead of one per subject.
$markedBySubject = [];
foreach (dash_rows($pdo, 'SELECT subject_id, COUNT(DISTINCT student_id) AS n FROM assessment_marks
    WHERE session = ? AND term = ? GROUP BY subject_id', [$viewSession, $viewTerm]) as $r) {
    $markedBySubject[(int) $r['subject_id']] = (int) $r['n'];
}
$subjects = dash_rows($pdo,
    "SELECT s.id, s.subject, s.class_id, s.assigned, c.class,
            " . subject_teacher_names_sql('s') . " AS teacher_name
       FROM subjects s
       JOIN classes c ON s.class_id = c.id
      WHERE s.status = 1 AND c.status = 1
      ORDER BY c.class ASC, s.subject ASC");
foreach ($subjects as &$sRow) {
    $sRow['marked_students'] = $markedBySubject[(int) $sRow['id']] ?? 0;
}
unset($sRow);
$teachers = dash_rows($pdo, 'SELECT id, first_name, last_name, email FROM staffs WHERE status = 1 ORDER BY first_name ASC');

// ---- Per-class progress
$studentsByClass = [];
foreach (dash_rows($pdo, 'SELECT class_id, COUNT(*) AS n FROM students WHERE status = 1 GROUP BY class_id') as $r) {
    $studentsByClass[(string) $r['class_id']] = (int) $r['n'];
}
$infoByClass = [];
foreach (dash_rows($pdo,
    'SELECT s.class_id, COUNT(DISTINCT r.student_id) AS n FROM result_info r JOIN students s ON s.id = r.student_id AND s.status = 1
      WHERE r.session = ? AND r.term = ? GROUP BY s.class_id', [$viewSession, (string) $viewTerm]) as $r) {
    $infoByClass[(string) $r['class_id']] = (int) $r['n'];
}
$byClass = [];
foreach ($subjects as $s) {
    $k = (string) $s['class_id'];
    $byClass[$k] ??= ['class' => $s['class'], 'subjects' => 0, 'marked' => 0, 'students' => $studentsByClass[$k] ?? 0, 'info' => $infoByClass[$k] ?? 0];
    $byClass[$k]['subjects']++;
    if ((int) $s['marked_students'] > 0) $byClass[$k]['marked']++;
}
uasort($byClass, fn($a, $b) => strnatcasecmp((string) $a['class'], (string) $b['class']));

$totalSubjects = count($subjects);
$markedSubjects = count(array_filter($subjects, fn($s) => (int) $s['marked_students'] > 0));
$noTeacher = count(array_filter($subjects, fn($s) => empty($s['teacher_name'])));
$activeStudents = array_sum($studentsByClass);
$studentsMarked = dash_int($pdo, 'SELECT COUNT(DISTINCT m.student_id) FROM assessment_marks m JOIN students s ON s.id = m.student_id AND s.status = 1 WHERE m.session = ? AND m.term = ?', [$viewSession, $viewTerm]);
$allMarks = result_marks_done($pdo, $viewSession, $viewTerm);
$infoDone = array_sum($infoByClass);
$pct = fn(int $a, int $b) => $b > 0 ? round($a / $b * 100, 1) : 0.0;

$attention = [];
if ($noTeacher) {
    $attention[] = ['level' => 'warning', 'icon' => 'user-x', 'href' => '#subjects', 'text' => dash_plural($noTeacher, 'subject') . ' without a teacher (assign below)'];
}
if ($totalSubjects && $markedSubjects < $totalSubjects) {
    $attention[] = ['level' => 'info', 'icon' => 'edit-3', 'href' => 'subjects.php', 'text' => dash_plural($totalSubjects - $markedSubjects, 'subject') . ' with no marks yet this term'];
}
if ($allMarks['no_exam']) {
    $attention[] = ['level' => 'warning', 'icon' => 'alert-circle', 'href' => (admin_can($pdo, 'release_results') ? 'release-results.php?' : 'subjects.php?') . http_build_query(['session' => $viewSession, 'term' => $viewTerm]), 'text' => dash_plural($allMarks['no_exam'], 'student') . ' with C.A. marks but no exam mark'];
}
if ($activeStudents && $infoDone < $activeStudents) {
    $attention[] = ['level' => 'info', 'icon' => 'file-text', 'href' => 'add-remarks.php', 'text' => dash_plural($activeStudents - $infoDone, 'student') . ' without report-card details (attendance, remarks)'];
}
$types = dash_int($pdo, 'SELECT COUNT(*) FROM assessment_types');
if ($types === 0) {
    $attention[] = ['level' => 'warning', 'icon' => 'sliders', 'href' => 'assessment-types.php', 'text' => 'No assessment types (CAs and exams) set up'];
}

$termSelect = '<form method="get" class="form-inline"><label class="small text-muted mr-2" for="t">Term</label>'
    . '<select name="t" id="t" class="custom-select custom-select-sm" onchange="this.form.submit()">';
foreach ($terms as $t) {
    $k = $t['session'] . '|' . (int) $t['term'];
    $termSelect .= '<option value="' . $h($k) . '"' . ($k === $pick ? ' selected' : '') . '>' . $h(dash_term_label((int) $t['term'], (string) $t['session']))
        . ($k === "$currSession|$currTerm" ? ' (current)' : '') . '</option>';
}
$termSelect .= '</select><noscript><button class="btn btn-sm btn-primary ml-2">Show</button></noscript></form>';

$pageTitle = 'Assessments';
$extraHead = dash_css();
require __DIR__ . '/../includes/page-top.php';
?>
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <?= dash_header('Assessments', 'Marks and report cards for ' . dash_term_label($viewTerm, $viewSession), $termSelect) ?>

        <?php if ($flash): $flash = is_array($flash) ? $flash : ['type' => 'warning', 'message' => (string) $flash]; ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>

        <div class="stats is-4">
          <?= dash_kpi('Subjects with marks', "$markedSubjects of $totalSubjects", $pct($markedSubjects, $totalSubjects) . '% started', 'edit-3', 'primary', 'subjects.php', $pct($markedSubjects, $totalSubjects)) ?>
          <?= dash_kpi('No exam mark missing', "{$allMarks['done']} of $activeStudents", $studentsMarked . ' have some marks', 'users', 'info', 'students.php', $pct($allMarks['done'], $activeStudents)) ?>
          <?= dash_kpi('Report-card details', "$infoDone of $activeStudents", 'Attendance, remarks and signatures', 'file-text', 'success', 'add-remarks.php', $pct($infoDone, $activeStudents)) ?>
          <?= dash_kpi('No teacher', number_format($noTeacher), $noTeacher ? 'Assign them below' : 'Every subject has a teacher', 'user-x', $noTeacher ? 'warning' : 'success', '#subjects') ?>
        </div>

        <div class="row">
          <?= dash_attention($attention) ?>
          <?= dash_quick(array_merge([
              ['subjects.php', 'book-open', 'Enter marks by subject', 'text-primary'],
              ['students.php', 'user', 'Enter marks by pupil', 'text-info'],
              ['missing-marks.php', 'alert-circle', 'Missing marks', 'text-warning'],
              ['class-remarks.php', 'users', 'Class remarks', 'text-success'],
              ['add-remarks.php', 'message-square', 'Remarks and results', 'text-success'],
              ['broadsheet.php', 'grid', 'Broadsheet', 'text-success'],
              ['assessment-types.php', 'sliders', 'Assessment types', 'text-secondary'],
              ['past-results.php', 'tool', 'Edit past results', 'text-warning'],
          ], admin_can($pdo, 'grading') ? [['grading.php', 'award', 'Grading scale', 'text-danger']] : [])) ?>
        </div>

        <div class="row">
          <?= dash_card_open('Progress by class', 'col-12', 'broadsheet.php', 'Broadsheet', dash_term_label($viewTerm, $viewSession)) ?>
            <div class="table-responsive">
              <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Class</th><th class="text-right">Students</th><th style="width:28%" data-short="marks">Subjects with marks</th><th style="width:28%" data-short="report cards">Report-card details</th></tr></thead>
                <tbody>
                  <?php if (!$byClass): ?><tr><td colspan="4" class="text-center text-muted py-3">No subjects set up yet.</td></tr><?php endif; ?>
                  <?php foreach ($byClass as $c):
                      $p1 = $pct($c['marked'], $c['subjects']);
                      $p2 = $pct($c['info'], $c['students']); ?>
                    <tr>
                      <td><?= $h($c['class']) ?></td>
                      <td class="text-right"><?= (int) $c['students'] ?></td>
                      <?php foreach ([[$p1, $c['marked'] . ' of ' . $c['subjects']], [$p2, $c['info'] . ' of ' . $c['students']]] as [$p, $label]): ?>
                        <td class="align-middle"><div class="d-flex align-items-center">
                          <div class="progress progress-thin flex-fill mr-2"><div class="progress-bar <?= $p >= 75 ? 'bg-success' : ($p >= 40 ? 'bg-warning' : 'bg-danger') ?>" style="width: <?= min(100, $p) ?>%"></div></div>
                          <small class="text-muted text-nowrap"><?= $h($label) ?></small></div></td>
                      <?php endforeach; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?= dash_card_close() ?>
        </div>

        <div class="row align-items-center mb-3" id="subjects">
          <div class="col">
            <h3 class="h5 mb-0">Subjects and teachers</h3>
            <p class="text-muted small mb-0">Open a subject to enter marks, or assign its teacher.</p>
          </div>
          <div class="col-auto">
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#assignTeacher">
              <span class="fe fe-plus fe-16 mr-2"></span>Assign Teacher
            </button>
          </div>
        </div>

        <div class="card shadow-sm mb-4">
          <div class="card-body">
            <table class="table table-hover" id="subjectsTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Subject</th>
                  <th>Class</th>
                  <th>Assigned Teacher</th>
                  <th>Marks this term</th>
                  <th class="text-right">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($subjects as $i => $s): ?>
                  <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= $h($s['subject']) ?></strong></td>
                    <td><?= $h($s['class']) ?></td>
                    <td>
                      <?php if (!empty($s['teacher_name'])): ?>
                        <?= $h($s['teacher_name']) ?>
                        <form method="post" action="index.php<?= isset($_GET['t']) ? '?t=' . $h(rawurlencode((string) $_GET['t'])) : '' ?>" class="d-inline remove-teacher-form" data-name="<?= $h($s['teacher_name']) ?>">
                          <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                          <input type="hidden" name="action" value="unassign">
                          <input type="hidden" name="subject" value="<?= (int) $s['id'] ?>">
                          <button type="submit" class="btn btn-link btn-sm p-0 ml-1 text-danger" title="Remove teacher"><span class="fe fe-x-circle"></span><span class="sr-only">Remove teacher</span></button>
                        </form>
                      <?php else: ?>
                        <a href="#" class="text-warning assign-link" data-subject="<?= (int) $s['id'] ?>">Unassigned – assign</a>
                      <?php endif; ?>
                    </td>
                    <td data-order="<?= (int) $s['marked_students'] ?>">
                      <?= (int) $s['marked_students'] > 0 ? '<span class="text-success">' . dash_plural((int) $s['marked_students'], 'student') . '</span>' : '<span class="text-muted">None yet</span>' ?>
                    </td>
                    <td class="text-right">
                      <a href="subject-assessment.php?subject=<?= (int) $s['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <span class="fe fe-edit-3" aria-hidden="true"></span> Enter marks
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Assign teacher modal -->
  <div class="modal fade" id="assignTeacher" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form method="post" action="index.php<?= isset($_GET['t']) ? '?t=' . $h(rawurlencode((string) $_GET['t'])) : '' ?>">
        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
        <input type="hidden" name="action" value="assign">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Assign Subject Teacher</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
          </div>
          <div class="modal-body">
            <div class="form-group">
              <label for="subject">Subject</label>
              <select id="subject" class="custom-select" required name="subject">
                <option value="">Select subject…</option>
                <?php foreach ($subjects as $s): ?>
                  <option value="<?= (int) $s['id'] ?>"><?= $h($s['subject']) ?> — <?= $h($s['class']) ?><?= !empty($s['teacher_name']) ? ' (now: ' . $h($s['teacher_name']) . ')' : '' ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group mb-0">
              <label for="teacher">Teacher</label>
              <select id="teacher" class="custom-select" required name="teacher">
                <option value="">Select teacher…</option>
                <?php foreach ($teachers as $t): ?>
                  <option value="<?= (int) $t['id'] ?>"><?= $h(trim(($t['first_name'] ?? '') . ' ' . ($t['last_name'] ?? ''))) ?><?= !empty($t['email']) ? ' — ' . $h($t['email']) : '' ?></option>
                <?php endforeach; ?>
              </select>
              <small class="form-text text-muted">If the subject already has a teacher, this replaces them.</small>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Assign</button>
          </div>
        </div>
      </form>
    </div>
  </div>

<?php
$extraScripts = <<<'HTML'
<script src="../js/jquery.dataTables.min.js"></script>
<script src="../js/dataTables.bootstrap4.min.js"></script>
<script>
  if ($.fn && $.fn.DataTable) {
    $('#subjectsTable').DataTable({
      language: { emptyTable: 'No subjects configured yet.' },
      autoWidth: true,
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, 'All']]
    });
  }
  $(document).on('submit', '.remove-teacher-form', function (e) {
    if (!confirm('Remove ' + $(this).data('name') + ' as teacher of this subject? Marks already entered are kept.')) e.preventDefault();
  });
  $(document).on('click', '.assign-link', function (e) {
    e.preventDefault();
    $('#subject').val(String($(this).data('subject')));
    $('#assignTeacher').modal('show');
  });
</script>
HTML;
require __DIR__ . '/../includes/page-bottom.php';

<?php
// Academics > Students > Delete: permanently remove a student added by mistake.
// Students with academic or financial history are refused (disable them instead)
// so results, invoices and attendance are never lost.
declare(strict_types=1);

$pageTitle  = 'Delete Student';
$activePage = 'delete-student';

require_once __DIR__ . '/../settings.php';

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Records that must be kept: if any exist, the student can only be disabled.
const STUDENT_HISTORY_TABLES = [
    'result_info'                    => 'results',
    'assessment_marks'               => 'assessment marks',
    'student_assessment_submissions' => 'assessment submissions',
    'invoices'                       => 'invoices',
    'invoice'                        => 'invoices',
    'fees_invoices'                  => 'fee invoices',
    'attendance'                     => 'attendance records',
];
// Links that go away with the student.
const STUDENT_LINK_TABLES = [
    'parent_student', 'student_courses', 'shadow_members', 'hostel_members', 'breakfast_members',
    'lunch_members', 'islamiyyah_members', 'iep_members', 'shuttle_members',
];

$flash = $_SESSION['student_delete_flash'] ?? null;
unset($_SESSION['student_delete_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $result = ['type' => 'danger', 'message' => 'Invalid session. Please refresh and try again.'];
    } else {
        try {
            $st = $pdo->prepare('SELECT id, firstName, lastName, photo FROM students WHERE id = ?');
            $st->execute([$id]);
            $student = $st->fetch(PDO::FETCH_ASSOC);
            if (!$student) {
                $result = ['type' => 'danger', 'message' => 'Student not found.'];
            } else {
                $name = trim($student['firstName'] . ' ' . $student['lastName']);
                $found = [];
                foreach (STUDENT_HISTORY_TABLES as $table => $label) {
                    $c = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE student_id = ?");
                    $c->execute([$id]);
                    if ((int) $c->fetchColumn() > 0 && !in_array($label, $found, true)) {
                        $found[] = $label;
                    }
                }
                // Homework marks, handed-in work and fee notices sent to the parents are history
                // too. These tables only exist once Assignments or the fee ledger has been used,
                // so a missing table means none.
                foreach (['mark_absences' => 'absences in tests or exams (ABS)', 'assignment_scores' => 'homework marks', 'assignment_submissions' => 'homework handed in', 'parent_fee_notices' => 'fee notices sent to parents',
                    'cbt_attempts' => 'online tests', 'student_messages' => 'messages with teachers', 'class_comments' => 'comments in class pages', 'library_loans' => 'library books', 'service_payments' => 'school service payments', 'election_candidates' => 'a place in an election'] as $table => $label) {
                    try {
                        $c = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE student_id = ?");
                        $c->execute([$id]);
                        if ((int) $c->fetchColumn() > 0) {
                            $found[] = $label;
                        }
                    } catch (PDOException $e) {
                        if ($e->getCode() !== '42S02') {
                            throw $e;
                        }
                    }
                }
                if ($found) {
                    $result = ['type' => 'warning', 'message' => "$name has " . implode(', ', $found)
                        . ' on record, so they cannot be deleted. Use Disable Students instead to keep their history.'];
                } else {
                    require_once __DIR__ . '/../../includes/student-portal.php';
                    $portalTables = !empty(sp_settings($pdo)['sp_tables']); // also when the portal is off again
                    $pdo->beginTransaction();
                    foreach (STUDENT_LINK_TABLES as $table) {
                        $pdo->prepare("DELETE FROM `$table` WHERE student_id = ?")->execute([$id]);
                    }
                    // The sign-in and practice go too: a later student who gets the same number must not find them.
                    $own = array_merge($portalTables ? ['student_accounts', 'practice_rounds', 'student_badges', 'club_members', 'homework_drafts', 'practice_subjects'] : [],
                        !empty(sp_settings($pdo)['oc_tables']) ? ['online_class_joins'] : [], !empty(sp_settings($pdo)['cr_tables']) ? ['class_visits', 'class_questions'] : []); // also when online classes are off again
                    foreach ($own as $table) {
                        try {
                            $pdo->prepare("DELETE FROM `$table` WHERE student_id = ?")->execute([$id]);
                        } catch (PDOException $e) {
                            if ($e->getCode() !== '42S02') { // a missing table (partial restore) holds nothing
                                throw $e;
                            }
                        }
                    }
                    $pdo->prepare('DELETE FROM students WHERE id = ?')->execute([$id]);
                    $pdo->commit();

                    $photo = basename((string) ($student['photo'] ?? ''));
                    $path = __DIR__ . '/../../uploads/student-profiles/' . $photo;
                    $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE photo = ?');
                    $st->execute([$photo]);
                    if ($photo !== '' && (int) $st->fetchColumn() === 0 && is_file($path)) { // no one else uses this picture
                        @unlink($path);
                    }
                    $result = ['type' => 'success', 'message' => "$name has been deleted."];
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('delete-student: ' . $e->getMessage());
            $result = ['type' => 'danger', 'message' => 'Could not delete the student.'];
        }
    }
    $_SESSION['student_delete_flash'] = $result;
    header('Location: delete-student.php');
    exit;
}

$students = [];
try {
    require_once __DIR__ . '/../../includes/list-page.php';
    $students = list_page($pdo, [
        'select' => 's.id, s.admission_no, s.firstName, s.lastName, s.phoneNumber, s.status, c.class',
        'from' => 'students s LEFT JOIN classes c ON c.id = s.class_id',
        'order' => ['s.firstName ASC', 's.lastName ASC', 's.id ASC'],
        'per' => 25,
        'url' => [],
        'cols' => [1 => 's.admission_no', 2 => list_name('s.firstName', 's.lastName'), 3 => 'c.class', 4 => 's.phoneNumber', 5 => "CASE WHEN s.status = 1 THEN 'Active' ELSE 'Disabled' END"],
        'class' => ['at' => 3],
    ]);
} catch (PDOException $e) {
    error_log('delete-student list: ' . $e->getMessage());
    $flash = ['type' => 'danger', 'message' => 'Could not load students.'];
}
$search = trim((string) ($_GET['admission_no'] ?? ''));

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-1">Delete Students</h2>
            <p class="text-muted mb-0">Only for students added by mistake. Students with results, invoices or attendance can't be deleted; disable them instead.</p>
          </div>
        </div>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>"><?= $h($flash['message']) ?></div>
        <?php endif; ?>
        <div class="card shadow">
          <div class="card-body">
            <table class="table datatables" id="deleteStudentsTable">
              <thead>
                <tr><th>#</th><th>Reg No</th><th>Name</th><th>Class</th><th>Contact</th><th>Status</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php foreach ($students as $i => $s):
                    $name = trim($s['firstName'] . ' ' . $s['lastName']); ?>
                  <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= $h($s['admission_no']) ?></td>
                    <td><?= $h($name) ?></td>
                    <td><?= $h($s['class'] ?? '—') ?></td>
                    <td><?= $h($s['phoneNumber']) ?></td>
                    <td><?= (int) $s['status'] === 1
                        ? '<span class="badge badge-success">Active</span>'
                        : '<span class="badge badge-secondary">Disabled</span>' ?></td>
                    <td>
                      <form method="post" class="delete-student-form d-inline" data-name="<?= $h($name) ?>">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                          <i class="fe fe-trash-2 fe-14"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table><?= list_page_end() ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
$searchJs = json_encode($search, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$extraScripts = <<<JS
<script>
$(function () {
  $('#deleteStudentsTable').DataTable({ pageLength: 25, order: [], search: { search: $searchJs } });
  $(document).on('submit', '.delete-student-form', function () {
    return confirm('Permanently delete ' + $(this).data('name') + '? This cannot be undone.');
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/foot.php';

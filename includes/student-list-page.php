<?php
/**
 * Student lists, the same page for the owner (academics/students.php) and the admins (academics/all-students.php and
 * students.php). The page sets $studentList ('owner', 'admin' or 'mine') after settings.php and loads this file.
 * The class, gender and active filter is in the address and is kept while the person is signed in; the words in the
 * search box and the page of the list are kept in the browser tab. The Excel file has the pupils that are shown.
 */
declare(strict_types=1);

require_once __DIR__ . '/student-list.php';
require_once __DIR__ . '/list-page.php';
require_once __DIR__ . '/admin-permissions.php';
require_once __DIR__ . '/ui.php';

$slOwner = $studentList === 'owner';
$slPortal = $slOwner ? 'super-admin' : 'admin';
$slSelf = basename((string) $_SERVER['SCRIPT_NAME']);
$slH = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$csrf = (string) ($_SESSION['csrf_token'] ?? '');
$slFilter = list_page_asked() ? student_list_clean($_GET, $studentList) : student_list_filter($studentList); // the next rows of a list do not change the filter that is kept
$slStates = student_list_states();

$slFlash = (string) ($_SESSION['student_list_flash'] ?? '');
unset($_SESSION['student_list_flash']);
$students = $slEvery = [];
$slCount = $slSame = 0;
$slError = false;
try {
  $students = list_page($pdo, student_list_spec($pdo, $studentList, (int) $user_id, $slFilter));
  $slCount = list_page_total();
  // What the boxes offer: every class and gender there is in this list, whatever is chosen now.
  $slAny = ['class' => '', 'gender' => '', 'status' => 'all'];
  [$w, $a] = student_list_where($pdo, $studentList, (int) $user_id, $slAny);
  $st = $pdo->prepare("SELECT s.class_id, s.gender, TRIM(c.class) AS class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE $w GROUP BY s.class_id, s.gender, c.class");
  $st->execute($a);
  $slEvery = $st->fetchAll(PDO::FETCH_ASSOC);
  [$w, $a] = student_list_where($pdo, $studentList, (int) $user_id, ['status' => $slFilter['status']] + $slAny); // without the class and gender
  $st = $pdo->prepare("SELECT COUNT(*) FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE $w");
  $st->execute($a);
  $slSame = (int) $st->fetchColumn();
} catch (Throwable $e) {
  error_log('student list: ' . $e->getMessage());
  $slError = true;
}

// The classes in use, and a removed one while pupils are still in it.
$slClasses = class_list_names($pdo);
if ($studentList === 'mine') {
  $slMine = $pdo->prepare('SELECT a.class_id FROM assigned_classes a WHERE a.teacher_id = ? UNION SELECT b.class_id FROM subjects b
      WHERE b.status = 1 AND (b.assigned = ? OR b.id IN (SELECT t.subject_id FROM assigned_subjects t WHERE t.teacher_id = ?))');
  $slMine->execute([(int) $user_id, (int) $user_id, (int) $user_id]);
  $slClasses = array_intersect_key($slClasses, array_flip(array_map('intval', $slMine->fetchAll(PDO::FETCH_COLUMN))));
}
$slNoClass = $slNoGender = false;
foreach ($slEvery as $s) {
  $id = (int) $s['class_id'];
  if ($s['class'] === null) {
    $slNoClass = true;
  } elseif ($studentList !== 'mine' && !isset($slClasses[$id])) {
    $slClasses[$id] = $s['class'] . ' (removed)';
  }
  $slNoGender = $slNoGender || !in_array(strtolower(trim((string) $s['gender'])), ['male', 'female'], true);
}
$slChosen = student_list_words($slFilter, $slClasses, $studentList);

$slMayExport = $slOwner || admin_can($pdo, 'student_export');
$slQuery = http_build_query(['class' => $slFilter['class'], 'gender' => $slFilter['gender'], 'status' => $slFilter['status']]);
$slExport = $slOwner ? '../export.php?type=students&' . $slQuery : 'students-export.php?list=' . $studentList . '&' . $slQuery;
$slTitle = ['owner' => 'Students', 'admin' => 'All Students', 'mine' => 'My Students'][$studentList];
$slOption = static fn(string $v, string $text, string $now): string => '<option value="' . $slH($v) . '"' . ($v === $now ? ' selected' : '') . '>' . $slH($text) . '</option>';
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title><?= $slTitle ?> - Academics | <?= $slH($school_name ?: 'Rinda AMS') ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <?php rinda_ui_head(); ?>
  <style>
    .sl-filters{display:grid;grid-template-columns:repeat(3,minmax(0,13rem)) auto;gap:.75rem;align-items:end;margin-bottom:1rem}
    .sl-filters label{margin-bottom:.25rem}
    .sl-found{display:flex;flex-wrap:wrap;align-items:center;gap:.25rem 1rem;margin:0 0 1rem;color:var(--text-2)}
    .sl-found strong{color:var(--text)}
    #studentsTable a.sl-name{font-weight:500;color:var(--text)}#studentsTable a.sl-name:hover{color:var(--accent-text)}
    @media (max-width:767.98px){
      .sl-filters{grid-template-columns:1fr 1fr;gap:.5rem .75rem}.sl-filters>:first-child{grid-column:1/-1}.sl-filters>.btn{grid-column:1/-1}
      .sl-found a{display:inline-flex;align-items:center;min-height:44px}.phead-actions .btn{min-height:44px}
    }
  </style>
</head>

<body class="vertical light">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead">
          <div>
            <h1 class="page-title"><?= $slTitle ?></h1>
            <?php if ($studentList === 'mine'): ?><p>The classes you are class teacher of or teach a subject in. Everyone else is under <a href="all-students.php">All Students</a>.</p><?php endif; ?>
          </div>
          <div class="phead-actions">
            <?php if ($slOwner): ?>
              <a class="btn btn-primary" href="admit_student.php"><span class="fe fe-user-plus" aria-hidden="true"></span>Admit student</a>
              <a class="btn btn-outline-primary" href="import-students.php"><span class="fe fe-upload" aria-hidden="true"></span>Import</a>
            <?php endif; ?>
            <?php if ($studentList !== 'mine'): ?>
              <a class="btn btn-outline-primary" href="class-move.php<?= $slFilter['class'] !== '' ? '?class=' . $slH($slFilter['class']) : '' ?>"><span class="fe fe-shuffle" aria-hidden="true"></span>Change class</a>
            <?php endif; ?>
            <?php if ($studentList === 'mine'): ?>
              <a class="btn btn-primary" href="message-class.php"><span class="fe fe-send" aria-hidden="true"></span>Message a class</a>
            <?php endif; ?>
            <?php if ($slMayExport): ?>
              <a class="btn btn-outline-primary" id="slExport" href="<?= $slH($slExport) ?>"><span class="fe fe-download" aria-hidden="true"></span>Export to Excel</a>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($slFlash !== ''): ?><div class="alert alert-warning"><?= $slH($slFlash) ?></div><?php endif; ?>
        <?php if ($slError): ?>
          <div class="alert alert-danger">Could not load students right now. Please refresh or try again later.</div>
        <?php endif; ?>

        <form method="get" action="<?= $slH($slSelf) ?>" class="sl-filters" id="slFilters">
          <div>
            <label for="slClass">Class</label>
            <select class="custom-select" id="slClass" name="class">
              <?= $slOption('', 'All classes', $slFilter['class']) ?>
              <?php foreach ($slClasses as $id => $name) { echo $slOption((string) $id, $name, $slFilter['class']); } ?>
              <?php if ($slNoClass || $slFilter['class'] === 'none') { echo $slOption('none', 'No class', $slFilter['class']); } ?>
              <?php if ($slFilter['class'] !== '' && $slFilter['class'] !== 'none' && !isset($slClasses[(int) $slFilter['class']])) { echo $slOption($slFilter['class'], 'A class that was removed', $slFilter['class']); } ?>
            </select>
          </div>
          <div>
            <label for="slGender">Gender</label>
            <select class="custom-select" id="slGender" name="gender">
              <?= $slOption('', 'All', $slFilter['gender']) . $slOption('Female', 'Female', $slFilter['gender']) . $slOption('Male', 'Male', $slFilter['gender']) ?>
              <?php if ($slNoGender || $slFilter['gender'] === 'none') { echo $slOption('none', 'Not filled in', $slFilter['gender']); } ?>
            </select>
          </div>
          <div>
            <label for="slStatus">Show</label>
            <select class="custom-select" id="slStatus" name="status">
              <?php foreach ($slStates as $k => $name) { echo $slOption($k, $name, $slFilter['status']); } ?>
            </select>
          </div>
          <button class="btn btn-outline-secondary" id="slShow">Show</button>
        </form>

        <p class="sl-found" role="status">
          <span><strong><?= number_format($slCount) ?></strong> <?= $slFilter['class'] . $slFilter['gender'] !== '' ? 'of ' . number_format($slSame) . ' ' : '' ?><?= $slCount === 1 && $slFilter['class'] . $slFilter['gender'] === '' ? 'student' : 'students' ?><?= $slChosen !== '' ? ': ' . $slH($slChosen) : '' ?></span>
          <?php if ($slChosen !== ''): ?><a href="<?= $slH($slSelf) ?>?clear=1">Clear the filter</a><?php endif; ?>
        </p>

        <?php if (!$students && !$slError): ?>
          <section class="block"><?php
            if ($slFilter['status'] === 'left') {
              echo ui_empty('Nobody here', 'A pupil is marked as left when Promote Students moves them to "Graduated / left school". Pupils who were switched off by hand are under Disabled.', 'users');
            } elseif ($slChosen !== '') {
              echo ui_empty('No student matches this filter', $slChosen, 'users', '<a class="btn btn-primary" href="' . $slH($slSelf) . '?clear=1">Clear the filter</a>');
            } elseif ($studentList === 'mine') {
              echo ui_empty('No students yet', 'You have no classes yet, so there are no students to show. Every student is under All Students.', 'users', '<a class="btn btn-primary" href="all-students.php">All students</a>');
            } else {
              echo ui_empty('No students yet', $slOwner ? 'Admit a student, or import your whole list from Excel.' : 'The school office adds the students first.', 'users', $slOwner ? '<a class="btn btn-primary" href="admit_student.php">Admit student</a>' : '');
            } ?></section>
        <?php elseif ($students): ?>
          <div class="card shadow"><div class="card-body">
            <table class="table datatables" id="studentsTable" data-class-pick="no" data-title="Name">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Admission No.</th>
                  <th>Name</th>
                  <th>Class</th>
                  <th>Gender</th>
                  <th>Religion</th>
                  <th>Address</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($students as $i => $s):
                  $no = trim((string) $s['admission_no']);
                  $name = trim($s['firstName'] . ' ' . $s['lastName']) ?: 'No name';
                  $go = '?admission_no=' . rawurlencode((string) $s['admission_no']); ?>
                  <tr data-id="<?= (int) $s['id'] ?>">
                    <td><?= $i + 1 ?></td>
                    <td><?= $slH($no) ?></td>
                    <td><?php if ($no !== ''): ?><a class="sl-name" href="student.php<?= $slH($go) ?>"><?= $slH($name) ?></a><?php else: ?><?= $slH($name) ?><?php endif; ?><?php if ($s['state'] !== 'active'): ?> <span class="badge badge-secondary"><?= $s['state'] === 'left' ? 'Left' : 'Disabled' ?></span><?php endif; ?></td>
                    <td><?= $slH($s['class'] ?? 'No class') ?><?= $s['second_class'] !== null ? '<small class="d-block text-muted">Also ' . $slH($s['second_class']) . '</small>' : '' ?></td>
                    <td><?= $slH($s['gender']) ?></td>
                    <td><?= $slH($s['religion']) ?></td>
                    <td><?= $slH($s['address']) ?></td>
                    <td>
                      <?php if ($no !== ''): ?>
                      <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="text-muted sr-only">Action</span>
                      </button>
                      <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item" href="student.php<?= $slH($go) ?>">View</a>
                        <a class="dropdown-item" href="edit_student.php<?= $slH($go) ?>">Edit</a>
                        <?php if ($slOwner): ?><a class="dropdown-item text-danger" href="delete-student.php<?= $slH($go) ?>">Delete</a><?php endif; ?>
                      </div>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table><?= list_page_end() ?>
          </div></div>
        <?php endif; ?>
      </div>

      <?php if ($slOwner) { require_once __DIR__ . '/../super-admin/includes/attention.php'; echo attention_modal_html($pdo ?? null); } ?>
    </main>
  </div>

  <?php if ($slMayExport): ?>
    <form method="post" id="slSome" action="<?= $slH($slExport) ?>" hidden><input type="hidden" name="csrf_token" value="<?= $slH($csrf) ?>"><input type="hidden" name="ids"></form>
  <?php endif; ?>
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/daterangepicker.js"></script>
  <script src="../js/jquery.stickOnScroll.js"></script>
  <script src="../js/jquery.dataTables.min.js"></script>
  <script src="../js/dataTables.bootstrap4.min.js"></script>
  <script>
    (function () {
      var form = document.getElementById('slFilters'), show = document.getElementById('slShow'), out = document.getElementById('slExport');
      show.hidden = true;
      // After Back the browser may put the last choice in the boxes again: show what the list really is.
      window.addEventListener('pageshow', function () { form.reset(); });
      form.addEventListener('change', function () { form.requestSubmit ? form.requestSubmit(show) : form.submit(); });

      var table = null, key = <?= json_encode("rinda-students-$studentList-" . (int) $user_id) ?>, filter = <?= json_encode($slQuery) ?>;
      if (document.getElementById('studentsTable')) {
        table = $('#studentsTable').DataTable({
          autoWidth: true,
          lengthMenu: [[16, 32, 64, -1], [16, 32, 64, 'All']],
          stateSave: true,
          stateDuration: 0,
          stateSaveCallback: function (s, d) { try { d.filter = filter; sessionStorage.setItem(key, JSON.stringify(d)); } catch (e) { } },
          stateLoadCallback: function () {
            try {
              var d = JSON.parse(sessionStorage.getItem(key));
              if (d && d.filter !== filter) d.start = 0; // another filter: from the first page
              return d;
            } catch (e) { return null; }
          }
        });
      }
      // Words in the search box count too: then the file has only the pupils that are left in the list.
      if (out) out.addEventListener('click', function (e) {
        if (!table || !table.search()) return;
        e.preventDefault();
        rindaFound(table.table().node(), function (tr) { return tr.getAttribute('data-id'); }, send);
      });
      function send(ids) {
        var some = document.getElementById('slSome');
        if (!ids.length) { rindaToast('No student matches your search, so there is nothing to export.', 'bad'); return; }
        some.elements.ids.value = ids.join(',');
        some.submit();
      }
    })();
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>

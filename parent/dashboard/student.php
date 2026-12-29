<?php
// Child's profile: one of the signed-in parent's own children (opened by admission number).
require('../settings.php');
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../includes/children.php';

$admission_no = $_POST['admission_no'] ?? $_GET['admission_no'] ?? ''; // from a list, a link or the search box
$admission_no = is_string($admission_no) ? $admission_no : '';
// A parent may only see their own children; anything else goes back to the list.
$student_id = parent_child_by_admission($pdo, $user_id, $admission_no);
if ($student_id <= 0) {
  header("Location: students.php");
  exit;
}

$stmt = $pdo->prepare("SELECT s.*, c.class FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
function getTermName($term)
{
  return [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][(int) $term] ?? '';
}
// students.session holds either the session text (2024/2025) or an old sessions.id.
function getSessionName(PDO $pdo, $value)
{
  $value = trim((string) $value);
  if ($value === '') {
    return '';
  }
  if (ctype_digit($value)) {
    $st = $pdo->prepare("SELECT session FROM sessions WHERE id = ?");
    $st->execute([(int) $value]);
    $name = $st->fetchColumn();
    return $name !== false ? $name : $value;
  }
  return $value;
}

// Only what the school has filled in is listed; one line below offers to send the rest.
$details = $missing = [];
if ($student) {
  foreach ([
    'Class' => $student['class'] ?? '', 'Admission No.' => $student['admission_no'] ?? '', 'Gender' => $student['gender'] ?? '', 'Date of Birth' => $student['dob'] ?? '',
    'Religion' => $student['religion'] ?? '', 'Blood Group' => $student['bloodGroup'] ?? '', 'Height' => $student['height'] ?? '',
    'Weight' => $student['weight'] ?? '', 'Disorder' => $student['disorder'] ?? '',
    'Email' => $student['email'] ?? '', 'Phone Number' => $student['phoneNumber'] ?? '',
    'Admitted Term' => getTermName($student['term'] ?? 0), 'Admitted Session' => getSessionName($pdo, $student['session'] ?? ''), 'Admission Date' => $student['join_date'] ?? '',
    'Address' => $student['address'] ?? '', 'City' => $student['city'] ?? '', 'State' => $student['state'] ?? '', 'Country' => $student['country'] ?? '',
  ] as $label => $value) {
    $value = trim((string) $value);
    if ($value === '' || $value === '0000-00-00') {
      if (!in_array($label, ['Class', 'Disorder', 'Admitted Term', 'Admitted Session', 'Admission Date'], true)) { // those are not the parent's to send
        $missing[] = $label;
      }
    } else {
      $details[$label] = in_array($label, ['Date of Birth', 'Admission Date'], true) && preg_match('/^\d{4}-\d\d-\d\d/', $value) && strtotime($value)
        ? date('j M Y', strtotime($value)) : ($label === 'Gender' ? ucfirst($value) : $value);
    }
  }
}
$name = $student ? parent_child_name($student) : '';
// The child's own sign-in, when the school has opened the student portal for this class.
require_once __DIR__ . '/../../includes/student-portal.php';
require_once __DIR__ . '/../../includes/account-security.php';
$portalOpen = $student && (int) $student['status'] === 1 && in_array((int) $student['class_id'], sp_classes($pdo), true);
$account = $pinFlash = null;
if ($portalOpen) {
  $stmt = $pdo->prepare('SELECT blocked, last_login FROM student_accounts WHERE student_id = ?');
  $stmt->execute([$student_id]);
  $account = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
  $pinFlash = $_SESSION['student_pin_flash'] ?? null;
}
unset($_SESSION['student_pin_flash']); // a PIN is shown once
require_once __DIR__ . '/../../includes/online-classes.php';
$page_title = ($name ?: 'My child') . ' | ' . ($SCH['name'] ?? 'Rinda');
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['title' => $name ?: 'My child']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid" id="studentInfoWindow">
        <?php if ($student): ?>
          <div class="phead">
            <div class="person">
              <?= parent_child_avatar($student, 'lg') ?>
              <div class="person-text"><h1 class="page-title"><?= $h($name) ?></h1>
                <p><?= $h(trim(($student['class'] ?? 'No class') . ' · ' . $student['admission_no'], ' ·')) ?></p></div>
            </div>
          </div>
          <nav class="quick" aria-label="<?= $h($name) ?>">
            <?php foreach ([
              ['past-results.php?child=' . $student_id, 'award', 'Results'],
              ['invoice.php?child=' . $student_id, 'credit-card', 'Fees'],
              ['assignments.php', 'clipboard', 'Homework'],
              ['attendance.php?child=' . $student_id, 'check-square', 'Attendance'],
              ['timetable.php', 'clock', 'Timetable'],
              ...($student['status'] == 1 && oc_ready($pdo) ? [['online-classes.php#child' . $student_id, 'video', 'Online classes']] : []),
            ] as [$href, $icon, $label]): ?>
              <a href="<?= $h($href) ?>"><span class="row-ico"><i class="fe fe-<?= $icon ?>" aria-hidden="true"></i></span><?= $h($label) ?></a>
            <?php endforeach; ?>
          </nav>
          <?php if ($portalOpen): ?>
            <section class="block">
              <header class="block-head"><h2>Student portal</h2><?php if ($account): ?><span class="badge badge-<?= $account['blocked'] ? 'danger' : 'success' ?>"><?= $account['blocked'] ? 'Closed by the school' : 'Has a PIN' ?></span><?php endif; ?></header>
              <div class="block-body">
                <?php if ($pinFlash): ?>
                  <div class="alert alert-<?= $h($pinFlash[1]) ?>" role="status"><?php if ($pinFlash[2] !== ''): ?>New PIN: <strong class="h4" style="letter-spacing:.15em"><?= $h($pinFlash[2]) ?></strong><br><?php endif; ?><?= $h($pinFlash[0]) ?></div>
                <?php endif; ?>
                <p><?= $h($student['firstName']) ?> can sign in to see lessons, homework, tests and released results. Fees and your family's details are never shown there.</p>
                <p>Address: <strong><?= $h(acct_app_url('student')) ?></strong><br>Admission number: <strong><?= $h($student['admission_no']) ?></strong><?php if ($account && $account['last_login']): ?><br><span class="text-muted">Last signed in <?= $h(date('j M Y, g:ia', strtotime($account['last_login']))) ?></span><?php endif; ?></p>
                <?php if (!$account || !$account['blocked']): ?>
                  <form method="post" action="student-pin.php"<?= $account ? ' onsubmit="return confirm(\'Give a new PIN? The one used now stops working.\')"' : '' ?>>
                    <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="admission_no" value="<?= $h($student['admission_no']) ?>">
                    <button type="submit" class="btn btn-secondary"><?= $account ? 'New PIN' : 'Make a PIN' ?></button>
                  </form>
                <?php endif; ?>
              </div>
            </section>
          <?php endif; ?>
          <?php require_once __DIR__ . '/../../includes/cbt-parent.php'; echo cbt_parent_block($pdo, $student); ?>
          <?php require_once __DIR__ . '/../../includes/practice-view.php'; echo ce_parent_block($pdo, $student) . pr_parent_block($pdo, $student); ?>
          <section class="block">
            <header class="block-head"><h2>Details the school has</h2></header>
            <ul class="rows">
              <?php foreach ($details as $label => $value): ?>
                <li><span class="row-main"><small><?= $h($label) ?></small><strong><?= $h($value) ?></strong></span></li>
              <?php endforeach; ?>
              <?php if ($missing): ?>
                <li><span class="row-main">Some details are missing: <?= $h(implode(', ', array_map('strtolower', $missing))) ?>.
                  <a href="support.php?<?= $h(http_build_query(['subject' => 'Details for ' . $name])) ?>">Send them to the school</a></span></li>
              <?php endif; ?>
            </ul>
          </section>
        <?php else: ?>
          <p class="text-muted mb-0">Student data not found.</p>
        <?php endif; ?>
      </div> <!-- .container-fluid -->
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <?php include('../includes/footer.php'); ?>
</body>

</html>

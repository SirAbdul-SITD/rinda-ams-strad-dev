<?php
declare(strict_types=1);

require('../settings.php');

function e(string $v): string
{
  return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

// Ensure CSRF token exists (shared with other pages)
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// ---- Input + CSRF gate ----
// SECURITY: prefer POST only (keep GET support only if you really need it)
$admission_no = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $postedCsrf = $_POST['csrf_token'] ?? '';
  if (!is_string($postedCsrf) || !hash_equals($csrf, $postedCsrf)) {
    header('Location: students.php'); // list left open since an earlier sign-in: open it afresh
    exit;
  }
  $admission_no = $_POST['admission_no'] ?? null;
} elseif (isset($_GET['admission_no'])) {
  // If you keep GET, sanitize and ALSO require a CSRF token in query string (optional but recommended)
  // For now, allow GET for backwards compatibility but restrict it.
  $admission_no = $_GET['admission_no'];
}

if (!is_string($admission_no) || trim($admission_no) === '') {
  header("Location: students.php");
  exit;
}

require_once __DIR__ . '/../../includes/student-number.php';


// Safe defaults for header
$gender = isset($gender) && is_string($gender) ? $gender : 'Male';
$full_name = isset($full_name) && is_string($full_name) && $full_name !== '' ? $full_name : 'Super Admin';
$account_type = isset($account_type) && is_string($account_type) && $account_type !== '' ? $account_type : 'Super Admin';

// ---- Helpers (moved outside if blocks) ----
function getTermName(int $term): string
{
  return match ($term) {
    1 => 'First Term',
    2 => 'Second Term',
    3 => 'Third Term',
    default => '',
  };
}

// The year is kept as written ("2025/2026"); older records keep the id of the year.
function getSessionName(PDO $pdo, string $session): string
{
  if (!ctype_digit($session)) {
    return $session;
  }
  $sessionId = (int) $session;
  try {
    $stmt = $pdo->prepare("SELECT session FROM sessions WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $sessionId]);
    $row = $stmt->fetch();
    return $row && isset($row['session']) ? (string) $row['session'] : '';
  } catch (Throwable $e) {
    error_log('[student.php] getSessionName failed: ' . $e->getMessage());
    return '';
  }
}

// ---- Load student ----
$student = null;
$load_error = false;

try {
  // Select only what you actually use, and alias class name
  $sql = "
    SELECT
      s.id,
      s.admission_no,
      s.firstName,
      s.lastName,
      s.class_id,
      s.`2ndClass_id`,
      s.gender,
      s.religion,
      s.address,
      s.city,
      s.state,
      s.country,
      s.dob,
      s.email,
      s.phoneNumber,
      s.term,
      s.session,
      s.join_date,
      s.photo,
      s.bloodGroup,
      s.height,
      s.weight,
      s.disorder,
      s.allergies, s.health_info,
      s.pickup_name1, s.pickup_relationship1, s.pickup_number1,
      s.pickup_name2, s.pickup_relationship2, s.pickup_number2,
      s.pickup_name3, s.pickup_relationship3, s.pickup_number3,
      s.status,
      c.class AS class_name
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE s.id = :id
    LIMIT 1
  ";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([':id' => student_id_by_number($pdo, $admission_no)]);
  $student = $stmt->fetch();
} catch (Throwable $e) {
  error_log('[student.php] Failed loading student: ' . $e->getMessage());
  $load_error = true;
}

// ---- What the page shows ----
$parents = $details = $missing = [];
$fees = null;
$name = $photo = $second = '';
$owed = 0.0;
if ($student) {
  require_once __DIR__ . '/../../includes/student-record.php';
  require_once __DIR__ . '/../../includes/student-fees.php';
  $fees = student_fees_summary($pdo, (int) $student['id'], (string) $curr_session, (int) $term);
  $owed = $fees['owed'] + $fees['svc']['owed'];
  $name = trim(($student['firstName'] ?? '') . ' ' . ($student['lastName'] ?? '')) ?: 'Student';
  require_once __DIR__ . '/../../includes/person-picture.php';
  $photo = person_photo($student['photo'] ?? '');
  $photo = $photo !== '' ? '../../uploads/student-profiles/' . rawurlencode($photo) : '';
  try {
    $stmt = $pdo->prepare("SELECT p.id, p.firstName, p.lastName, p.phoneNumber, MAX(ps.relationship_type) AS relationship
        FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id AND COALESCE(p.status, 1) = 1
        WHERE ps.student_id = ? AND ps.status = 1 GROUP BY p.id, p.firstName, p.lastName, p.phoneNumber ORDER BY p.id");
    $stmt->execute([(int) $student['id']]);
    $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch (Throwable $e) {
    error_log('[student.php] Failed loading parents: ' . $e->getMessage());
  }
  require_once __DIR__ . '/../../includes/student-office.php';
  $second = student_second_class($pdo, (int) $student['id']);
  $day = static function (?string $d): string {
    $t = $d !== null && $d !== '' && !str_starts_with($d, '0000') ? strtotime($d) : false;
    return $t ? date('j F Y', $t) : trim((string) $d, '0- ');
  };
  $all = [
    'Gender' => $student['gender'], 'Date of birth' => $day($student['dob']), 'Religion' => $student['religion'],
    'Blood group' => $student['bloodGroup'], 'Height' => $student['height'] ? $student['height'] . ' cm' : '',
    'Weight' => $student['weight'] ? $student['weight'] . ' kg' : '', 'Disorder' => $student['disorder'],
    'Email' => $student['email'], 'Phone number' => $student['phoneNumber'], 'Address' => $student['address'],
    'City' => $student['city'], 'State' => $student['state'], 'Country' => $student['country'],
    'Admission date' => $day($student['join_date']), 'Admitted term' => getTermName((int) $student['term']),
    'Admitted year' => getSessionName($pdo, (string) $student['session']),
  ];
  foreach ($all as $label => $value) {
    $value = trim((string) $value);
    if ($value !== '') {
      $details[$label] = $value;
    } elseif ($label !== 'Disorder') { // most children have none
      $missing[] = mb_strtolower($label);
    }
  }
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Student Profile - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css">

  <style>
    .card {
      border-radius: 8px;
    }

    .modal-shortcut .con-item {
      transition: transform 0.2s ease, color 0.2s ease;
    }

    .modal-shortcut .con-item:hover {
      transform: scale(1.05);
    }

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }

    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical light">

  <!-- hidden form must be inside body to keep valid HTML -->
  <form id="hiddenForm" method="POST" action="student.php" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="admission_no" value="<?= e($admission_no) ?>">
  </form>

  <div class="wrapper">
    <?php rinda_ui_top(); ?>

    <?php rinda_ui_menu(); ?>


    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">

            <?php if ($load_error): ?>
              <div class="alert alert-danger">Could not load student right now. Please refresh.</div>
            <?php elseif (!$student): ?>
              <h1 class="page-title">Student Profile</h1>
              <?= ui_empty('Student not found', 'No student has the admission number ' . trim($admission_no) . '.', 'user-x', '<a class="btn btn-primary" href="students.php">All students</a>') ?>
            <?php else: ?>
              <div class="person mb-4">
                <?= ui_avatar($name, $photo, 'lg') ?>
                <div class="person-text">
                  <h1 class="page-title mb-1"><?= e($name) ?></h1>
                  <span class="text-muted"><?= e((string) ($student['class_name'] ?? '') ?: 'No class') ?> &middot; <?= e((string) $student['admission_no']) ?></span>
                  <?php if ($second !== ''): ?><span class="text-muted d-block">Islamiyyah class: <?= e($second) ?></span><?php endif; ?>
                  <?php if ((int) $student['status'] !== 1): ?><span class="badge badge-danger ml-1">Disabled</span><?php endif; ?>
                  <?= student_allergy_badge($student) ?>
                </div>
              </div>

              <div class="grid-2">
                <div class="stats">
                  <a class="stat" href="#studentFees">
                    <span class="stat-label"><i class="fe fe-credit-card" aria-hidden="true"></i><?= $owed > 0 ? 'Owes' : 'Fees' ?></span>
                    <span class="stat-value <?= $owed > 0 ? 'text-danger' : 'text-success' ?>">₦<?= number_format($owed, 2) ?></span>
                    <span class="stat-meta"><?= $owed > 0 ? 'See each term below' : ($fees['invoices'] ? 'Nothing left to pay' : 'No invoices yet') ?></span>
                  </a>
                </div>
                <section class="block">
                  <header class="block-head"><h2>Parents</h2><a href="manage_parents.php?id=<?= (int) $student['id'] ?>"><?= $parents ? 'Manage' : 'Add or link' ?></a></header>
                  <div class="rows">
                    <?php if (!$parents): ?>
                      <div><span class="row-main text-muted">No parent is linked yet, so nobody sees this child in the parent portal.</span></div>
                    <?php endif; ?>
                    <?php foreach ($parents as $p): $tel = preg_replace('/[^0-9+]/', '', (string) $p['phoneNumber']); ?>
                      <div>
                        <span class="row-main"><strong><?= e(trim($p['firstName'] . ' ' . $p['lastName'])) ?></strong><small><?= e(implode(', ', array_filter([(string) $p['relationship'], (string) $p['phoneNumber']]))) ?></small></span>
                        <?php if ($tel !== ''): ?><a class="btn btn-sm btn-outline-primary" href="tel:<?= e($tel) ?>" aria-label="Call <?= e(trim($p['firstName'] . ' ' . $p['lastName'])) ?>"><i class="fe fe-phone" aria-hidden="true"></i>Call</a><?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </section>
              </div>

              <div class="btn-row mb-4">
                <form action="edit_student.php" method="post">
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                  <input type="hidden" name="admission_no" value="<?= e($admission_no); ?>">
                  <button type="submit" class="btn btn-outline-primary"><i class="fe fe-edit-2" aria-hidden="true"></i>Edit</button>
                </form>
                <a class="btn btn-outline-primary" href="../administration/family-payment.php?student=<?= (int) $student['id']; ?>"><i class="fe fe-credit-card" aria-hidden="true"></i>Family payment</a>
                <a class="btn btn-outline-primary" href="attendance.php?id=<?= (int) $student['id']; ?>"><i class="fe fe-check-square" aria-hidden="true"></i>Attendance</a>
                <form action="class_management.php" method="post">
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int) $student['id']; ?>">
                  <button type="submit" class="btn btn-outline-primary"><i class="fe fe-shuffle" aria-hidden="true"></i>Change class</button>
                </form>
                <div class="dropdown">
                  <button type="button" class="btn btn-outline-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">More</button>
                  <div class="dropdown-menu dropdown-menu-right">
                    <form id="change-student-status" method="post">
                      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                      <input type="hidden" name="studentId" value="<?= (int) $student['id']; ?>">
                      <input type="hidden" name="status" value="<?= (int) $student['status'] === 1 ? 0 : 1 ?>">
                      <button type="submit" class="change-status dropdown-item <?= (int) $student['status'] === 1 ? 'text-danger' : '' ?>"><?= (int) $student['status'] === 1 ? 'Disable student' : 'Enable student' ?></button>
                    </form>
                  </div>
                </div>
              </div>

              <?= student_office_card($pdo, 'super-admin', $student, array_map(static fn($p) => $p + ['name' => trim($p['firstName'] . ' ' . $p['lastName'])], $parents), (string) $curr_session, (int) $term) ?>

              <?= student_fees_card($pdo, (int) $student['id'], (string) $curr_session, (int) $term, $fees) ?>

              <?= student_health_card($student, $csrf) ?>

              <section class="block" id="studentDetails">
                <header class="block-head"><h2>Personal details</h2></header>
                <div class="block-body">
                  <dl class="kv">
                    <?php foreach ($details as $label => $value): ?><dt><?= e($label) ?></dt><dd><?= nl2br(e($value)) ?></dd><?php endforeach; ?>
                  </dl>
                  <?php if ($missing): ?>
                    <form class="mt-3" action="edit_student.php" method="post">
                      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                      <input type="hidden" name="admission_no" value="<?= e($admission_no); ?>">
                      <span class="text-muted"><?= count($missing) === 1 ? '1 detail' : count($missing) . ' details' ?> missing: <?= e(implode(', ', $missing)) ?>.</span>
                      <button type="submit" class="link-btn"><?= count($missing) === 1 ? 'Complete it' : 'Complete them' ?></button>
                    </form>
                  <?php endif; ?>
                </div>
              </section>
            <?php endif; ?>

          </div>
        </div>
      </div>

      <!-- Confirmation modal -->
      <div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="exampleModalLabel"><?= $student && (int) $student['status'] !== 1 ? 'Enable ' : 'Disable ' ?><?= htmlspecialchars(trim(($student['firstName'] ?? '') . ' ' . ($student['lastName'] ?? '')) ?: 'this student', ENT_QUOTES, 'UTF-8') ?>?</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body"><?= $student && (int) $student['status'] !== 1 ? 'The student goes back on the class and student lists.' : 'The student is taken off the class and student lists. Nothing is deleted, and you can enable the student again.' ?></div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn <?= $student && (int) $student['status'] !== 1 ? 'btn-primary' : 'btn-danger' ?> confirm-remove"><?= $student && (int) $student['status'] !== 1 ? 'Enable student' : 'Disable student' ?></button>
            </div>
          </div>
        </div>
      </div>

      <!-- Notifications modal -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>


    </main>
  </div>

  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const removeButtons = document.querySelectorAll('.change-status');

      removeButtons.forEach(function (button) {
        button.addEventListener('click', function (event) {
          event.preventDefault();
          $('#confirmationModal').modal('show');

          $('.confirm-remove').off('click').on('click', function () {
            $.ajax({
              type: 'POST',
              url: 'switch_student_status.php',
              data: $('#change-student-status').serialize(),
              dataType: 'json',
              success: function (response) {
                if (response.success) {
                  displayPopup(response.message, true);
                  setTimeout(function () {
                    document.getElementById('hiddenForm').submit();
                  }, 1200);
                } else {
                  displayPopup(response.message, false);
                }
              },
              error: function () {
                displayPopup('Error occurred during request. Contact Admin', false);
              }
            });

            $('#confirmationModal').modal('hide');
          });
        });
      });
    });

    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var icon = document.createElement('i');
      icon.className = success ? 'fe fe-check-circle' : 'fe fe-x-octagon';
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);
      setTimeout(function () { popup.remove(); }, 5000);
    }
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
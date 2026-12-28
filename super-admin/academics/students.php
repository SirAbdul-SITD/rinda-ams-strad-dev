<?php
declare(strict_types=1);

require('../settings.php');

function e(string $v): string
{
  return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

// CSRF token (for POST actions on this page)
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// Safe defaults (in case something is missing)
$gender = isset($gender) && is_string($gender) ? $gender : 'Male';
$full_name = isset($full_name) && is_string($full_name) && $full_name !== '' ? $full_name : 'Super Admin';
$account_type = isset($account_type) && is_string($account_type) && $account_type !== '' ? $account_type : 'Super Admin';

// Fetch students (only the columns you actually display)
$students = [];
$load_error = false;

try {
  $sql = "
    SELECT
      s.admission_no,
      s.firstName,
      s.lastName,
      s.gender,
      s.religion,
      s.address,
      c.class AS class_name
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE s.status = :status
    ORDER BY s.id ASC
  ";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([':status' => 1]);
  $students = $stmt->fetchAll(); // FETCH_ASSOC already set in settings.php
} catch (Throwable $e) {
  error_log('[students.php] Failed loading students: ' . $e->getMessage());
  $load_error = true;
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
  <title>Students - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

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
  <div class="wrapper">
    <?php rinda_ui_top(); ?>

    <?php rinda_ui_menu(); ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="phead">
              <h1 class="page-title">Students</h1>
              <div class="phead-actions">
                <a class="btn btn-primary" href="admit_student.php"><span class="fe fe-user-plus" aria-hidden="true"></span>Admit student</a>
                <a class="btn btn-outline-primary" href="import-students.php"><span class="fe fe-upload" aria-hidden="true"></span>Import</a>
                <a class="btn btn-outline-primary" href="../export.php?type=students"><span class="fe fe-download" aria-hidden="true"></span>Export to Excel</a>
              </div>
            </div>

            <div class="row my-4">
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">

                    <?php if ($load_error): ?>
                      <div class="alert alert-danger mb-3">
                        Could not load students right now. Please refresh or try again later.
                      </div>
                    <?php endif; ?>

                    <table class="table datatables" id="dataTable-1">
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
                        <?php foreach ($students as $index => $student): ?>
                          <?php
                          $admission_no = (string) ($student['admission_no'] ?? '');
                          $first = (string) ($student['firstName'] ?? '');
                          $last = (string) ($student['lastName'] ?? '');
                          $name = trim($first . ' ' . $last);

                          $class_name = (string) ($student['class_name'] ?? 'No class');
                          $stu_gender = (string) ($student['gender'] ?? '');
                          $religion = (string) ($student['religion'] ?? '');
                          $address = (string) ($student['address'] ?? '');
                          ?>
                          <tr>
                            <td><?= (int) ($index + 1); ?></td>
                            <td><?= e($admission_no); ?></td>
                            <td><?= e($name); ?></td>
                            <td><?= e($class_name); ?></td>
                            <td><?= e($stu_gender); ?></td>
                            <td><?= e($religion); ?></td>
                            <td><?= e($address); ?></td>
                            <td>
                              <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <form action="student.php" method="post">
                                  <input type="hidden" name="csrf_token" value="<?= e($csrf); ?>">
                                  <input type="hidden" name="admission_no" value="<?= e($admission_no); ?>">
                                  <button type="submit" class="dropdown-item">View</button>
                                </form>
                                <form action="edit_student.php" method="post">
                                  <input type="hidden" name="csrf_token" value="<?= e($csrf); ?>">
                                  <input type="hidden" name="admission_no" value="<?= e($admission_no); ?>">
                                  <button type="submit" class="dropdown-item">Edit</button>
                                </form>
                                <a class="dropdown-item text-danger" href="delete-student.php?admission_no=<?= e(urlencode((string) $admission_no)); ?>">Delete</a>
                              </div>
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
    $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>

  <script src="../js/apps.js"></script>



</body>

</html>
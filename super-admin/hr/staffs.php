<?php
// Include your database connection file (e.g., settings.php)
require('../settings.php');

// Safe escape helper (in case settings.php doesn't provide it)
if (!function_exists('e')) {
  function e($v): string
  {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
  }
}

// CSRF token (use existing one if settings.php already sets $csrf)
if (!isset($csrf) || !is_string($csrf) || $csrf === '') {
  if (session_status() === PHP_SESSION_NONE)
    session_start();
  if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  $csrf = $_SESSION['csrf_token'];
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
  <title>Staffs - Human Resources | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card {
      border-radius: 8px;
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>

    <?php rinda_ui_menu(); ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row my-4">
              <!-- Small table -->
              <div class="col-md-12">
                <div class="col-md-12 my-4">
                  <div class="row align-items-center my-3">
                    <div class="col">
                      <h2 class="page-title">Staffs Directory</h2>
                    </div>
                    <div class="col-auto">
                      <a class="btn btn-outline-success mr-2" href="../export.php?type=staff"><span class="fe fe-download fe-16 mr-2"></span>Export to Excel</a>
                      <a href="add-staff.php">
                        <button type="button" class="btn btn-primary">
                          <span class="fe fe-plus fe-16 mr-3"></span>New
                        </button>
                      </a>
                    </div>
                  </div>
                  <div class="card shadow">
                    <div class="card-body">
                      <!-- table -->
                      <?php
                      try {
                        // Query to fetch staff data along with their designation and department
                        $query = "SELECT s.*, d.designation, dp.department
                                  FROM staffs s
                                  LEFT JOIN designations d ON s.designation_id = d.id
                                  LEFT JOIN departments dp ON dp.id = COALESCE(s.department_id, d.department_id)
                                  ORDER BY (s.status = 1) DESC, s.id DESC";
                        $stmt = $pdo->prepare($query);
                        $stmt->execute();
                        $staffs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      } catch (PDOException $e) {
                        error_log('staffs.php: ' . $e->getMessage());
                        echo '<div class="alert alert-danger">Could not load staff. Please try again.</div>';
                        $staffs = [];
                      }
                      ?>

                      <div class="table-responsive">
                        <table class="table datatables" id="dataTable-1">
                          <thead>
                            <tr>
                              <th>#</th>
                              <th>Name</th>
                              <th>Gender</th>
                              <th>Mobile Number</th>
                              <th>Email Address</th>
                              <th>Designation</th>
                              <th>Department</th>
                              <th>Employment Date</th>
                              <th>Action</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php foreach ($staffs as $key => $staff): ?>
                              <tr>
                                <td><?= (int) $key + 1; ?></td>
                                <td><?= e(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? '')); ?><?php if ((int) ($staff['status'] ?? 1) !== 1): ?> <span class="badge badge-secondary">Inactive</span><?php endif; ?></td>
                                <td><?= e($staff['gender'] ?? ''); ?></td>
                                <td><?= e($staff['mobile_number'] ?? ''); ?></td>
                                <td><?= e($staff['email'] ?? ''); ?></td>
                                <td><?= e($staff['designation'] ?? ''); ?></td>
                                <td><?= e($staff['department'] ?? ''); ?></td>
                                <td><?= e($staff['employment_date'] ?? ''); ?></td>
                                <td>
                                  <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <span class="text-muted sr-only">Action</span>
                                  </button>
                                  <div class="dropdown-menu dropdown-menu-right">

                                    <!-- View staff -->
                                    <form action="staff.php" method="post">
                                      <input type="hidden" name="csrf_token" value="<?= e($csrf); ?>">
                                      <input type="hidden" name="staff_id" value="<?= e($staff['id'] ?? ''); ?>">
                                      <button type="submit" class="dropdown-item">View</button>
                                    </form>

                                    <!-- Edit staff -->
                                    <form action="edit_staff.php" method="post">
                                      <input type="hidden" name="csrf_token" value="<?= e($csrf); ?>">
                                      <input type="hidden" name="staff_id" value="<?= e($staff['id'] ?? ''); ?>">
                                      <button type="submit" class="dropdown-item">Edit</button>
                                    </form>

                                  </div>
                                </td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                        </table>

                      </div>
                    </div>
                  </div>
                </div> <!-- simple table -->
              </div> <!-- end section -->
            </div> <!-- .col-12 -->
          </div> <!-- .row -->
        </div> <!-- .container-fluid -->

        <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>


    </main> <!-- main -->
  </div> <!-- .wrapper -->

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
    $(function () {
      $('#dataTable-1').DataTable({
        autoWidth: true,
        lengthMenu: [[16, 32, 64, -1], [16, 32, 64, "All"]],
        language: {
          emptyTable: "None added yet!"
        }
      });
    });
  </script>

  <script src="../js/apps.js"></script>

</body>

</html>
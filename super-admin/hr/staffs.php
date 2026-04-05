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
  <link rel="icon" href="favicon.ico">
  <title>Staffs - Human Resources | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 8px;
    }
  </style>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <form class="form-inline mr-auto searchform text-muted">
        <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"
          placeholder="Type something..." aria-label="Search">
      </form>
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
            <i class="fe fe-sun fe-16"></i>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li>
        <li class="nav-item nav-notif">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>
            <span class="dot dot-md bg-success"></span>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <img src="../assets/avatars/face-1.jpg" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= e($full_name ?? ''); ?>
              </p>
              <strong>
                <?= e($account_type ?? ''); ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item text-muted" href="#">Profile</a>
            <a class="dropdown-item text-muted" href="#">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>

    <?php include 'sidebar.php'; ?>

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
                                  INNER JOIN designations d ON s.designation_id = d.id
                                  INNER JOIN departments dp ON d.department_id = dp.id
                                  ORDER BY s.id DESC";
                        $stmt = $pdo->prepare($query);
                        $stmt->execute();
                        $staffs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      } catch (PDOException $e) {
                        echo "Error: " . e($e->getMessage());
                        $staffs = [];
                      }
                      ?>

                      <div class="table-responsive">
                        <table class="table datatables" id="dataTable-1">
                          <thead>
                            <tr>
                              <th></th>
                              <th>#</th>
                              <th>Name</th>
                              <th>Gender</th>
                              <th>Mobile Number</th>
                              <th>Email Address</th>
                              <th>Designation</th>
                              <th>Department</th>
                              <th>Address</th>
                              <th>Employment Date</th>
                              <th>Action</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php foreach ($staffs as $key => $staff): ?>
                              <tr>
                                <td></td>
                                <td><?= (int) $key + 1; ?></td>
                                <td><?= e(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? '')); ?></td>
                                <td><?= e($staff['gender'] ?? ''); ?></td>
                                <td><?= e($staff['mobile_number'] ?? ''); ?></td>
                                <td><?= e($staff['email'] ?? ''); ?></td>
                                <td><?= e($staff['designation'] ?? ''); ?></td>
                                <td><?= e($staff['department'] ?? ''); ?></td>
                                <td><?= e($staff['current_address'] ?? ''); ?></td>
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

        <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
          aria-hidden="true">
          <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="defaultModalLabel">Notifications</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
              <div class="modal-body">
                <div class="list-group list-group-flush my-n3">
                  <div class="list-group-item bg-transparent">
                    <div class="row align-items-center">
                      <div class="col-auto">
                        <span class="fe fe-box fe-24"></span>
                      </div>
                      <div class="col">
                        <small><strong>Package has uploaded successfull</strong></small>
                        <div class="my-0 text-muted small">Package is zipped and uploaded</div>
                        <small class="badge badge-pill badge-light text-muted">1m ago</small>
                      </div>
                    </div>
                  </div>
                  <div class="list-group-item bg-transparent">
                    <div class="row align-items-center">
                      <div class="col-auto">
                        <span class="fe fe-download fe-24"></span>
                      </div>
                      <div class="col">
                        <small><strong>Widgets are updated successfull</strong></small>
                        <div class="my-0 text-muted small">Just create new layout Index, form, table</div>
                        <small class="badge badge-pill badge-light text-muted">2m ago</small>
                      </div>
                    </div>
                  </div>
                  <div class="list-group-item bg-transparent">
                    <div class="row align-items-center">
                      <div class="col-auto">
                        <span class="fe fe-inbox fe-24"></span>
                      </div>
                      <div class="col">
                        <small><strong>Notifications have been sent</strong></small>
                        <div class="my-0 text-muted small">Fusce dapibus, tellus ac cursus commodo</div>
                        <small class="badge badge-pill badge-light text-muted">30m ago</small>
                      </div>
                    </div> <!-- / .row -->
                  </div>
                  <div class="list-group-item bg-transparent">
                    <div class="row align-items-center">
                      <div class="col-auto">
                        <span class="fe fe-link fe-24"></span>
                      </div>
                      <div class="col">
                        <small><strong>Link was attached to menu</strong></small>
                        <div class="my-0 text-muted small">New layout has been attached to the menu</div>
                        <small class="badge badge-pill badge-light text-muted">1h ago</small>
                      </div>
                    </div>
                  </div> <!-- / .row -->
                </div> <!-- / .list-group -->
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal">Clear All</button>
              </div>
            </div>
          </div>
        </div>

        <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog"
          aria-labelledby="defaultModalLabel" aria-hidden="true">
          <div class="modal-dialog" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="defaultModalLabel">Control Panel</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
              <div class="modal-body px-5">
                <div class="row align-items-center">
                  <div class="col-6 text-center">
                    <a href="#" style="text-decoration: none;">
                      <div class="squircle bg-secondary justify-content-center">
                        <i class="fe fe-cpu fe-32 align-self-center text-white"></i>
                      </div>
                      <p class="text-white">Dashboard</p>
                    </a>
                  </div>
                  <div class="col-6 text-center">
                    <a href="../academics/" style="text-decoration: none;">
                      <div class="squircle bg-secondary justify-content-center">
                        <i class="fe fe-user-plus fe-32 align-self-center text-white"></i>
                      </div>
                      <p class="text-white">Academics</p>
                    </a>
                  </div>
                </div>
                <div class="row align-items-center">
                  <div class="col-6 text-center">
                    <a href="../lms" style="text-decoration: none;">
                      <div class="squircle bg-secondary justify-content-center">
                        <i class="fe fe-trello fe-32 align-self-center text-white"></i>
                      </div>
                      <p class="text-white">E-Learning</p>
                    </a>
                  </div>
                  <div class="col-6 text-center">
                    <a href="../messages" style="text-decoration: none;">
                      <div class="squircle bg-secondary justify-content-center">
                        <i class="fe fe-mail fe-32 align-self-center text-white"></i>
                      </div>
                      <p class="text-white">Messages</p>
                    </a>
                  </div>
                </div>
                <div class="row align-items-center">
                  <div class="col-6 text-center">
                    <a href="../shop" style="text-decoration: none;">
                      <div class="squircle bg-secondary justify-content-center">
                        <i class="fe fe-shopping-bag fe-32 align-self-center text-white"></i>
                      </div>
                      <p class="text-white">Shop</p>
                    </a>
                  </div>
                  <div class="col-6 text-center">
                    <a href="#" style="text-decoration: none;">
                      <div class="squircle bg-success justify-content-center text-white">
                        <i class="fe fe-users fe-32 align-self-center"></i>
                      </div>
                      <p class="text-success">HR</p>
                    </a>
                  </div>
                </div>
                <div class="row align-items-center">
                  <div class="col-6 text-center">
                    <a href="../assessments" style="text-decoration: none;">
                      <div class="squircle bg-secondary justify-content-center">
                        <i class="fe fe-check-circle fe-32 align-self-center text-white"></i>
                      </div>
                      <p class="text-white">Assessments</p>
                    </a>
                  </div>
                  <div class="col-6 text-center">
                    <a href="#" style="text-decoration: none;">
                      <div class="squircle bg-secondary justify-content-center">
                        <i class="fe fe-settings fe-32 align-self-center text-muted"></i>
                      </div>
                      <p class="text-muted">Settings</p>
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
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

  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', 'UA-56159088-1');
  </script>
</body>

</html>
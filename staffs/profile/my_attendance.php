<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require('../settings.php');

$user_id = $_SESSION['user_id'];
// Fetch user info for profile/avatar
$staff = $pdo->prepare("SELECT * FROM staffs WHERE id = :id");
$staff->execute(['id' => $user_id]);
$staff_info = $staff->fetch(PDO::FETCH_ASSOC);
$full_name = $staff_info['first_name'] . ' ' . $staff_info['last_name'];
$gender = $staff_info['gender'];
$account_type = $staff_info['account_type'] ?? 'Staff';

// Fetch attendance records for this staff
$stmt = $pdo->prepare("SELECT date, status, check_in, check_out, working_hours, notes FROM staffs_attendance WHERE staff_id = :user ORDER BY date DESC");
$stmt->execute(['user' => $user_id]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Stats
$total_days = count($records);
$present = 0;
$late = 0;
$absent = 0;
$trend = [];
foreach ($records as $rec) {
    $st = strtolower((string) $rec['status']);
    if ($st === 'late') $late++;
    if (in_array($st, ['present', 'late', 'half-day'], true)) $present++; // days at school
    if ($st === 'absent') $absent++;
    $trend[$rec['date']] = $rec['status'];
}
$percentage = $total_days ? round(($present / $total_days) * 100, 1) : 0;
// Prepare trend data for last 30 days
$trend_labels = [];
$trend_data = [];
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $trend_labels[] = $date;
    $trend_data[] = (isset($trend[$date]) && in_array($trend[$date], ['present', 'late', 'half-day'], true)) ? 1 : 0;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>My Attendance - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <link rel="icon" href="../assets/images/logo.jpg">
  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="../overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card { border-radius: 8px; }
    .active-menu { background: #e9ecef; font-weight: bold; }
  </style>
</head>
<body class="vertical light">
  <div class="wrapper">
    <!-- Topnav -->
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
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
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class="col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= htmlspecialchars((string) $full_name, ENT_QUOTES, 'UTF-8') ?>
              </p>
              <strong>
                <?= htmlspecialchars((string) $account_type, ENT_QUOTES, 'UTF-8') ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile/index.php">Profile</a>
            <a class="dropdown-item" href="../profile/edit_profile.php">Edit profile</a>
            <a class="dropdown-item" href="../change-password.php">Change password</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
      <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
        <i class="fe fe-x"><span class="sr-only"></span></i>
      </a>
      <nav class="vertnav navbar navbar-light">
        <!-- nav bar -->
        <div class="w-100 mb-4 d-flex">
          <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
            <span class="avatar avatar-sm mt-2">
              <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
        </div>

        <!-- Dashboard -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Dashboard</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="index.php">
              <i class="fe fe-home fe-16"></i>
              <span class="ml-3 item-text">Overview</span>
            </a>
          </li>
        </ul>

        <!-- Profile Management -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Profile</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="profile.php">
              <i class="fe fe-user fe-16"></i>
              <span class="ml-3 item-text">My Profile</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="edit_profile.php">
              <i class="fe fe-edit-3 fe-16"></i>
              <span class="ml-3 item-text">Edit Profile</span>
            </a>
          </li>
        </ul>

        <!-- Attendance & Leave -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Attendance & Leave</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item active">
            <a class="nav-link text-primary" href="my_attendance.php">
              <i class="fe fe-calendar fe-16"></i>
              <span class="ml-3 item-text">My Attendance</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="request_leave.php">
              <i class="fe fe-clock fe-16"></i>
              <span class="ml-3 item-text">Request Leave</span>
            </a>
          </li>
        </ul>

        <!-- Penalties -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Pay &amp; Discipline</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="penalties.php">
              <i class="fe fe-alert-triangle fe-16"></i>
              <span class="ml-3 item-text">Penalties</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="payslips.php">
              <i class="fe fe-dollar-sign fe-16"></i>
              <span class="ml-3 item-text">My Payslips</span>
            </a>
          </li>
        </ul>

        <!-- Navigation -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Navigation</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="../academics/">
              <i class="fe fe-book fe-16"></i>
              <span class="ml-3 item-text">Academics</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="../assessments/">
              <i class="fe fe-check-circle fe-16"></i>
              <span class="ml-3 item-text">Assessments</span>
            </a>
          </li>
        </ul>
      </nav>
    </aside>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center mb-2">
              <div class="col">
                <h2 class="h5 page-title">My Attendance</h2>
              </div>
            </div>
            <div class="row mb-4">
              <div class="col-md-3"><div class="card p-3"><b>Total Days:</b> <?= $total_days ?></div></div>
              <div class="col-md-3"><div class="card p-3"><b>Present:</b> <?= htmlspecialchars((string) $present, ENT_QUOTES, 'UTF-8') ?><?= $late ? ' <small class="text-warning">(' . $late . ' late)</small>' : '' ?></div></div>
              <div class="col-md-3"><div class="card p-3"><b>Absent:</b> <?= htmlspecialchars((string) $absent, ENT_QUOTES, 'UTF-8') ?></div></div>
              <div class="col-md-3"><div class="card p-3"><b>Attendance %:</b> <?= htmlspecialchars((string) $percentage, ENT_QUOTES, 'UTF-8') ?>%</div></div>
            </div>
            <div class="card mb-4 p-3">
              <h5>Attendance Trend (Last 30 Days)</h5>
              <canvas id="trendChart" height="80"></canvas>
            </div>
            <div class="card p-3">
              <h5>Attendance Records</h5>
              <table class="table table-bordered">
                <thead><tr><th>Date</th><th>Status</th><th>Check in</th><th>Check out</th><th>Hours</th><th>Note</th></tr></thead>
                <tbody>
                <?php foreach ($records as $rec): ?>
                  <?php $t = fn($v) => $v ? date('g:i a', strtotime((string) $v)) : '–'; ?>
                  <tr><td><?= htmlspecialchars(date('D j M Y', strtotime((string) $rec['date']))) ?></td><td><?= htmlspecialchars(ucfirst((string) $rec['status'])) ?></td><td><?= $t($rec['check_in']) ?></td><td><?= $t($rec['check_out']) ?></td><td><?= $rec['working_hours'] !== null && $rec['working_hours'] !== '' ? htmlspecialchars((string) $rec['working_hours']) : '–' ?></td><td class="small text-muted"><?= htmlspecialchars((string) ($rec['notes'] ?? '')) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <a href="index.php" class="btn btn-secondary mt-3">Back to Dashboard</a>
          </div>
        </div>
      </div>
      <!-- Notifications Modal -->
   <?php include 'footer.php' ?>
    </main>
  </div>
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/d3.min.js"></script>
  <script src="../js/topojson.min.js"></script>
  <script src="../js/datamaps.all.min.js"></script>
  <script src="../js/datamaps-zoomto.js"></script>
  <script src="../js/datamaps.custom.js"></script>
  <script src="../js/Chart.min.js"></script>
  <script>
    var ctx = document.getElementById('trendChart').getContext('2d');
    var trendChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: <?= json_encode($trend_labels) ?>,
        datasets: [{
          label: 'Present',
          data: <?= json_encode($trend_data) ?>,
          backgroundColor: 'rgba(40,167,69,0.2)',
          borderColor: 'rgba(40,167,69,1)',
          borderWidth: 2,
          fill: true,
          pointRadius: 3
        }]
      },
      options: {
        scales: {
          yAxes: [{
            ticks: {
              beginAtZero: true,
              stepSize: 1,
              max: 1,
              callback: function(value) { return value === 1 ? 'Present' : 'Absent'; }
            }
          }]
        }
      }
    });
  </script>
  <script src="../js/apps.js"></script>
</body>
</html> 
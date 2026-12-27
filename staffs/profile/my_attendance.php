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

// Attendance, one row per day, with approved leave shown (same figures as the dashboard card)
require_once __DIR__ . '/../../includes/hr-self.php';
$att = hr_self_attendance($pdo, (int) $user_id);
$records = $att['days'];
$total_days = $att['attended'] + $att['absent'];
$present = $att['attended']; // days at school
$late = $att['late'];
$absent = $att['absent'];
$on_leave = $att['leave'];
$percentage = $att['percentage'];
$trend = array_column($records, 'status', 'date');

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
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card { border-radius: 8px; }
    .active-menu { background: #e9ecef; font-weight: bold; }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>
<body class="vertical light">
  <div class="wrapper">
    <!-- Topnav -->
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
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
              <div class="col-md-3"><div class="card p-3"><b>Absent:</b> <?= htmlspecialchars((string) $absent, ENT_QUOTES, 'UTF-8') ?><?= $on_leave ? ' <small class="text-info">(' . $on_leave . ' on approved leave)</small>' : '' ?></div></div>
              <div class="col-md-3"><div class="card p-3"><b>Attendance %:</b> <?= htmlspecialchars((string) $percentage, ENT_QUOTES, 'UTF-8') ?>%</div></div>
            </div>
            <div class="card mb-4 p-3">
              <h5>Attendance Trend (Last 30 Days)</h5>
              <canvas id="trendChart" height="80"></canvas>
            </div>
            <div class="card p-3">
              <h5>Attendance Records</h5>
              <div class="table-responsive"><table class="table table-bordered">
                <thead><tr><th>Date</th><th>Status</th><th>Check in</th><th>Check out</th><th>Hours</th><th>Note</th></tr></thead>
                <tbody>
                <?php foreach ($records as $rec): ?>
                  <?php $t = fn($v) => $v ? date('g:i a', strtotime((string) $v)) : '–'; ?>
                  <tr><td><?= htmlspecialchars(date('D j M Y', strtotime((string) $rec['date']))) ?></td><td><?= htmlspecialchars($rec['leave'] ? 'On leave' : ucfirst((string) $rec['status'])) ?></td><td><?= $t($rec['check_in']) ?></td><td><?= $t($rec['check_out']) ?></td><td><?= $rec['working_hours'] !== null && $rec['working_hours'] !== '' ? htmlspecialchars((string) $rec['working_hours']) : '–' ?></td><td class="small text-muted"><?= htmlspecialchars((string) ($rec['notes'] ?? '')) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
              </table></div>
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
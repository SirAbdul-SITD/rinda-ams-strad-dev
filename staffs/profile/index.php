<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Profile Dashboard - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

    .quick-action-card {
      cursor: pointer;
      transition: transform 0.2s, box-shadow 0.2s;
    }

    .quick-action-card:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-2);
    }

    .stats-card { background: var(--surface); color: var(--text); }
    .stats-card p, .stats-card .fe { color: var(--text-2); }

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
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Profile Dashboard</h2>
                <p class="text-muted">Welcome back, <?= htmlspecialchars((string) $full_name, ENT_QUOTES, 'UTF-8') ?>!</p>
              </div>
            </div>

            <?php require_once __DIR__ . '/../../includes/notice-board.php'; echo notice_board_card($pdo, 'staffs'); ?>
            <!-- Stats Cards -->
            <div class="row my-4">
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="card stats-card">
                  <div class="card-body">
                    <div class="d-flex align-items-center">
                      <div class="flex-grow-1">
                        <h4 class="mb-0" id="attendancePercentage">--</h4>
                        <p class="mb-0">Attendance Rate</p>
                      </div>
                      <div class="ml-3">
                        <i class="fe fe-calendar fe-24"></i>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="card stats-card success">
                  <div class="card-body">
                    <div class="d-flex align-items-center">
                      <div class="flex-grow-1">
                        <h4 class="mb-0" id="leaveBalance">--</h4>
                        <p class="mb-0" id="leaveBalanceLabel">Leave Balance</p>
                      </div>
                      <div class="ml-3">
                        <i class="fe fe-clock fe-24"></i>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="card stats-card warning">
                  <div class="card-body">
                    <div class="d-flex align-items-center">
                      <div class="flex-grow-1">
                        <h4 class="mb-0" id="pendingPenalties">--</h4>
                        <p class="mb-0">Pending Penalties</p>
                      </div>
                      <div class="ml-3">
                        <i class="fe fe-alert-triangle fe-24"></i>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="card stats-card info">
                  <div class="card-body">
                    <div class="d-flex align-items-center">
                      <div class="flex-grow-1">
                        <h4 class="mb-0" id="totalSubjects">--</h4>
                        <p class="mb-0">Assigned Subjects</p>
                      </div>
                      <div class="ml-3">
                        <i class="fe fe-book fe-24"></i>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Quick Actions -->
            <div class="row my-4">
              <div class="col-12">
                <h4 class="mb-3">Quick Actions</h4>
              </div>
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="quick-action-card card border-0 bg-light text-center p-3" onclick="window.location.href='profile.php'">
                  <i class="fe fe-user fe-32 text-primary mb-2"></i>
                  <h6>View Profile</h6>
                  <small class="text-muted">View your complete profile</small>
                </div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="quick-action-card card border-0 bg-light text-center p-3" onclick="window.location.href='edit_profile.php'">
                  <i class="fe fe-edit-3 fe-32 text-success mb-2"></i>
                  <h6>Edit Profile</h6>
                  <small class="text-muted">Update your information</small>
                </div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="quick-action-card card border-0 bg-light text-center p-3" onclick="window.location.href='my_attendance.php'">
                  <i class="fe fe-calendar fe-32 text-info mb-2"></i>
                  <h6>My Attendance</h6>
                  <small class="text-muted">Check attendance records</small>
                </div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="quick-action-card card border-0 bg-light text-center p-3" onclick="window.location.href='request_leave.php'">
                  <i class="fe fe-clock fe-32 text-warning mb-2"></i>
                  <h6>Request Leave</h6>
                  <small class="text-muted">Submit leave application</small>
                </div>
              </div>
            </div>

            <!-- Recent Activity -->
            <div class="row my-4">
              <div class="col-md-6 mb-4">
                <div class="card shadow">
                  <div class="card-header">
                    <h5 class="card-title mb-0">Recent Attendance</h5>
                  </div>
                  <div class="card-body">
                    <div id="recentAttendance">
                      <div class="text-center text-muted py-3">Loading...</div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-6 mb-4">
                <div class="card shadow">
                  <div class="card-header">
                    <h5 class="card-title mb-0">Recent Leave Requests</h5>
                  </div>
                  <div class="card-body">
                    <div id="recentLeaves">
                      <div class="text-center text-muted py-3">Loading...</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
<?php require('footer.php'); ?>
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script>
    // Load dashboard data
    $(document).ready(function() {
      loadDashboardData();
      loadRecentAttendance();
      loadRecentLeaves();
    });

    // Text from the server goes into the lists below with .html(): escape it first.
    function escHtml(v) {
      return $('<div>').text(v == null ? '' : String(v)).html().replace(/"/g, '&quot;');
    }

    function loadDashboardData() {
      $.ajax({
        url: 'get_dashboard_data.php',
        type: 'GET',
        dataType: 'json',
        success: function(data) {
          console.log('Dashboard data received:', data);
          if (data.success) {
            $('#attendancePercentage').text(data.attendance_percentage + '%');
            $('#leaveBalance').text(data.leave_balance);
            if (data.leave_label) { $('#leaveBalanceLabel').text(data.leave_label); }
            $('#pendingPenalties').text(data.pending_penalties);
            $('#totalSubjects').text(data.total_subjects);
          } else {
            console.log('Dashboard data error:', data.error);
          }
        },
        error: function(xhr, status, error) {
          console.log('Error loading dashboard data:', error);
          console.log('Response:', xhr.responseText);
        }
      });
    }

    function loadRecentAttendance() {
      $.ajax({
        url: 'get_recent_attendance.php',
        type: 'GET',
        dataType: 'json',
        success: function(data) {
          console.log('Attendance data received:', data);
          if (data.success && data.attendance.length > 0) {
            let html = '';
            data.attendance.forEach(function(record) {
              html += '<div class="d-flex justify-content-between align-items-center mb-2">';
              html += '<div>';
              html += '<strong>' + escHtml(record.date) + '</strong><br>';
              html += '<small class="text-muted">' + escHtml(record.status) + '</small>';
              html += '</div>';
              html += '<span class="badge badge-' + (record.status === 'present' ? 'success' : (record.status === 'late' || record.status === 'half-day' ? 'warning' : (record.status === 'on leave' ? 'info' : 'danger'))) + '">' + escHtml(record.status) + '</span>';
              html += '</div>';
            });
            $('#recentAttendance').html(html);
          } else {
            $('#recentAttendance').html('<div class="text-center text-muted py-3">No recent attendance records</div>');
          }
        },
        error: function(xhr, status, error) {
          console.log('Error loading attendance data:', error);
          console.log('Response:', xhr.responseText);
          $('#recentAttendance').html('<div class="text-center text-muted py-3">Error loading attendance data</div>');
        }
      });
    }

    function loadRecentLeaves() {
      $.ajax({
        url: 'get_recent_leaves.php',
        type: 'GET',
        dataType: 'json',
        success: function(data) {
          console.log('Leaves data received:', data);
          if (data.success && data.leaves && data.leaves.length > 0) {
            let html = '';
            data.leaves.forEach(function(leave) {
              html += '<div class="d-flex justify-content-between align-items-center mb-2">';
              html += '<div>';
              html += '<strong>' + escHtml(leave.explanatory_note) + '</strong><br>';
              html += '<small class="text-muted">' + escHtml(leave.start_date) + ' to ' + escHtml(leave.end_date) + ' (' + escHtml(leave.category) + ')</small>';
              html += '</div>';
              html += '<span class="badge badge-' + (leave.status.toLowerCase() === 'approved' ? 'success' : (leave.status.toLowerCase() === 'pending' ? 'warning' : 'danger')) + '">' + escHtml(leave.status) + '</span>';
              html += '</div>';
            });
            $('#recentLeaves').html(html);
          } else {
            $('#recentLeaves').html('<div class="text-center text-muted py-3">No recent leave requests</div>');
          }
        },
        error: function(xhr, status, error) {
          console.log('Error loading leaves data:', error);
          console.log('Response:', xhr.responseText);
          $('#recentLeaves').html('<div class="text-center text-muted py-3">Error loading leave data</div>');
        }
      });
    }
  </script>
  <script src="../js/apps.js"></script>
</body>
</html> 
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

    .quick-action-card {
      cursor: pointer;
      transition: transform 0.2s, box-shadow 0.2s;
    }

    .quick-action-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }

    .stats-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }

    .stats-card.success {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .stats-card.warning {
      background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }

    .stats-card.info {
      background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
      color: #333;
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
</head>

<body class="vertical light">
  <div class="wrapper">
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
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= htmlspecialchars((string) $full_name, ENT_QUOTES, 'UTF-8') ?>
              </p>
              <strong>
                <?= htmlspecialchars((string) $account_type, ENT_QUOTES, 'UTF-8') ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="profile.php">Profile</a>
            <a class="dropdown-item" href="edit_profile.php">Edit Profile</a>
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
          <li class="nav-item active">
            <a class="nav-link text-primary" href="index.php">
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
          <li class="nav-item">
            <a class="nav-link" href="my_attendance.php">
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
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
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
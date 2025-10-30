<?php require('../settings.php'); ?>
<?php
// --- Super Admin Dashboard Data Queries ---
// Total Students
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM students WHERE status = 1");
    $total_students = $stmt->fetchColumn();
} catch (Exception $e) { $total_students = 0; }
// Total Teachers
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM staffs WHERE status = 1");
    $total_teachers = $stmt->fetchColumn();
} catch (Exception $e) { $total_teachers = 0; }
// Total Classes
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM classes WHERE status = 1");
    $total_classes = $stmt->fetchColumn();
} catch (Exception $e) { $total_classes = 0; }
// Total Parents
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM parents WHERE status = 1");
    $total_parents = $stmt->fetchColumn();
} catch (Exception $e) { $total_parents = 0; }
// Pending Admissions
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'pending'");
    $pending_admissions = $stmt->fetchColumn();
} catch (Exception $e) { $pending_admissions = 0; }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Dashboard - Super Admin | Rinda AMS</title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="../overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card { border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .stat-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
    .stat-card.success { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
    .stat-card.warning { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
    .stat-card.info { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
    .quick-action-card { transition: transform 0.2s, box-shadow 0.2s; cursor: pointer; }
    .quick-action-card:hover { transform: translateY(-2px); box-shadow: 0 4px 20px rgba(0,0,0,0.15); }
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
          <a class="nav-link text-muted my-2 position-relative" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>
            <?php if (isset($unread_notifications) && $unread_notifications > 0): ?>
              <span class="notification-badge"><?= $unread_notifications ?></span>
            <?php endif; ?>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php if (isset($gender) && $gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class="col-12 text-left">
              <p style="padding: 0%; margin: 0%;"><?= isset($full_name) ? $full_name : 'Super Admin'; ?></p>
              <strong><?= isset($account_type) ? $account_type : 'Super Admin'; ?></strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <!-- Replace sidebar HTML with shared include -->
    <?php include 'sidebar.php'; ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center mb-4">
              <div class="col">
                <h2 class="h4 page-title text-primary">Welcome, Super Admin! 👋</h2>
                <p class="text-muted mb-0">Here's an overview of your institution today</p>
              </div>
              <div class="col-auto">
                <span class="text-muted mr-2"><?php echo date('l, F j, Y'); ?></span>
              </div>
            </div>
            <!-- Statistics Cards -->
            <div class="row mb-4">
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-users text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-50 mb-0">Students</p>
                        <span class="h3 mb-0 text-white"><?php echo $total_students; ?></span>
                        <span class="small text-white-50">Active</span>
                      </div>
                              </div>
                  </div>
                </div>
            </div>
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card success">
                  <div class="card-body">
                  <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-user text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-50 mb-0">Teachers</p>
                        <span class="h3 mb-0 text-white"><?php echo $total_teachers; ?></span>
                        <span class="small text-white-50">Active</span>
                      </div>
                    </div>
                  </div>
                </div>
            </div>
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card info">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-home text-white mb-0"></i>
                        </span>
          </div>
                      <div class="col pr-0">
                        <p class="small text-white-50 mb-0">Classes</p>
                        <span class="h3 mb-0 text-white"><?php echo $total_classes; ?></span>
                        <span class="small text-white-50">Active</span>
            </div>
                    </div>
                    </div>
                </div>
              </div>
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card warning">
                  <div class="card-body">
              <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-users text-white mb-0"></i>
                        </span>
                    </div>
                      <div class="col pr-0">
                        <p class="small text-white-50 mb-0">Parents</p>
                        <span class="h3 mb-0 text-white"><?php echo $total_parents; ?></span>
                        <span class="small text-white-50">Active</span>
                </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- Quick Actions -->
            <div class="row mb-4">
              <div class="col-12">
                <div class="card shadow">
                  <div class="card-header">
                    <h5 class="card-title mb-0">Quick Actions</h5>
                  </div>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3" onclick="window.location.href='students.php'">
                          <i class="fe fe-users fe-32 text-primary mb-2"></i>
                          <h6>Manage Students</h6>
                          <small class="text-muted">View and edit students</small>
                        </div>
                      </div>
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3" onclick="window.location.href='subjects.php'">
                          <i class="fe fe-user fe-32 text-success mb-2"></i>
                          <h6>Manage Subjects</h6>
                          <small class="text-muted">View and edit Subjects</small>
                        </div>
                      </div>
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3" onclick="window.location.href='classes.php'">
                          <i class="fe fe-home fe-32 text-info mb-2"></i>
                          <h6>Manage Classes</h6>
                          <small class="text-muted">View and edit classes</small>
                        </div>
                      </div>
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3" onclick="window.location.href='parents.php'">
                          <i class="fe fe-users fe-32 text-warning mb-2"></i>
                          <h6>Manage Parents</h6>
                          <small class="text-muted">View and edit parents</small>
                    </div>
                </div>
                    </div>
                  </div>
                </div>
              </div>
                    </div>
            <!-- Pending Admissions -->
            <div class="row mb-4">
              <div class="col-12">
                <div class="card shadow">
                  <div class="card-header">
                    <h5 class="card-title mb-0">Pending Admissions</h5>
                </div>
                  <div class="card-body">
                    <span class="h4 text-primary"><?php echo $pending_admissions; ?></span> pending student admission(s).
                    <a href="applications.php" class="btn btn-sm btn-outline-primary ml-3">Review Applications</a>
                    </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <!-- .container-fluid -->



      <!-- Notifications modal -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5> <button type="button" class="close"
                data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span> </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">
                    <div class="col text-center"> <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer"> <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal"
                disabled>Clear All</button> </div>
          </div>
        </div>
      </div>


      <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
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
                <div class="col-6 text-center con-item">
                  <a href="../administration/" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-cpu fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Dashboard</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-user-plus fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Academics</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../lms" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-trello fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">E-Learning</p>
                  </a>
                </div>
                <div class="col-6 text-center con-item">
                  <a href="../messages" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-mail fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Messages</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../shop" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-shopping-bag fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Shop</p>
                  </a>
                </div>
                <div class="col-6 text-center con-item">
                  <a href="../hr/" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center text-white">
                      <i class="fe fe-users fe-32 align-self-center"></i>
                    </div>
                    <p class="text-secondary control-panel-text">HR</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../assessments" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-check-circle fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Assessments</p>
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
  <script src="../js/apps.js"></script>

  <script>
    //Function to display a popup message
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var iconClass = success ? 'fa fa-check-circle' : 'fa fa-times-circle';
      var icon = document.createElement('i');
      icon.className = iconClass;
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);

      setTimeout(function() {
        popup.remove();
      }, 5000);
    }

    // Check for login success session flag
    <?php if (isset($_SESSION['login_success']) && $_SESSION['login_success']): ?>
      displayPopup('Welcome back, <?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?>! You have successfully logged in.', true);
      <?php unset($_SESSION['login_success']); ?>
    <?php endif; ?>
  </script>
</body>
</html>
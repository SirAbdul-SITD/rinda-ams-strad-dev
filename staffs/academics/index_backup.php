<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require('../settings.php');
$user_id = $_SESSION['user_id'];

// --- Enhanced Dashboard Data Queries ---
$staff_id = $_SESSION['user_id'];

// My Students Count
$my_students_query = "SELECT COUNT(DISTINCT s.id) as count 
                     FROM students s
                     INNER JOIN classes c ON s.class_id = c.id OR s.2ndClass_id = c.id
                     LEFT JOIN assigned_classes a ON c.id = a.class_id
                     WHERE s.status = 1 AND a.teacher_id = :user_id";
$stmt = $pdo->prepare($my_students_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$my_students_count = $stmt->fetchColumn();

// My Subjects Count
$my_subjects_query = "SELECT COUNT(*) as count 
                     FROM subjects s 
                     INNER JOIN classes c ON s.class_id = c.id 
                     WHERE s.status = 1 AND c.status = 1 AND s.assigned = :user_id";
$stmt = $pdo->prepare($my_subjects_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$my_subjects_count = $stmt->fetchColumn();

// My Classes Count
$my_classes_query = "SELECT COUNT(*) as count FROM assigned_classes WHERE teacher_id = :user_id";
$stmt = $pdo->prepare($my_classes_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$my_classes_count = $stmt->fetchColumn();

// Today's Attendance
$today = date('Y-m-d');
$today_attendance_query = "SELECT COUNT(*) as count FROM staffs_attendance WHERE staff_id = :user_id AND date = :today";
$stmt = $pdo->prepare($today_attendance_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':today', $today);
$stmt->execute();
$today_attendance = $stmt->fetchColumn();

// This Month's Attendance
$current_month = date('Y-m');
$month_attendance_query = "SELECT COUNT(*) as total, 
                          SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
                          SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent
                          FROM staffs_attendance 
                          WHERE staff_id = :user_id AND date LIKE :month";
$stmt = $pdo->prepare($month_attendance_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':month', $current_month . '%');
$stmt->execute();
$month_attendance = $stmt->fetch(PDO::FETCH_ASSOC);

// Pending Assignments
$pending_assignments_query = "SELECT COUNT(*) as count FROM assignments WHERE teacher_id = :user_id AND due_date >= CURDATE()";
$stmt = $pdo->prepare($pending_assignments_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$pending_assignments = $stmt->fetchColumn();

// Recent Activities
$recent_activities_query = "SELECT 'student' as type, firstName, lastName, created_at 
                           FROM students 
                           WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                           UNION ALL
                           SELECT 'parent' as type, firstName, lastName, created_at 
                           FROM parents 
                           WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                           ORDER BY created_at DESC LIMIT 10";
$recent_activities = $pdo->query($recent_activities_query)->fetchAll(PDO::FETCH_ASSOC);

// Student Performance (if assessment_marks table exists)
try {
  $performance_query = "SELECT s.firstName, s.lastName, c.class, AVG(am.marks) as avg_marks
                         FROM students s
                         INNER JOIN classes c ON s.class_id = c.id
                         LEFT JOIN assigned_classes ac ON c.id = ac.class_id
                         LEFT JOIN assessment_marks am ON s.id = am.student_id
                         WHERE ac.teacher_id = :user_id AND am.marks IS NOT NULL
                         GROUP BY s.id
                         ORDER BY avg_marks DESC
                         LIMIT 5";
  $stmt = $pdo->prepare($performance_query);
  $stmt->bindParam(':user_id', $user_id);
  $stmt->execute();
  $top_performers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $top_performers = [];
}

// Attendance Trend (Last 7 days)
$attendance_trend_query = "SELECT date, status 
                          FROM staffs_attendance 
                          WHERE staff_id = :user_id 
                          AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                          ORDER BY date";
$stmt = $pdo->prepare($attendance_trend_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$attendance_trend = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent Leave Requests
$leave_requests_query = "SELECT * FROM leave_applications 
                        WHERE staff_id = :user_id 
                        ORDER BY created_at DESC LIMIT 5";
$stmt = $pdo->prepare($leave_requests_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$recent_leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Notifications Count
$notifications_query = "SELECT COUNT(*) as count FROM messages 
                       WHERE recipient_id = :user_id AND read_status = 0";
$stmt = $pdo->prepare($notifications_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$unread_notifications = $stmt->fetchColumn();

// --- End Enhanced Dashboard Data Queries ---
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="favicon.ico">
  <title>Teacher Dashboard - Rinda AMS</title>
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
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .card {
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .card-header {
      border-radius: 12px 12px 0 0 !important;
    }

    .quick-action-card {
      transition: transform 0.2s, box-shadow 0.2s;
      cursor: pointer;
    }

    .quick-action-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    }

    .stat-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }

    .stat-card.success {
      background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    }

    .stat-card.warning {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }

    .stat-card.info {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .notification-badge {
      position: absolute;
      top: -5px;
      right: -5px;
      background: #dc3545;
      color: white;
      border-radius: 50%;
      width: 20px;
      height: 20px;
      font-size: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .activity-item {
      padding: 10px 0;
      border-bottom: 1px solid #f0f0f0;
    }

    .activity-item:last-child {
      border-bottom: none;
    }

    .activity-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
    }

    .activity-icon.student {
      background: #007bff;
    }

    .activity-icon.parent {
      background: #28a745;
    }

    .activity-icon.assignment {
      background: #ffc107;
    }

    .activity-icon.attendance {
      background: #17a2b8;
    }

    .progress-ring {
      transform: rotate(-90deg);
    }

    .progress-ring-circle {
      stroke-dasharray: 283;
      stroke-dashoffset: 283;
      transition: stroke-dashoffset 0.35s;
    }

    .attendance-status {
      padding: 4px 8px;
      border-radius: 12px;
      font-size: 11px;
      font-weight: 500;
    }

    .status-present {
      background: #d4edda;
      color: #155724;
    }

    .status-absent {
      background: #f8d7da;
      color: #721c24;
    }

    .status-late {
      background: #fff3cd;
      color: #856404;
    }

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 15px 25px;
      border-radius: 8px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.9);
      color: #fff;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    }

    .popup.success {
      background-color: #28a745;
    }

    .popup.error {
      background-color: #dc3545;
    }

    .popup i {
      margin-right: 8px;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
      }
    }

    @media (min-width: 768px) {
      .mobile {
        display: none;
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
          <a class="nav-link text-muted my-2 position-relative" href="./#" data-toggle="modal"
            data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>
            <?php if ($unread_notifications > 0): ?>
              <span class="notification-badge"><?= $unread_notifications ?></span>
            <?php endif; ?>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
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
              <p style="padding: 0%; margin: 0%;"><?= $full_name; ?></p>
              <strong><?= $account_type; ?></strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="profile.php">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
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
        <div class="w-100 mb-4 d-flex">
          <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
            <span class="avatar avatar-sm mt-2">
              <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
        </div>

        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Dashboard</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item active">
            <a class="nav-link text-primary" href="#">
              <i class="fe fe-codesandbox fe-16"></i>
              <span class="ml-3 item-text">Dashboard</span>
            </a>
          </li>
        </ul>

        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Academics</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="students.php">
              <i class="fe fe-users fe-16"></i>
              <span class="ml-3 item-text">My Students</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="subjects.php">
              <i class="fe fe-server fe-16"></i>
              <span class="ml-3 item-text">My Subjects</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="classes.php">
              <i class="fe fe-home fe-16"></i>
              <span class="ml-3 item-text">My Classes</span>
            </a>
          </li>
        </ul>

        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Personal</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="my_attendance.php">
              <i class="fe fe-calendar fe-16"></i>
              <span class="ml-3 item-text">My Attendance</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="assignments.php">
              <i class="fe fe-edit fe-16"></i>
              <span class="ml-3 item-text">Assignments</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="materials.php">
              <i class="fe fe-file-text fe-16"></i>
              <span class="ml-3 item-text">Materials</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="penalties.php">
              <i class="fe fe-alert-triangle fe-16"></i>
              <span class="ml-3 item-text">Penalties</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="request_leave.php">
              <i class="fe fe-clock fe-16"></i>
              <span class="ml-3 item-text">Request Leave</span>
            </a>
          </li>
        </ul>

        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Learning</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="courses.php">
              <i class="fe fe-book fe-16"></i>
              <span class="ml-3 item-text">Courses</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="curriculum.php">
              <i class="fe fe-layers fe-16"></i>
              <span class="ml-3 item-text">Curriculum</span>
            </a>
          </li>
        </ul>

        <p class="text-muted nav-heading mt-4 mb-1">
          <span>General</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="all-students.php">
              <i class="fe fe-users fe-16"></i>
              <span class="ml-3 item-text">All Students</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="all-subjects.php">
              <i class="fe fe-server fe-16"></i>
              <span class="ml-3 item-text">All Subjects</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="all-classes.php">
              <i class="fe fe-home fe-16"></i>
              <span class="ml-3 item-text">All Classes</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="profile.php">
              <i class="fe fe-user fe-16"></i>
              <span class="ml-3 item-text">My Profile</span>
            </a>
          </li>
        </ul>

        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Extra</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="disable-student.php">
              <i class="fe fe-slash fe-16"></i>
              <span class="ml-3 item-text">Disable Students</span>
            </a>
          </li>
        </ul>
      </nav>
    </aside>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <!-- Welcome Section -->
            <div class="row align-items-center mb-4">
              <div class="col">
                <h2 class="h4 page-title text-primary">
                  Welcome back, <?php
                  if ($gender == 'Male') {
                    echo 'Ustadhz';
                  } elseif ($gender == 'Female') {
                    echo 'Mrs';
                  }
                  ?> <?= $full_name; ?>! 👋
                </h2>
                <p class="text-muted mb-0">Here's what's happening in your classes today</p>
              </div>
              <div class="col-auto">
                <div class="d-flex align-items-center">
                  <span class="text-muted mr-2"><?= date('l, F j, Y') ?></span>
                  <div class="badge badge-success"><?= $today_attendance > 0 ? 'Present' : 'Not Marked' ?></div>
                </div>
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
                        <p class="small text-white-50 mb-0">My Students</p>
                        <span class="h3 mb-0 text-white"><?= $my_students_count ?></span>
                        <span class="small text-white-50">Active Students</span>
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
                          <i class="fe fe-16 fe-book text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-50 mb-0">My Subjects</p>
                        <span class="h3 mb-0 text-white"><?= $my_subjects_count ?></span>
                        <span class="small text-white-50">Teaching</span>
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
                        <p class="small text-white-50 mb-0">My Classes</p>
                        <span class="h3 mb-0 text-white"><?= $my_classes_count ?></span>
                        <span class="small text-white-50">Assigned</span>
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
                          <i class="fe fe-16 fe-edit text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-50 mb-0">Pending Tasks</p>
                        <span class="h3 mb-0 text-white"><?= $pending_assignments ?></span>
                        <span class="small text-white-50">Assignments</span>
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
                        <div class="quick-action-card card border-0 bg-light text-center p-3"
                          onclick="window.location.href='attendance.php'">
                          <i class="fe fe-calendar fe-32 text-primary mb-2"></i>
                          <h6>Mark Attendance</h6>
                          <small class="text-muted">Record student attendance</small>
                        </div>
                      </div>
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3"
                          onclick="window.location.href='assignments.php'">
                          <i class="fe fe-edit fe-32 text-success mb-2"></i>
                          <h6>Create Assignment</h6>
                          <small class="text-muted">Add new assignments</small>
                        </div>
                      </div>
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3"
                          onclick="window.location.href='materials.php'">
                          <i class="fe fe-file-text fe-32 text-info mb-2"></i>
                          <h6>Upload Materials</h6>
                          <small class="text-muted">Share learning resources</small>
                        </div>
                      </div>
                      <div class="col-md-3 col-sm-6 mb-3">
                        <div class="quick-action-card card border-0 bg-light text-center p-3"
                          onclick="window.location.href='request_leave.php'">
                          <i class="fe fe-clock fe-32 text-warning mb-2"></i>
                          <h6>Request Leave</h6>
                          <small class="text-muted">Submit leave application</small>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Main Content Row -->
            <div class="row">
              <!-- Charts and Analytics -->
              <div class="col-lg-8">
                <div class="row">
                  <!-- Attendance Chart -->
                  <div class="col-12 mb-4">
                    <div class="card shadow">
                      <div class="card-header">
                        <h5 class="card-title mb-0">My Attendance This Month</h5>
                      </div>
                      <div class="card-body">
                        <div class="row align-items-center">
                          <div class="col-md-4 text-center">
                            <div class="position-relative d-inline-block">
                              <svg width="120" height="120" class="progress-ring">
                                <circle cx="60" cy="60" r="45" stroke="#e9ecef" stroke-width="8" fill="transparent" />
                                <circle cx="60" cy="60" r="45" stroke="#007bff" stroke-width="8" fill="transparent"
                                  class="progress-ring-circle"
                                  stroke-dashoffset="<?= 283 - (283 * ($month_attendance['present'] / max($month_attendance['total'], 1))) ?>" />
                              </svg>
                              <div class="position-absolute"
                                style="top: 50%; left: 50%; transform: translate(-50%, -50%);">
                                <h4 class="mb-0">
                                  <?= round(($month_attendance['present'] / max($month_attendance['total'], 1)) * 100) ?>%
                                </h4>
                                <small class="text-muted">Present</small>
                              </div>
                            </div>
                          </div>
                          <div class="col-md-8">
                            <div class="row text-center">
                              <div class="col-4">
                                <h5 class="text-success"><?= $month_attendance['present'] ?></h5>
                                <small class="text-muted">Present</small>
                              </div>
                              <div class="col-4">
                                <h5 class="text-danger"><?= $month_attendance['absent'] ?></h5>
                                <small class="text-muted">Absent</small>
                              </div>
                              <div class="col-4">
                                <h5 class="text-primary"><?= $month_attendance['total'] ?></h5>
                                <small class="text-muted">Total Days</small>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Recent Activities -->
                  <div class="col-12">
                    <div class="card shadow">
                      <div class="card-header">
                        <h5 class="card-title mb-0">Recent Activities</h5>
                      </div>
                      <div class="card-body">
                        <?php if (empty($recent_activities)): ?>
                          <div class="text-center text-muted py-4">
                            <i class="fe fe-activity fe-48"></i>
                            <p class="mt-2">No recent activities</p>
                          </div>
                        <?php else: ?>
                          <?php foreach ($recent_activities as $activity): ?>
                            <div class="activity-item">
                              <div class="d-flex align-items-center">
                                <div class="activity-icon <?= $activity['type'] ?> mr-3">
                                  <i class="fe fe-<?= $activity['type'] == 'student' ? 'user' : 'users' ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                  <h6 class="mb-1">
                                    <?= htmlspecialchars($activity['firstName'] . ' ' . $activity['lastName']) ?></h6>
                                  <small class="text-muted">New <?= $activity['type'] ?> registered</small>
                                </div>
                                <small class="text-muted"><?= date('M j', strtotime($activity['created_at'])) ?></small>
                              </div>
                            </div>
                          <?php endforeach; ?>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Sidebar Widgets -->
              <div class="col-lg-4">
                <!-- Top Performers -->
                <?php if (!empty($top_performers)): ?>
                  <div class="card shadow mb-4">
                    <div class="card-header">
                      <h5 class="card-title mb-0">Top Performers</h5>
                    </div>
                    <div class="card-body">
                      <?php foreach ($top_performers as $index => $student): ?>
                        <div class="d-flex align-items-center mb-3">
                          <div class="avatar avatar-sm mr-3">
                            <span class="avatar-title bg-primary rounded-circle">
                              <?= strtoupper(substr($student['firstName'], 0, 1)) ?>
                            </span>
                          </div>
                          <div class="flex-grow-1">
                            <h6 class="mb-1"><?= htmlspecialchars($student['firstName'] . ' ' . $student['lastName']) ?>
                            </h6>
                            <small class="text-muted"><?= htmlspecialchars($student['class']) ?></small>
                          </div>
                          <div class="text-right">
                            <h6 class="mb-1 text-success"><?= number_format($student['avg_marks'], 1) ?>%</h6>
                            <small class="text-muted">Average</small>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endif; ?>

                <!-- Recent Leave Requests -->
                <?php if (!empty($recent_leaves)): ?>
                  <div class="card shadow mb-4">
                    <div class="card-header">
                      <h5 class="card-title mb-0">Recent Leave Requests</h5>
                    </div>
                    <div class="card-body">
                      <?php foreach ($recent_leaves as $leave): ?>
                        <div class="d-flex align-items-center mb-3">
                          <div class="flex-grow-1">
                            <h6 class="mb-1"><?= ucfirst($leave['leave_type']) ?> Leave</h6>
                            <small class="text-muted">
                              <?= date('M j', strtotime($leave['start_date'])) ?> -
                              <?= date('M j', strtotime($leave['end_date'])) ?>
                            </small>
                          </div>
                          <span
                            class="badge badge-<?= $leave['status'] == 'approved' ? 'success' : ($leave['status'] == 'pending' ? 'warning' : 'danger') ?>">
                            <?= ucfirst($leave['status']) ?>
                          </span>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endif; ?>

                <!-- Quick Stats -->
                <div class="card shadow">
                  <div class="card-header">
                    <h5 class="card-title mb-0">Quick Stats</h5>
                  </div>
                  <div class="card-body">
                    <div class="row text-center">
                      <div class="col-6 mb-3">
                        <h4 class="text-primary"><?= $my_students_count ?></h4>
                        <small class="text-muted">Students</small>
                      </div>
                      <div class="col-6 mb-3">
                        <h4 class="text-success"><?= $my_subjects_count ?></h4>
                        <small class="text-muted">Subjects</small>
                      </div>
                      <div class="col-6 mb-3">
                        <h4 class="text-info"><?= $my_classes_count ?></h4>
                        <small class="text-muted">Classes</small>
                      </div>
                      <div class="col-6 mb-3">
                        <h4 class="text-warning"><?= $pending_assignments ?></h4>
                        <small class="text-muted">Pending</small>
                      </div>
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

  <!-- Notifications modal -->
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
                <div class="col text-center">
                  <small><strong>You're well up to date</strong></small>
                  <div class="my-0 text-muted small">No new notifications</div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Control Panel Modal -->
  <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="defaultModalLabel">Quick Access</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body px-5">
          <div class="row align-items-center">
            <div class="col-6 text-center mb-3">
              <a href="students.php" style="text-decoration: none;">
                <div class="squircle bg-primary justify-content-center">
                  <i class="fe fe-users fe-32 align-self-center text-white"></i>
                </div>
                <p class="text-primary">My Students</p>
              </a>
            </div>
            <div class="col-6 text-center mb-3">
              <a href="assignments.php" style="text-decoration: none;">
                <div class="squircle bg-success justify-content-center">
                  <i class="fe fe-edit fe-32 align-self-center text-white"></i>
                </div>
                <p class="text-success">Assignments</p>
              </a>
            </div>
            <div class="col-6 text-center mb-3">
              <a href="attendance.php" style="text-decoration: none;">
                <div class="squircle bg-info justify-content-center">
                  <i class="fe fe-calendar fe-32 align-self-center text-white"></i>
                </div>
                <p class="text-info">Attendance</p>
              </a>
            </div>
            <div class="col-6 text-center mb-3">
              <a href="materials.php" style="text-decoration: none;">
                <div class="squircle bg-warning justify-content-center">
                  <i class="fe fe-file-text fe-32 align-self-center text-white"></i>
                </div>
                <p class="text-warning">Materials</p>
              </a>
            </div>
            <div class="col-6 text-center mb-3">
              <a href="curriculum.php" style="text-decoration: none;">
                <div class="squircle bg-secondary justify-content-center">
                  <i class="fe fe-book-open fe-32 align-self-center text-white"></i>
                </div>
                <p class="text-secondary">Curriculum</p>
              </a>
            </div>
            <div class="col-6 text-center mb-3">
              <a href="profile.php" style="text-decoration: none;">
                <div class="squircle bg-dark justify-content-center">
                  <i class="fe fe-user fe-32 align-self-center text-white"></i>
                </div>
                <p class="text-dark">Profile</p>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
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
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>

  <script>
    $(document).ready(function () {
      // Auto-refresh dashboard data every 5 minutes
      setInterval(function () {
        refreshDashboardData();
      }, 300000);

      // Initialize tooltips
      $('[data-toggle="tooltip"]').tooltip();

      // Smooth scrolling for quick action cards
      $('.quick-action-card').on('click', function () {
        $(this).addClass('active');
        setTimeout(() => {
          $(this).removeClass('active');
        }, 200);
      });

      // Display popup notification function
      window.displayPopup = function (message, success) {
        var popup = $('<div class="popup ' + (success ? 'success' : 'error') + '"><i class="fe ' + (success ? 'fe-check-circle' : 'fe-alert-circle') + '"></i><span>' + message + '</span></div>');
        $('body').append(popup);
        setTimeout(function () {
          popup.fadeOut(500, function () {
            $(this).remove();
          });
        }, 5000);
      };

      // Refresh dashboard data via AJAX
      function refreshDashboardData() {
        $.ajax({
          url: 'get_dashboard_data.php',
          type: 'GET',
          dataType: 'json',
          success: function (data) {
            // Update statistics
            $('.stat-card .h3').each(function (index) {
              var values = [data.my_students, data.my_subjects, data.my_classes, data.pending_assignments];
              if (values[index] !== undefined) {
                $(this).text(values[index]);
              }
            });

            // Update notification badge
            if (data.unread_notifications > 0) {
              $('.notification-badge').text(data.unread_notifications).show();
            } else {
              $('.notification-badge').hide();
            }
          },
          error: function () {
            console.log('Failed to refresh dashboard data');
          }
        });
      }

      // Initialize charts if needed
      if (typeof Chart !== 'undefined') {
        // Add any chart initialization here
      }
    });
  </script>

  <script src="../js/apps.js"></script>

  <!-- Global site tag (gtag.js) - Google Analytics -->

  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', 'UA-56159088-1');
  </script>
</body>

</html>
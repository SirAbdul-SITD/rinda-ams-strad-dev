<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../settings.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) { 
    die('Error: User not logged in. Please log in first.');
}

$admin_id = $_SESSION['user_id'];

// Verify database connection
if (!isset($pdo)) {
    die('Error: Database connection failed');
}

try {
    // Fetch admin details
    $stmt = $pdo->prepare('SELECT first_name, last_name, email, number, address, gender, photo, type, status FROM admin WHERE id = ?');
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        // Log the error for debugging
        error_log("Admin not found with ID: " . $admin_id);
        
        // Check if user exists in staff table as fallback
        $stmt = $pdo->prepare('SELECT first_name, last_name, email, number, address, gender, profile_image as photo, type, status FROM staffs WHERE id = ? LIMIT 1');
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$admin) {
            // If no user found in either table, redirect to login
            session_destroy();
            header('Location: ../login.php?error=session_expired');
            exit();
        }
    }

    // Set profile image with fallback
    $profile_img = '../../uploads/staff-profiles/' . (!empty($admin['gender']) && $admin['gender'] === 'Female' ? '2.jpeg' : '1.jpeg');
    if (!empty($admin['photo']) && file_exists('../../uploads/staff-profiles/' . $admin['photo'])) {
        $profile_img = '../../uploads/staff-profiles/' . $admin['photo'];
    } elseif (file_exists('../../uploads/staff-profiles/' . $admin_id . '.jpeg')) {
        $profile_img = '../../uploads/staff-profiles/' . $admin_id . '.jpeg';
    }
    
    // Initialize empty arrays for work experience and education
    $work_experience = [];
    $education = [];
    
    // Try to fetch work experience and education from database if tables exist
    try {
        // Check if work_experience table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'work_experience'");
        if ($stmt->rowCount() > 0) {
            $work_experience = $pdo->prepare('SELECT * FROM work_experience WHERE user_id = ? AND user_type = ? ORDER BY start_date DESC');
            $work_experience->execute([$admin_id, 'admin']);
            $work_experience = $work_experience->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Check if education table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'education'");
        if ($stmt->rowCount() > 0) {
            $education = $pdo->prepare('SELECT * FROM education WHERE user_id = ? AND user_type = ? ORDER BY start_date DESC');
            $education->execute([$admin_id, 'admin']);
            $education = $education->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        // Silently log the error but don't break the page
        error_log('Error fetching work experience or education: ' . $e->getMessage());
    }
    
    $full_name = $admin['first_name'] . ' ' . $admin['last_name'];
    $account_type = ucfirst($admin['type']);
    $gender = !empty($admin['gender']) ? $admin['gender'] : 'Male'; // Default to Male if not set
    $role = !empty($admin['type']) ? ucfirst($admin['type']) : 'Administrator';
    $status_text = !empty($admin['status']) ? ($admin['status'] == 1 ? 'Active' : 'Inactive') : 'Inactive';

} catch (PDOException $e) {
    die('Database Error: ' . $e->getMessage());
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.2, maximum-scale=2.0, user-scalable=yes">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../logo.jpg">
  <title>Admin Profile - Rinda AMS</title>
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
    :root {
      --primary-color: #4e73df;
      --secondary-color: #858796;
      --success-color: #1cc88a;
      --info-color: #36b9cc;
      --warning-color: #f6c23e;
      --danger-color: #e74a3b;
    }

    body {
      font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    }
    
    .card {
      border-radius: 12px;
      box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
      margin-bottom: 1.5rem;
    }
    
    .card-header {
      background-color: #f8f9fc;
      border-bottom: 1px solid #e3e6f0;
      padding: 1rem 1.25rem;
    }
    
    .card-title {
      color: #4e73df;
      font-weight: 600;
      margin-bottom: 0;
    }
    <style>
        /* Scroll to top button */
        .scroll-to-top {
          position: fixed;
          right: 1rem;
          bottom: 1rem;
          display: none;
          width: 2.75rem;
          height: 2.75rem;
          text-align: center;
          color: #fff;
          background: rgba(90, 92, 105, 0.5);
          line-height: 2.75rem;
          border-radius: 50%;
          z-index: 99;
          transition: all 0.3s;
        }
        
        .scroll-to-top:hover {
          background: #5a5c69;
          color: #fff;
          text-decoration: none;
        }
        
        .scroll-to-top i {
          font-weight: 800;
        }
        
        :root {
            --primary: #4e73df;
            --secondary: #858796;
            --success: #1cc88a;
            --info: #36b9cc;
            --warning: #f6c23e;
            --danger: #e74a3b;
            --light: #f8f9fc;
            --dark: #5a5c69;
        }
        
        body {
            background-color: #f8f9fc;
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--primary) 0%, #224abe 100%);
            color: white;
            width: 14rem;
            position: fixed;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1rem;
            margin: 0.2rem 0;
            border-radius: 0.35rem;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .topbar {
            height: 4.375rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            background-color: white;
        }
        
        .card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            padding: 1rem 1.25rem;
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary), #224abe);
            color: white;
            padding: 2rem 0;
            margin: -1.5rem -1.5rem 2rem -1.5rem;
            border-radius: 0.35rem 0.35rem 0 0;
        }
        
        .profile-img {
            width: 10rem;
            height: 10rem;
            border: 0.5rem solid rgba(255, 255, 255, 0.2);
        }
        
        .nav-pills .nav-link {
            color: var(--dark);
            border-radius: 0.35rem;
            padding: 0.75rem 1.5rem;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .nav-pills .nav-link.active, .nav-pills .show > .nav-link {
            background-color: var(--primary);
            color: white;
        }
        
        .info-item {
            margin-bottom: 1.5rem;
        }
        
        .info-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            color: var(--secondary);
            margin-bottom: 0.25rem;
            font-weight: 600;
        }
        
        .info-value {
            font-size: 1.1rem;
            color: var(--dark);
            font-weight: 500;
        }
        
        .progress {
            height: 0.5rem;
            border-radius: 0.25rem;
        }
        
        .progress-bar {
            background-color: var(--primary);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -14rem;
            }
            .sidebar.toggled {
                margin-left: 0;
            }
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
      <!-- .profile-section { padding: 16px; }
    } -->
  </style>
</head>
<body class="vertical light">
  <div class="wrapper">
    <!-- Top Navigation -->
      <!-- Top Navigation -->
      <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <form class="form-inline mr-auto searchform text-muted">
        <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search" placeholder="Type something..." aria-label="Search">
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
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <img src="<?= $profile_img ?>" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class="col-12 text-left">
              <p style="padding: 0%; margin: 0%;"><?= $full_name; ?></p>
              <strong><?= $account_type; ?></strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item text-muted" href="#">Profile</a>
            <a class="dropdown-item text-muted" href="#">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    
    <!-- Sidebar -->
    <?php
if (!isset($activePage)) $activePage = 'settings';
?>
<aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
  <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
    <i class="fe fe-x"><span class="sr-only"></span></i>
  </a>
  <nav class="vertnav navbar navbar-light">
    <div class="w-100 mb-4 d-flex">
      <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="dashboard.php">
        <span class="avatar avatar-sm mt-2">
          <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
        </span>
      </a>
    </div>
    <p class="text-muted nav-heading mt-4 mb-1"><span>Dashboard</span></p>
    <ul class="navbar-nav flex-fill w-100 mb-2">
      <li class="nav-item<?php if ($activePage == 'profile') echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'profile') echo ' text-primary'; ?>" href="../profile/index.php">
          <i class="fe fe-user fe-16"></i>
          <span class="ml-3 item-text">Profile</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'update_profile') echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'update_profile') echo ' text-primary'; ?>" href="../profile/update_profile.php">
          <i class="fe fe-edit fe-16"></i>
          <span class="ml-3 item-text">Update Profile</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'change_password') echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'change_password') echo ' text-primary'; ?>" href="../profile/change_password.php">
          <i class="fe fe-lock fe-16"></i>
          <span class="ml-3 item-text">Change Password</span>
        </a>
      </li>
      <li class="nav-item<?php if ($activePage == 'settings') echo ' active'; ?>">
        <a class="nav-link<?php if ($activePage == 'settings') echo ' text-primary'; ?>" href="../settings">
          <i class="fe fe-settings fe-16"></i>
          <span class="ml-3 item-text">Settings</span>
        </a>
      </li>
    </ul>
  </nav>
</aside> 

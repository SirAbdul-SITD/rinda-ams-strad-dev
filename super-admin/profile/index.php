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
        /* Ensure main content is not hidden under the fixed sidebar */
        .main-content {
            margin-left: 14rem; /* same as sidebar width */
            padding: 1.5rem 1rem;
        }
        /* When sidebar is toggled/collapsed, allow content to expand */
        body.sidebar-toggled .main-content {
            margin-left: 0;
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
    $activePage = 'profile';
    include 'sidebar.php'; 
    ?>
    
    <!-- Main Content -->
    <main role="main" class="main-content">
      <div class="profile-container" style="max-width: 1200px; margin: auto; background: #f9f9f9; padding: 30px; border-radius: 8px; font-size: 1.1em;">
        <div style="display: flex; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 20px;">
            <img src="<?= $profile_img ?>" alt="Profile" style="width: 100px; height: 100px; border-radius: 6px; object-fit: cover; border: 3px solid #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.1);" 
                 onerror="this.onerror=null; this.src='/strad/assets/img/avatar/avatar-1.png'">
            <div style="margin-left: 15px;">
                <h2 style="margin: 0; font-size: 2em;"><?= !empty($full_name) ? $full_name : 'Super Admin' ?></h2>
                <p><strong>Role:</strong> <?= $role ?></p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
            <div>
                <p style="font-size: 1.1em; margin-bottom: 15px;"><strong style="font-size: 1.1em;">Name:</strong> <?= !empty($full_name) ? $full_name : 'Not set' ?></p>
                <p><strong>Email Address:</strong> <?= !empty($admin['email']) ? htmlspecialchars($admin['email'], ENT_QUOTES, 'UTF-8') : 'Not set' ?></p>
                <p><strong>Phone Number:</strong> <?= !empty($admin['number']) ? htmlspecialchars($admin['number'], ENT_QUOTES, 'UTF-8') : 'Not set' ?></p>
                <p><strong>Location:</strong> <?= !empty($admin['address']) ? htmlspecialchars($admin['address'], ENT_QUOTES, 'UTF-8') : 'Not set' ?></p>
            </div>
            <div>
                <p><strong>Gender:</strong> <?= $gender ?></p>
                <p><strong>Role:</strong> <?= $role ?></p>
                <p><strong>Account Status:</strong> <?= $status_text ?></p>
            </div>
        </div>
      </div>
    </main>
    
   <?php include 'lms-footer.php'; ?>
  
  <!-- Core JS -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/perfect-scrollbar.min.js"></script>
  <script src="../js/apps.js"></script>
  <script src="../js/custom.js"></script>
  
  <!-- Page Level JS -->
  <script src="../js/chart.js"></script>
  
  <script>
    $(document).ready(function() {
      // Initialize perfect scrollbar
      const ps = new PerfectScrollbar('.sidebar');
      
      // Add active class to current nav item
      var path = window.location.pathname;
      var page = path.split("/").pop();
      
      $('.nav-item a').each(function() {
        var href = $(this).attr('href');
        if (page === '' || page === 'index.php') {
          if (href === 'index.php') {
            $(this).addClass('active');
          }
        } else if (href.indexOf(page) !== -1) {
          $(this).addClass('active');
          $(this).closest('.nav-item').addClass('active');
        }
      });
      
      // Toggle the side navigation
      $('.collapseSidebar').on('click', function(e) {
        e.preventDefault();
        $('body').toggleClass('sidebar-toggled');
        $('.sidebar-left').toggleClass('collapsed');
      });
      
      // Initialize tooltips
      $('[data-toggle="tooltip"]').tooltip();
      
      // Initialize popovers
      $('[data-toggle="popover"]').popover();
    });
  </script>

    
</body>
</html>
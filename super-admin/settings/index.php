<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../settings.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) { 
    header('Location: ../login.php');
    exit();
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
        // Check if user exists in staff table as fallback
        $stmt = $pdo->prepare('SELECT first_name, last_name, email, number, address, gender, profile_image as photo, type, status FROM staffs WHERE id = ? LIMIT 1');
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$admin) {
            throw new Exception('User not found in admin or staff tables');
        }
    }
    
    // Initialize settings array with default values
    $settings = [];
    
    // Load general settings from database
    try {
        // Check if general_settings table exists
        $general_settings_exists = $pdo->query("SHOW TABLES LIKE 'general_settings'")->rowCount() > 0;
        
        if ($general_settings_exists) {
            $stmt = $pdo->query('SELECT * FROM general_settings LIMIT 1');
            $general_settings = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($general_settings) {
                $settings = array_merge($settings, $general_settings);
            }
        }
        
        // Load email settings if email_settings table exists
        $email_settings_exists = $pdo->query("SHOW TABLES LIKE 'email_settings'")->rowCount() > 0;
        
        if ($email_settings_exists) {
            $stmt = $pdo->query('SELECT * FROM email_settings LIMIT 1');
            $email_settings = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($email_settings) {
                $settings = array_merge($settings, $email_settings);
            }
        }
        
    } catch (PDOException $e) {
        error_log('Error loading settings: ' . $e->getMessage());
    }
    
    // Generate CSRF token if not exists
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $_SESSION['error_message'] = 'Invalid CSRF token. Please try again.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
        try {
            $pdo->beginTransaction();
            
            // Update general settings if table exists
            $general_settings_exists = $pdo->query("SHOW TABLES LIKE 'general_settings'")->rowCount() > 0;
            
            if ($general_settings_exists) {
                // Prepare the update query for general settings
                $update_fields = [
                    'school_name' => $_POST['school_name'] ?? '',
                    'address' => $_POST['address'] ?? '',
                    'email' => $_POST['email'] ?? '',
                    'contact_phone' => $_POST['contact_phone'] ?? '',
                    'website' => $_POST['website'] ?? '',
                    'timezone' => $_POST['timezone'] ?? 'UTC',
                    'date_format' => $_POST['date_format'] ?? 'Y-m-d',
                    'time_format' => $_POST['time_format'] ?? 'H:i:s',
                    'items_per_page' => (int)($_POST['items_per_page'] ?? 10),
                    'maintenance_mode' => isset($_POST['maintenance_mode']) ? 1 : 0,
                    'maintenance_message' => $_POST['maintenance_message'] ?? '',
                    'default_language' => $_POST['default_language'] ?? 'en',
                    'registration_enabled' => isset($_POST['registration_enabled']) ? 1 : 0,
                    'terms_conditions' => $_POST['terms_conditions'] ?? '',
                    'privacy_policy' => $_POST['privacy_policy'] ?? '',
                    'google_analytics_id' => $_POST['google_analytics_id'] ?? '',
                    'facebook_pixel_id' => $_POST['facebook_pixel_id'] ?? '',
                    'recaptcha_site_key' => $_POST['recaptcha_site_key'] ?? '',
                    'recaptcha_secret_key' => $_POST['recaptcha_secret_key'] ?? '',
                    'currency' => $_POST['currency'] ?? 'USD',
                    'currency_symbol' => $_POST['currency_symbol'] ?? '$',
                    'tax_rate' => (float)($_POST['tax_rate'] ?? 0.00),
                    'invoice_prefix' => $_POST['invoice_prefix'] ?? 'INV-',
                    'smtp_host' => $_POST['smtp_host'] ?? '',
                    'smtp_port' => (int)($_POST['smtp_port'] ?? 587),
                    'smtp_username' => $_POST['smtp_username'] ?? '',
                    'smtp_encryption' => $_POST['smtp_encryption'] ?? 'tls',
                    'smtp_test_email' => $_POST['smtp_test_email'] ?? '',
                    'contact_email' => $_POST['contact_email'] ?? ''
                ];
                
                // Only update password if provided
                if (!empty($_POST['smtp_password'])) {
                    $update_fields['smtp_password'] = $_POST['smtp_password'];
                }

                // Build the update query
                $set_parts = [];
                $params = [];
                
                foreach ($update_fields as $field => $value) {
                    $set_parts[] = "$field = ?";
                    $params[] = $value;
                }
                
                $params[] = 1; // For WHERE id = 1
                
                $sql = "UPDATE general_settings SET " . implode(', ', $set_parts) . " WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }
            
            // Update email settings if table exists
            $email_settings_exists = $pdo->query("SHOW TABLES LIKE 'email_settings'")->rowCount() > 0;
            
            if ($email_settings_exists) {
                // Check if we should update the password
                $password_sql = '';
                $params = [
                    $_POST['mail_host'] ?? '',
                    $_POST['mail_port'] ?? '587',
                    $_POST['mail_username'] ?? '',
                    $_POST['mail_encryption'] ?? 'tls',
                    $_POST['mail_from_address'] ?? '',
                    $_POST['mail_from_name'] ?? 'STRAD'
                ];
                
                // Only update password if provided
                if (!empty($_POST['mail_password'])) {
                    $password_sql = ', mail_password = ?';
                    $params[] = $_POST['mail_password'];
                }
                
                $params[] = 1; // For WHERE id = 1
                
                $stmt = $pdo->prepare("UPDATE email_settings SET 
                    mail_host = ?, 
                    mail_port = ?, 
                    mail_username = ?,
                    mail_encryption = ?,
                    mail_from_address = ?,
                    mail_from_name = ?
                    $password_sql
                    WHERE id = ?");
                
                $stmt->execute($params);
            }
            
            // Handle file uploads
            $upload_dir = __DIR__ . '/../../uploads/settings/';
            if (!file_exists($upload_dir)) {
                if (!@mkdir($upload_dir, 0755, true) && !is_dir($upload_dir)) {
                    throw new RuntimeException(sprintf('Directory "%s" was not created', $upload_dir));
                }
            }
            
            // Check if directory is writable
            if (!is_writable($upload_dir)) {
                throw new RuntimeException(sprintf('Directory "%s" is not writable', $upload_dir));
            }
            
            // Handle site logo upload
            if (!empty($_FILES['site_logo']['name'])) {
                $logo_name = 'logo_' . time() . '_' . basename($_FILES['site_logo']['name']);
                $logo_path = $upload_dir . $logo_name;
                
                if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $logo_path)) {
                    $stmt->execute(['site_logo', $logo_path]);
                }
            } elseif (!empty($settings['site_logo'])) {
                // Keep existing logo if not changed
                $stmt->execute(['site_logo', $settings['site_logo']]);
            }
            
            // Handle favicon upload
            if (!empty($_FILES['site_favicon']['name'])) {
                $favicon_name = 'favicon_' . time() . '_' . basename($_FILES['site_favicon']['name']);
                $favicon_path = $upload_dir . $favicon_name;
                
                if (move_uploaded_file($_FILES['site_favicon']['tmp_name'], $favicon_path)) {
                    $stmt->execute(['site_favicon', $favicon_path]);
                }
            } elseif (!empty($settings['site_favicon'])) {
                // Keep existing favicon if not changed
                $stmt->execute(['site_favicon', $settings['site_favicon']]);
            }
            
            $pdo->commit();
            $_SESSION['success_message'] = 'Settings saved successfully!';
            
            // Refresh the page to show updated settings
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['error_message'] = 'Error saving settings: ' . $e->getMessage();
        }
    }
    
    // Initialize empty arrays for work experience and education
    $work_experience = [];
    $education = [];
    
    try {
        // Fetch work experience if table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'work_experience'");
        if ($stmt->rowCount() > 0) {
            $stmt = $pdo->prepare('SELECT * FROM work_experience WHERE user_id = ? AND user_type = ?');
            $stmt->execute([$admin_id, 'admin']);
            $work_experience = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Fetch education if table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'education'");
        if ($stmt->rowCount() > 0) {
            $stmt = $pdo->prepare('SELECT * FROM education WHERE user_id = ? AND user_type = ?');
            $stmt->execute([$admin_id, 'admin']);
            $education = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
    } catch (PDOException $e) {
        // Log error but don't stop execution
        error_log('Error fetching work experience or education: ' . $e->getMessage());
    }
    
    $full_name = $admin['first_name'] . ' ' . $admin['last_name'];
    $account_type = ucfirst($admin['type']);
    $gender = !empty($admin['gender']) ? $admin['gender'] : 'Male'; // Default to Male if not set
    $role = !empty($admin['type']) ? ucfirst($admin['type']) : 'Administrator';
    $status_text = !empty($admin['status']) ? ($admin['status'] == 1 ? 'Active' : 'Inactive') : 'Inactive';
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
    error_log('Error in settings page: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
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
  <!-- Custom styles for this page -->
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
      <!-- Main Content -->
      <body class="vertical light">
  <div class="wrapper">
    <!-- Top Navigation -->

    <?php include '../global-header.php'; ?>
    <main role="main" class="main-content">

     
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
    
    <!-- Sidebar -->
   
    <div class="container-fluid">
      
        <!-- Page Heading -->
        <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">System Settings</h1>
        </div>

        <!-- Settings Tabs -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <ul class="nav nav-tabs card-header-tabs" id="settingsTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="general-tab" data-toggle="tab" href="#general" role="tab" aria-controls="general" aria-selected="true">
                            <i class="fas fa-cog mr-2"></i>General
                        </a>
                    </li>
                    <!-- <li class="nav-item">
                        <a class="nav-link" id="email-tab" data-toggle="tab" href="#email" role="tab" aria-controls="email" aria-selected="false">
                            <i class="fas fa-envelope mr-2"></i>Email
                        </a>
                    </li> -->
                    <li class="nav-item">
                        <a class="nav-link" id="security-tab" data-toggle="tab" href="#security" role="tab" aria-controls="security" aria-selected="false">
                            <i class="fas fa-shield-alt mr-2"></i>Security
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="integrations-tab" data-toggle="tab" href="#integrations" role="tab" aria-controls="integrations" aria-selected="false">
                            <i class="fas fa-shield-alt mr-2"></i>Integration
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="appearance-tab" data-toggle="tab" href="#appearance" role="tab" aria-controls="appearance" aria-selected="false">
                            <i class="fas fa-palette mr-2"></i>Appearance
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <?php
                // Handle form submission
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    // Process and save settings here
                    $success = true;
                    
                    // Show success message if settings were saved
                    if ($success) {
                        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                                Settings saved successfully!
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>';
                    }
                }
                ?>

                <form method="POST" action="" enctype="multipart/form-data" id="settingsForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                    <div class="tab-content" id="settingsTabContent">
                        <!-- General Settings Tab -->
                        <div class="tab-pane fade show active" id="general" role="tabpanel" aria-labelledby="general-tab">
                            <h5 class="mb-4">Site Information</h5>
                            <div class="form-group row">
                                <label for="school_name" class="col-sm-3 col-form-label">School Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="school_name" name="school_name" value="<?php echo htmlspecialchars($settings['school_name'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="address" class="col-sm-3 col-form-label">Address</label>
                                <div class="col-sm-9">
                                    <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="email" class="col-sm-3 col-form-label">System Email</label>
                                <div class="col-sm-9">
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($settings['email'] ?? ''); ?>">
                                    <small class="form-text text-muted">Used for system notifications and communications</small>
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="contact_email" class="col-sm-3 col-form-label">Contact Email</label>
                                <div class="col-sm-9">
                                    <input type="email" class="form-control" id="contact_email" name="contact_email" value="<?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?>">
                                    <small class="form-text text-muted">Displayed as the contact email on the website</small>
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="contact_phone" class="col-sm-3 col-form-label">Contact Phone</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="contact_phone" name="contact_phone" value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="website" class="col-sm-3 col-form-label">Website URL</label>
                                <div class="col-sm-9">
                                    <input type="url" class="form-control" id="website" name="website" value="<?php echo htmlspecialchars($settings['website'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            <h5 class="mb-4">Date & Time</h5>
                            
                            <div class="form-group row">
                                <label for="timezone" class="col-sm-3 col-form-label">Timezone</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="timezone" name="timezone">
                                        <?php
                                        $timezones = DateTimeZone::listIdentifiers(DateTimeZone::ALL);
                                        foreach ($timezones as $tz) {
                                            $selected = ($settings['timezone'] ?? 'UTC') === $tz ? 'selected' : '';
                                            echo "<option value=\"$tz\" $selected>$tz</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="date_format" class="col-sm-3 col-form-label">Date Format</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="date_format" name="date_format">
                                        <?php
                                        $date_formats = [
                                            'Y-m-d' => date('Y-m-d'),
                                            'd-m-Y' => date('d-m-Y'),
                                            'm/d/Y' => date('m/d/Y'),
                                            'd/m/Y' => date('d/m/Y'),
                                            'F j, Y' => date('F j, Y')
                                        ];
                                        
                                        foreach ($date_formats as $format => $example) {
                                            $selected = ($settings['date_format'] ?? 'Y-m-d') === $format ? 'selected' : '';
                                            echo "<option value=\"$format\" $selected>$example ($format)</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="time_format" class="col-sm-3 col-form-label">Time Format</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="time_format" name="time_format">
                                        <?php
                                        $time_formats = [
                                            'H:i:s' => date('H:i:s') . ' (24-hour)',
                                            'h:i:s A' => date('h:i:s A') . ' (12-hour)'
                                        ];
                                        
                                        foreach ($time_formats as $format => $example) {
                                            $selected = ($settings['time_format'] ?? 'H:i:s') === $format ? 'selected' : '';
                                            echo "<option value=\"$format\" $selected>$example</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            <h5 class="mb-4">Display Options</h5>
                            
                            <div class="form-group row">
                                <label for="items_per_page" class="col-sm-3 col-form-label">Items Per Page</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" id="items_per_page" name="items_per_page" 
                                           min="5" max="100" value="<?php echo htmlspecialchars($settings['items_per_page'] ?? '10'); ?>">
                                    <small class="form-text text-muted">Number of items to show per page in lists</small>
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="default_language" class="col-sm-3 col-form-label">Default Language</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="default_language" name="default_language">
                                        <option value="en" <?php echo ($settings['default_language'] ?? 'en') === 'en' ? 'selected' : ''; ?>>English</option>
                                        <option value="es" <?php echo ($settings['default_language'] ?? '') === 'es' ? 'selected' : ''; ?>>Español</option>
                                        <option value="fr" <?php echo ($settings['default_language'] ?? '') === 'fr' ? 'selected' : ''; ?>>Français</option>
                                        <option value="de" <?php echo ($settings['default_language'] ?? '') === 'de' ? 'selected' : ''; ?>>Deutsch</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <div class="col-sm-9 offset-sm-3">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="registration_enabled" name="registration_enabled" 
                                               value="1" <?php echo ($settings['registration_enabled'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="registration_enabled">Enable User Registration</label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="siteDescription" class="col-sm-3 col-form-label">Site Description</label>
                                <div class="col-sm-9">
                                    <textarea class="form-control" id="siteDescription" name="site_description" rows="3"><?php echo htmlspecialchars($settings['site_description'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="timezone" class="col-sm-3 col-form-label">Timezone</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="timezone" name="timezone">
                                        <?php
                                        $timezones = DateTimeZone::listIdentifiers(DateTimeZone::ALL);
                                        $current_tz = $settings['timezone'] ?? 'UTC';
                                        foreach ($timezones as $tz) {
                                            $selected = ($tz === $current_tz) ? 'selected' : '';
                                            echo "<option value=\"$tz\" $selected>$tz</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="dateFormat" class="col-sm-3 col-form-label">Date Format</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="dateFormat" name="date_format">
                                        <?php
                                        $date_formats = [
                                            'Y-m-d' => 'YYYY-MM-DD',
                                            'd/m/Y' => 'DD/MM/YYYY',
                                            'm/d/Y' => 'MM/DD/YYYY',
                                            'd M Y' => 'DD MMM YYYY',
                                            'M d, Y' => 'MMM DD, YYYY'
                                        ];
                                        $current_df = $settings['date_format'] ?? 'Y-m-d';
                                        foreach ($date_formats as $format => $label) {
                                            $selected = ($format === $current_df) ? 'selected' : '';
                                            echo "<option value=\"$format\" $selected>$label</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Email Settings Tab -->
                        <div class="tab-pane fade" id="email" role="tabpanel" aria-labelledby="email-tab">
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Mail Driver</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="mail_driver">
                                        <option value="smtp" <?php echo ($settings['mail_driver'] ?? 'smtp') === 'smtp' ? 'selected' : ''; ?>>SMTP</option>
                                        <option value="mail" <?php echo ($settings['mail_driver'] ?? '') === 'mail' ? 'selected' : ''; ?>>PHP Mail</option>
                                        <option value="sendmail" <?php echo ($settings['mail_driver'] ?? '') === 'sendmail' ? 'selected' : ''; ?>>Sendmail</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailHost" class="col-sm-3 col-form-label">SMTP Host</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="mailHost" name="mail_host" value="<?php echo htmlspecialchars($settings['mail_host'] ?? 'smtp.mailtrap.io'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailPort" class="col-sm-3 col-form-label">SMTP Port</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" id="mailPort" name="mail_port" value="<?php echo htmlspecialchars($settings['mail_port'] ?? '2525'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailUsername" class="col-sm-3 col-form-label">SMTP Username</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="mailUsername" name="mail_username" value="<?php echo htmlspecialchars($settings['mail_username'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailPassword" class="col-sm-3 col-form-label">SMTP Password</label>
                                <div class="col-sm-9">
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="mailPassword" name="mail_password" value="<?php echo htmlspecialchars($settings['mail_password'] ?? ''); ?>">
                                        <div class="input-group-append">
                                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="mailPassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailEncryption" class="col-sm-3 col-form-label">Encryption</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="mailEncryption" name="mail_encryption">
                                        <option value="tls" <?php echo ($settings['mail_encryption'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                        <option value="ssl" <?php echo ($settings['mail_encryption'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                        <option value="" <?php empty($settings['mail_encryption'] ?? '') ? 'selected' : ''; ?>>None</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailFromAddress" class="col-sm-3 col-form-label">From Address</label>
                                <div class="col-sm-9">
                                    <input type="email" class="form-control" id="mailFromAddress" name="mail_from_address" value="<?php echo htmlspecialchars($settings['mail_from_address'] ?? 'noreply@example.com'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailFromName" class="col-sm-3 col-form-label">From Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="mailFromName" name="mail_from_name" value="<?php echo htmlspecialchars($settings['mail_from_name'] ?? 'STRAD'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <div class="col-sm-9 offset-sm-3">
                                    <button type="button" class="btn btn-info" id="testEmailBtn">
                                        <i class="fas fa-paper-plane mr-1"></i> Send Test Email
                                    </button>
                                    <div id="testEmailResult" class="mt-2"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Security Settings Tab -->
                        <div class="tab-pane fade" id="security" role="tabpanel" aria-labelledby="security-tab">
                            <h5 class="mb-4">Maintenance Mode</h5>
                            <div class="form-group row">
                                <div class="col-sm-9 offset-sm-3">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="maintenance_mode" name="maintenance_mode" 
                                               value="1" <?php echo ($settings['maintenance_mode'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="maintenance_mode">Enable Maintenance Mode</label>
                                        <small class="form-text text-muted">When enabled, only administrators can access the site</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="maintenance_message" class="col-sm-3 col-form-label">Maintenance Message</label>
                                <div class="col-sm-9">
                                    <textarea class="form-control" id="maintenance_message" name="maintenance_message" rows="3"><?php echo htmlspecialchars($settings['maintenance_message'] ?? 'We are currently performing scheduled maintenance. Please check back soon.'); ?></textarea>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            <h5 class="mb-4">reCAPTCHA</h5>
                            
                            <div class="form-group row">
                                <label for="recaptcha_site_key" class="col-sm-3 col-form-label">reCAPTCHA Site Key</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="recaptcha_site_key" name="recaptcha_site_key" 
                                           value="<?php echo htmlspecialchars($settings['recaptcha_site_key'] ?? ''); ?>">
                                    <small class="form-text text-muted">Get your keys from <a href="https://www.google.com/recaptcha/admin" target="_blank">Google reCAPTCHA</a></small>
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="recaptcha_secret_key" class="col-sm-3 col-form-label">reCAPTCHA Secret Key</label>
                                <div class="col-sm-9">
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="recaptcha_secret_key" name="recaptcha_secret_key" 
                                               value="<?php echo htmlspecialchars($settings['recaptcha_secret_key'] ?? ''); ?>">
                                        <div class="input-group-append">
                                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="recaptcha_secret_key">
                                                <i class="fa fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Email Verification</label>
                                <div class="col-sm-9">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="emailVerification" name="email_verification" value="1" <?php echo ($settings['email_verification'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="emailVerification">Require email verification for new accounts</label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="passwordMinLength" class="col-sm-3 col-form-label">Minimum Password Length</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" id="passwordMinLength" name="password_min_length" min="6" max="32" value="<?php echo htmlspecialchars($settings['password_min_length'] ?? '8'); ?>">
                                    <small class="form-text text-muted">Minimum number of characters required for user passwords (6-32)</small>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Password Requirements</label>
                                <div class="col-sm-9">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="requireUppercase" name="require_uppercase" value="1" <?php echo ($settings['require_uppercase'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="requireUppercase">Require at least one uppercase letter</label>
                                    </div>
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="requireLowercase" name="require_lowercase" value="1" <?php echo ($settings['require_lowercase'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="requireLowercase">Require at least one lowercase letter</label>
                                    </div>
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="requireNumber" name="require_number" value="1" <?php echo ($settings['require_number'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="requireNumber">Require at least one number</label>
                                    </div>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="requireSpecialChar" name="require_special_char" value="1" <?php echo ($settings['require_special_char'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="requireSpecialChar">Require at least one special character</label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="failedLoginAttempts" class="col-sm-3 col-form-label">Failed Login Attempts</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" id="failedLoginAttempts" name="failed_login_attempts" min="1" max="20" value="<?php echo htmlspecialchars($settings['failed_login_attempts'] ?? '5'); ?>">
                                    <small class="form-text text-muted">Number of failed login attempts before account is locked (1-20)</small>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="accountLockoutTime" class="col-sm-3 col-form-label">Account Lockout Time (minutes)</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" id="accountLockoutTime" name="account_lockout_time" min="1" max="1440" value="<?php echo htmlspecialchars($settings['account_lockout_time'] ?? '30'); ?>">
                                    <small class="form-text text-muted">Number of minutes an account remains locked after too many failed login attempts (1-1440)</small>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="sessionTimeout" class="col-sm-3 col-form-label">Session Timeout (minutes)</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" id="sessionTimeout" name="session_timeout" min="1" max="1440" value="<?php echo htmlspecialchars($settings['session_timeout'] ?? '120'); ?>">
                                    <small class="form-text text-muted">Number of minutes of inactivity before a user is logged out (1-1440)</small>
                                </div>
                            </div>
                        </div>

                        <!-- Integration Settings Tab -->
                        <div class="tab-pane fade" id="integrations" role="tabpanel" aria-labelledby="integrations-tab">
                            <h5 class="mb-4">Google Analytics</h5>
                            <div class="form-group row">
                                <label for="google_analytics_id" class="col-sm-3 col-form-label">Google Analytics ID</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="google_analytics_id" name="google_analytics_id" 
                                           value="<?php echo htmlspecialchars($settings['google_analytics_id'] ?? ''); ?>">
                                    <small class="form-text text-muted">Example: UA-XXXXX-Y or G-XXXXXXXXXX</small>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            <h5 class="mb-4">Facebook Pixel</h5>
                            
                            <div class="form-group row">
                                <label for="facebook_pixel_id" class="col-sm-3 col-form-label">Facebook Pixel ID</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="facebook_pixel_id" name="facebook_pixel_id" 
                                           value="<?php echo htmlspecialchars($settings['facebook_pixel_id'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            <h5 class="mb-4">SMTP Test</h5>
                            
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Mail Driver</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="mail_driver">
                                        <option value="smtp" <?php echo ($settings['mail_driver'] ?? 'smtp') === 'smtp' ? 'selected' : ''; ?>>SMTP</option>
                                        <option value="mail" <?php echo ($settings['mail_driver'] ?? '') === 'mail' ? 'selected' : ''; ?>>PHP Mail</option>
                                        <option value="sendmail" <?php echo ($settings['mail_driver'] ?? '') === 'sendmail' ? 'selected' : ''; ?>>Sendmail</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailHost" class="col-sm-3 col-form-label">SMTP Host</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="mailHost" name="mail_host" value="<?php echo htmlspecialchars($settings['mail_host'] ?? 'smtp.mailtrap.io'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailPort" class="col-sm-3 col-form-label">SMTP Port</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" id="mailPort" name="mail_port" value="<?php echo htmlspecialchars($settings['mail_port'] ?? '2525'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailUsername" class="col-sm-3 col-form-label">SMTP Username</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="mailUsername" name="mail_username" value="<?php echo htmlspecialchars($settings['mail_username'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailPassword" class="col-sm-3 col-form-label">SMTP Password</label>
                                <div class="col-sm-9">
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="mailPassword" name="mail_password" value="<?php echo htmlspecialchars($settings['mail_password'] ?? ''); ?>">
                                        <div class="input-group-append">
                                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="mailPassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailEncryption" class="col-sm-3 col-form-label">Encryption</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="mailEncryption" name="mail_encryption">
                                        <option value="tls" <?php echo ($settings['mail_encryption'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                        <option value="ssl" <?php echo ($settings['mail_encryption'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                        <option value="" <?php empty($settings['mail_encryption'] ?? '') ? 'selected' : ''; ?>>None</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailFromAddress" class="col-sm-3 col-form-label">From Address</label>
                                <div class="col-sm-9">
                                    <input type="email" class="form-control" id="mailFromAddress" name="mail_from_address" value="<?php echo htmlspecialchars($settings['mail_from_address'] ?? 'noreply@example.com'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="mailFromName" class="col-sm-3 col-form-label">From Name</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" id="mailFromName" name="mail_from_name" value="<?php echo htmlspecialchars($settings['mail_from_name'] ?? 'STRAD'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <div class="col-sm-9 offset-sm-3">
                                    <button type="button" class="btn btn-info" id="testEmailBtn">
                                        <i class="fas fa-paper-plane mr-1"></i> Send Test Email
                                    </button>
                                    <div id="testEmailResult" class="mt-2"></div>
                                </div>
                            </div>
                            <!-- <div class="form-group row">
                                <label for="favicon" class="col-sm-3 col-form-label">Favicon</label>
                                <div class="col-sm-9">
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" id="favicon" name="favicon" accept="image/x-icon,.ico">
                                        <label class="custom-file-label" for="favicon">Choose file (.ico)</label>
                                    </div>
                                    <?php if (!empty($settings['favicon'])): ?>
                                        <div class="mt-2">
                                            <img src="<?php echo htmlspecialchars($settings['favicon']); ?>" alt="Favicon" class="img-thumbnail" style="max-height: 32px; max-width: 32px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="primaryColor" class="col-sm-3 col-form-label">Primary Color</label>
                                <div class="col-sm-9">
                                    <input type="color" class="form-control form-control-color" id="primaryColor" name="primary_color" value="<?php echo htmlspecialchars($settings['primary_color'] ?? '#4e73df'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="secondaryColor" class="col-sm-3 col-form-label">Secondary Color</label>
                                <div class="col-sm-9">
                                    <input type="color" class="form-control form-control-color" id="secondaryColor" name="secondary_color" value="<?php echo htmlspecialchars($settings['secondary_color'] ?? '#858796'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="theme" class="col-sm-3 col-form-label">Theme</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="theme" name="theme">
                                        <option value="light" <?php echo ($settings['theme'] ?? 'light') === 'light' ? 'selected' : ''; ?>>Light</option>
                                        <option value="dark" <?php echo ($settings['theme'] ?? '') === 'dark' ? 'selected' : ''; ?>>Dark</option>
                                        <option value="system" <?php echo ($settings['theme'] ?? '') === 'system' ? 'selected' : ''; ?>>System Default</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="sidebarStyle" class="col-sm-3 col-form-label">Sidebar Style</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="sidebarStyle" name="sidebar_style">
                                        <option value="default" <?php echo ($settings['sidebar_style'] ?? 'default') === 'default' ? 'selected' : ''; ?>>Default</option>
                                        <option value="compact" <?php echo ($settings['sidebar_style'] ?? '') === 'compact' ? 'selected' : ''; ?>>Compact</option>
                                        <option value="icon" <?php echo ($settings['sidebar_style'] ?? '') === 'icon' ? 'selected' : ''; ?>>Icons Only</option>
                                    </select>
                                </div>
                            </div>-->
                        </div> 

                        <!-- Appearance Settings Tab -->
                        <div class="tab-pane fade" id="appearance" role="tabpanel" aria-labelledby="appearance-tab">
                            <div class="form-group row">
                                <label for="siteLogo" class="col-sm-3 col-form-label">Site Logo</label>
                                <div class="col-sm-9">
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" id="siteLogo" name="site_logo" accept="image/*">
                                        <label class="custom-file-label" for="siteLogo">Choose file</label>
                                    </div>
                                    <?php if (!empty($settings['site_logo'])): ?>
                                        <div class="mt-2">
                                            <img src="<?php echo htmlspecialchars($settings['site_logo']); ?>" alt="Site Logo" class="img-thumbnail" style="max-height: 50px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="favicon" class="col-sm-3 col-form-label">Favicon</label>
                                <div class="col-sm-9">
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" id="favicon" name="favicon" accept="image/x-icon,.ico">
                                        <label class="custom-file-label" for="favicon">Choose file (.ico)</label>
                                    </div>
                                    <?php if (!empty($settings['favicon'])): ?>
                                        <div class="mt-2">
                                            <img src="<?php echo htmlspecialchars($settings['favicon']); ?>" alt="Favicon" class="img-thumbnail" style="max-height: 32px; max-width: 32px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="primaryColor" class="col-sm-3 col-form-label">Primary Color</label>
                                <div class="col-sm-9">
                                    <input type="color" class="form-control form-control-color" id="primaryColor" name="primary_color" value="<?php echo htmlspecialchars($settings['primary_color'] ?? '#4e73df'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="secondaryColor" class="col-sm-3 col-form-label">Secondary Color</label>
                                <div class="col-sm-9">
                                    <input type="color" class="form-control form-control-color" id="secondaryColor" name="secondary_color" value="<?php echo htmlspecialchars($settings['secondary_color'] ?? '#858796'); ?>">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="theme" class="col-sm-3 col-form-label">Theme</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="theme" name="theme">
                                        <option value="light" <?php echo ($settings['theme'] ?? 'light') === 'light' ? 'selected' : ''; ?>>Light</option>
                                        <option value="dark" <?php echo ($settings['theme'] ?? '') === 'dark' ? 'selected' : ''; ?>>Dark</option>
                                        <option value="system" <?php echo ($settings['theme'] ?? '') === 'system' ? 'selected' : ''; ?>>System Default</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="sidebarStyle" class="col-sm-3 col-form-label">Sidebar Style</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="sidebarStyle" name="sidebar_style">
                                        <option value="default" <?php echo ($settings['sidebar_style'] ?? 'default') === 'default' ? 'selected' : ''; ?>>Default</option>
                                        <option value="compact" <?php echo ($settings['sidebar_style'] ?? '') === 'compact' ? 'selected' : ''; ?>>Compact</option>
                                        <option value="icon" <?php echo ($settings['sidebar_style'] ?? '') === 'icon' ? 'selected' : ''; ?>>Icons Only</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group row mt-4">
                        <div class="col-sm-9 offset-sm-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i> Save Settings
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php include '../profile/lms-footer.php'; ?>
    <!-- Required JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.min.js"></script>
    
    <script>
    // Form validation and submission handling
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('settingsForm');
        
        if (form) {
            form.addEventListener('submit', function(e) {
                // Client-side validation
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        field.classList.add('is-invalid');
                        isValid = false;
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });
                
                // Email validation for email fields
                const emailFields = form.querySelectorAll('input[type="email"]');
                emailFields.forEach(field => {
                    if (field.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value)) {
                        field.classList.add('is-invalid');
                        isValid = false;
                    }
                });
                
                // Number validation for numeric fields
                const numberFields = form.querySelectorAll('input[type="number"]');
                numberFields.forEach(field => {
                    if (field.hasAttribute('min') && parseFloat(field.value) < parseFloat(field.getAttribute('min'))) {
                        field.classList.add('is-invalid');
                        isValid = false;
                    }
                    if (field.hasAttribute('max') && parseFloat(field.value) > parseFloat(field.getAttribute('max'))) {
                        field.classList.add('is-invalid');
                        isValid = false;
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    // Show error message
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-danger';
                    alertDiv.role = 'alert';
                    alertDiv.textContent = 'Please fill in all required fields correctly.';
                    form.prepend(alertDiv);
                    
                    // Scroll to first error
                    const firstError = form.querySelector('.is-invalid');
                    if (firstError) {
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    return false;
                }
                
                // Disable submit button to prevent double submission
                const submitButton = form.querySelector('button[type="submit"]');
                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
                }
                
                return true;
            });
        }
        
        // Initialize Bootstrap tooltips
        $('[data-toggle="tooltip"]').tooltip();
        
        // Initialize Bootstrap tabs
        $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            // Save the active tab to localStorage
            localStorage.setItem('activeTab', $(e.target).attr('href'));
        });
        
        // Get the active tab from localStorage
        var activeTab = localStorage.getItem('activeTab');
        if (activeTab) {
            $('.nav-tabs a[href="' + activeTab + '"]').tab('show');
        }
        // Enable tooltips
        $('[data-toggle="tooltip"]').tooltip();
        
        // Enable all tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Handle tab switching
        $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            // Save the active tab to localStorage
            localStorage.setItem('activeTab', $(e.target).attr('href'));
        });
        
        // Get the active tab from localStorage
        var activeTab = localStorage.getItem('activeTab');
        if (activeTab) {
            $('.nav-tabs a[href="' + activeTab + '"]').tab('show');
        }
    });
    
    // Toggle password visibility
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });

    // Update file input label
    document.querySelectorAll('.custom-file-input').forEach(input => {
        input.addEventListener('change', function() {
            const fileName = this.files[0] ? this.files[0].name : 'Choose file';
            const label = this.nextElementSibling;
            label.textContent = fileName;
        });
    });

    // Test email functionality
    document.getElementById('testEmailBtn').addEventListener('click', function() {
        const email = '<?php echo htmlspecialchars($admin['email'] ?? ''); ?>';
        if (!email) {
            showAlert('Please set up your email address in your profile first.', 'danger');
            return;
        }

        const btn = this;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Sending...';

        // Simulate API call to send test email
        setTimeout(() => {
            // This is a simulation - in a real app, you would make an AJAX call to your server
            const success = Math.random() > 0.5; // 50% chance of success for demo
            
            if (success) {
                showAlert('Test email sent successfully to ' + email, 'success');
            } else {
                showAlert('Failed to send test email. Please check your email settings.', 'danger');
            }
            
            btn.disabled = false;
            btn.innerHTML = originalText;
        }, 1500);
    });

    function showAlert(message, type) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
        alertDiv.role = 'alert';
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        `;
        
        const container = document.getElementById('testEmailResult');
        container.innerHTML = '';
        container.appendChild(alertDiv);
    }
    </script>
  </style>
</head>

      
    
</body>
</html>
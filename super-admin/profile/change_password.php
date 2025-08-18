<?php
require_once '../settings.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get form data
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate inputs
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            throw new Exception('All fields are required');
        }
        
        if ($new_password !== $confirm_password) {
            throw new Exception('New password and confirm password do not match');
        }
        
        if (strlen($new_password) < 8) {
            throw new Exception('Password must be at least 8 characters long');
        }
        
        // Get current user's password hash
        $stmt = $pdo->prepare('SELECT password FROM admin WHERE id = ?');
        $stmt->execute([$admin_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !password_verify($current_password, $user['password'])) {
            throw new Exception('Current password is incorrect');
        }
        
        // Check if new password is different from current password
        if (password_verify($new_password, $user['password'])) {
            throw new Exception('New password must be different from current password');
        }
        
        // Update password
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE admin SET password = ? WHERE id = ?');
        $stmt->execute([$new_password_hash, $admin_id]);
        
        $success = 'Password updated successfully';
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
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
  <title>Change Password - <?= htmlspecialchars($system_name) ?></title>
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
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .password-form {
      max-width: 500px;
      margin: 50px auto;
      padding: 30px;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }
    .form-group {
      margin-bottom: 1.5rem;
      position: relative;
    }
    .password-toggle {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      color: #6c757d;
    }
    .password-strength {
      height: 5px;
      margin-top: 5px;
      background: #e9ecef;
      border-radius: 5px;
      overflow: hidden;
    }
    .strength-meter {
      height: 100%;
      width: 0;
      transition: width 0.3s, background-color 0.3s;
    }
  </style>
</head>
<body class="vertical light">
  <div class="wrapper">
    <!-- Top Navigation -->
    <?php include '../global-header.php'; ?>
    
    <!-- Sidebar -->
    <?php 
    $activePage = 'change_password';
    include 'sidebar.php'; 
    ?>
    
    <!-- Main Content -->
    <main class="main-content">
    <div class="container">
      <div class="password-form">
        <h2 class="text-center mb-4">Change Password</h2>
        
        <?php if ($error): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" id="passwordForm">
          <div class="form-group">
            <label for="current_password">Current Password</label>
            <div class="input-group">
              <input type="password" class="form-control" id="current_password" name="current_password" required>
              <div class="input-group-append">
                <span class="input-group-text password-toggle" data-target="current_password">
                  <i class="fe fe-eye"></i>
                </span>
              </div>
            </div>
          </div>
          
          <div class="form-group">
            <label for="new_password">New Password</label>
            <div class="input-group">
              <input type="password" class="form-control" id="new_password" name="new_password" required>
              <div class="input-group-append">
                <span class="input-group-text password-toggle" data-target="new_password">
                  <i class="fe fe-eye"></i>
                </span>
              </div>
            </div>
            <div class="password-strength">
              <div class="strength-meter" id="passwordStrength"></div>
            </div>
            <small class="form-text text-muted">Password must be at least 8 characters long</small>
          </div>
          
          <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <div class="input-group">
              <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
              <div class="input-group-append">
                <span class="input-group-text password-toggle" data-target="confirm_password">
                  <i class="fe fe-eye"></i>
                </span>
              </div>
            </div>
            <small id="passwordMatch" class="form-text text-danger d-none">Passwords do not match</small>
          </div>
          
          <div class="form-group text-center">
            <a href="index.php" class="btn btn-secondary mr-2">Cancel</a>
            <button type="submit" class="btn btn-primary">Update Password</button>
          </div>
        </form>
      </div>
    </div>
  </main>
  </div> <!-- End of wrapper -->
<?php include '../global-footer.php'; ?>
  <!-- Core JS -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  
  <script>
    // Toggle password visibility
    document.querySelectorAll('.password-toggle').forEach(toggle => {
      toggle.addEventListener('click', function() {
        const targetId = this.getAttribute('data-target');
        const input = document.getElementById(targetId);
        const icon = this.querySelector('i');
        
        if (input.type === 'password') {
          input.type = 'text';
          icon.classList.remove('fe-eye');
          icon.classList.add('fe-eye-off');
        } else {
          input.type = 'password';
          icon.classList.remove('fe-eye-off');
          icon.classList.add('fe-eye');
        }
      });
    });
    
    // Password strength meter
    document.getElementById('new_password').addEventListener('input', function() {
      const password = this.value;
      const strengthMeter = document.getElementById('passwordStrength');
      let strength = 0;
      
      // Check password strength
      if (password.length >= 8) strength++;
      if (password.match(/[a-z]+/)) strength++;
      if (password.match(/[A-Z]+/)) strength++;
      if (password.match(/[0-9]+/)) strength++;
      if (password.match(/[!@#$%^&*(),.?":{}|<>]+/)) strength++;
      
      // Update strength meter
      const width = (strength / 5) * 100;
      let color = '#dc3545'; // Red
      
      if (strength >= 4) {
        color = '#28a745'; // Green
      } else if (strength >= 2) {
        color = '#ffc107'; // Yellow
      }
      
      strengthMeter.style.width = width + '%';
      strengthMeter.style.backgroundColor = color;
    });
    
    // Check if passwords match
    document.getElementById('confirm_password').addEventListener('input', function() {
      const newPassword = document.getElementById('new_password').value;
      const confirmPassword = this.value;
      const matchMessage = document.getElementById('passwordMatch');
      
      if (newPassword && confirmPassword) {
        if (newPassword !== confirmPassword) {
          matchMessage.classList.remove('d-none');
          matchMessage.classList.remove('text-success');
          matchMessage.classList.add('text-danger');
          matchMessage.textContent = 'Passwords do not match';
        } else {
          matchMessage.classList.remove('d-none');
          matchMessage.classList.remove('text-danger');
          matchClass.add('text-success');
          matchMessage.textContent = 'Passwords match';
        }
      } else {
        matchMessage.classList.add('d-none');
      }
    });
    
    // Form validation
    document.getElementById('passwordForm').addEventListener('submit', function(e) {
      const newPassword = document.getElementById('new_password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      
      if (newPassword !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match');
        return false;
      }
      
      if (newPassword.length < 8) {
        e.preventDefault();
        alert('Password must be at least 8 characters long');
        return false;
      }
      
      return true;
    });
  </script>
</body>
</html>

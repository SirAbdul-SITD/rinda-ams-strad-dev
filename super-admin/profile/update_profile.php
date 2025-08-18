<?php
require_once '../settings.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$success = '';
$error = '';
$admin = [];

// Fetch current user data
try {
    $stmt = $pdo->prepare('SELECT * FROM admin WHERE id = ?');
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admin) {
        throw new Exception('User not found');
    }
    
    $first_name = $admin['first_name'] ?? '';
    $last_name = $admin['last_name'] ?? '';
    $email = $admin['email'] ?? '';
    $phone = $admin['number'] ?? '';
    $address = $admin['address'] ?? '';
    $gender = $admin['gender'] ?? '';
    
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get form data
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $photo_name = $admin['photo'] ?? '';
        
        // Basic validation
        if (empty($first_name) || empty($last_name) || empty($email)) {
            throw new Exception('First name, last name, and email are required');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address');
        }
        
        // Check if email is already in use by another user
        $stmt = $pdo->prepare('SELECT id FROM admin WHERE email = ? AND id != ?');
        $stmt->execute([$email, $admin_id]);
        if ($stmt->fetch()) {
            throw new Exception('Email is already in use by another account');
        }
        
        // Handle file upload if a new image is provided
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['photo'];
            $upload_dir = dirname(__DIR__, 2) . '/uploads/staff-profiles/';
            $allowed_types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
            
            // Validate file type
            $file_info = finfo_open(FILEINFO_MIME_TYPE);
            $file_mime = finfo_file($file_info, $file['tmp_name']);
            
            if (!array_key_exists($file_mime, $allowed_types)) {
                throw new Exception('Only JPG, PNG, and GIF files are allowed');
            }
            
            // Create uploads directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                if (!is_writable(dirname($upload_dir))) {
                    throw new Exception('Upload directory is not writable. Please check permissions.');
                }
                if (!mkdir($upload_dir, 0755, true) && !is_dir($upload_dir)) {
                    throw new Exception('Failed to create upload directory');
                }
            }
            
            // Check if directory is writable
            if (!is_writable($upload_dir)) {
                throw new Exception('Upload directory is not writable. Please check permissions.');
            }
            
            
            // Generate unique filename with proper extension
            $file_ext = $allowed_types[$file_mime];
            $photo_name = 'admin_' . $admin_id . '_' . time() . '.' . $file_ext;
            $upload_path = $upload_dir . $photo_name;
            
            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                $error = error_get_last();
                throw new Exception('Failed to upload image: ' . ($error['message'] ?? 'Unknown error'));
            }
            
            // Set proper permissions on the uploaded file
            chmod($upload_path, 0644);
            
            // Delete old photo if it exists and is not the default
            if (!empty($admin['photo']) && $admin['photo'] !== 'default.png') {
                $old_file = $upload_dir . $admin['photo'];
                if (file_exists($old_file) && is_writable($old_file)) {
                    @unlink($old_file);
                }
            }
        }
        
        // Update user data in database
        $stmt = $pdo->prepare('UPDATE admin SET first_name = ?, last_name = ?, email = ?, number = ?, address = ?, gender = ?, photo = ? WHERE id = ?');
        $stmt->execute([
            $first_name,
            $last_name,
            $email,
            $phone,
            $address,
            $gender,
            $photo_name,
            $admin_id
        ]);
        
        $success = 'Profile updated successfully';
        
        // Refresh admin data
        $stmt = $pdo->prepare('SELECT * FROM admin WHERE id = ?');
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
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
  <title>Update Profile - <?= htmlspecialchars($system_name) ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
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
    .profile-form {
      max-width: 1200px;
      margin: 30px auto;
      padding: 30px;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }
    .profile-picture {
      width: 150px;
      height: 150px;
      border-radius: 6px;
      object-fit: cover;
      border: 3px solid #fff;
      box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }
    .form-group {
      margin-bottom: 1.5rem;
    }
    .profile-container {
      margin-top: 20px;
    }
  </style>
</head>
<body class="vertical light">
  <div class="wrapper">
  <?php include '../global-header.php'; ?>
    
    <!-- Sidebar -->
    <?php 
    $activePage = 'update_profile';
    include 'sidebar.php'; 
    ?>
    
    <!-- Main Content -->
    <main class="main-content">
    <div class="container">
      <div class="profile-form">
        <div class="text-center mb-4">
          <h2>Update Profile</h2>
          <p class="text-muted">Update your personal information</p>
        </div>
        
        <?php if ($error): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
          <div class="row">
            <div class="col-md-4 text-center">
              <div class="mb-3">
                <?php
                $profile_img = !empty($admin['photo']) 
                    ? '/uploads/staff-profiles/' . htmlspecialchars($admin['photo']) 
                    : '/uploads/staff-profiles/';
                ?>
                <img src="<?= $profile_img ?>" alt="Profile Picture" class="profile-picture mb-3" id="profileImagePreview">
                <div class="custom-file">
                  <input type="file" class="custom-file-input" id="photo" name="photo" accept="image/*">
                  <label class="custom-file-label" for="photo">Choose file</label>
                </div>
              </div>
            </div>
            <div class="col-md-8">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="first_name">First Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="first_name" name="first_name" value="<?= htmlspecialchars($first_name) ?>" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="last_name">Last Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="last_name" name="last_name" value="<?= htmlspecialchars($last_name) ?>" required>
                  </div>
                </div>
              </div>
              
              <div class="form-group">
                <label for="email">Email Address <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
              </div>
              
              <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($phone) ?>">
              </div>
              
              <div class="form-group">
                <label for="gender">Gender</label>
                <select class="form-control" id="gender" name="gender">
                  <option value="" <?= empty($gender) ? 'selected' : '' ?>>Select Gender</option>
                  <option value="Male" <?= $gender === 'Male' ? 'selected' : '' ?>>Male</option>
                  <option value="Female" <?= $gender === 'Female' ? 'selected' : '' ?>>Female</option>
                  <option value="Other" <?= $gender === 'Other' ? 'selected' : '' ?>>Other</option>
                </select>
              </div>
              
              <div class="form-group">
                <label for="address">Address</label>
                <textarea class="form-control" id="address" name="address" rows="2"><?= htmlspecialchars($address) ?></textarea>
              </div>
              
              <div class="form-group text-right">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Profile</button>
              </div>
            </div>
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
    // Preview image before upload
    document.getElementById('photo').addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
          document.getElementById('profileImagePreview').src = e.target.result;
        }
        reader.readAsDataURL(file);
        
        // Update file input label
        const fileName = file.name;
        const nextSibling = e.target.nextElementSibling;
        nextSibling.innerText = fileName;
      }
    });
    
    // Show file name on file select
    $(".custom-file-input").on("change", function() {
      var fileName = $(this).val().split("\\").pop();
      $(this).siblings(".custom-file-label").addClass("selected").html(fileName);
    });
  </script>
</body>
</html>

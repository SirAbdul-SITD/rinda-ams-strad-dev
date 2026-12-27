<?php
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';

$staff_id = $_SESSION['user_id'];

// Fetch current staff info
$stmt = $pdo->prepare('SELECT * FROM staffs WHERE id = ?');
$stmt->execute([$staff_id]);
$staff = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle form submission
$success = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
  // A form above the server's upload limit arrives empty: say that, not "session expired".
  $limit = csrf_post_too_large();
  $error = $limit !== ''
    ? 'That picture is too large: this server accepts at most ' . $limit . ' at a time. Please choose a smaller picture. Nothing was saved.'
    : 'Your session expired. Please refresh the page and try again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $fields = [
    'first_name',
    'last_name',
    'email',
    'mobile_number',
    'emergency_contact',
    'current_address',
    'permanent_address',
    'qualifications',
    'experience',
    'bank_name',
    'account_name',
    'account_number'
  ];
  // The email is what this person signs in with: it must be a real address and
  // not one another staff member already uses (the rule HR > Staff applies).
  // Checked only when it is being changed, so an old record can still be saved.
  if (isset($_POST['email']) && trim((string) $_POST['email']) !== (string) $staff['email']) {
    $_POST['email'] = trim((string) $_POST['email']);
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
      $error = 'Please enter a valid email address.';
    } else {
      $dup = $pdo->prepare('SELECT 1 FROM staffs WHERE email = ? AND id <> ? LIMIT 1');
      $dup->execute([$_POST['email'], $staff_id]);
      if ($dup->fetchColumn()) {
        $error = 'That email address is already used by another staff member.';
      }
    }
  }
  $updates = [];
  $params = [];
  foreach ($fields as $field) {
    $updates[] = "$field = ?";
    $params[] = $_POST[$field] ?? $staff[$field];
  }
  // Handle image upload
  $profile_image = $staff['profile_image'];
  $uploadCode = (int) ($_FILES['profile_image']['error'] ?? UPLOAD_ERR_NO_FILE);
  if (!$error && $uploadCode !== UPLOAD_ERR_OK && $uploadCode !== UPLOAD_ERR_NO_FILE) {
    // A picture was chosen but did not arrive: say so, instead of saving the rest without it.
    $error = $uploadCode === UPLOAD_ERR_INI_SIZE || $uploadCode === UPLOAD_ERR_FORM_SIZE
      ? 'That picture is too large for this server (the limit is ' . ini_get('upload_max_filesize') . 'B). Please choose a smaller picture. Nothing was saved.'
      : 'The picture could not be uploaded. Please try again. Nothing was saved.';
  }
  if (!$error && isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
    // Check the real file type (not the name it was sent with) and save a
    // re-encoded copy under our own name, so only a picture can ever land
    // in the folder: never a script.
    $tmp = $_FILES['profile_image']['tmp_name'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $img = isset($types[$mime]) && function_exists('imagecreatefromstring') && $_FILES['profile_image']['size'] <= 10 * 1024 * 1024
      ? @imagecreatefromstring((string) file_get_contents($tmp)) : false;
    if ($img === false) {
      $error = 'Please choose a JPG, PNG, WEBP or GIF picture (max 10MB).';
    } else {
      $filename = (int) $staff_id . '_' . time() . '.jpg';
      $dir = __DIR__ . '/../../uploads/staff-profiles';
      // Flatten transparency onto white before saving as JPG.
      $out = imagecreatetruecolor(imagesx($img), imagesy($img));
      imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
      imagecopy($out, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
      if ((is_dir($dir) || @mkdir($dir, 0755, true)) && imagejpeg($out, $dir . '/' . $filename, 85)) {
        @chmod($dir . '/' . $filename, 0644);
        $profile_image = $filename;
      } else {
        $error = 'Failed to upload image.';
      }
      imagedestroy($out);
      imagedestroy($img);
    }
  }
  $updates[] = 'profile_image = ?';
  $params[] = $profile_image;
  $params[] = $staff_id;
  if (!$error) {
    $sql = 'UPDATE staffs SET ' . implode(', ', $updates) . ' WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute($params)) {
      $success = true;
      // Refresh staff info
      $stmt = $pdo->prepare('SELECT * FROM staffs WHERE id = ?');
      $stmt->execute([$staff_id]);
      $staff = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
      $error = 'Failed to update profile.';
    }
  }
}
// Profile image logic
$profile_img = '../../uploads/staff-profiles/' . ($staff['gender'] == 'Female' ? '2.jpeg' : '1.jpeg');
if (!empty($staff['profile_image']) && file_exists('../../uploads/staff-profiles/' . $staff['profile_image'])) {
  $profile_img = '../../uploads/staff-profiles/' . $staff['profile_image'];
} elseif (file_exists('../../uploads/staff-profiles/' . $staff_id . '.jpeg')) {
  $profile_img = '../../uploads/staff-profiles/' . $staff_id . '.jpeg';
}
$full_name = $staff['first_name'] . ' ' . $staff['last_name'];
$account_type = $staff['type'];
$gender = $staff['gender'];
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Edit Profile - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="../overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .profile-card {
      max-width: 1200px;
      margin: 30px auto;
      border-radius: 12px;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.08);
      background: #fff;
    }

    .profile-header {
      display: flex;
      align-items: center;
      padding: 32px 32px 16px 32px;
      border-bottom: 1px solid #eee;
    }

    .profile-header img {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      object-fit: cover;
      border: 4px solid #f3f3f3;
    }

    .profile-header .info {
      margin-left: 32px;
    }

    .profile-header .info h2 {
      margin: 0 0 8px 0;
      font-size: 2rem;
    }

    .profile-header .info .designation {
      color: #888;
      font-size: 1.1rem;
    }

    .profile-header .edit-btn {
      margin-left: auto;
    }

    .profile-section {
      padding: 24px 32px;
    }

    .profile-section h4 {
      margin-bottom: 16px;
      color: #333;
    }

    .profile-section .row {
      display: flex;
      flex-wrap: wrap;
    }

    .profile-section .col {
      flex: 1 1 300px;
      margin-bottom: 16px;
    }

    .profile-section .label {
      color: #888;
      font-size: 0.95rem;
    }

    .profile-section .value {
      font-size: 1.08rem;
      font-weight: 500;
    }

    .profile-cards-container {
      display: flex;
      gap: 24px;
      margin-top: 24px;
    }

    .profile-card-left,
    .profile-card-right {
      flex: 1;
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.08);
    }

    .form-group {
      margin-bottom: 18px;
    }

    .profile-img-edit {
      width: 100px;
      height: 100px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid #eee;
      margin-bottom: 10px;
    }

    .alert {
      padding: 10px 18px;
      border-radius: 5px;
      margin-bottom: 18px;
    }

    .alert-success {
      background: #e6f9ed;
      color: #1a7f37;
    }

    .alert-danger {
      background: #fbeaea;
      color: #a94442;
    }

    @media (max-width: 768px) {
      .profile-cards-container {
        flex-direction: column;
      }

      .profile-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .profile-header .info {
        margin-left: 0;
        margin-top: 16px;
      }

      .profile-section {
        padding: 16px;
      }
    }
  </style>
</head>

<body class="vertical  light  ">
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
            <a class="dropdown-item" href="../profile/edit_profile.php">Edit profile</a>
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
          <li class="nav-item">
            <a class="nav-link" href="index.php">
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
          <li class="nav-item active">
            <a class="nav-link text-primary" href="edit_profile.php">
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
        </ul>
      </nav>
    </aside>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="profile-card">
              <div class="profile-header">
                <img src="<?= htmlspecialchars($profile_img) ?>" alt="Profile Picture">
                <div class="info">
                  <h2>Edit Profile</h2>
                  <div class="designation">Update your personal information</div>
                </div>
                <div class="edit-btn">
                  <a href="profile.php" class="btn btn-sm btn-outline-secondary"><i class="fe fe-arrow-left"></i> Back
                    to Profile</a>
                </div>
              </div>

              <?php if ($success): ?>
                <div class="alert alert-success" style="margin: 24px 32px 0 32px;">Profile updated successfully.</div>
              <?php elseif ($error): ?>
                <div class="alert alert-danger" style="margin: 24px 32px 0 32px;"><?= htmlspecialchars($error) ?></div>
              <?php endif; ?>

              <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="profile-cards-container">
                  <!-- Left Card - Personal Information & Address -->
                  <div class="profile-card-left">
                    <div class="profile-section">
                      <h4>Personal Information</h4>
                      <div class="form-group text-center">
                        <img src="<?= htmlspecialchars($profile_img) ?>" class="profile-img-edit"
                          alt="Profile Image"><br>
                        <input type="file" name="profile_image" accept="image/*" class="form-control-file">
                      </div>
                      <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" class="form-control"
                          value="<?= htmlspecialchars($staff['first_name']) ?>" required>
                      </div>
                      <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" class="form-control"
                          value="<?= htmlspecialchars($staff['last_name']) ?>" required>
                      </div>
                      <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control"
                          value="<?= htmlspecialchars($staff['email']) ?>">
                      </div>
                      <div class="form-group">
                        <label>Mobile Number</label>
                        <input type="text" name="mobile_number" class="form-control"
                          value="<?= htmlspecialchars($staff['mobile_number']) ?>">
                      </div>
                      <div class="form-group">
                        <label>Emergency Contact</label>
                        <input type="text" name="emergency_contact" class="form-control"
                          value="<?= htmlspecialchars($staff['emergency_contact']) ?>">
                      </div>
                    </div>

                    <div class="profile-section">
                      <h4>Address</h4>
                      <div class="form-group">
                        <label>Current Address</label>
                        <textarea name="current_address" class="form-control"
                          rows="3"><?= htmlspecialchars($staff['current_address']) ?></textarea>
                      </div>
                      <div class="form-group">
                        <label>Permanent Address</label>
                        <textarea name="permanent_address" class="form-control"
                          rows="3"><?= htmlspecialchars($staff['permanent_address']) ?></textarea>
                      </div>
                    </div>
                  </div>

                  <!-- Right Card - Qualifications and Experience -->
                  <div class="profile-card-right">
                    <div class="profile-section">
                      <h4>Professional Information</h4>
                      <div class="form-group">
                        <label>Qualifications</label>
                        <textarea name="qualifications" class="form-control"
                          rows="4"><?= htmlspecialchars($staff['qualifications']) ?></textarea>
                      </div>
                      <div class="form-group">
                        <label>Experience</label>
                        <textarea name="experience" class="form-control"
                          rows="4"><?= htmlspecialchars($staff['experience']) ?></textarea>
                      </div>
                    </div>

                    <div class="profile-section">
                      <h4>Bank Details</h4>
                      <div class="form-group">
                        <label>Bank Name</label>
                        <input type="text" name="bank_name" class="form-control"
                          value="<?= htmlspecialchars($staff['bank_name']) ?>">
                      </div>
                      <div class="form-group">
                        <label>Account Name</label>
                        <input type="text" name="account_name" class="form-control"
                          value="<?= htmlspecialchars($staff['account_name']) ?>">
                      </div>
                      <div class="form-group">
                        <label>Account Number</label>
                        <input type="text" name="account_number" class="form-control"
                          value="<?= htmlspecialchars($staff['account_number']) ?>">
                      </div>
                    </div>

                    <div class="profile-section" style="border-top:1px solid #eee;">
                      <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
                        <a href="profile.php" class="btn btn-secondary btn-lg ml-2">Cancel</a>
                      </div>
                    </div>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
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
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/d3.min.js"></script>
  <script src="../js/topojson.min.js"></script>
  <script src="../js/datamaps.all.min.js"></script>
  <script src="../js/datamaps-zoomto.js"></script>
  <script src="../js/datamaps.custom.js"></script>
  <script src="../js/Chart.min.js"></script>
  <script>
    Chart.defaults.global.defaultFontFamily = base.defaultFontFamily;
    Chart.defaults.global.defaultFontColor = colors.mutedColor;
  </script>
  <script src="../js/gauge.min.js"></script>
  <script src="../js/jquery.sparkline.min.js"></script>
  <script src="../js/apexcharts.min.js"></script>
  <script src="../js/apexcharts.index.js"></script>
  <script src='../js/jquery.mask.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <script src='../js/jquery.steps.min.js'></script>
  <script src='../js/jquery.validate.min.js'></script>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/dropzone.min.js'></script>
  <script src='../js/uppy.min.js'></script>
  <script src='../js/quill.min.js'></script>
  <script src="../js/apps.js"></script>
</body>

</html>
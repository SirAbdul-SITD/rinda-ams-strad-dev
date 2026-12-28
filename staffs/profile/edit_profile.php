<?php
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/hr-self.php';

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
  $error = hr_self_profile_save($pdo, (int) $staff_id, $_POST, $_FILES['profile_image'] ?? null);
  $success = $error === '';
  if ($success) {
    // Refresh staff info
    $stmt->execute([$staff_id]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);
  }
}

// After a refused save the form keeps what was typed.
$typed = $error !== '' ? array_filter($_POST, 'is_string') : [];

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
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .profile-card {
      max-width: 1200px;
      margin: 30px auto;
      border-radius: 12px;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.08);
      background: var(--surface);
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
      color: var(--text-2);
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
      color: var(--text);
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
      color: var(--text-2);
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
      background: var(--surface);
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
      background: var(--ok-bg);
      color: var(--ok-text);
    }

    .alert-danger {
      background: var(--bad-bg);
      color: var(--bad-text);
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
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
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
                          value="<?= htmlspecialchars((string) ($typed['first_name'] ?? $staff['first_name'])) ?>" required>
                      </div>
                      <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" class="form-control"
                          value="<?= htmlspecialchars((string) ($typed['last_name'] ?? $staff['last_name'])) ?>" required>
                      </div>
                      <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control"
                          value="<?= htmlspecialchars((string) ($typed['email'] ?? $staff['email'])) ?>">
                      </div>
                      <div class="form-group">
                        <label>Mobile Number</label>
                        <input type="text" name="mobile_number" class="form-control"
                          value="<?= htmlspecialchars((string) ($typed['mobile_number'] ?? $staff['mobile_number'])) ?>">
                      </div>
                      <div class="form-group">
                        <label>Emergency Contact</label>
                        <input type="text" name="emergency_contact" class="form-control"
                          value="<?= htmlspecialchars((string) ($typed['emergency_contact'] ?? $staff['emergency_contact'])) ?>">
                      </div>
                    </div>

                    <div class="profile-section">
                      <h4>Address</h4>
                      <div class="form-group">
                        <label>Current Address</label>
                        <textarea name="current_address" class="form-control"
                          rows="3"><?= htmlspecialchars((string) ($typed['current_address'] ?? $staff['current_address'])) ?></textarea>
                      </div>
                      <div class="form-group">
                        <label>Permanent Address</label>
                        <textarea name="permanent_address" class="form-control"
                          rows="3"><?= htmlspecialchars((string) ($typed['permanent_address'] ?? $staff['permanent_address'])) ?></textarea>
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
                          rows="4"><?= htmlspecialchars((string) ($typed['qualifications'] ?? $staff['qualifications'])) ?></textarea>
                      </div>
                      <div class="form-group">
                        <label>Experience</label>
                        <textarea name="experience" class="form-control"
                          rows="4"><?= htmlspecialchars((string) ($typed['experience'] ?? $staff['experience'])) ?></textarea>
                      </div>
                    </div>

                    <div class="profile-section">
                      <h4>Bank Details</h4>
                      <div class="form-group">
                        <label>Bank Name</label>
                        <input type="text" name="bank_name" class="form-control"
                          value="<?= htmlspecialchars((string) ($typed['bank_name'] ?? $staff['bank_name'])) ?>">
                      </div>
                      <div class="form-group">
                        <label>Account Name</label>
                        <input type="text" name="account_name" class="form-control"
                          value="<?= htmlspecialchars((string) ($typed['account_name'] ?? $staff['account_name'])) ?>">
                      </div>
                      <div class="form-group">
                        <label>Account Number</label>
                        <input type="text" name="account_number" class="form-control" inputmode="numeric" placeholder="10 digits"
                          value="<?= htmlspecialchars((string) ($typed['account_number'] ?? $staff['account_number'])) ?>">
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
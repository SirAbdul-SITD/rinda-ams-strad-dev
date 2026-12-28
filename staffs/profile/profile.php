<?php
require_once '../settings.php';
require_once __DIR__ . '/../../includes/hr-self.php';
if (!isset($_SESSION['user_id'])) {
  die('Session user_id not set');
}
$staff_id = $_SESSION['user_id'];
$staff = hr_self_record($pdo, (int) $staff_id);
if (!$staff) {
  die('Staff profile not found.');
}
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
  <title>My Profile - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
                  <h2><?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) ?></h2>
                  <div class="designation">
                    <?= htmlspecialchars($staff['designation'] ?? '-') ?>,
                    <?= htmlspecialchars($staff['department'] ?? '-') ?>
                  </div>
                  <div class="mt-2">
                    <span class="badge badge-pill badge-primary">Status:
                      <?= $staff['status'] == 1 ? 'Active' : 'Inactive' ?></span>
                    <span class="badge badge-pill badge-secondary">Type: <?= htmlspecialchars((string) $staff['type']) ?></span>
                  </div>
                </div>
                <a href="edit_profile.php" class="btn btn-sm btn-outline-primary edit-btn"><i class="fe fe-edit"></i>
                  Edit Profile</a>
              </div>

              <div class="profile-cards-container">
                <!-- Left Card - Personal Information & Address -->
                <div class="profile-card-left">
                  <div class="profile-section">
                    <h4>Personal Information</h4>
                    <div class="row">
                      <div class="col">
                        <div class="label">Gender</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['gender']) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Date of Birth</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['dob']) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Marital Status</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['marital_status']) ?></div>
                      </div>
                    </div>
                    <div class="row">
                      <div class="col">
                        <div class="label">Email</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['email']) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Mobile Number</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['mobile_number']) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Emergency Contact</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['emergency_contact']) ?></div>
                      </div>
                    </div>
                  </div>

                  <div class="profile-section">
                    <h4>Address</h4>
                    <div class="row">
                      <div class="col">
                        <div class="label">Current Address</div>
                        <div class="value"><?= nl2br(htmlspecialchars((string) $staff['current_address'])) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Permanent Address</div>
                        <div class="value"><?= nl2br(htmlspecialchars((string) $staff['permanent_address'])) ?></div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Right Card - Employment Details, Bank Details, etc. -->
                <div class="profile-card-right">
                  <div class="profile-section">
                    <h4>Employment Details</h4>
                    <div class="row">
                      <div class="col">
                        <div class="label">Employment Date</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['employment_date']) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Contract Type</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['contract_type']) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Salary</div>
                        <div class="value"><?php $pay = $staff['salary'] ?? $staff['designation_salary']; echo $pay !== null ? '&#8358;' . number_format((float) $pay, 2) : ''; ?></div>
                      </div>
                    </div>
                    <div class="row">
                      <div class="col">
                        <div class="label">Qualifications</div>
                        <div class="value"><?= nl2br(htmlspecialchars((string) $staff['qualifications'])) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Experience</div>
                        <div class="value"><?= nl2br(htmlspecialchars((string) $staff['experience'])) ?></div>
                      </div>
                    </div>
                  </div>

                  <div class="profile-section">
                    <h4>Bank Details</h4>
                    <div class="row">
                      <div class="col">
                        <div class="label">Bank Name</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['bank_name']) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Account Name</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['account_name']) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Account Number</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['account_number']) ?></div>
                      </div>
                    </div>
                  </div>

                  <div class="profile-section" style="border-top:1px solid #eee;">
                    <div class="row">
                      <div class="col">
                        <div class="label">Created At</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['created_at']) ?></div>
                      </div>
                      <div class="col">
                        <div class="label">Last Updated</div>
                        <div class="value"><?= htmlspecialchars((string) $staff['updated_at']) ?></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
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
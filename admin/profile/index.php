<?php
// Admin portal > My Profile: the signed-in admin's own staff record, with links to what they can do for themselves.
require('../settings.php');
require_once __DIR__ . '/../../includes/hr-self.php';
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$me = hr_self_record($pdo, (int) $user_id);
$rows = [];
if ($me) {
  $rows = [
    'Name' => trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? '')),
    'Email (used to sign in)' => (string) ($me['email'] ?? ''),
    'Phone' => (string) ($me['mobile_number'] ?? ''),
    'Gender' => (string) ($me['gender'] ?? ''),
    'Department' => (string) ($me['department'] ?? ''),
    'Designation' => (string) ($me['designation'] ?? ''),
    'Employment date' => !empty($me['employment_date']) && strtotime((string) $me['employment_date']) ? date('j M Y', strtotime((string) $me['employment_date'])) : '',
    'Address' => (string) ($me['current_address'] ?? ''),
    'Bank' => trim(($me['bank_name'] ?? '') . ' ' . ($me['account_number'] ?? '')),
  ];
}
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
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card {
      border-radius: 8px;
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
          <div class="col-12 col-lg-8">
            <h2 class="h4 mb-3 page-title">My Profile</h2>
            <?php if (!empty($_SESSION['profile_saved'])): unset($_SESSION['profile_saved']); ?><div class="alert alert-success">Profile updated successfully.</div><?php endif; ?>
            <?php if (!$me): ?>
              <div class="alert alert-warning">Your account could not be found. Please log out and sign in again.</div>
            <?php else: ?>
              <div class="card shadow mb-4">
                <div class="card-body">
                  <div class="row">
                    <?php foreach ($rows as $label => $value): ?>
                      <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><?= $h($label) ?></small>
                        <span><?= $value === '' ? '<span class="text-muted">-</span>' : $h($value) ?></span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <p class="text-muted small mb-0">Your department, designation, dates and salary are kept by the super admin in HR.</p>
                </div>
                <div class="card-footer text-right">
                  <a href="../change-password.php" class="btn btn-secondary">Change password</a>
                  <a href="edit_profile.php" class="btn btn-primary">Edit profile</a>
                </div>
              </div>
              <div class="row">
                <?php foreach ([['request_leave.php', 'clock', 'Request leave'], ['my_attendance.php', 'calendar', 'My attendance'],
                  ['payslips.php', 'file-text', 'My payslips'], ['penalties.php', 'alert-triangle', 'My penalties']] as [$href, $icon, $label]): ?>
                  <div class="col-6 col-md-3 mb-4"><a class="card shadow-sm text-center p-3 h-100" href="<?= $href ?>"><span class="fe fe-<?= $icon ?> fe-24 mb-2"></span><?= $h($label) ?></a></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/apps.js"></script>
</body>

</html>

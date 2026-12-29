<?php
// Assessments > Release Results, for admins the owner has allowed (Settings > Permissions > Release results).
require_once '../settings.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
if (!admin_can($pdo, 'release_results')) {
    $GLOBALS['activity_refused'] = true;
    $_SESSION['assess_flash'] = 'Releasing results is not allowed for admins. Ask the super admin to allow it in Settings > Permissions.';
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/../../includes/result-release-ui.php';
$rel = release_page($pdo, trim((string) ($full_name ?? '')) ?: 'School office', $school_name ?: 'School');
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Release Results | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
<?= release_html($rel) ?>
    </main>
  </div>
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

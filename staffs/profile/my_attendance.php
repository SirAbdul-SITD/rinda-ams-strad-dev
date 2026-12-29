<?php
// Profile > My Attendance: the signed-in person's own days, month by month. Shared: includes/my-attendance-ui.php.
require('../settings.php');
require_once __DIR__ . '/../../includes/my-attendance-ui.php';
require_once __DIR__ . '/../../includes/ui.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>My Attendance - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <link rel="icon" href="../assets/images/logo.jpg">
  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>
<body class="vertical light">
  <div class="wrapper">
    <!-- Topnav -->
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <?= my_att_html($pdo, (int) $user_id) ?>
    </main>
  </div>
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/apps.js"></script>
</body>
</html> 
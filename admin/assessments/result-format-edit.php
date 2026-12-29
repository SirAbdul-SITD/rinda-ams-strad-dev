<?php
// The drag and drop report card builder, for admins the owner has allowed (Settings > Permissions > Result format). Saves through draft-result-format.php.
require_once '../settings.php';
require_once __DIR__ . '/../../includes/admin-permissions.php';
if (!admin_can($pdo, 'result_format')) {
    $GLOBALS['activity_refused'] = true;
    $_SESSION['assess_flash'] = 'Changing the result format is not allowed for admins. Ask the super admin to allow it in Settings > Permissions.';
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/../../includes/report-card-ui.php';
$html = rf_editor_html($pdo, 'admin', is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0);
if ($html === null) {
    header('Location: result-format.php');
    exit;
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Edit result format | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <?= rf_styles() ?>

  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
<?= $html ?>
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

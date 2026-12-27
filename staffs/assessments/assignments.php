<?php
// Assignments (homework) a teacher sets for their subjects. Parents of the
// class see them in the parent portal. Shared code: includes/assignments-ui.php.
require('../settings.php');
require_once __DIR__ . '/../../includes/assignments-ui.php';
$asgViewer = ['kind' => 'staff', 'id' => (int) $user_id, 'self' => 'assignments.php', 'file' => 'assignment-file.php'];
asg_ui_post($pdo, $asgViewer);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Assignments - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    .assignment-status {
      padding: 5px 10px;
      border-radius: 15px;
      font-size: 12px;
      font-weight: 500;
    }

    .status-active {
      background-color: #e8f5e9;
      color: #2e7d32;
    }

    .status-completed {
      background-color: #e3f2fd;
      color: #1565c0;
    }

    .status-expired {
      background-color: #ffebee;
      color: #c62828;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }

    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical light">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <?php if (isset($_GET['new']) && !asg_subjects($pdo, (int) $user_id)): /* nothing to choose from: say why instead of showing a form that cannot be sent */ ?>
        <div class="container-fluid">
          <div class="phead"><h2 class="page-title">New assignment</h2><div class="phead-actions"><a class="btn btn-secondary" href="assignments.php">Back</a></div></div>
          <section class="block"><?= ui_empty('You have no subjects or class yet', 'You can set homework once the school office adds you as the teacher of a subject, or as the class teacher of a class.', 'book', '<a class="btn btn-primary" href="../academics/support.php">Ask the school</a>') ?></section>
        </div>
      <?php else: ?>
        <?= asg_ui_html($pdo, $asgViewer) ?>
      <?php endif; ?>
    </main>
  </div>

  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script src="../js/apps.js"></script>
</body>

</html>

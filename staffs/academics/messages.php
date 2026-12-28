<?php
// Staff portal: every message the school has sent this staff member (Messages, HR, notices).
// ?id= opens one (and marks it read); "Mark all as read" clears the bell.
require('../settings.php');
require_once __DIR__ . '/../../includes/message-inbox.php';
$inbox = staff_inbox_page($pdo, (int) $user_id);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Messages - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
      /* Background color with opacity */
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

    @media (max-width: 767.98px) {
      .form-inline .form-control {
        margin: 0 0 .5rem !important;
      }

      .form-inline .btn {
        flex: 1 1 auto;
      }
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

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>


    <main role="main" class="main-content">
      <?php
      $compose = '<a href="message-class.php" class="btn btn-primary"><i class="fe fe-send" aria-hidden="true"></i> Message a class</a>';
      // The inbox is shared with the admin portal; only teachers message a class from here.
      $inboxHtml = preg_replace('/<div class="col-auto">/', '<div class="col-12 col-sm-auto btn-row mt-2 mt-sm-0">' . $compose, staff_inbox_html($pdo, $inbox), 1);
      echo str_replace('<div class="list-group-item text-center text-muted py-4">No messages yet.</div>',
          ui_empty('No messages yet', 'Messages from the school show here. You can also write to the parents of your class.', 'mail', '<a href="message-class.php" class="btn btn-secondary">Message a class</a>'), $inboxHtml);
      ?>





    </main> <!-- main -->
  </div> <!-- .wrapper -->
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

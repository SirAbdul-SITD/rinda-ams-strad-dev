<?php
// Message the parents of a whole class. Saved to each parent's portal inbox and,
// if ticked, emailed / SMSed / sent on WhatsApp (parents' own settings respected).
// Teachers see only the classes they teach (class teacher or subject teacher).
require('../settings.php');
require_once __DIR__ . '/../../includes/message-send.php';

$SCH['name'] = ($SCH['name'] ?? '') ?: ($school_name ?: 'the school');
$mc = msg_class_page($pdo, ['type' => 'staff', 'id' => (int) $user_id, 'name' => (string) $full_name], (int) $user_id, $SCH);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Message a class - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Message a class</h2>
                <p class="text-muted mb-0">Send one message to the parents of every pupil in a class.</p>
              </div>
            </div>
            <div class="row my-4">
              <div class="col-md-8">
                <?= msg_class_form($mc, 'messages.php') ?>
                <?php if (is_scalar($_GET['class_id'] ?? null) && isset($mc['classes'][(int) $_GET['class_id']])): /* came from one class: tick it */ ?>
                  <script>document.getElementById('cls<?= (int) $_GET['class_id'] ?>').checked = true;</script>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>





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

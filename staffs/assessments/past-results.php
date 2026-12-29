<?php require_once '../settings.php' ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Past Results - Assessments | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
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
    <script>
      function toggleButtonClass(button) {
        if (button.classList.contains('btn-secondary')) {
          button.classList.remove('btn-secondary');
          button.classList.add('btn-success');
        }
      }
    </script>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="phead">
              <div>
                <h2 class="page-title">Past Results</h2>
                <p>Choose an academic year and a term to see its marks. They can be changed only when the school owner has opened that term.</p>
              </div>
            </div>
            <?php $past_sessions = $pdo->query('SELECT session FROM sessions ORDER BY session DESC')->fetchAll(PDO::FETCH_COLUMN); ?>
            <?php if (!$past_sessions): ?>
            <section class="block"><?= ui_empty('No academic year yet', 'Past results show here after the first term.', 'calendar') ?></section>
            <?php else: ?>
            <form method="get" action="past-subjects.php" class="block">
              <div class="block-body pt-4">
                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label for="session">Academic year</label>
                    <select class="form-control" id="session" name="session" required>
                      <option value="">Choose…</option>
                      <?php foreach ($past_sessions as $past_session): ?>
                        <option><?= htmlspecialchars((string) $past_session, ENT_QUOTES, 'UTF-8') ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group col-md-6">
                    <label for="term">Term</label>
                    <select class="form-control" id="term" name="term" required>
                      <option value="">Choose…</option>
                      <option value="1">First Term</option>
                      <option value="2">Second Term</option>
                      <option value="3">Third Term</option>
                    </select>
                  </div>
                </div>
                <div class="btn-row">
                  <button class="btn btn-primary">See marks by subject</button>
                  <button class="btn btn-secondary" formaction="past-students.php">See marks by pupil</button>
                </div>
              </div>
            </form>
            <?php endif; ?>
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
      <!-- Menu Modal -->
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

  <script>
    function setCookie(name, value) {
      document.cookie = name + "=" + value + "; path=/";

      setTimeout(function () {
        window.location.href = 'choose-templates.php';
      }, 1);
    }
  </script>
</body>

</html>
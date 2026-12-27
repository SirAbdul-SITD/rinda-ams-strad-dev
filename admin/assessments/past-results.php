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
            <div class="w-50 mx-auto text-center justify-content-center py-5 my-5">
              <h2 class="page-title mb-0">Edit Past Results</h2>
              <p class="lead text-muted mb-0">Please select an option below to modify past student results.</p>
            </div>
            <div class="row my-4">
              <div class="col-12 col-lg-6">
                <div class="card shadow mb-4">
                  <div class="card-body">

                    <form id="view-past-result" method="POST" action="past-subjects.php">
                      <div class="modal-body">
                        <div class="row col-12">
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="session">Session</label>
                              <select class="form-control select1" required name="session">
                                <?php
                                $query = "SELECT session FROM sessions ORDER BY session DESC";
                                $stmt = $pdo->prepare($query);
                                $stmt->execute();
                                $db_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($db_sessions) < 1) {
                                  echo '<option value="" selected disabled>No Previous Session Exist</option>';
                                } else {
                                  echo "<option value='' selected>Select Session</option>";
                                  foreach ($db_sessions as $db_session):
                                    $past_sessions = $db_session['session'];
                                    echo "<option value='" . htmlspecialchars((string) $past_sessions, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars((string) $past_sessions, ENT_QUOTES, 'UTF-8') . " Session</option>";
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>

                          </div> <!-- /.col -->
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="term">Term</label>
                              <select class="form-control select1" required name="term">
                                <option value="" selected disabled>Select Term</option>
                                <option value="1">First Term</option>
                                <option value="2">Second Term</option>
                                <option value="3">Third Term</option>
                              </select>
                            </div>
                          </div> <!-- /.col -->
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="submit" class="btn mb-2 btn-success w-100">Modify Subject Marks</button>
                      </div>
                    </form>
                  </div> <!-- .card-body -->
                </div>
              </div> <!-- .col-md-->
              <div class="col-12 col-lg-6">
                <div class="card shadow mb-4">
                  <div class="card-body">

                    <form id="view-past-result" method="POST" action="past-students.php">
                      <div class="modal-body">
                        <div class="row col-12">
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="session">Session</label>
                              <select class="form-control select1" required name="session">
                                <?php
                                $query = "SELECT session FROM sessions ORDER BY session DESC";
                                $stmt = $pdo->prepare($query);
                                $stmt->execute();
                                $db_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($db_sessions) < 1) {
                                  echo '<option value="" selected disabled>No Previous Session Exist</option>';
                                } else {
                                  echo "<option value='' selected>Select Session</option>";
                                  foreach ($db_sessions as $db_session):
                                    $past_sessions = $db_session['session'];
                                    echo "<option value='" . htmlspecialchars((string) $past_sessions, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars((string) $past_sessions, ENT_QUOTES, 'UTF-8') . " Session</option>";
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>

                          </div> <!-- /.col -->
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="term">Term</label>
                              <select class="form-control select1" required name="term">
                                <option value="" selected disabled>Select Term</option>
                                <option value="1">First Term</option>
                                <option value="2">Second Term</option>
                                <option value="3">Third Term</option>
                              </select>
                            </div>
                          </div> <!-- /.col -->
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="submit" class="btn mb-2 btn-success w-100">Modify Student Marks</button>
                      </div>
                    </form>
                  </div> <!-- .card-body -->
                </div>
              </div> <!-- .col-md-->

            </div> <!-- .row -->

          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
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
<?php require_once '../settings.php' ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Past Results - Assessments | Rinda AMS</title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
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
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/sidebar.php'); ?>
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
              <h2 class="page-title mb-0">Browse Past Results</h2>
              <p class="lead text-muted mb-0">Please select to browse past results</p>
            </div>
            <div class="row my-4">
              <?php if (isset($_POST['id'])) { ?>

                <div class="col-12">
                  <div class="card shadow mb-4">
                    <div class="card-body">

                      <form id="results" method="POST" action="results.php">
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
                                    foreach ($db_sessions as $db_session) :
                                      $past_sessions = $db_session['session'];
                                      $ps = htmlspecialchars((string) $past_sessions, ENT_QUOTES, 'UTF-8');
                                      echo "<option value='$ps'>$ps Session</option>";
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
                        <input type="hidden" name="id" value="<?= (int) $_POST['id'] ?>">
                        <div class="modal-footer">
                          <button type="submit" class="btn mb-2 btn-success w-100">Browse Results</button>
                        </div>
                      </form>

                    </div> <!-- .card-body -->
                  </div>
                </div> <!-- .col-md-->

              <?php } else { ?>

                <div class="col-12">
                  <div class="row align-items-center my-3">
                    <div class="col">
                      <h2 class="mb-2 page-title">Dependants</h2>
                    </div>
                  </div>
                  <div class="row my-4">
                    <!-- Small table -->
                    <div class="col-md-12">
                      <div class="card shadow">
                        <div class="card-body">
                          <!-- table -->
                          <table class="table datatables" id="dataTable-1">
                            <thead>
                              <tr>
                                <th>#</th>
                                <th>Admission No.</th>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Action</th>
                              </tr>
                            </thead>
                            <tbody>
                              <?php
                              try {
                                $sql = "SELECT DISTINCT s.firstName, s.id, s.admission_no, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class
                                FROM students s
                                INNER JOIN classes c ON s.class_id = c.id
                                INNER JOIN parent_student p ON p.student_id = s.id
                                WHERE s.status = 1 AND p.parent_id = :user AND p.status = 1";

                                $stmt = $pdo->prepare($sql);
                                $stmt->bindParam(':user', $user_id);
                                $stmt->execute();
                                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                              } catch (PDOException $e) {
                                // The details go to the server log, not to the page.
                                error_log('parent past-results: ' . $e->getMessage());
                                echo 'This information could not be loaded. Please try again later.';
                                die();
                              }

                              foreach ($students as $index => $student) : ?>
                                <tr>
                                  <td>
                                    <?= $index + 1 ?>
                                  </td>
                                  <td>
                                    <?= htmlspecialchars((string) $student['admission_no'], ENT_QUOTES, 'UTF-8') ?>
                                  </td>
                                  <td>
                                    <?= htmlspecialchars((string) $student['full_name'], ENT_QUOTES, 'UTF-8') ?>
                                  </td>
                                  <td>
                                    <?= htmlspecialchars((string) $student['class'], ENT_QUOTES, 'UTF-8') ?>
                                  </td>

                                  <td>
                                    <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                      <span class="text-muted sr-only">Action</span>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                      <form action="" method="post">
                                        <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                                        <button type="submit" class="dropdown-item">View</button>
                                      </form>

                                    </div>
                                  </td>
                                </tr>
                              <?php endforeach; ?>

                            </tbody>
                          </table>
                        </div>
                      </div>
                    </div> <!-- simple table -->


                  </div> <!-- end section -->
                </div> <!-- .col-12 -->

              <?php } ?>


            </div> <!-- .row -->

          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
      <!-- Menu Modal -->
      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/apps.js"></script>

  <script>
    function setCookie(name, value) {
      document.cookie = name + "=" + value + "; path=/";

      setTimeout(function() {
        window.location.href = 'choose-templates.php';
      }, 1);
    }
  </script>
</body>

</html>
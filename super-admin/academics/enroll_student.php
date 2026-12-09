<?php
require '../settings.php';

?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Enroll into Islamiyyah - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 8px;
    }

    .modal-shortcut .con-item {
      transition: transform 0.2s ease, color 0.2s ease;
    }

    .modal-shortcut .con-item:hover {
      transform: scale(1.05);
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
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <!--<form class="form-inline mr-auto searchform text-muted">-->
      <!--  <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"-->
      <!--    placeholder="Type something..." aria-label="Search">-->
      <!--</form>-->
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
            <i class="fe fe-sun fe-16"></i>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li>
        <li class="nav-item nav-notif">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>

          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php
              if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= $full_name; ?>
              </p>
              <strong>
                <?= $account_type; ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile/index.php">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php require_once __DIR__ . '/sidebar.php'; ?>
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
              <h2 class="page-title mb-0">Enroll an existing student into islamiyyah</h2>
              <p class="lead text-muted mb-0">Please select islamiyyah class and days</p>
            </div>
            <div class="row my-4">

              <div class="col-12">
                <div class="card shadow mb-4">
                  <div class="card-body">

                    <form id="results" method="POST">
                      <div class="modal-body">


                        <div class="row col-12">
                          <div class="col-md-12">
                            <div class="form-group mb-3">
                              <label for="dependant">Select Student</label>
                              <select class="form-control select1" required name="id">
                                <?php
                                // Active students not already in an Islamiyyah class
                                $sql = "SELECT s.id, s.admission_no, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class
                                  FROM students s
                                  LEFT JOIN classes c ON s.class_id = c.id
                                  WHERE s.status = 1 AND (s.`2ndClass_id` IS NULL OR s.`2ndClass_id` = 0)
                                  ORDER BY s.firstName, s.lastName";
                                $students = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
                                if (count($students) === 0) {
                                  echo '<option value="" selected disabled>No students available to enroll</option>';
                                } else {
                                  echo "<option value='' selected disabled>Select Student</option>";
                                  foreach ($students as $student):
                                    $label = $student['full_name'] . ($student['class'] ? ' — ' . $student['class'] : '') . ($student['admission_no'] ? ' (' . $student['admission_no'] . ')' : '');
                                    echo '<option value="' . (int) $student['id'] . '">' . htmlspecialchars($label) . '</option>';
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>

                          </div> <!-- /.col -->



                        </div>

                        <div class="row col-12">

                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="class">Class</label>
                              <select class="form-control select1" required name="class">
                                <?php
                                $query = "SELECT c.id, c.class FROM classes c
                                  WHERE c.section_id = COALESCE((SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1), 3)
                                  ORDER BY c.class";
                                $classes = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
                                if (count($classes) === 0) {
                                  echo '<option value="" selected disabled>No Islamiyyah classes set up</option>';
                                } else {
                                  echo "<option value='' selected disabled>Select Class</option>";
                                  foreach ($classes as $class):
                                    echo '<option value="' . (int) $class['id'] . '">' . htmlspecialchars($class['class']) . '</option>';
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>

                          </div> <!-- /.col -->


                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="days">Days</label>
                              <select class="form-control select1" required name="days">
                                <option value='' selected disabled>Select Days</option>
                                <option value='Weekends Only'>Weekends Only</option>
                                <option value='Weekdays & Weekends'>Weekdays & Weekends</option>
                              </select>
                            </div>
                          </div> <!-- /.col -->
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="submit" class="btn mb-2 btn-primary w-100">Enroll In Islamiyyah</button>
                      </div>
                    </form>

                  </div> <!-- .card-body -->
                </div>
              </div> <!-- .col-md-->

            </div> <!-- .row -->

          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->

      <!-- success Modal -->
      <div class="modal fade" id="successModal" tabindex="-1" role="dialog" aria-labelledby="successModalTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header justify-content-center">
              <h5 class="modal-title text-center" id="successModalTitle">Route Fare</h5>
            </div>
            <form id="proceed-new" method="GET" action="../administration/islamiyyah.php">
              <div class="modal-body">
                <p class="text-center">Below is the fare for your route configuration, please make this payment to the
                  below account to enroll <span id="student_name"></span> on school islamiyyah</p>

                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group mb-3">
                      <label for="bank_name">Bank Name:</label>
                      <input type="text" name="bank_name" disabled class="form-control" required value="<?= htmlspecialchars($SCH['bank_name']) ?>">
                    </div>

                  </div> <!-- /.col -->
                  <div class="col-md-6">
                    <div class="form-group mb-3">
                      <label for="account_name">Account Name:</label>
                      <input type="text" name="account_name" disabled class="form-control" required
                        value="<?= htmlspecialchars($SCH['bank_account_name']) ?>">
                    </div>
                  </div> <!-- /.col -->
                </div>
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group mb-3">
                      <label for="account_number">Account Number:</label>
                      <input type="text" name="account_number" disabled class="form-control" required
                        value="<?= htmlspecialchars($SCH['bank_account_number']) ?>">
                    </div>

                  </div> <!-- /.col -->
                  <div class="col-md-6">
                    <div class="form-group mb-3">
                      <label for="payment_amount">Payment Amount:</label>
                      <input type="text" disabled name="payment_amount" id="amount" class="form-control" required>
                    </div>
                  </div> <!-- /.col -->
                </div>
              </div>
              <input type="hidden" name="student_id" id="student_id" class="form-control" required>
              <input type="hidden" name="route_id" id="route_id" class="form-control" required>
              <input type="hidden" name="amount_fare" id="amount_fare" class="form-control" required>
              <div class="modal-footer">
                <button type="submit" class="btn mb-2 btn-success w-100">Click to subscribe</button>
              </div>
            </form>
          </div>
        </div>
      </div>


      <!-- Loading Modal -->
      <div class="modal fade" id="loadingModal" tabindex="-1" role="dialog" aria-labelledby="loadingModalTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="card col-12 loader">
            <div class="mt-4" style="align-self: center">
              <div class="logo mb-3">
                <img src="../assets/images/logo.jpg">
                <div class="clock">
                  <div class="hand hour"></div>
                  <div class="hand minute"></div>
                </div>
              </div>
              <strong>Processing <span class="dot-flashing"></span></strong>
            </div>
          </div>
        </div>
      </div>






      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">

                    <div class="col text-center">
                      <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button>
            </div>
          </div>
        </div>
      </div>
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

      setTimeout(function () {
        window.location.href = '../messages/choose-templates.php';
      }, 1);
    }
  </script>
  <!-- Global site tag (gtag.js) - Google Analytics -->

  <script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
      dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'UA-56159088-1');
  </script>

  <script>
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var iconClass = success ? 'fa fa-check-circle' : 'fa fa-times-circle';
      var icon = document.createElement('i');
      icon.className = iconClass;
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);

      setTimeout(function () {
        popup.remove();
      }, 7000);
    }


    $(document).ready(function () {
      $('#results').submit(function (event) {
        event.preventDefault(); // Prevent the default form submission

        // Serialize form data
        var formData = $(this).serialize();

        // Submit form data via AJAX
        $.ajax({
          url: 'subscribe-islamiyyah-proccess.php',
          type: 'POST',
          data: formData,
          dataType: 'json',
          beforeSend: function () {
            $('#loadingModal').modal({
              backdrop: 'static',
              keyboard: false
            });
          },
          success: function (response) {
            setTimeout(function () {
              $('#loadingModal').modal('hide');


              if (response.success) {
                displayPopup(response.message, true);

                setTimeout(function () {
                  window.location.href = '../administration/islamiyyah-membership.php';
                }, 1500);

              } else {
                displayPopup(response.message, false);
              }
            }, 500);
          },
          error: function (xhr, status, error) {
            $('#loadingModal').modal('hide');
            displayPopup('Could not enroll the student. Please try again.', false);
            console.error(xhr, status, error);
            // Handle errors if any
          }
        });
      });
    });
  </script>


</body>

</html>
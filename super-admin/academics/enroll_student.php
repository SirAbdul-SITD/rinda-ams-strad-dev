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

                <?php $bankSet = !isset($SCH['bank_set']) || $SCH['bank_set']; // false until the school saves its own account in Settings ?>
                <?php if (!$bankSet) { ?>
                  <p class="text-center"><strong>Pay into <?= htmlspecialchars((string) ($SCH['bank_sentence'] ?? ''), ENT_QUOTES, 'UTF-8') ?>.</strong></p>
                <?php } ?>
                <div class="row"<?= $bankSet ? '' : ' style="display:none"' ?>>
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
                  <div class="col-md-6"<?= $bankSet ? '' : ' style="display:none"' ?>>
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






      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>
      <!-- Menu Modal -->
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
        window.location.href = '../messages/choose-templates.php';
      }, 1);
    }
  </script>

  <script>
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var iconClass = success ? 'fe fe-check-circle' : 'fe fe-x-octagon';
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
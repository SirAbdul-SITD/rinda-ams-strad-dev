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
  <title>Subscribe - Shuttle | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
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



    .loader {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      text-align: center;
      width: 160px;
      height: 160px
    }

    .logo {
      width: 90px;
      /* Adjust the size of the logo as needed */
      height: 90px;
      /* Adjust the size of the logo as needed */
      border-radius: 50%;
      overflow: hidden;
      position: relative;
    }

    .logo img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .clock {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
    }

    .hand {
      width: 2px;
      /* Adjust the width of the clock hands as needed */
      height: 40px;
      /* Adjust the height of the clock hands as needed */
      background-color: whitesmoke;
      /* Blue color */
      position: absolute;
      top: 50%;
      left: 50%;
      transform-origin: top;
    }

    .hour {
      animation: rotateHour 12s infinite linear;
    }

    .minute {
      height: 30px;
      /* Adjust the height of the minute hand */
      animation: rotateMinute 70s infinite linear;
    }

    @keyframes rotateHour {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }

    @keyframes rotateMinute {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }

    .dot-flashing {
      display: inline-block;
      width: 10px;
      height: 10px;
      background-color: green;
      /* Blue color */
      border-radius: 50%;
      animation: dot-flashing 1s infinite;
    }

    @keyframes dot-flashing {

      0%,
      10% {
        opacity: 0;
      }

      20% {
        opacity: 1;
      }

      30% {
        opacity: 0;
      }

      40% {
        opacity: 1;
      }

      50% {
        opacity: 0;
      }

      60% {
        opacity: 1;
      }

      70% {
        opacity: 0;
      }

      100% {
        opacity: 1;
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
              <h2 class="page-title mb-0">Subcribe to school shuttle</h2>
              <p class="lead text-muted mb-0">Please select route options to calculate shuttle fee</p>
            </div>
            <div class="row my-4">

              <div class="col-12">
                <div class="card shadow mb-4">
                  <div class="card-body">

                    <form id="results" method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                      <div class="modal-body">


                        <div class="row col-12">
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="dependant">Select Dependant</label>
                              <select class="form-control select1" required name="id">
                                <?php
                                $sql = "SELECT DISTINCT s.firstName, s.id, s.admission_no, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class
                                  FROM students s
                                  INNER JOIN classes c ON s.class_id = c.id
                                  INNER JOIN parent_student p ON p.student_id = s.id
                                  WHERE s.status = 1 AND p.parent_id = :user AND p.status = 1";

                                $stmt = $pdo->prepare($sql);
                                $stmt->bindParam(':user', $user_id);
                                $stmt->execute();
                                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($students) > !0) {
                                  echo '<option value="" selected disabled>You  Have No Dependant</option>';
                                } else {
                                  echo "<option value='' selected disabled>Select Dependant</option>";
                                  foreach ($students as $student) :
                                    $dependant = htmlspecialchars((string) $student['full_name'], ENT_QUOTES, 'UTF-8');
                                    $dependant_id = (int) $student['id'];
                                    echo "<option value='$dependant_id'>$dependant</option>";
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>

                          </div> <!-- /.col -->
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="route">Routes</label>
                              <select class="form-control select1" required name="route">
                                <?php
                                $query = "SELECT DISTINCT route FROM routes";
                                $stmt = $pdo->query($query);
                                $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($routes) > !0) {
                                  echo '<option value="" selected disabled>None</option>';
                                } else {
                                  echo "<option value='' selected disabled>Select Route</option>";
                                  foreach ($routes as $route) :
                                    $shuttle_route = htmlspecialchars((string) $route['route'], ENT_QUOTES, 'UTF-8');
                                    echo "<option value='$shuttle_route'>$shuttle_route</option>";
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
                              <label for="type">Type</label>
                              <select class="form-control select1" required name="type">
                                <?php
                                $query = "SELECT DISTINCT type FROM routes";
                                $stmt = $pdo->query($query);
                                $types = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($types) > !0) {
                                  echo '<option value="" selected disabled>None</option>';
                                } else {
                                  echo "<option value='' selected disabled>Select Type</option>";
                                  foreach ($types as $type) :
                                    $shuttle_type = htmlspecialchars((string) $type['type'], ENT_QUOTES, 'UTF-8');
                                    echo "<option value='$shuttle_type'>$shuttle_type</option>";
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>

                          </div> <!-- /.col -->
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="category">Category</label>
                              <select class="form-control select1" required name="category">
                                <?php
                                $query = "SELECT DISTINCT category FROM routes";
                                $stmt = $pdo->query($query);
                                $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($categories) > !0) {
                                  echo '<option value="" selected disabled>None</option>';
                                } else {
                                  echo "<option value='' selected disabled>Select category</option>";
                                  foreach ($categories as $category) :
                                    $shuttle_category = htmlspecialchars((string) $category['category'], ENT_QUOTES, 'UTF-8');
                                    echo "<option value='$shuttle_category'>$shuttle_category</option>";
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>
                          </div> <!-- /.col -->
                        </div>

                        <small class="col-12">Subscription validity: 1 Term</small>
                      </div>
                      <div class="modal-footer">
                        <button type="submit" class="btn mb-2 btn-primary w-100">Calculate fare</button>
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
      <div class="modal fade" id="successModal" tabindex="-1" role="dialog" aria-labelledby="successModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header justify-content-center">
              <h5 class="modal-title text-center" id="successModalTitle">Route Fare</h5>
            </div>
            <form id="proceed-new" method="POST" action="shuttle.php"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
              <div class="modal-body">
                <p class="text-center">Below is the fare for your route configuration, please make this payment to the below account to enroll <span id="student_name"></span> on school shuttle</p>

                <?php if (!empty($SCH['bank_set'])): /* the school has saved its own bank account (Settings) */ ?>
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
                      <input type="text" name="account_name" disabled class="form-control" required value="<?= htmlspecialchars($SCH['bank_account_name']) ?>">
                    </div>
                  </div> <!-- /.col -->
                </div>
                <?php else: ?>
                <p class="text-center"><strong>Please pay to <?= htmlspecialchars((string) $SCH['bank_sentence'], ENT_QUOTES, 'UTF-8') ?>.</strong></p>
                <?php endif; ?>
                <div class="row">
                  <?php if (!empty($SCH['bank_set'])): /* account number only when the school has saved its account */ ?>
                  <div class="col-md-6">
                    <div class="form-group mb-3">
                      <label for="account_number">Account Number:</label>
                      <input type="text" name="account_number" disabled class="form-control" required value="<?= htmlspecialchars($SCH['bank_account_number']) ?>">
                    </div>

                  </div> <!-- /.col -->
                  <?php endif; ?>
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
      <div class="modal fade" id="loadingModal" tabindex="-1" role="dialog" aria-labelledby="loadingModalTitle" aria-hidden="true">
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






      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
      <!-- Menu Modal -->
      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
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

      setTimeout(function() {
        popup.remove();
      }, 7000);
    }


    $(document).ready(function() {
      $('#results').submit(function(event) {
        event.preventDefault(); // Prevent the default form submission

        // Serialize form data
        var formData = $(this).serialize();

        // Submit form data via AJAX
        $.ajax({
          url: 'subscribe-shuttle-proccess.php',
          type: 'POST',
          data: formData,
          dataType: 'json',
          beforeSend: function() {
            $('#loadingModal').modal({
              backdrop: 'static',
              keyboard: false
            });
          },
          success: function(response) {
            setTimeout(function() {
              $('#loadingModal').modal('hide');

              if (response.success) {
                var amount = response.amount;
                var student_id = response.student_id;
                var student_name = response.student_name;
                var route_id = response.route_id;

                document.getElementById("amount_fare").value = amount;
                document.getElementById("amount").value = amount;
                document.getElementById("student_id").value = student_id;
                document.getElementById("route_id").value = route_id;
                document.getElementById("student_name").textContent = student_name;

                $('#successModal').modal({

                  keyboard: false
                });
              } else {
                displayPopup(response.message, false);
              }
            }, 500);
          },
          error: function(xhr, status, error) {
            $('#loadingModal').modal('hide');
            displayPopup('Something went wrong. Please try again.', false);
            console.error(xhr, status, error);
            // Handle errors if any
          }
        });
      });
    });
  </script>


</body>

</html>
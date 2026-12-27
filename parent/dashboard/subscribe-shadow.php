<?php
require '../settings.php';
require_once __DIR__ . '/../../includes/service-plans.php';

?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Subscribe - Shadow | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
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
              <h2 class="page-title mb-0">Subcribe to school shadow</h2>
              <p class="lead text-muted mb-0">Please select options to calculate fee</p>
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
                                $sql = "SELECT DISTINCT s.firstName, s.id, s.admission_no, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class, c.section_id
                                  FROM students s
                                  INNER JOIN classes c ON s.class_id = c.id
                                  INNER JOIN parent_student p ON p.student_id = s.id
                                  WHERE s.status = 1 AND p.parent_id = :user AND p.status = 1";

                                $stmt = $pdo->prepare($sql);
                                $stmt->bindParam(':user', $user_id);
                                $stmt->execute();
                                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                // Plans come from the school's own list; a child with no plan for its class can't be chosen.
                                $childPlans = service_plans_by_child($pdo, 'shadow', array_column($students, 'id'));
                                echo '<option value="" selected disabled>' . ($students ? 'Select Dependant' : 'You Have No Dependant') . '</option>';
                                foreach ($students as $student) {
                                  $dependant = htmlspecialchars((string) $student['full_name'], ENT_QUOTES, 'UTF-8');
                                  $dependant_id = (int) $student['id'];
                                  echo empty($childPlans[$dependant_id])
                                    ? "<option value='$dependant_id' disabled>$dependant (no plan for this class)</option>"
                                    : "<option value='$dependant_id'>$dependant</option>";
                                }
                                ?>
                              </select>
                            </div>

                          </div> <!-- /.col -->
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="plan_id">Plan</label>
                              <select class="form-control" required name="plan_id" id="plan_id">
                                <option value="" selected disabled>Select Dependant first</option>
                                <?php
                                $planRows = $planFor = [];
                                foreach ($childPlans as $cid => $list) {
                                  foreach ($list as $p) {
                                    $planRows[(int) $p['id']] = $p;
                                    $planFor[(int) $p['id']][] = $cid;
                                  }
                                }
                                foreach ($planRows as $pid => $p): ?>
                                  <option value="<?= $pid ?>" data-children=",<?= implode(',', $planFor[$pid]) ?>,"><?= htmlspecialchars(trim((string) $p['category']) . ' (' . trim((string) $p['duration']) . ') - ₦' . number_format((float) $p['amount'], 2), ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                              </select>
                            </div>
                          </div> <!-- /.col -->
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="duration">Duration</label>
                              <select class="form-control select1" required name="duration">
                                <option value='1'>A Month</option>
                                <option value='2'>Whole Term</option>
                              </select>
                            </div>
                          </div> <!-- /.col -->
                        </div>

                      </div>
                      <div class="modal-footer">
                        <button type="submit" class="btn mb-2 btn-primary w-100">Calculate fees</button>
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
              <h5 class="modal-title text-center" id="successModalTitle">shadow Fee</h5>
            </div>
            <form id="proceed-new" method="POST" action="shadow.php"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
              <div class="modal-body">
                <p class="text-center">Below is the amount for the selected shadow options, please make this payment to the below account to enroll <span id="student_name"></span> on school shadow</p>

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
              <input type="hidden" name="shadow_id" id="shadow_id" class="form-control" required>
              <input type="hidden" name="duration" id="duration" class="form-control" required>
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


    // Only the plans the school offers for the chosen child (the server checks this too).
    var planOptions = $('#plan_id option[data-children]').detach();
    $('#results [name=id]').on('change', function() {
      var child = ',' + this.value + ',';
      var fits = planOptions.filter(function() { return $(this).attr('data-children').indexOf(child) !== -1; });
      $('#plan_id').find('option[data-children]').detach();
      $('#plan_id').find('option').first().text('Select Plan');
      $('#plan_id').append(fits).prop('selectedIndex', fits.length === 1 ? 1 : 0);
    });

    $(document).ready(function() {
      $('#results').submit(function(event) {
        event.preventDefault(); // Prevent the default form submission

        // Serialize form data
        var formData = $(this).serialize();

        // Submit form data via AJAX
        $.ajax({
          url: 'subscribe-shadow-proccess.php',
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
                var formatted_amount = response.formatted_amount;
                var amount = response.amount;
                var student_id = response.student_id;
                var student_name = response.student_name;
                var shadow_id = response.shadow_id;
                var duration = response.duration;

                document.getElementById("amount_fare").value = amount;
                document.getElementById("amount").value = formatted_amount;
                document.getElementById("student_id").value = student_id;
                document.getElementById("duration").value = duration;
                document.getElementById("shadow_id").value = shadow_id;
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
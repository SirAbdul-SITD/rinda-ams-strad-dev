<?php
require '../settings.php';
require_once __DIR__ . '/../includes/own-islamiyyah.php';

// The price of each class and choice of days, so parents see it before they enroll.
$islClasses = $islPrices = [];
try {
  $islClasses = islamiyyah_open_classes($pdo);
  foreach ($islClasses as $c) {
    foreach (['Weekends Only', 'Weekdays & Weekends'] as $d) {
      $lines = islamiyyah_bill(islamiyyah_fees_for($pdo, (int) $c['id'], $d), max(1, min(3, (int) $term)));
      $islPrices[(int) $c['id']][$d] = array_sum(array_column($lines, 1));
    }
  }
} catch (Throwable $e) {
  error_log('parent islamiyyah prices: ' . $e->getMessage());
  $islClasses = $islPrices = [];
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Subscribe - Islamiyyah | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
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
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['title' => 'Islamiyyah', 'back' => 'dashboard/islamiyyah.php']); ?>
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
            <div class="phead"><div><h1 class="page-title">Enroll in Islamiyyah</h1><p>Choose your child, the Islamiyyah class and the days.</p></div></div>
            <div class="row">

              <div class="col-12">
                <div class="card shadow mb-4">
                  <div class="card-body">

                    <form id="results" method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                        <div class="row">
                          <div class="col-md-12">
                            <div class="form-group mb-3">
                              <label for="child">Child</label>
                              <select class="form-control select1" required name="id" id="child">
                                <?php
                                $sql = "SELECT DISTINCT s.firstName, s.id, s.admission_no, s.class_id, s.`2ndClass_id` AS second_id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class
                                  FROM students s
                                  INNER JOIN classes c ON s.class_id = c.id
                                  INNER JOIN parent_student p ON p.student_id = s.id
                                  WHERE s.status = 1 AND p.parent_id = :user AND p.status = 1";

                                $stmt = $pdo->prepare($sql);
                                $stmt->bindParam(':user', $user_id);
                                $stmt->execute();
                                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($students) === 0) {
                                  echo '<option value="" selected disabled>No child linked yet</option>';
                                } else {
                                  echo "<option value='' selected disabled>Choose a child</option>";
                                  foreach ($students as $student) :
                                    $child_name = htmlspecialchars((string) $student['full_name'], ENT_QUOTES, 'UTF-8');
                                    $child_id = (int) $student['id'];
                                    // The Islamiyyah class the child is already in, so it is chosen for the parent.
                                    $in = array_intersect([(int) $student['second_id'], (int) $student['class_id']], array_map('intval', array_column($islClasses, 'id')));
                                    $child_class = $in ? reset($in) : '';
                                    echo "<option value='$child_id' data-class='$child_class'>$child_name</option>";
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>

                          </div> <!-- /.col -->

                        </div>

                        <div class="row">

                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="pick_class">Class</label>
                              <select class="form-control select1" required name="class" id="pick_class">
                                <?php
                                $classes = $islClasses;

                                if (count($classes) === 0) {
                                  echo '<option value="" selected disabled>No class is open yet. Please ask the school.</option>';
                                } else {
                                  echo "<option value='' selected disabled>Select Class</option>";
                                  foreach ($classes as $class) :
                                    $islamiyyah_class_id = (int) $class['id'];
                                    $islamiyyah_class_name = htmlspecialchars((string) $class['class'], ENT_QUOTES, 'UTF-8');
                                    echo "<option value='$islamiyyah_class_id'>$islamiyyah_class_name</option>";
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>

                          </div> <!-- /.col -->

                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="pick_days">Days</label>
                              <select class="form-control select1" required name="days" id="pick_days">
                                <option value='' selected disabled>Select Days</option>
                                <option value='Weekends Only'>Weekends Only</option>
                                <option value='Weekdays & Weekends'>Weekdays & Weekends</option>
                              </select>
                            </div>
                          </div> <!-- /.col -->
                        </div>
                      <input type="hidden" name="shown_total" id="shown_total" value="">
                      <p id="islPrice" role="status" aria-live="polite"></p>
                      <button type="submit" class="btn btn-primary btn-block">Enroll in Islamiyyah</button>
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
            <form id="proceed-new" method="POST" action="islamiyyah.php"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
              <div class="modal-body">
                <p class="text-center">Below is the fare for your route configuration, please make this payment to the below account to enroll <span id="student_name"></span> on school islamiyyah</p>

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
      <div class="modal" id="loadingModal" tabindex="-1" role="dialog" aria-labelledby="loadingModalTitle" aria-hidden="true">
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
      var prices = <?= json_encode((object) $islPrices, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      function price() {
        var c = prices[$('#pick_class').val()];
        var p = c && c[$('#pick_days').val()];
        return p ? '\u20A6' + Number(p).toLocaleString('en-NG', { minimumFractionDigits: 2 }) : '';
      }
      $('#child').on('change', function() {
        var c = $('#child option:selected').data('class');
        if (c) $('#pick_class').val(String(c)).trigger('change');
      });
      $('#pick_class, #pick_days').on('change', function() {
        var p = price(), c = prices[$('#pick_class').val()];
        $('#shown_total').val(p ? c[$('#pick_days').val()] : '');
        $('#islPrice').text(p ? 'Fees for the rest of this session: ' + p + '. They are added to your Fees page when you enroll.' : '');
      });

      $('#results').submit(function(event) {
        event.preventDefault(); // Prevent the default form submission
        var p = price();
        if (!confirm('Enroll ' + $('#child option:selected').text().trim() + ' in Islamiyyah?' + (p ? ' Fees of ' + p + ' will be added to your Fees page.' : ''))) return;

        // Serialize form data
        var formData = $(this).serialize();

        // Submit form data via AJAX
        $.ajax({
          url: 'subscribe-islamiyyah-proccess.php',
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
                displayPopup(response.message, true);

                setTimeout(function() {
                  window.location.href = 'islamiyyah.php';
                }, 500);

              } else {
                displayPopup(response.message, false);
              }
            }, 500);
          },
          error: function(xhr, status, error) {
            $('#loadingModal').modal('hide');
            displayPopup('The enrolment did not go through. Please try again.', false);
            console.error(xhr, status, error);
            // Handle errors if any
          }
        });
      });
    });
  </script>


</body>

</html>
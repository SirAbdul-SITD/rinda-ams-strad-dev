<?php
require '../settings.php';
require_once __DIR__ . '/../includes/own-service.php';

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
            <div class="phead"><div><h1 class="page-title">Subscribe to the school shuttle</h1><p>Choose your child and the route to see the fare.</p></div></div>
            <div class="row">

              <div class="col-12">
                <div class="card shadow mb-4">
                  <div class="card-body">

                    <form id="results" method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                        <div class="row">
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="child">Child</label>
                              <select class="form-control select1" required name="id" id="child">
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

                                if (count($students) === 0) {
                                  echo '<option value="" selected disabled>No child linked yet</option>';
                                } else {
                                  echo "<option value='' selected disabled>Choose a child</option>";
                                  foreach ($students as $student) :
                                    $child_name = htmlspecialchars((string) $student['full_name'], ENT_QUOTES, 'UTF-8');
                                    $child_id = (int) $student['id'];
                                    echo "<option value='$child_id'>$child_name</option>";
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>

                          </div> <!-- /.col -->
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="pick_route">Routes</label>
                              <select class="form-control select1" required name="route" id="pick_route">
                                <?php
                                // Only what the school's own list has: the type and the days follow from the route.
                                $routes = $pdo->query('SELECT route, type, category FROM routes ORDER BY route, type, category')->fetchAll(PDO::FETCH_ASSOC);
                                echo '<option value="" selected disabled>' . ($routes ? 'Select Route' : 'None') . '</option>';
                                foreach (array_unique(array_column($routes, 'route')) as $route) {
                                  $shuttle_route = htmlspecialchars((string) $route, ENT_QUOTES, 'UTF-8');
                                  echo "<option value='$shuttle_route'>$shuttle_route</option>";
                                }
                                ?>
                              </select>
                            </div>
                          </div> <!-- /.col -->
                        </div>

                        <div class="row">
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="pick_type">Type</label>
                              <select class="form-control select1" required name="type" id="pick_type">
                                <option value="" selected disabled>Choose a route first</option>
                              </select>
                            </div>

                          </div> <!-- /.col -->
                          <div class="col-md-6">
                            <div class="form-group mb-3">
                              <label for="pick_category">Days</label>
                              <select class="form-control select1" required name="category" id="pick_category">
                                <option value="" selected disabled>Choose a route first</option>
                              </select>
                            </div>
                          </div> <!-- /.col -->
                        </div>

                        <p class="text-muted">This covers one term.</p>
                      <button type="submit" class="btn btn-primary btn-block">Calculate fare</button>
                    </form>

                  </div> <!-- .card-body -->
                </div>
              </div> <!-- .col-md-->

            </div> <!-- .row -->

          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->

      <?= parent_service_sheet('shuttle', ['student_id', 'route_id', 'amount_fare']) ?>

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


    // The types of the chosen route, then the days of that type. A single choice is made already.
    var shuttleRoutes = <?= json_encode($routes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    function shuttleFill(select, values, ask) {
      var all = values.filter(function(v, i) { return values.indexOf(v) === i; });
      select.empty();
      if (all.length !== 1) $('<option>').val('').text(ask).prop({ disabled: true, selected: true }).appendTo(select);
      all.forEach(function(v) { $('<option>').val(v).text(v).appendTo(select); });
      select.trigger('change');
    }
    $('#pick_route').on('change', function() {
      var route = this.value;
      shuttleFill($('#pick_type'), shuttleRoutes.filter(function(r) { return r.route === route; }).map(function(r) { return r.type; }), 'Select Type');
    });
    $('#pick_type').on('change', function() {
      var route = $('#pick_route').val(), type = $(this).val();
      shuttleFill($('#pick_category'), shuttleRoutes.filter(function(r) { return r.route === route && r.type === type; }).map(function(r) { return r.category; }), type ? 'Select days' : 'Choose a type first');
    });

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
                document.getElementById("amount").textContent = amount;
                document.getElementById("student_id").value = student_id;
                document.getElementById("route_id").value = route_id;
                document.getElementById("student_name").textContent = student_name;

                $('#proceed-new [type=submit]').text('Subscribe ' + student_name.split(' ')[0] + ', ' + document.getElementById('amount').textContent.replace('₦ ', '₦').replace(/\.00$/, ''));
                $('#successModal').modal();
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
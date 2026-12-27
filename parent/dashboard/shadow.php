<?php
require_once('../settings.php');
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../../includes/service-plans.php';

// Subscribe only this parent's own children (the student id comes from the form).
if (isset($_POST['shadow_id'], $_POST['student_id'], $_POST['amount_fare'], $_POST['duration']) && parent_owns_student($pdo, $user_id, $_POST['student_id'])
  && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {

  // Price and option come from the server's quote (subscribe-shadow-proccess.php),
  // not from the browser, so the amount can't be edited.
  $quote = sub_quote_get('shadow', $_POST['student_id']);
  if ($quote) {
    service_subscribe($pdo, 'shadow', $quote, (int) $_POST['student_id'], (int) $user_id, (string) $curr_session, (int) $term);
  }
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
  <title>Shadow | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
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
  </style>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/sidebar.php'); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row">
              <!-- Small table -->
              <div class="col-md-12 my-4">
                <div class="row align-items-center my-3">
                  <div class="col">
                    <h3 class="page-title">Shadow</h3>
                  </div>
                  <div class="col-auto">
                    <a href="subscribe-shadow.php">
                      <button type="button" class="btn btn-primary"><span class="fe fe-plus fe-16 mr-3"></span>Subscribe</button></a>
                  </div>
                </div>
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table table-borderless table-hover">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Dependant</th>
                          <th>Duration</th>
                          <th>Fee</th>
                          <th>Start Date</th>
                          <th>End Date</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php

                        // The price shown is the one agreed when subscribing (the school's list shows the same).
                        $shadowes = service_subscriptions($pdo, 'shadow', (int) $user_id, (string) $curr_session, (int) $term);



                        if (count($shadowes) > 0) {
                          // Loop through each shadow and display it in the table
                          foreach ($shadowes as $index => $shadow) {
                            echo "<tr>";
                            echo "<td>" . ($index + 1) . "</td>";
                            echo "<td>" . htmlspecialchars((string) $shadow['full_name'], ENT_QUOTES, 'UTF-8') . "</td>";
                            echo "<td>" . htmlspecialchars(service_duration_label('shadow', $shadow['duration']), ENT_QUOTES, 'UTF-8') . "</td>";
                            echo "<td>₦ " . number_format((float) $shadow['fee'], 2) . "</td>";

                            // The subscription starts when the school records the payment.
                            $started = !empty($shadow['payment_date']) && $shadow['payment_date'] !== '0000-00-00';
                            $length = strtolower(service_duration_label('shadow', $shadow['duration']));
                            $ends = strpos($length, 'session') !== false ? 'End of session'
                              : (strpos($length, 'month') !== false ? ($started ? date('Y-m-d', strtotime($shadow['payment_date'] . ' +1 month')) : '') : 'End of term');
                            echo "<td>" . ($started ? htmlspecialchars((string) $shadow['payment_date'], ENT_QUOTES, 'UTF-8') : 'Not started') . "</td>";
                            echo "<td>" . ($started ? $ends : 'Not started') . "</td>";

                            if ($shadow['status'] == 'Pending Confirmation') {
                              echo "<td class='text-muted'>" . htmlspecialchars((string) $shadow['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                            } elseif ($shadow['status'] == 'Paid') {
                              echo "<td class='text-success'>" . htmlspecialchars((string) $shadow['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                            } else {
                              echo "<td class='text-danger'>" . htmlspecialchars((string) $shadow['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                            }


                            echo "</tr>";
                          }
                        } else {
                          // If no shadows are found, display a message
                          echo "<tr><td colspan='12' class='text-center'>None Subscribed.</td></tr>";
                        }
                        ?>


                      </tbody>
                    </table>
                  </div>
                </div>
              </div> <!-- customized table -->
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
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
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script>
    $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
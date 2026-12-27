<?php
require_once('../settings.php');
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../../includes/service-plans.php';

// Subscribe only this parent's own children (the student id comes from the form).
if (isset($_POST['lunch_id'], $_POST['student_id'], $_POST['amount_fare']) && parent_owns_student($pdo, $user_id, $_POST['student_id'])
  && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {

  // Price and option come from the server's quote (subscribe-lunch-proccess.php),
  // not from the browser, so the amount can't be edited.
  $quote = sub_quote_get('lunch', $_POST['student_id']);
  if ($quote) {
    service_subscribe($pdo, 'lunch', $quote, (int) $_POST['student_id'], (int) $user_id, (string) $curr_session, (int) $term);
  }
}
?>
<?php $page_title = "Lunch | " . ($SCH['name'] ?? 'Rinda'); ?>
<?php include('../includes/head.php'); ?>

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
                    <h3 class="page-title">School Lunch</h3>
                  </div>
                  <div class="col-auto">
                    <a href="subscribe-lunch.php">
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
                          <th>Plan</th>
                          <th>Fee</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php

                        // The price shown is the one agreed when subscribing (the school's list shows the same).
                        $lunches = service_subscriptions($pdo, 'lunch', (int) $user_id, (string) $curr_session, (int) $term);



                        if (count($lunches) > 0) {
                          // Loop through each lunch and display it in the table
                          foreach ($lunches as $index => $lunch) {
                            echo "<tr>";
                            echo "<td>" . ($index + 1) . "</td>";
                            echo "<td>" . htmlspecialchars((string) $lunch['full_name'], ENT_QUOTES, 'UTF-8') . "</td>";
                            echo "<td>" . htmlspecialchars(trim($lunch['category'] . ' (' . $lunch['duration'] . ')', ' ()') . ((string) $lunch['duration'] !== '' ? ')' : ''), ENT_QUOTES, 'UTF-8') . "</td>";
                            $formatted_amount = '₦ ' . number_format((float) $lunch['fee'], 2);
                            echo "<td>" . $formatted_amount . "</td>";
                            if ($lunch['status'] == 'Unpaid') {
                              echo "<td class='text-danger'>" . htmlspecialchars((string) $lunch['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                            } elseif ($lunch['status'] == 'Paid') {
                              echo "<td class='text-success'>" . htmlspecialchars((string) $lunch['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                            } else {
                              echo "<td class='text-muted'>" . htmlspecialchars((string) $lunch['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                            }


                            echo "</tr>";
                          }
                        } else {
                          // If no lunchs are found, display a message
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
  <!-- Page-specific scripts -->
  <script>
    document.addEventListener('DOMContentLoaded', function () { $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    }); });
  </script>
  
  <?php include('../includes/footer.php'); ?>
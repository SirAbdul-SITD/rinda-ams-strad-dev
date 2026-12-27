<?php
require_once('../settings.php');
require_once __DIR__ . '/../includes/own-child.php';


// Subscribe only this parent's own children (the student id comes from the form).
if (isset($_POST['route_id'], $_POST['student_id'], $_POST['amount_fare']) && parent_owns_student($pdo, $user_id, $_POST['student_id'])
  && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {

  $student_id = $_POST['student_id'];
  // Price and option come from the server's quote (subscribe-shuttle-proccess.php),
  // not from the browser, so the amount can't be edited.
  $quote = sub_quote_get('shuttle', $student_id);
  $route_id = $quote ? $quote['id'] : null;
  $fare = $quote ? $quote['amount'] : null;

  $query = "SELECT status FROM shuttle_members WHERE route_id = :route_id AND student_id = :student_id AND session = :session AND term = :term";
  $stmt = $pdo->prepare($query);
  $stmt->bindParam(':route_id', $route_id, PDO::PARAM_INT);
  $stmt->bindParam(':student_id', $student_id, PDO::PARAM_INT);
  $stmt->bindParam(':session', $curr_session, PDO::PARAM_STR);
  $stmt->bindParam(':term', $term, PDO::PARAM_INT);
  $stmt->execute();
  $routes_available = $stmt->fetchAll(PDO::FETCH_ASSOC);



  if (!$quote || count($routes_available) > 0) {
  } else {
    $insertQuery = "INSERT INTO `shuttle_members` (`route_id`, `parent_id`, `student_id`, `fare`, session, term) VALUES (:route_id, :parent_id, :student_id, :fare, :session, :term)";
    $insertQ = $pdo->prepare($insertQuery);
    $insertQ->bindParam(':route_id', $route_id, PDO::PARAM_INT);
    $insertQ->bindParam(':parent_id', $user_id, PDO::PARAM_INT);
    $insertQ->bindParam(':student_id', $student_id, PDO::PARAM_INT);
    $insertQ->bindParam(':session', $curr_session);
    $insertQ->bindParam(':term', $term);
    $insertQ->bindParam(':fare', $fare);
    $insertQ->execute();
  }
}

?>
<?php $page_title = "Shuttle | " . ($SCH['name'] ?? 'Rinda'); ?>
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
                    <h3 class="page-title">Shuttle Members</h3>
                  </div>
                  <div class="col-auto">
                    <a href="subscribe-shuttle.php">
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
                          <th>Route</th>
                          <th>Type</th>
                          <th>Category</th>
                          <th>Fare</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php

                        // m.fare is the fare agreed when subscribing (the school's list shows the same).
                        $query = "SELECT s.id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, m.student_id, m.parent_id, m.route_id, m.status, m.paid_amount, m.payment_date, r.route, r.type, r.category, m.fare, p.student_id, p.parent_id FROM students s INNER JOIN parent_student p ON s.id = p.student_id INNER JOIN shuttle_members m ON m.student_id = s.id LEFT JOIN routes r ON r.id = m.route_id WHERE s.status = 1 AND p.status = 1 AND p.parent_id = :user AND m.session = :session AND m.term = :term";
                        $stmt = $pdo->prepare($query);
                        $stmt->bindParam(':user', $user_id);
                        $stmt->bindParam(':session', $curr_session);
                        $stmt->bindParam(':term', $term);
                        $stmt->execute();
                        $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);



                        if (count($routes) > 0) {
                          // Loop through each route and display it in the table
                          foreach ($routes as $index => $route) {
                            echo "<tr>";
                            echo "<td>" . ($index + 1) . "</td>";
                            echo "<td>" . htmlspecialchars((string) $route['full_name'], ENT_QUOTES, 'UTF-8') . "</td>";
                            echo "<td>" . htmlspecialchars((string) $route['route'], ENT_QUOTES, 'UTF-8') . "</td>";
                            echo "<td>" . htmlspecialchars((string) $route['type'], ENT_QUOTES, 'UTF-8') . "</td>";
                            echo "<td>" . htmlspecialchars((string) $route['category'], ENT_QUOTES, 'UTF-8') . "</td>";

                            $formatted_amount = '₦ ' . number_format((float) $route['fare'], 2);


                            echo "<td>" . $formatted_amount . "</td>";
                            if ($route['status'] == 'Unpaid') {
                              echo "<td class='text-danger'>" . htmlspecialchars((string) $route['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                            } elseif ($route['status'] == 'Paid') {
                              echo "<td class='text-success'>" . htmlspecialchars((string) $route['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                            } else {
                              echo "<td class='text-muted'>" . htmlspecialchars((string) $route['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                            }


                            echo "</tr>";
                          }
                        } else {
                          // If no routes are found, display a message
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
<?php
require_once('../settings.php');


if (isset($_POST['route_id'], $_POST['student_id'], $_POST['amount_fare'])) {

  $route_id = $_POST['route_id'];
  $student_id = $_POST['student_id'];
  $fare = $_POST['amount_fare'];

  $query = "SELECT status FROM shuttle_members WHERE route_id = :route_id AND student_id = :student_id AND session = :session AND term = :term";
  $stmt = $pdo->prepare($query);
  $stmt->bindParam(':route_id', $route_id, PDO::PARAM_INT);
  $stmt->bindParam(':student_id', $student_id, PDO::PARAM_INT);
  $stmt->bindParam(':session', $curr_session, PDO::PARAM_STR);
  $stmt->bindParam(':term', $term, PDO::PARAM_INT);
  $stmt->execute();
  $routes_available = $stmt->fetchAll(PDO::FETCH_ASSOC);



  if (count($routes_available) > 0) {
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

                        $query = "SELECT s.id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, m.student_id, m.parent_id, m.route_id, m.status, m.paid_amount, m.payment_date, r.route, r.type, r.category, r.fare, p.student_id, p.parent_id FROM students s INNER JOIN parent_student p ON s.id = p.student_id INNER JOIN shuttle_members m ON m.student_id = s.id INNER JOIN routes r ON r.id = m.route_id WHERE s.status = 1 AND p.parent_id = :user AND m.session = :session AND m.term = :term";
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
                            echo "<td>" . $route['full_name'] . "</td>";
                            echo "<td>" . $route['route'] . "</td>";
                            echo "<td>" . $route['type'] . "</td>";
                            echo "<td>" . $route['category'] . "</td>";

                            $formatted_amount = '₦ ' . number_format($route['fare'], 2);


                            echo "<td>" . $formatted_amount . "</td>";
                            if ($route['status'] == 'Unpaid') {
                              echo "<td class='text-danger'>" . $route['status'] . "</td>";
                            } elseif ($route['status'] == 'Paid') {
                              echo "<td class='text-success'>" . $route['status'] . "</td>";
                            } else {
                              echo "<td class='text-muted'>" . $route['status'] . "</td>";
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
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5> <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span> </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">
                    <div class="col text-center"> <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer"> <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button> </div>
          </div>
        </div>
      </div>
      <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Control Panel</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body px-5">
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-cpu fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Dashboard</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-user-plus fe-32 align-self-center text-white"></i>
                    </div>
                    <p>Academics</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../lms" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-trello fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">E-Learning</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../messages" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-mail fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">Messages</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../shop" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-shopping-bag fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">Shop</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../hr/" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center text-white">
                      <i class="fe fe-users fe-32 align-self-center"></i>
                    </div>
                    <p class="text-primary">HR</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../assessments" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-check-circle fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">Assessments</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../settings" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-settings fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">Settings</p>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <!-- Page-specific scripts -->
  <script>
    $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>
  
  <?php include('../includes/footer.php'); ?>
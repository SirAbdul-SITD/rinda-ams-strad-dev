<?php
require_once('../settings.php');


?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Islamiyyah | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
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
                    <h3 class="page-title">Islamiyyah</h3>
                  </div>
                  <div class="col-auto">
                    <a href="subscribe-islamiyyah.php">
                      <button type="button" class="btn btn-primary"><span class="fe fe-plus fe-16 mr-3"></span>Enroll</button></a>
                  </div>
                </div>
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table table-borderless table-hover">
                      <thead>
                        <tr>

                          <th>#</th>
                          <th>Full Name</th>
                          <th>Class</th>
                          <th>Type</th>
                          <th>Total Fees</th>

                        </tr>
                      </thead>
                      <tbody> 
                        <?php
                        try {
                          $status = 'Paid';
                          $type1 = 'School Fees (Weekdays & Weekends)';
                          $type2 = 'School Fees (Weekends)';

                          $sql = "SELECT DISTINCT s.id AS student_id, 
                               CONCAT(s.firstName, ' ', s.lastName) AS full_name, 
                               c.class, 
                               i.type, SUM(i.amount) AS total_amount
                                FROM students s 
                                INNER JOIN fees_invoices i ON i.student_id = s.id 
                                INNER JOIN classes c ON c.id = i.class_id 
                                
                                INNER JOIN parent_student p ON p.student_id = s.id 
                                WHERE s.status = 1 
                                  AND (i.type = :type1 OR i.type = :type2)
                                  AND i.amount != 0 
                                  AND p.parent_id = :user 
                                  AND (i.session = :session OR i.status != :status) 
                                ORDER BY s.id ASC";

                          $stmt = $pdo->prepare($sql);
                          $stmt->bindParam(':user', $user_id, PDO::PARAM_INT);
                          $stmt->bindParam(':session', $curr_session, PDO::PARAM_STR);
                          $stmt->bindParam(':status', $status, PDO::PARAM_STR);
                          $stmt->bindParam(':type1', $type1, PDO::PARAM_STR);
                          $stmt->bindParam(':type2', $type2, PDO::PARAM_STR);
                          $stmt->execute();
                          $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                          // Handle database error
                          echo 'Error: ' . $e->getMessage();
                          die();
                        }

                        $inserted = []; // Initialize the array to keep track of inserted student IDs

                        foreach ($invoices as $index => $invoice) :
                          if (in_array($invoice['student_id'], $inserted)) {
                            continue; // Skip this student if already inserted
                          }

                          $inserted[] = $invoice['student_id']; // Add student ID to the array

                          // Extract 'Weekdays & Weekends' or 'Weekends' from the type
                          $displayType = str_replace(['School Fees ', '(', ')'], '', (string) ($invoice['type'] ?? ''));
                        ?>
                          <tr>
                            <td>
                              <?php if (in_array($invoice['student_id'], $inserted)) {
                                continue; // Skip this student if already inserted
                              } else {
                                $index + 1;
                              } ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $invoice['full_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $invoice['class'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= $displayType ?>
                            </td>
                            <td>
                              <?php if (in_array($invoice['student_id'], $inserted)) {
                                continue; // Skip this student if already inserted
                              } else {
                                $formatted_amount = '₦' . number_format($invoice['total_amount'], 2);
                                echo
                                $formatted_amount;
                              } ?>
                            </td>
                          </tr>
                        <?php endforeach; ?>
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
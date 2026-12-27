<?php 
require('../settings.php'); 
$page_title = "Invoices | " . ($SCH['name'] ?? 'Rinda');
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/sidebar.php'); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Dependants Invoice</h2>
              </div>
            </div>
            <div class="row my-4">
              <!-- Small table -->
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table datatables" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Admission No.</th>
                          <th>Name</th>
                          <th>Class</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {
                          $sql = "SELECT DISTINCT s.firstName, s.id, s.admission_no, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class
                          FROM students s
                          INNER JOIN classes c ON s.class_id = c.id
                          INNER JOIN parent_student p ON p.student_id = s.id
                          WHERE s.status = 1 AND p.parent_id = :user AND p.status = 1";

                          $stmt = $pdo->prepare($sql);
                          $stmt->bindParam(':user', $user_id);
                          $stmt->execute();
                          $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                          // The details go to the server log, not to the page.
                          error_log('parent invoices: ' . $e->getMessage());
                          echo 'This information could not be loaded. Please try again later.';
                          die();
                        }

                        foreach ($students as $index => $student) : ?>
                          <tr>
                            <td>
                              <?= $index + 1 ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $student['admission_no'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $student['full_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $student['class'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                              <button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <form action="invoice.php" method="post">
                                  <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                                  <input type="hidden" name="name" value="<?= htmlspecialchars((string) $student['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="dropdown-item">View Invoices</button>
                                </form>

                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>

                      </tbody>
                    </table>
                  </div>
                </div>
              </div> <!-- simple table -->


            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->


      <!-- Notifications modal -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>


      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>

    </main> <!-- main -->
  </div> <!-- .wrapper -->
  
  <?php include('../includes/footer.php'); ?>
</body>

</html>
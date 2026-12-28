<?php
// Compile Results was a duplicate of the remarks form in Process Results
// (student-remark.php); old links and bookmarks go there instead. (It also
// listed every student in the school and let any teacher edit any student's
// head-of-school remarks.)
header('Location: add-remarks.php');
exit;
?>
<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Students - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card {
      border-radius: 8px;
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Compile Students Results</h2>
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
                          // Prepare SQL statement to fetch student data
                          $sql = "SELECT s.admission_no, s.id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, s.religion, s.address, s.gender, c.class, sessions.session AS session, 
                CASE 
                    WHEN s.term = 1 THEN 'First Term'
                    WHEN s.term = 2 THEN 'Second Term'
                    WHEN s.term = 3 THEN 'Third Term'
                    ELSE ''
                END AS term,
                s.join_date 
            FROM students s
            INNER JOIN classes c ON s.class_id = c.id
            INNER JOIN sessions ON s.session = sessions.id WHERE s.status = 1";
                          $stmt = $pdo->prepare($sql);
                          $stmt->execute();
                          $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                          // Handle database error
                          error_log($e->getMessage());
                          die();
                        }

                        foreach ($students as $index => $student): ?>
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
                              <form action="print.php" method="POST">
                                <input type="hidden" name="student" value="<?= $student['id']; ?>">
                                <button type="submit" class="btn  w-100 btn-primary"><i class="fe fe-edit-3 fe-16"></i>
                                  Add Remarks</button>
                              </form>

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

    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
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
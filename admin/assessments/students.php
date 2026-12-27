<?php require('../settings.php');
// Optional class filter, e.g. from "Process student assessment" on My Classes.
$filterClassId = (int) ($_GET['class_id'] ?? $_POST['class_id'] ?? 0);
$filterClass = null;
if ($filterClassId > 0) {
  $st = $pdo->prepare('SELECT id, class FROM classes WHERE id = ?');
  $st->execute([$filterClassId]);
  $filterClass = $st->fetch(PDO::FETCH_ASSOC) ?: null;
  if (!$filterClass) {
    $filterClassId = 0;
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
  <title>Students - Assessment | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
                <h2 class="mb-2 page-title">Mark by Student<?= $filterClass ? ': ' . htmlspecialchars((string) $filterClass['class'], ENT_QUOTES, 'UTF-8') : '' ?></h2>
                <p class="mb-3">Choose a student to enter or update their assessment marks for the current term.
                  <?php if ($filterClass): ?><a href="students.php" class="ml-1">Show all classes</a><?php endif; ?></p>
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
                          <th>Class Teacher</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {
                          // Prepare SQL statement to fetch student data
                          $sql = "SELECT s.admission_no, s.id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class, c.id AS class_id,
              (SELECT GROUP_CONCAT(DISTINCT TRIM(CONCAT(TRIM(u.first_name), ' ', TRIM(u.last_name))) ORDER BY u.first_name SEPARATOR ', ') FROM assigned_classes a INNER JOIN staffs u ON u.id = a.teacher_id WHERE a.class_id = c.id) AS teacher_name
            FROM students s INNER JOIN classes c ON s.class_id = c.id OR s.`2ndClass_id` = c.id
            WHERE s.status = 1" . ($filterClassId ? " AND c.id = :cid" : "") . "
            ORDER BY c.class, s.firstName, s.lastName";
                          $stmt = $pdo->prepare($sql);
                          if ($filterClassId) {
                            $stmt->bindValue(':cid', $filterClassId, PDO::PARAM_INT);
                          }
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
                              <?= htmlspecialchars((string) ($student['teacher_name'] ?? '') !== '' ? (string) $student['teacher_name'] : 'No teacher', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <form action="student-assessment.php" method="POST">
                                <input type="hidden" name="student" value="<?= $student['id']; ?>">
                                <input type="hidden" name="class_id" value="<?= (int) $student['class_id']; ?>">
                                <button type="submit" class="btn  w-100 btn-primary"><i
                                    class="fe fe-user-check fe-16"></i> Process student assessment</button>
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
  <?php include __DIR__ . '/../csrf-js.php'; ?>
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
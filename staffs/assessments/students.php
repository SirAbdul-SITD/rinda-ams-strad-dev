<?php require('../settings.php');
require_once __DIR__ . '/../../includes/mark-limit.php';
require_once __DIR__ . '/../../includes/only-one.php';
$class_id = null;
if (isset($_REQUEST['class_id']) && $_REQUEST['class_id'] !== '') {
  $class_id = (int) $_REQUEST['class_id'];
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
    <?php rinda_ui_top(only_class($pdo, (int) $user_id) ? ['back' => ''] : []); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Enter marks by pupil</h2>
                <p class="mb-3">Choose a pupil from your classes to enter or change their marks for the current term.</p>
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
                          if (!empty($class_id)) {

                            $sql = "
      SELECT DISTINCT
        s.admission_no,
        s.id,
        CONCAT(s.firstName, ' ', s.lastName) AS full_name,
        c.class,
        a.teacher_id,
        a.class_id
      FROM students s
      INNER JOIN classes c
        ON c.id IN (s.class_id, s.`2ndClass_id`)
      INNER JOIN assigned_classes a
        ON a.class_id = c.id
      WHERE
        s.status = 1
        AND a.teacher_id = :user
        AND (
          s.class_id = :class_id1
          OR s.`2ndClass_id` = :class_id2
        )
      ORDER BY c.class ASC, full_name ASC
    ";

                            $stmt = $pdo->prepare($sql);
                            $stmt->bindValue(':user', $user_id, PDO::PARAM_INT);
                            $stmt->bindValue(':class_id1', (int) $class_id, PDO::PARAM_INT);
                            $stmt->bindValue(':class_id2', (int) $class_id, PDO::PARAM_INT);
                            $stmt->execute();
                            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

                          } else {

                            $sql = "
                                      SELECT DISTINCT
                                        s.admission_no,
                                        s.id,
                                        CONCAT(s.firstName, ' ', s.lastName) AS full_name,
                                        c.class,
                                        a.teacher_id,
                                        a.class_id
                                      FROM students s
                                      INNER JOIN classes c
                                        ON c.id IN (s.class_id, s.`2ndClass_id`)
                                      INNER JOIN assigned_classes a
                                        ON a.class_id = c.id
                                      WHERE
                                        s.status = 1
                                        AND a.teacher_id = :user
                                      ORDER BY c.class ASC, full_name ASC
                                    ";

                            $stmt = $pdo->prepare($sql);
                            $stmt->bindValue(':user', $user_id, PDO::PARAM_INT);
                            $stmt->execute();
                            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                          }
                        } catch (PDOException $e) {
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
                              <a href="student-assessment.php?<?= htmlspecialchars(http_build_query(['student' => (int) $student['id'], 'class_id' => (int) $student['class_id']]), ENT_QUOTES, 'UTF-8') ?>" class="btn w-100 btn-primary"><i class="fe fe-edit-3 fe-16" aria-hidden="true"></i> Enter marks</a>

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
  <?= marks_list_script(3) ?>
  <script src="../js/apps.js"></script>
</body>

</html>
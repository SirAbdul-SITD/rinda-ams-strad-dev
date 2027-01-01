<?php require('../settings.php');
require_once __DIR__ . '/../../includes/mark-limit.php';
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Remarks - Assessments | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
                <h2 class="mb-2 page-title">Remarks and results</h2>
                <p class="mb-3">Choose a pupil to fill in their report card details and remarks for the current term.</p>
              </div>
              <div class="col-12 col-md-auto mb-3">
                <a class="btn btn-primary" href="class-remarks.php"><i class="fe fe-message-square mr-2" aria-hidden="true"></i>Do a whole class on one page</a>
              </div>
            </div>
            <div class="row my-4">
              <!-- Small table -->
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table datatables sum-wrap" id="dataTable-1" data-sum="Class,Report card">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Admission No.</th>
                          <th>Name</th>
                          <th>Class</th>
                          <th>Class Teacher</th>
                          <th data-short="Report card:">Report card</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {
                          require_once __DIR__ . '/../../includes/list-page.php';
                          $teacher = "(SELECT GROUP_CONCAT(DISTINCT TRIM(CONCAT(TRIM(u.first_name), ' ', TRIM(u.last_name))) ORDER BY u.first_name SEPARATOR ', ')
                 FROM assigned_classes a INNER JOIN staffs u ON u.id = a.teacher_id
                WHERE a.class_id IN (s.class_id, s.`2ndClass_id`))";
                          $class = "CONCAT_WS(' / ', c1.class, IF(c2.id <> c1.id, c2.class, NULL))";
                          $from = 'students s INNER JOIN classes c1 ON c1.id = s.class_id LEFT JOIN classes c2 ON c2.id = s.`2ndClass_id` WHERE s.status = 1';
                          $done = 'EXISTS (SELECT 1 FROM result_info r WHERE r.student_id = s.id AND r.session = ' . $pdo->quote((string) $session) . ' AND r.term = ' . $pdo->quote((string) $term) . ')';
                          $students = list_page($pdo, [
                            'select' => "s.admission_no, s.id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, $class AS class, $teacher AS teacher_name",
                            'from' => $from,
                            'order' => ['s.admission_no ASC', 's.id ASC'],
                            'cols' => [1 => 's.admission_no', 2 => list_name('s.firstName', 's.lastName'), 3 => $class, 4 => "COALESCE($teacher, 'No teacher')", 5 => "CASE WHEN $done THEN 'Done' ELSE 'Not yet' END"],
                            'class' => ['at' => 3, 'where' => 'TRIM(c1.class) = ? OR TRIM(c2.class) = ?',
                              'names' => $pdo->query("SELECT TRIM(c1.class) FROM $from UNION SELECT TRIM(c2.class) FROM $from AND c2.class IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN)],
                          ]);
                          // Report card details saved this term, as counted on the dashboard.
                          $stmt = $pdo->prepare('SELECT student_id, 1 FROM result_info WHERE session = ? AND term = ?');
                          $stmt->execute([$session, $term]);
                          $hasInfo = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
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
                              <?= isset($hasInfo[(int) $student['id']]) ? '<span class="badge badge-success">Done</span>' : '<span class="badge badge-secondary">Not yet</span>' ?>
                            </td>
                            <td>
                              <a href="student-remark.php?<?= htmlspecialchars(http_build_query(['student' => (int) $student['id']]), ENT_QUOTES, 'UTF-8') ?>" class="btn w-100 btn-primary"><i class="fe fe-edit-3 fe-16" aria-hidden="true"></i> Report card details</a>

                            </td>
                          </tr>
                        <?php endforeach; ?>

                      </tbody>
                    </table><?= list_page_end() ?>
                  </div>
                </div>
              </div> <!-- simple table -->


            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->

      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>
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
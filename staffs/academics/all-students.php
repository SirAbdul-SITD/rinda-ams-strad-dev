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

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      /* Background color with opacity */
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }


    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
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
                <h2 class="mb-2 page-title">All Students</h2>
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
                          <th>Gender</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {
                          require_once __DIR__ . '/../../includes/list-page.php';
                          $students = list_page($pdo, [
                            'select' => "s.admission_no, s.id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, s.gender, c.class, s.class_id, s.`2ndClass_id` AS second_class_id",
                            'from' => 'students s INNER JOIN classes c ON s.class_id = c.id WHERE s.status = 1',
                            'order' => ['s.id ASC'],
                            'cols' => [1 => 's.admission_no', 2 => list_name('s.firstName', 's.lastName'), 3 => 'c.class', 4 => 's.gender'],
                            'class' => ['at' => 3],
                          ]);
                        } catch (PDOException $e) {
                          // Handle database error
                          error_log($e->getMessage());
                          die();
                        }

                        // Names and classes of the whole school; the profile opens only for this teacher's own pupils.
                        require_once __DIR__ . '/../assessments/staff-scope.php';
                        $myClasses = staff_class_ids($pdo, $user_id);
                        foreach ($students as $index => $student):
                          $mine = in_array((int) $student['class_id'], $myClasses, true) || in_array((int) $student['second_class_id'], $myClasses, true); ?>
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
                              <?= htmlspecialchars((string) $student['gender'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?php if ($mine): ?>
                              <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <form action="student.php" method="post">
                                  <input type="hidden" name="admission_no" value="<?= htmlspecialchars((string) $student['admission_no'], ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="dropdown-item">View Profile</button>
                                </form>

                              </div>
                              <?php endif; ?>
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
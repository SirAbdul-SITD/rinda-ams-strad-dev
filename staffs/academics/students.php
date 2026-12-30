<?php
require('../settings.php');

$class_id = null;
if (isset($_POST['class_id']) && $_POST['class_id'] !== '') {
  $class_id = (int) $_POST['class_id'];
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
  <title>My Students - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

<body class="vertical light">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>

    <?php rinda_ui_menu(); ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">My Students</h2>
              </div>
              <div class="col-auto">
                <a href="message-class.php" class="btn btn-primary btn-sm"><span class="fe fe-send mr-1"></span> Message a class</a>
              </div>
            </div>

            <div class="row my-4">
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <table class="table datatables" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Admission No.</th>
                          <th>Name</th>
                          <th>Class</th>
                          <th>Gender</th>
                          <th>Religion</th>
                          <th>Address</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {
                          if ($class_id) {
                            $sql = "
                              SELECT
                                s.admission_no, s.id, s.firstName, s.lastName, s.gender, s.religion, s.address,
                                CONCAT(s.firstName, ' ', s.lastName) AS full_name,
                                c.class
                              FROM students s
                              INNER JOIN classes c
                                ON c.id IN (s.class_id, s.`2ndClass_id`)
                              INNER JOIN assigned_classes a
                                ON a.class_id = c.id
                              WHERE
                                s.status = 1
                                AND a.teacher_id = :user_id
                                AND c.id = :class_id1
                              GROUP BY s.id, c.class
                              ORDER BY MIN(c.section_id + 0), c.class ASC, s.firstName ASC, s.lastName ASC, s.id ASC
                            ";
                            $stmt = $pdo->prepare($sql);
                            $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
                            $stmt->bindValue(':class_id1', $class_id, PDO::PARAM_INT);
                            $stmt->execute();
                            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                          } else {
                            $sql = "
                              SELECT
                                s.admission_no, s.id, s.firstName, s.lastName, s.gender, s.religion, s.address,
                                CONCAT(s.firstName, ' ', s.lastName) AS full_name,
                                c.class
                              FROM students s
                              INNER JOIN classes c
                                ON c.id IN (s.class_id, s.`2ndClass_id`)
                              INNER JOIN assigned_classes a
                                ON a.class_id = c.id
                              WHERE
                                s.status = 1
                                AND a.teacher_id = :user_id
                              GROUP BY s.id, c.class
                              ORDER BY MIN(c.section_id + 0), c.class ASC, s.firstName ASC, s.lastName ASC, s.id ASC
                            ";
                            $stmt = $pdo->prepare($sql);
                            $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
                            $stmt->execute();
                            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                          }
                        } catch (PDOException $e) {
                          error_log($e->getMessage());
                          die();
                        }

                        foreach ($students as $index => $student): ?>
                          <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars((string) $student['admission_no'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $student['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $student['class'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $student['gender'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $student['religion'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $student['address'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                              <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <form action="student.php" method="post">
                                  <input type="hidden" name="admission_no" value="<?= htmlspecialchars((string) $student['admission_no'], ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="dropdown-item">View</button>
                                </form>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div> <!-- end section -->
          </div>
        </div>
      </div>



    </main>
  </div>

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
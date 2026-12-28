<?php require('../settings.php');

if (isset($_POST['id'])) {
  $student_id = $_POST['id'];
} else {
  echo '<script>alert("Please select a student.");</script>';
  header("Location: students.php");
  exit;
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
  <title>Manage Parent - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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


    <?php
    $notOwnPupil = false;
    if (isset($_POST['id'])) {
      $student_id = (int) $_POST['id'];

      try {
        // Parents' phone numbers and emails: only for a pupil in a class this teacher
        // is class teacher of or teaches a subject in (the same rule as Send Message).
        require_once __DIR__ . '/../assessments/staff-scope.php';
        $own = $pdo->prepare('SELECT class_id, `2ndClass_id` AS second_class_id FROM students WHERE id = ?');
        $own->execute([$student_id]);
        $ownRow = $own->fetch(PDO::FETCH_ASSOC);
        if (!$ownRow || (!staff_teaches_class($pdo, $user_id, $ownRow['class_id']) && !staff_teaches_class($pdo, $user_id, $ownRow['second_class_id']))) {
          $notOwnPupil = true;
          $student_id = 0;
        }
        // Single JOIN query instead of N+1 loop
        $sql = "SELECT p.id, p.firstName, p.lastName, p.email, p.phoneNumber, p.occupation, ps.relationship_type
                FROM parents p
                INNER JOIN parent_student ps ON p.id = ps.parent_id
                WHERE ps.student_id = :student_id AND ps.status = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':student_id', $student_id, PDO::PARAM_INT);
        $stmt->execute();
        $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);
      } catch (PDOException $e) {
        // Handle database error
        error_log($e->getMessage());
        die();
      }
    } else {
      $parents = [];
    }
    ?>


    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Parents List</h2>
              </div>
              <div class="col-auto">
                <a href="message-class.php" class="btn btn-primary btn-sm"><span class="fe fe-send mr-1"></span> Message a class</a>
              </div>

            </div>
            <?php if ($notOwnPupil): ?>
              <div class="alert alert-warning">You can only see the parents of pupils in the classes you teach.</div>
            <?php endif; ?>
            <div class="row my-4">
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table datatables" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Parent Name</th>
                          <th>Relationship</th>
                          <th>Email</th>
                          <th>Phone Number</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php if (!empty($parents)): ?>
                          <?php foreach ($parents as $index => $parent): ?>
                            <tr>
                              <td>
                                <?= $index + 1 ?>
                              </td>
                              <td>
                                <?= htmlspecialchars($parent['firstName'] . ' ' . $parent['lastName'], ENT_QUOTES, 'UTF-8') ?>
                              </td>
                              <td>
                                <?= htmlspecialchars((string) $parent['relationship_type'], ENT_QUOTES, 'UTF-8') ?>
                              </td>
                              <td>
                                <?= htmlspecialchars((string) $parent['email'], ENT_QUOTES, 'UTF-8') ?>
                              </td>
                              <td>
                                <?= htmlspecialchars((string) $parent['phoneNumber'], ENT_QUOTES, 'UTF-8') ?>
                              </td>
                              <td>
                                <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                  data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                  <span class="text-muted sr-only">Action</span>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right">
                                  <form action="message-parent.php" method="post">
                                    <input type="hidden" name="parent_id" value="<?= (int) $parent['id'] ?>">
                                    <button type="submit" class="dropdown-item">Send Message</button>
                                  </form>

                                </div>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        <?php endif; ?>
                      </tbody>
                    </table>

                  </div>
                </div>
              </div> <!-- simple table -->

            </div>
          </div>
        </div>
      </div>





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
      language: { emptyTable: 'No parent is linked to this student yet. Ask the school admin to link one.' },
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
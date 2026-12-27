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
  <title>Manage Parent | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

    .modal-shortcut .con-item {
      transition: transform 0.2s ease, color 0.2s ease;
    }

    .modal-shortcut .con-item:hover {
      transform: scale(1.05);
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
    if (isset($_POST['id'])) {
      $student_id = $_POST['id'];

      try {
        // Query the parent_student table to get parent IDs associated with the student ID
        $sql = "SELECT DISTINCT parent_id FROM parent_student WHERE student_id = :student_id AND status = 1";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        $parent_student_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch parent information from the parents table for each parent ID
        $parents = [];
        foreach ($parent_student_rows as $row) {
          $parent_id = $row['parent_id'];
          $sql_parent = "SELECT p.id, p.firstName, p.lastName, p.email, p.phoneNumber, p.occupation, ps.relationship_type
                           FROM parents p
                           INNER JOIN parent_student ps ON p.id = ps.parent_id AND ps.student_id = :student_id AND ps.status = 1
                           WHERE p.id = :parent_id AND COALESCE(p.status, 1) = 1";
          $stmt_parent = $pdo->prepare($sql_parent);
          $stmt_parent->bindParam(':parent_id', $parent_id);
          $stmt_parent->bindParam(':student_id', $student_id);
          $stmt_parent->execute();
          $parent = $stmt_parent->fetch(PDO::FETCH_ASSOC);
          if ($parent) {
            $parents[] = $parent;
          }
        }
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

            </div>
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
                        <?php else: ?>
                          <tr>
                            <td colspan="6" class="text-center">No parents found for this student. <a href="parents.php" class="btn btn-sm btn-primary ml-2">Add or link a parent</a></td>
                          </tr>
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

      <!-- Notifications modal -->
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
  <script>
    $('#dataTable-1').has('tbody td:not([colspan])').DataTable({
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
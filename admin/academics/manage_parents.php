<?php require('../settings.php');

// Opened from the student's profile (POST) or by address, to come back to it after adding a parent.
$student_id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT s.id, s.admission_no, TRIM(CONCAT(COALESCE(s.firstName, ''), ' ', COALESCE(s.lastName, ''))) AS name, c.class
    FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?");
$st->execute([$student_id]);
$student = $st->fetch(PDO::FETCH_ASSOC);
if (!$student) {
  header("Location: students.php");
  exit;
}
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Parents of <?= $h($student['name']) ?> | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/select2.css">
  <link rel="stylesheet" href="../css/select2-bootstrap4.css">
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
      // For "Link existing parent": every parent account in use that is not linked to this child yet
      $linked = array_map(static fn($p) => (int) $p['id'], $parents);
      $others = array_filter($pdo->query("SELECT id, firstName, lastName, phoneNumber FROM parents WHERE COALESCE(status, 1) = 1 ORDER BY firstName, lastName")->fetchAll(PDO::FETCH_ASSOC),
        static fn($p) => !in_array((int) $p['id'], $linked, true));
    ?>


    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="phead">
              <div>
                <h1 class="page-title">Parents of <?= $h($student['name']) ?><?= $student['class'] ? ' (' . $h($student['class']) . ')' : '' ?></h1>
                <p><a href="student.php?admission_no=<?= $h(rawurlencode((string) $student['admission_no'])) ?>">Back to the student's profile</a></p>
              </div>
              <div class="phead-actions">
                <button type="button" class="btn btn-primary" data-toggle="collapse" data-target="#linkParent" aria-controls="linkParent" aria-expanded="<?= $parents ? 'false' : 'true' ?>"><i class="fe fe-link" aria-hidden="true"></i>Link existing parent</button>
                <a class="btn btn-outline-primary" href="message-class.php"><i class="fe fe-send" aria-hidden="true"></i>Message a class</a>
                <a class="btn btn-outline-primary" href="add_parent.php?student_id=<?= $student_id ?>"><i class="fe fe-user-plus" aria-hidden="true"></i>Add new parent</a>
              </div>
            </div>

            <?php if (!empty($_SESSION['parent_flash'])): ?>
              <div class="alert alert-success" role="status"><?= $h($_SESSION['parent_flash']); require_once __DIR__ . '/../../includes/parent-record.php'; require_once __DIR__ . '/../../includes/admin-permissions.php'; echo parent_flash_slip((string) $_SESSION['parent_flash'], admin_can($pdo, 'edit_parents')) ?></div>
              <?php unset($_SESSION['parent_flash']); ?>
            <?php endif; ?>
            <div class="collapse<?= $parents ? '' : ' show' ?>" id="linkParent">
              <section class="block">
                <header class="block-head"><h2>Link existing parent</h2></header>
                <form class="block-body" id="linkForm">
                  <input type="hidden" name="id" value="<?= $student_id ?>">
                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label for="linkWho">Parent</label>
                      <select class="form-control" id="linkWho" name="parent_id" required>
                        <option value="">Search by name or phone</option>
                        <?php foreach ($others as $p): ?>
                          <option value="<?= (int) $p['id'] ?>"><?= $h(trim($p['firstName'] . ' ' . $p['lastName']) . ($p['phoneNumber'] ? ', ' . $p['phoneNumber'] : '')) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="form-group col-md-3">
                      <label for="linkAs">Relationship</label>
                      <select class="form-control" id="linkAs" name="relationship" required>
                        <option value="">Choose</option>
                        <option>Father</option>
                        <option>Mother</option>
                        <option>Guardian</option>
                      </select>
                    </div>
                    <div class="form-group col-md-3 d-flex align-items-end">
                      <button type="submit" class="btn btn-primary btn-block">Link parent</button>
                    </div>
                  </div>
                  <p class="text-muted mb-0">A linked parent sees this child's results, fees and messages in the parent portal.</p>
                </form>
              </section>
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
                                <?= htmlspecialchars((string) ($parent['email'] ?: '–'), ENT_QUOTES, 'UTF-8') ?>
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
                                  <a class="dropdown-item" href="parent.php?parent_id=<?= (int) $parent['id'] ?>">Open profile</a>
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
                            <td colspan="6" class="text-center">No parent is linked to this student yet.</td>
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
  <script src='../js/select2.min.js'></script>
  <script src="../js/apps.js"></script>
  <script>
    $('#linkWho').select2({ theme: 'bootstrap4', width: '100%' });
    $('#linkForm').on('submit', function (e) {
      e.preventDefault();
      var btn = $(this).find('button[type=submit]').prop('disabled', true);
      $.post('proccess_link.php', $(this).serialize(), null, 'json').done(function (r) {
        if (r.success) {
          rindaToast('Parent linked', 'ok');
          location.href = 'manage_parents.php?id=<?= $student_id ?>';
        } else { rindaToast(r.message, 'bad'); btn.prop('disabled', false); }
      }).fail(function (x) {
        rindaToast((x.responseJSON && x.responseJSON.message) || 'The parent was not linked. Check your connection and try again.', 'bad');
        btn.prop('disabled', false);
      });
    });
  </script>
</body>

</html>
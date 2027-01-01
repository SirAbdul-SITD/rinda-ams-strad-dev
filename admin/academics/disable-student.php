<?php require '../settings.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Active and disabled students - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
            <div class="phead">
              <div>
                <h1 class="page-title">Active and disabled students</h1>
                <p>A disabled student is taken off class lists, marks and new invoices. Nothing is deleted: switch the student on again at any time.</p>
              </div>
            </div>

            <div class="row my-4">
              <!-- Small table -->
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table datatables no-fold" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Admission No</th>
                          <th>Name</th>
                          <th>Class</th>
                          <th>Gender</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        // Assuming you have already established a PDO connection named $pdo
                        
                        // SQL query to fetch student data along with class information
                        require_once __DIR__ . '/../../includes/list-page.php';
                        $students = list_page($pdo, [
                          'select' => 's.id, s.admission_no, s.firstName, s.lastName, s.gender, s.status, c.class',
                          'from' => 'students s LEFT JOIN classes c ON c.id = s.class_id',
                          'order' => ['s.id ASC'],
                          'cols' => [1 => 's.admission_no', 2 => list_name('s.firstName', 's.lastName'), 3 => ['sort' => 'c.class', 'find' => "COALESCE(c.class, 'No class')"], 4 => 's.gender',
                            5 => "CASE WHEN s.status = 1 THEN 'Active' ELSE 'Disabled' END"],
                          'class' => ['at' => 3, 'names' => array_column($pdo->query('SELECT DISTINCT TRIM(c.class) AS class FROM students s INNER JOIN classes c ON c.id = s.class_id')->fetchAll(PDO::FETCH_ASSOC), 'class')],
                        ]);

                        // Output the student data in the table
                        foreach ($students as $index => $student) {
                          ?>
                          <tr>
                            <td>
                              <?= $index + 1; ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $student['admission_no']); ?>
                            </td>
                            <td>
                              <?= htmlspecialchars($student['firstName'] . ' ' . $student['lastName']); ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) ($student['class'] ?? 'No class')); ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $student['gender']); ?>
                            </td>
                            <td>
                              <div class="custom-control custom-switch">
                                <input type="checkbox" <?= (int) $student['status'] === 1 ? 'checked' : '' ?>
                                  class="custom-control-input student-status-toggle"
                                  id="student-<?= (int) $student['id']; ?>" data-student-id="<?= (int) $student['id']; ?>"
                                  data-name="<?= htmlspecialchars(trim($student['firstName'] . ' ' . $student['lastName']), ENT_QUOTES, 'UTF-8'); ?>"
                                  aria-label="<?= htmlspecialchars(trim($student['firstName'] . ' ' . $student['lastName']), ENT_QUOTES, 'UTF-8'); ?> is active">
                                <label class="custom-control-label" for="student-<?= (int) $student['id']; ?>"><?= (int) $student['status'] === 1 ? 'Active' : 'Disabled' ?></label>
                              </div>
                            </td>
                          </tr>
                          <?php
                        }
                        ?>

                      </tbody>

                    </table><?= list_page_end() ?>
                  </div>
                </div>
              </div> <!-- simple table -->
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->

      <!-- Notifications modal -->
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
    (function () {
      var csrf = <?= json_encode((string) ($_SESSION['csrf_token'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP) ?>;

      function show(box, on) {
        box.checked = on;
        box.nextElementSibling.textContent = on ? 'Active' : 'Disabled';
      }

      function save(box, on) {
        show(box, on);
        box.disabled = true;
        $.ajax({
          type: 'POST',
          url: 'switch_student_status.php',
          data: { studentId: box.dataset.studentId, status: on ? 1 : 0, csrf_token: csrf },
          dataType: 'json'
        }).done(function (r) {
          if (!r.success) { failed(box, on, r.message); return; }
          var t = rindaToast(box.dataset.name + ' is now ' + (on ? 'active' : 'disabled'), 'ok');
          var undo = document.createElement('button');
          undo.type = 'button';
          undo.className = 'toast-undo';
          undo.textContent = 'Undo';
          undo.addEventListener('click', function () { t.remove(); save(box, !on); });
          t.insertBefore(undo, t.lastElementChild);
        }).fail(function (x) {
          failed(box, on, x.responseJSON && x.responseJSON.message);
        }).always(function () { box.disabled = false; });
      }

      function failed(box, on, why) {
        show(box, !on);
        rindaToast(box.dataset.name + ' was not changed. ' + (why || 'Check your connection and try again.'), 'bad');
      }

      document.addEventListener('change', function (event) {
        if (event.target.classList.contains('student-status-toggle')) save(event.target, event.target.checked);
      });
    })();
  </script>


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
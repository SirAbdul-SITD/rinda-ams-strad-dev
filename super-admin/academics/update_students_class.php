<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Students | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
                <h2 class="mb-2 page-title">Active Students</h2>
              </div>
            </div>
            <div class="row my-4">
              <!-- Small table -->
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table datatables table-stack" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Admission No.</th>
                          <th>Name</th>
                          <th>Conventional Class</th>
                          <th>Save</th>
                          <th>Islamiyyah Class</th>
                          <th>Save</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {
                          // Prepare SQL statement to fetch student data
                          $sql = "SELECT s.*, c.class
            FROM students s
            INNER JOIN classes c ON s.class_id = c.id
             WHERE s.status = 1";
                          $stmt = $pdo->prepare($sql);
                          $stmt->execute();
                          $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                          // Handle database error
                          error_log($e->getMessage());
                          die();
                        }

                        // Class lists are loaded once, not per student.
                        $allClasses = $pdo->query("SELECT id, class FROM classes WHERE status = 1 ORDER BY section_id + 0, class")->fetchAll(PDO::FETCH_ASSOC);
                        $islamiyyahClasses = $pdo->query("SELECT id, class FROM classes WHERE status = 1 AND section_id = COALESCE((SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1), 3) ORDER BY class")->fetchAll(PDO::FETCH_ASSOC);

                        // <option> list with the student's current class pre-selected.
                        function class_options(array $classes, $currentId): string
                        {
                          if (!$classes) {
                            return '<option value="" selected disabled>No class added yet!</option>';
                          }
                          $html = $currentId ? '' : '<option value="" selected disabled>Select class</option>';
                          foreach ($classes as $c) {
                            $sel = ((string) $c['id'] === (string) $currentId) ? ' selected' : '';
                            $html .= '<option value="' . (int) $c['id'] . '"' . $sel . '>' . htmlspecialchars($c['class']) . '</option>';
                          }
                          return $html;
                        }

                        foreach ($students as $index => $student):
                          $sid = (int) $student['id'];
                          $mainForm = "class-form-$sid";
                          $islForm = "isl-form-$sid"; ?>
                          <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($student['admission_no']) ?></td>
                            <td><?= htmlspecialchars($student['firstName'] . ' ' . $student['lastName']) ?></td>
                            <td>
                              <select class="form-control" required name="class_id" form="<?= $mainForm ?>">
                                <?= class_options($allClasses, $student['class_id']) ?>
                              </select>
                            </td>
                            <td>
                              <form id="<?= $mainForm ?>" action="class_update.php" class="update_form" method="POST">
                                <input type="hidden" name="id" value="<?= $sid ?>">
                                <input type="hidden" name="section" value="1">
                                <button type="submit" class="btn btn-sm w-100 btn-success">Save</button>
                              </form>
                            </td>
                            <td>
                              <select class="form-control" required name="class_id" form="<?= $islForm ?>">
                                <?= class_options($islamiyyahClasses, $student['2ndClass_id'] ?? null) ?>
                                <?php if (!empty($student['2ndClass_id'])): ?><option value="0">None (leaves Islamiyyah)</option><?php endif; ?>
                              </select>
                            </td>
                            <td>
                              <form id="<?= $islForm ?>" action="class_update.php" class="update_form" method="POST">
                                <input type="hidden" name="id" value="<?= $sid ?>">
                                <input type="hidden" name="section" value="2">
                                <button type="submit" class="btn btn-sm w-100 btn-success">Save</button>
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


      <!-- Notifications modal -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>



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
    // Function to display a popup message
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var iconClass = success ? 'fe fe-check-circle' : 'fe fe-x-octagon';
      var icon = document.createElement('i');
      icon.className = iconClass;
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);

      setTimeout(function () {
        popup.remove();
      }, 1000);
    }


    $(document).ready(function () {
      // Bound on the document: rows on the other pages of the list are not in the page yet.
      $(document).on('submit', '.update_form', function (event) {
        event.preventDefault(); // Prevent the default form submission

        // Serialize form data
        var formData = $(this).serialize();

        // Submit form data via AJAX
        $.ajax({
          url: 'class_update.php',
          type: 'POST',
          data: formData,
          dataType: 'json',
          success: function (response) {
            // Handle the response
            if (response.success) {
              displayPopup(response.message, true);
              setTimeout(function () {
                location.reload();
              }, 1000);
            } else {
              displayPopup(response.message, false);
            }
          },
          error: function (xhr, status, error) {
            console.error(xhr.responseText);
            // Handle errors if any
          }
        });
      });
    });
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
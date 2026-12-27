<?php require '../settings.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Disable Student - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
                <h2 class="mb-2 page-title">Disable Students</h2>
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
                          <th>Admission No</th>
                          <th>Name</th>
                          <th>Class</th>
                          <th>Gender</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        // Assuming you have already established a PDO connection named $pdo
                        
                        // SQL query to fetch student data along with class information
                        $sql = "SELECT s.*, c.class
                        FROM students s
                        INNER JOIN classes c ON s.class_id = c.id";

                        $stmt = $pdo->prepare($sql);
                        $stmt->execute();
                        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                              <?= htmlspecialchars((string) $student['class']); ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $student['gender']); ?>
                            </td>
                            <td>
                              <div class="custom-control custom-switch">
                                <input type="checkbox" <?= $student['status'] == 1 ? 'checked' : ''; ?>
                                  class="custom-control-input student-status-toggle" id="student-<?= (int) $student['id']; ?>"
                                  data-student-id="<?= (int) $student['id']; ?>">
                                <label class="custom-control-label" for="student-<?= (int) $student['id']; ?>"></label>
                              </div>
                            </td>
                          </tr>
                          <?php
                        }
                        ?>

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
    //Function to display a popup message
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
      }, 5000);
    }


    document.addEventListener("DOMContentLoaded", function () {
      // Use event delegation to handle dynamically added checkboxes
      document.addEventListener('change', function (event) {
        // Check if the event target is a checkbox with the class 'student-status-toggle'
        if (event.target.classList.contains('student-status-toggle')) {
          const checkbox = event.target;
          const studentId = checkbox.dataset.studentId; // Get the student ID from the data attribute
          const status = checkbox.checked ? 1 : 0; // Get the new status of the student

          // Send AJAX request to switch student status
          $.ajax({
            type: 'POST',
            url: 'switch_student_status.php',
            data: {
              studentId: studentId,
              status: status
            },
            dataType: 'json',
            success: function (response) {
              if (response.success) {
                displayPopup(response.message, true);
              } else {
                // If the request fails, revert the checkbox to its previous state
                checkbox.checked = !checkbox.checked;
                displayPopup(response.message, false);
              }
            },
            error: function () {
              // If an error occurs, revert the checkbox to its previous state
              checkbox.checked = !checkbox.checked;
              displayPopup('Error occurred during request. Please try again.', false);
            }
          });
        }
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
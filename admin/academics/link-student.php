<?php require('../settings.php');
if (!isset($_POST['parent_id'])) { header('Location: parents.php'); exit; }
$parent_id = (int) $_POST['parent_id'];
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Link Student - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
                <h2 class="mb-2 page-title">Select Student To Link</h2>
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
                          <th>Admission Number</th>
                          <th>Student Name</th>
                          <th>Relationship</th>
                          <th>Link</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php

                        try {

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

                        foreach ($students as $index => $student): ?>

                          <tr>
                            <td>
                              <?= $index + 1 ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $student['admission_no'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) ($student['firstName'] . ' ' . $student['lastName']), ENT_QUOTES, 'UTF-8') ?>
                            </td>


                            <form class='update_form' method='POST'>
                              <td>
                                <select class="form-control select1" required name="relationship">
                                  <option value="" selected disabled>Please Select</option>
                                  <option value="Father">Father</option>
                                  <option value="Mother">Mother</option>
                                  <option value="Guardian">Guardian</option>
                                </select>
                              </td>
                              <input type='hidden' name='id' value='<?= (int) $student['id'] ?>'>
                              <input type='hidden' name='parent_id' value='<?= (int) $parent_id ?>'>
                              <td><button type='submit' class='btn btn-sm w-100 btn-success'>Link As Dependant</button>
                              </td>
                            </form>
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
      <!-- Assign Warning Modal -->
      <div class="modal fade" id="warningModel" tabindex="-1" role="dialog" aria-labelledby="warningModelTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header justify-content-center">
              <h5 class="modal-title text-center" id="warningModelTitle">Confirm Link</h5>
            </div>
            <div class="modal-body">Are you sure you want to link this student as a dependant? Parents are able to
              manage all dependant info and manage invoices</div>
            <div class="modal-footer">
              <button type="button" class="btn mb-2 btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn mb-2 btn-primary" id="link_button">Link Dependant</button>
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
      // Listen for submission of any form with class 'update_form'
      $(document).on('submit', '.update_form', function (event) {
        event.preventDefault(); // Prevent default form submission

        var $form = $(this); // Get the specific form instance
        var formData = $form.serialize(); // Serialize form data

        // Show confirmation modal
        $('#warningModel').modal('show');

        // Handle confirmation click
        $('#link_button').off('click').on('click', function () {
          // Send data via AJAX
          $.ajax({
            url: 'proccess_link.php', // Update to your actual processing script
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function (response) {
              // Handle the server response
              if (response.success) {
                displayPopup(response.message, true);
                setTimeout(function () {
                  location.reload(); // Reload the page after 1 second
                }, 1000);
              } else {
                displayPopup(response.message, false);
              }
            },
            error: function (xhr, status, error) {
              console.error('AJAX Error:', xhr.responseText);
              displayPopup('An error occurred. Please try again.', false);
            }
          });

          // Close the modal (optional)
          $('#warningModel').modal('hide');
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
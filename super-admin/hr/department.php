<?php require '../settings.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Departments - Staff | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
            <div class="row">
              <!-- Small table -->
              <div class="col-md-12">
                <div class="phead">
                  <div>
                    <h1 class="page-title">Departments</h1>
                  </div>
                  <div class="phead-actions">
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addModel"><span
                        class="fe fe-plus fe-16 mr-3"></span>New</button>
                  </div>
                </div>
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <?php
                    // Query to select all departments
                    $query = "SELECT * FROM departments";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute();
                    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if (count($departments) === 0) {
                      echo '<div class="text-center">None Added Yet!</div>';
                    } else {
                      ?>
                      <table class="table table-borderless table-hover" id="dataTable-1">
                        <thead>
                          <tr>
                            <th>#</th>
                            <th>Department</th>
                            <th>Action</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($departments as $index => $department): ?>
                            <tr>
                              <td>
                                <?= $index + 1 ?>
                              </td>
                              <td>
                                <p class="mb-0 text-muted">
                                  <strong class="mb-0 text-muted department-name"
                                    data-department-id="<?= htmlspecialchars((string) $department['id'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars((string) $department['department'], ENT_QUOTES, 'UTF-8') ?>
                                  </strong>
                                  <input type="hidden" class="department-id" value="<?= htmlspecialchars((string) $department['id'], ENT_QUOTES, 'UTF-8') ?>">
                                </p>
                              </td>
                              <td>
                                <button class="btn btn-sm btn-primary edit-button" type="button"><i class="fe fe-edit"></i>
                                  Edit</button>
                                <button class="btn btn-sm btn-danger remove-button" type="button"><i
                                    class="fe fe-trash"></i>
                                  Remove</button>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>

                      </table>

                    <?php } ?>
                  </div>
                </div>
              </div> <!-- customized table -->
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->


      <!-- new Department-->
      <div class="modal fade" id="addModel" tabindex="-1" role="dialog" aria-labelledby="addModelLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="addModelLabel">Add Department</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <form id="newForm">
                <div class="form-group">
                  <label for="department-name" class="col-form-label">Department Name:</label>
                  <input type="text" class="form-control" id="department-name" required>
                </div>
              </form>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn mb-2 btn-primary w-100" id="DepartmentSaveBtn">Add New
                Department</button>
            </div>
          </div>
        </div>
      </div>


      <!-- RemoveConfirmModal -->
      <div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="exampleModalLabel">Confirmation</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              Are you sure you want to delete this department?
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger confirm-remove">Remove</button>
            </div>
          </div>
        </div>
      </div>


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
    $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>
  <script src="../js/apps.js"></script>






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
      }, 5000);
    }



    $(document).ready(function () {



      // Event listener for saving changes
      $('#DepartmentSaveBtn').on('click', function () {
        var newTitle = $('#department-name').val();

        // Perform AJAX request to update department information in the database
        $.ajax({
          url: 'add-department.php',
          type: 'POST',
          data: {
            name: newTitle,
          },
          success: function (response) {
            // Parse the JSON response
            var responseData = JSON.parse(response);
            displayPopup(responseData.message, responseData.success);
            if (responseData.success == true) {
              $('#newModal').modal('hide');
              setTimeout(function () {
                location.reload();
              }, 2000);
            }
          },
          error: function (xhr, status, error) {
            // Display error message
            displayPopup(xhr.responseText, false);
            console.error(xhr.responseText);
          }
        });
      });
    });




    function toggleEdit(element) {
      var departmentRow = $(element).closest('tr');
      var departmentName = departmentRow.find('.department-name');
      var editButton = departmentRow.find('.edit-button');
      var id = departmentRow.find('.department-id');

      if (departmentName.is('input')) {
        // Save changes
        var departmentId = id.val();
        var newValue = departmentName.val();
        $.ajax({
          url: 'update-department.php',
          type: 'POST',
          data: {
            id: departmentId,
            name: newValue
          },
          success: function (response) {
            var responseData = JSON.parse(response);
            if (responseData.success) {
              displayPopup(responseData.message, responseData.success);
              departmentName.replaceWith($('<strong class="mb-0 text-muted department-name"></strong>').attr('data-department-id', departmentId).text(newValue));
              if ($.fn.DataTable.isDataTable('#dataTable-1')) { $('#dataTable-1').DataTable().row(departmentRow).invalidate('dom').draw(false); }
              editButton.html('<i class="fe fe-edit"></i> Edit');
            } else {
              displayPopup(responseData.message, responseData.success);
            }
          },
          error: function (xhr, status, error) {
            console.error(xhr.responseText);
            displayPopup('An error occurred while updating the department.', false);
          }
        });
      } else {
        // Enable editing
        var currentValue = departmentName.text().trim();
        departmentName.replaceWith($('<input type="text" class="form-control department-name">').val(currentValue));
        editButton.html('<i class="fe fe-save"></i> Save');
      }
    }

    // Event listener for Edit/Save button
    $(document).on('click', '.edit-button', function () {
      toggleEdit(this);
    });



    function removeDepartment(element) {
      var departmentRow = $(element).closest('tr');
      var departmentName = departmentRow.find('.department-name');
      var editButton = departmentRow.find('.remove-button');
      var id = departmentRow.find('.department-id').val(); // Accessing the value of the department ID

      // Show confirmation modal
      $('#confirmationModal .modal-body').text('Remove the department "' + $.trim(departmentName.text()) + '"?');
      $('#confirmationModal').modal('show');

      // Add click event listener to the confirmation button
      $('.confirm-remove').off('click').on('click', function () {
        // Send AJAX request to remove the department
        $.ajax({
          type: 'POST',
          url: 'remove-department.php',
          data: {
            id: id, csrf_token: <?= json_encode((string) ($_SESSION['csrf_token'] ?? '')) ?>
          }, // Pass the department ID
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              // Remove the row from the table
              ($.fn.DataTable && $.fn.DataTable.isDataTable('#dataTable-1')) ? $('#dataTable-1').DataTable().row(departmentRow).remove().draw(false) : departmentRow.remove(); // the list keeps its own copy of the rows
              displayPopup(response.message, true);
            } else {
              displayPopup(response.message, false);
            }
          },
          error: function (xhr, status, error) {
            displayPopup('Error occurred during request. Contact Admin', false);
          },
        });

        // Hide the modal after action
        $('#confirmationModal').modal('hide');
      });
    };

    // Event listener for Edit/Save button
    $(document).on('click', '.remove-button', function () {
      removeDepartment(this);
    });
  </script>





</body>

</html>
<?php require '../settings.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Designations - Staffs | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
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
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <form class="form-inline mr-auto searchform text-muted">
        <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"
          placeholder="Type something..." aria-label="Search">
      </form>
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
            <i class="fe fe-sun fe-16"></i>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li>
        <li class="nav-item nav-notif">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>
            <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_dot_html($pdo ?? null); ?>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <img src="../../uploads/staff-profiles/<?= (($gender ?? '') === 'Female') ? 2 : 1 ?>.jpeg" alt="" class="avatar-img rounded-circle">
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= htmlspecialchars((string) $full_name, ENT_QUOTES, 'UTF-8') ?>
              </p>
              <strong>
                <?= htmlspecialchars((string) $account_type, ENT_QUOTES, 'UTF-8') ?>
              </strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item text-muted" href="../profile/index.php">Profile</a>
            <a class="dropdown-item text-muted" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <main role="main" class="main-content">
      <div class="row justify-content-center">
        <div class="col-12">
          <div class="row">
            <!-- Small table -->
            <div class="col-md-12 my-4">
              <div class="row align-items-center my-3">
                <div class="col">
                  <h2 class="page-title">Designations</h2>
                  <?php
                  // Staff left pointing at a designation or department that was deleted earlier.
                  $orphans = $pdo->query("SELECT s.id, TRIM(CONCAT(s.first_name, ' ', s.last_name)) AS name FROM staffs s
                      LEFT JOIN designations g ON g.id = s.designation_id LEFT JOIN departments d ON d.id = g.department_id
                      WHERE s.status = 1 AND (g.id IS NULL OR d.id IS NULL) ORDER BY s.first_name")->fetchAll(PDO::FETCH_ASSOC);
                  if ($orphans): ?>
                    <div class="alert alert-warning mt-3 mb-0">
                      <strong><?= count($orphans) ?> staff member<?= count($orphans) === 1 ? ' has' : 's have' ?> no valid designation or department</strong>
                      (it was deleted earlier). Open each one and choose a designation under Edit:
                      <?php foreach ($orphans as $i => $o): ?><?= $i ? ', ' : ' ' ?><a href="staff.php?id=<?= (int) $o['id'] ?>"><?= htmlspecialchars($o['name'] ?: 'Staff #' . $o['id']) ?></a><?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="col-auto">
                  <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addModel"><span
                      class="fe fe-plus fe-16 mr-3"></span>New</button>
                </div>
              </div>
              <div class="card shadow">
                <div class="card-body">
                  <div class="toolbar">
                    <form class="form">
                      <div class="form-row">

                        <div class="form-group col-auto">
                          <label for="search" class="sr-only">Search</label>
                          <input type="text" class="form-control" id="search1" value="" placeholder="Search">
                        </div>
                      </div>
                    </form>
                  </div>
                  <!-- table -->
                  <?php
                  // Query to select all departments
                  $query = "SELECT ds.*, dp.department FROM designations ds INNER JOIN departments dp ON ds.department_id = dp.id";
                  $stmt = $pdo->prepare($query);
                  $stmt->execute();
                  $designations = $stmt->fetchAll(PDO::FETCH_ASSOC);

                  if (count($designations) === 0) {
                    echo '<div class="text-center">None Added Yet!</div>';
                  } else {
                    ?>
                    <table class="table table-borderless table-hover">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Designation</th>
                          <th>Salary</th>
                          <th>Department</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($designations as $index => $designation): ?>
                          <tr>
                            <td>
                              <?= $index + 1 ?>
                            </td>
                            <td>
                              <p class="mb-0 text-muted">
                                <strong class="mb-0 text-muted designation-name"
                                  data-designation-id="<?= htmlspecialchars((string) $designation['id'], ENT_QUOTES, 'UTF-8') ?>">
                                  <?= htmlspecialchars((string) $designation['designation'], ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                                <input type="hidden" class="designation-id" value="<?= htmlspecialchars((string) $designation['id'], ENT_QUOTES, 'UTF-8') ?>">
                              </p>
                            </td>
                            <td>
                              <p class="mb-0 text-muted">
                                <strong class="mb-0 text-muted designation-salary">
                                  <?= htmlspecialchars((string) $designation['salary'], ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                              </p>
                            </td>
                            <td>
                              <p class="mb-0 text-muted">
                                <strong class="mb-0 text-muted department-name">
                                  <?= htmlspecialchars((string) $designation['department'], ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                              </p>
                            </td>
                            <td>
                              <button class="btn btn-sm btn-primary edit-button" type="button">
                                <i class="fe fe-edit"></i> Edit
                              </button>
                              <button class="btn btn-sm btn-danger remove-button" type="button">
                                <i class="fe fe-trash"></i> Remove
                              </button>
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



      <!-- new Department-->
      <div class="modal fade" id="addModel" tabindex="-1" role="dialog" aria-labelledby="addModelLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="addModelLabel">Add Designation *</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <form id="newForm">
                <div class="form-group">
                  <label for="designation-name text-center" class="col-form-label">Designation Name: *</label>
                  <input type="text" class="form-control required" id="designation-name" required>
                </div>
                <div class="form-row">
                  <div class="form-group col-6">
                    <label for="department-id" class="col-form-label">Select Department: *</label>
                    <select id="department-id" class="form-control select2 required" required name="department-id"
                      required>
                      <?php
                      $query = "SELECT * FROM departments ORDER BY `departments`.`department` ASC";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      if (count($departments) === 0) {
                        echo '<option value="" selected disabled>None added Yet!</option>';
                      } else {
                        echo "<option value=''>Select Department</option>";
                        foreach ($departments as $department):
                          $x = $department['id'];
                          $y = $department['department'];
                          echo '<option value="' . (int) $x . '">' . htmlspecialchars((string) $y, ENT_QUOTES, 'UTF-8') . '</option>';
                        endforeach;
                      }
                      ?>
                    </select>
                  </div>
                  <div class="form-group col-6">
                    <label for="department-id" class="col-form-label">Expected Salary</label>
                    <input type="number" class="form-control" id="designation-salary">
                  </div>
                </div>

              </form>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn mb-2 btn-primary w-100" id="designationSaveBtn">Add New
                Department</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Edit Department -->
      <div class="modal fade" id="editModel" tabindex="-1" role="dialog" aria-labelledby="editModelLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="editModelLabel">Edit Designation</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <form id="editForm">
                <div class="form-group">
                  <label for="edit-designation-name" class="col-form-label">Designation Name: *</label>
                  <input type="text" class="form-control" id="edit-designation-name" required>
                </div>
                <div class="form-row">
                  <div class="form-group col-6">
                    <label for="edit-department-id" class="col-form-label">Select Department</label>
                    <select id="edit-department-id" class="form-control select2" required name="edit-department-id">
                      <?php
                      $query = "SELECT * FROM departments ORDER BY `departments`.`department` ASC";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      if (count($departments) === 0) {
                        echo '<option value="" selected disabled>No Department added Yet!</option>';
                      } else {
                        echo "<option value=''>Select Department</option>";
                        foreach ($departments as $department):
                          $x = $department['id'];
                          $y = $department['department'];
                          echo '<option value="' . (int) $x . '">' . htmlspecialchars((string) $y, ENT_QUOTES, 'UTF-8') . '</option>';
                        endforeach;
                      }
                      ?>
                    </select>
                  </div>
                  <div class="form-group col-6">
                    <label for="edit-designation-salary" class="col-form-label">Expected Salary</label>
                    <input type="number" class="form-control" id="edit-designation-salary">
                  </div>
                </div>
                <input type="hidden" id="edit-designation-id">
              </form>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-primary w-100" id="editDesignationBtn">Save changes</button>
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
              Are you sure you want to delete designation?
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger confirm-remove">Remove</button>
            </div>
          </div>
        </div>
      </div>


      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>
      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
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
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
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

      // Event listener for Edit button click
      // Event listener for Edit button click
      $(document).on('click', '.edit-button', function () {
        var designationRow = $(this).closest('tr');
        var designationName = designationRow.find('.designation-name').text().trim();
        var departmentId = designationRow.find('.department-name').data('designation-id'); // Get the department ID
        var salary = designationRow.find('.designation-salary').text().trim();
        var designationId = designationRow.find('.designation-id').val();

        // Populate modal fields with current data
        $('#edit-designation-name').val(designationName);
        $('#edit-designation-name').val(designationName);
        $('#edit-designation-salary').val(salary);
        $('#edit-designation-id').val(designationId);

        // Fetch departments from the server
        $.ajax({
          url: 'fetch-departments.php', // Replace with the actual endpoint
          type: 'GET',
          success: function (response) {
            var departments = JSON.parse(response);

            // Generate dropdown options
            var dropdownOptions = '';
            departments.forEach(function (department) {
              var selected = (department.id == departmentId) ? 'selected' : ''; // Check if department ID matches the current department
              dropdownOptions += '<option value="' + department.id + '" ' + selected + '>' + department.department + '</option>';
            });

            // Replace department dropdown with populated options
            $('#edit-department-id').html(dropdownOptions);
          },
          error: function (xhr, status, error) {
            console.error('Error fetching departments:', error);
            // Optionally display an error message to the user
          }
        });

        // Show the edit modal
        $('#editModel').modal('show');
      });




      // Event listener for saving changes
      $('#designationSaveBtn').on('click', function () {
        console.log('clicked');
        var newTitle = $('#designation-name').val();
        var designationSalary = $('#designation-salary').val();
        var department = $('#department-id').val();

        // Perform AJAX request to update designation information in the database
        $.ajax({
          url: 'add-designation.php',
          type: 'POST',
          data: {
            salary: designationSalary,
            name: newTitle,
            id: department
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

      $('#editDesignationBtn').on('click', function () {
        var designationId = $('#edit-designation-id').val();
        var newTitle = $('#edit-designation-name').val();
        var designationSalary = $('#edit-designation-salary').val();
        var department = $('#edit-department-id').val();

        // Perform AJAX request to update designation information in the database
        $.ajax({
          url: 'update-designation.php',
          type: 'POST',
          data: {
            id: designationId, // Corrected key name
            name: newTitle,
            salary: designationSalary, // Added salary field
            department_id: department // Corrected key name
          },
          success: function (response) {
            // Parse the JSON response
            var responseData = JSON.parse(response);
            displayPopup(responseData.message, responseData.success);
            if (responseData.success == true) {
              $('#editModel').modal('hide'); // Corrected modal ID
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


      function removedesignation(element) {
        var designationRow = $(element).closest('tr');
        var designationName = designationRow.find('.designation-name');
        var editButton = designationRow.find('.remove-button');
        var id = designationRow.find('.designation-id').val(); // Accessing the value of the designation ID

        // Show confirmation modal
        $('#confirmationModal').modal('show');

        // Add click event listener to the confirmation button
        $('.confirm-remove').off('click').on('click', function () {
          // Send AJAX request to remove the designation
          $.ajax({
            type: 'POST',
            url: 'remove-designation.php',
            data: {
              id: id, csrf_token: <?= json_encode((string) ($_SESSION['csrf_token'] ?? '')) ?>
            }, // Pass the designation ID
            dataType: 'json',
            success: function (response) {
              if (response.success) {
                // Remove the row from the table
                designationRow.remove();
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
        removedesignation(this);
      });

    });
  </script>





</body>

</html>
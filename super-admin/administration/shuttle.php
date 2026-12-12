<?php require '../settings.php'; ?>
<?php $activePage = 'shuttle';
 ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Shuttle Categories - Admin | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <!-- jquery -->

  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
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
              <?php
              if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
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
            <a class="dropdown-item" href="../profile/index.php">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row">
              <!-- Small table -->
              <div class="col-md-12 my-4">
                <div class="row align-items-center my-3">
                  <div class="col">
                    <h3 class="page-title">Shuttle Routes</h3>
                  </div>
                  <div class="col-auto">
                    <button type="button" class="btn btn-outline-primary mr-2" data-toggle="modal" data-target="#newModal"><span class="fe fe-plus fe-16 mr-2"></span>Add New</button>
                    <a href="shuttle-membership.php">
                      <button type="button" class="btn btn-primary"><span class="fe fe-plus fe-16 mr-3"></span>View
                        Subscribers</button></a>
                  </div>
                </div>
                <div class="row">
                  <!-- Striped rows -->
                  <div class="col-md-12 my-4">
                    <div class="card shadow">
                      <div class="card-body">
                        <!-- table -->
                        <table class="table datatables" id="dataTable-1">
                          <thead>
                            <tr>

                              <th>#</th>
                              <th>Route</th>
                              <th>Type</th>
                              <th>Category</th>
                              <th>Fare</th>
                              <th>Action</th>
                            </tr>
                          </thead>
                          <tbody>

                            <?php
                            $query = "SELECT * FROM `routes` ORDER BY `routes`.`id` ASC";
                            $stmt = $pdo->prepare($query);
                            $stmt->execute();
                            $fees_type = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            if (count($fees_type) === 0) {
                              echo '<p class="text-center">None added Yet!</p>';
                            } else {
                              foreach ($fees_type as $index => $route): ?>
                                <tr>

                                  <td>
                                    <input type="hidden" value="<?= htmlspecialchars((string) $route['id'], ENT_QUOTES, 'UTF-8') ?>" class="edit-route-id" ?>
                                    <input type="hidden" value="<?= htmlspecialchars((string) $route['fare'], ENT_QUOTES, 'UTF-8') ?>" class="edit-route-fare" ?>
                                    <input type="hidden" value="<?= htmlspecialchars((string) $route['category'], ENT_QUOTES, 'UTF-8') ?>" class="edit-route-category" ?>
                                    <input type="hidden" value="<?= htmlspecialchars((string) $route['type'], ENT_QUOTES, 'UTF-8') ?>" class="edit-route-type" ?>
                                    <input type="hidden" value="<?= htmlspecialchars((string) $route['route'], ENT_QUOTES, 'UTF-8') ?>" class="edit-route-route" ?>

                                    <?= $index + 1 ?>
                                  </td>

                                  <td>
                                    <p>
                                      <?= htmlspecialchars((string) $route['route'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                  </td>

                                  <td>
                                    <p>
                                      <?= htmlspecialchars((string) $route['type'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                  </td>

                                  <td>
                                    <p>
                                      <?= htmlspecialchars((string) $route['category'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                  </td>
                                  <td>
                                    <p>
                                      <?php $formatted_fare = '₦ ' . number_format($route['fare'], 2);
                                      echo $formatted_fare;
                                      ?>
                                    </p>
                                  </td>

                                  <td>
                                    <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                      data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                      <span class="text-muted sr-only">Action</span>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                      <a class="dropdown-item edit">Edit</a>
                                      <a class="dropdown-item remove">Delete</a>
                                    </div>
                                  </td>
                                </tr>
                              <?php endforeach;
                            } ?>

                          </tbody>

                        </table>
                      </div>
                    </div>
                  </div> <!-- customized table -->
                </div> <!-- end section -->
              </div> <!-- .col-12 -->
            </div> <!-- .row -->
          </div> <!-- .container-fluid -->



          <!-- edit Modal-->
          <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel"
            aria-hidden="true">
            <div class="modal-dialog" role="document">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title" id="editModalLabel">Edit</h5>
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>
                <div class="modal-body">
                  <form id="editForm">

                    <div class="form-group">
                      <label for="edit-route-route" class="col-form-label">Route:</label>
                      <input type="text" class="form-control" name="edit-route-route" disabled id="edit-route-route">
                    </div>

                    <div class="form-group">
                      <label for="edit-route-type" class="col-form-label">Type:</label>
                      <input type="text" class="form-control" name="edit-route-type" disabled id="edit-route-type">
                    </div>

                    <div class="form-group">
                      <label for="edit-route-category" class="col-form-label">Category:</label>
                      <input type="text" class="form-control" name="edit-route-category" disabled
                        id="edit-route-category">
                    </div>

                    <div class="form-group">
                      <label for="edit-route-fare" class="col-form-label">Fare:</label>
                      <input type="number" class="form-control" name="edit-route-fare" id="edit-route-fare">
                    </div>



                    <input type="hidden" name="edit-route-id" id="edit-route-id" value="">
                  </form>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn mb-2 btn-primary w-100" id="saveChangesBtn">Save
                    Changes</button>
                </div>
              </div>
            </div>
          </div>
          <!-- end edit -->



          <!-- new Modal-->
          <div class="modal fade" id="newModal" tabindex="-1" role="dialog" aria-labelledby="newModalLabel"
            aria-hidden="true">
            <div class="modal-dialog" role="document">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title" id="newModalLabel">Add New</h5>
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>
                <div class="modal-body">
                  <form id="newForm">
                  <div class="form-group">
                    <label for="new-route" class="col-form-label">Route:</label>
                    <input type="text" class="form-control" id="new-route" name="route" placeholder="e.g. Wuse - Maitama" required>
                  </div>

                  <div class="form-group">
                    <label for="new-route-type" class="col-form-label">Type:</label>
                    <select id="new-route-type" class="form-control" name="type" required>
                      <option value="One-way">One-way</option>
                      <option value="Both-ways">Both-ways</option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label for="new-route-category" class="col-form-label">Days:</label>
                    <select id="new-route-category" class="form-control" name="category" required>
                      <option value="Weekdays">Weekdays</option>
                      <option value="Weekends">Weekends</option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label for="new-route-fare" class="col-form-label">Fare:</label>
                    <input type="number" class="form-control" id="new-route-fare" name="fare" min="0" step="0.01" required>
                  </div>

                  </form>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn mb-2 btn-primary w-100" id="saveBtn">Add
                    New</button>
                </div>
              </div>
            </div>
          </div>

          <!-- end new -->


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
                  Delete this plan? Plans that students are or were subscribed to cannot be deleted.
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                  <button type="button" class="btn btn-danger confirm-remove">Delete</button>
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

  <!-- edit fee -->
  <script>
    //Function to display a popup message
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var iconClass = success ? 'fa fa-check-circle' : 'fa fa-times-circle';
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
      // Event listener for the edit option
      $('.table').on('click', '.dropdown-item.edit', function () {
        // $('').on('click'

        var row = $(this).closest('tr');
        var feeId = row.find('.edit-route-id').val();
        var fare = row.find('.edit-route-fare').val();
        var category = row.find('.edit-route-category').val();
        var type = row.find('.edit-route-type').val();
        var route = row.find('.edit-route-route').val();


        // Update form fields with retrieved data
        $('#edit-route-id').val(feeId);
        $('#edit-route-fare').val(fare);
        $('#edit-route-category').val(category);
        $('#edit-route-type').val(type);
        $('#edit-route-route').val(route);

        // Show the edit modal
        $('#editModal').modal('show');
      });
    });

    // Event listener for saving changes
    $('#saveChangesBtn').on('click', function () {

      form = $('#editForm');

      // Perform AJAX request to update fee information in the database
      $.ajax({
        url: 'update-route.php',
        type: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function (response) {
          if (!response.success) { displayPopup(response.message || 'Could not save the changes.', false); return; }
          displayPopup(response.message || 'Information updated successfully.', true);
          // Optionally update the UI to reflect the changes
          // For example, update the title of the fee row
          $('#editModal').modal('hide');
          setTimeout(function () {
            location.reload();
          }, 1000);
        },
        error: function (xhr, status, error) {
          // Handle error
          // console.error(xhr.responseText);
        }
      });
    });
  </script>

  <!-- add fee -->
  <script>
    $(document).ready(function () {

      // Event listener for saving changes
      $('#saveBtn').on('click', function () {

        form = $('#newForm');
        // Perform AJAX request to update fee information in the database
        $.ajax({
          url: 'add-route.php',
          type: 'POST',
          data: form.serialize(),
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              displayPopup(response.message, true);
              // Remove the row from the table
              $('#newModal').modal('hide');
              setTimeout(function () {
                location.reload();
              }, 1000);
            } else {
              displayPopup(response.message, false);
            }
          },
          error: function (xhr, status, error) {
            // Handle error
            console.error(xhr.responseText);
          }
        });
      });
    });
  </script>
  <script>
    // Delete a plan (refused when students are or were subscribed to it).
    $(function () {
      var removeId = null;
      $('.table').on('click', '.dropdown-item.remove', function () {
        removeId = $(this).closest('tr').find('.edit-route-id').val();
        $('#confirmationModal').modal('show');
      });
      $('#confirmationModal .confirm-remove').off('click').on('click', function () {
        var btn = $(this).prop('disabled', true);
        $.post('remove-plan.php', { kind: 'shuttle', id: removeId, csrf_token: <?= json_encode((string) ($_SESSION['csrf_token'] ?? '')) ?> }, null, 'json').done(function (r) {
          $('#confirmationModal').modal('hide');
          displayPopup(r.message, r.success);
          if (r.success) { setTimeout(function () { location.reload(); }, 1000); }
        }).fail(function () { displayPopup('Could not delete the plan. Try again.', false); }).always(function () { btn.prop('disabled', false); });
      });
    });
  </script>
</body>

</html>
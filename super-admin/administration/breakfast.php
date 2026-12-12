<?php require '../settings.php'; ?>
<?php $activePage = 'breakfast';
 ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Breakfast Categories - Admin | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
                    <h3 class="page-title">Breakfast Categories</h3>
                  </div>
                  <div class="col-auto">
                    <button type="button" class="btn btn-outline-primary mr-2" data-toggle="modal" data-target="#newModal"><span class="fe fe-plus fe-16 mr-2"></span>Add New</button>
                    <a href="breakfast-membership.php">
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
                              <th>Category</th>
                              <th>Amount</th>
                              <th>Duration</th>
                              <th>Action</th>
                            </tr>
                          </thead>
                          <tbody>

                            <?php
                            $query = "SELECT * FROM `breakfast_fees` ORDER BY `breakfast_fees`.`id` ASC";
                            $stmt = $pdo->prepare($query);
                            $stmt->execute();
                            $fees_type = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            if (count($fees_type) === 0) {
                              echo '<p class="text-center">None added Yet!</p>';
                            } else {
                              foreach ($fees_type as $index => $breakfast): ?>
                                <tr>

                                  <td>
                                    <input type="hidden" value="<?= htmlspecialchars((string) $breakfast['id'], ENT_QUOTES, 'UTF-8') ?>" class="edit-breakfast-id" ?>
                                    <input type="hidden" value="<?= htmlspecialchars((string) $breakfast['amount'], ENT_QUOTES, 'UTF-8') ?>" class="edit-breakfast-amount"
                                      ?>
                                    <input type="hidden" value="<?= htmlspecialchars((string) $breakfast['category'], ENT_QUOTES, 'UTF-8') ?>"
                                      class="edit-breakfast-category" ?>
                                    <input type="hidden" value="<?= htmlspecialchars((string) $breakfast['duration'], ENT_QUOTES, 'UTF-8') ?>"
                                      class="edit-breakfast-duration" ?>

                                    <?= $index + 1 ?>
                                  </td>
                                  <td>
                                    <p class="mb-0 text-muted"><strong>
                                        <?= htmlspecialchars((string) $breakfast['category'], ENT_QUOTES, 'UTF-8') ?>
                                      </strong></p>
                                  </td>
                                  <td>
                                    <p class="mb-0 text-muted">
                                      <?php $formatted_amount = '₦ ' . number_format($breakfast['amount'], 2);
                                      echo $formatted_amount;
                                      ?>
                                    </p>
                                  </td>

                                  <td>
                                    <p class="mb-0 text-muted">
                                      <?= htmlspecialchars((string) $breakfast['duration'], ENT_QUOTES, 'UTF-8') ?>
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
                      <label for="edit-breakfast-category" class="col-form-label">breakfast Category:</label>
                      <input type="text" class="form-control" name="edit-breakfast-category"
                        id="edit-breakfast-category">
                    </div>

                    <div class="form-group">
                      <label for="edit-breakfast-amount" class="col-form-label">Amount:</label>
                      <input type="number" class="form-control" name="edit-breakfast-amount" id="edit-breakfast-amount">
                    </div>

                    <div class="form-group">
                      <label for="edit-breakfast-duration" class="col-form-label">Duration:</label>
                      <select class="form-control" name="edit-breakfast-duration" id="edit-breakfast-duration" required>
                        <option value='One day'>One day</option>
                        <option value='Fridays'>Fridays</option>
                        <option value='One Week'>One Week</option>
                        <option value='Term'>Term</option>
                      </select>
                    </div>

                    <input type="hidden" name="edit-breakfast-id" id="edit-breakfast-id" value="">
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
                    <label for="category" class="col-form-label">Category</label>
                    <input type="text" class="form-control" name="category" required>
                  </div>


                  <div class="form-group">
                    <label for="amount" class="col-form-label">Amount:</label>
                    <input type="number" class="form-control" name="amount" required>
                  </div>


                  <div class="form-group">
                    <label for="duration" class="col-form-label">Duration:</label>
                    <select id="duration" class="form-control" name="duration" required>
                      <option value='One day'>One day</option>
                      <option value='Fridays'>Fridays</option>
                      <option value='One Week'>One Week</option>
                      <option value='Term'>Term</option>
                    </select>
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
      // Saved durations may be spelled differently from the options (or not listed):
      // pick the matching option ignoring case, or add the saved value so the
      // form still sends it instead of an empty select.
      function setDurationOption($sel, value) {
        value = (value || '').toString();
        var match = $sel.find('option').filter(function () { return this.value.toLowerCase() === value.toLowerCase(); }).first();
        if (!match.length && value !== '') { match = $('<option>').val(value).text(value).appendTo($sel); }
        $sel.val(match.length ? match.val() : value);
      }
      $('.table').on('click', '.dropdown-item.edit', function () {
        // $('').on('click'

        var row = $(this).closest('tr');
        var feeId = row.find('.edit-breakfast-id').val();
        var feeName = row.find('.edit-breakfast-amount').val();
        var first_term = row.find('.edit-breakfast-category').val();
        var second_term = row.find('.edit-breakfast-duration').val();


        // Update form fields with retrieved data
        $('#edit-breakfast-id').val(feeId);
        $('#edit-breakfast-amount').val(feeName);
        $('#edit-breakfast-category').val(first_term);
        setDurationOption($('#edit-breakfast-duration'), second_term);

        // Show the edit modal
        $('#editModal').modal('show');
      });
    });

    // Event listener for saving changes
    $('#saveChangesBtn').on('click', function () {

      form = $('#editForm');

      // Perform AJAX request to update fee information in the database
      $.ajax({
        url: 'update-breakfast.php',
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
          url: 'add-breakfast.php',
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
        removeId = $(this).closest('tr').find('.edit-breakfast-id').val();
        $('#confirmationModal').modal('show');
      });
      $('#confirmationModal .confirm-remove').off('click').on('click', function () {
        var btn = $(this).prop('disabled', true);
        $.post('remove-plan.php', { kind: 'breakfast', id: removeId, csrf_token: <?= json_encode((string) ($_SESSION['csrf_token'] ?? '')) ?> }, null, 'json').done(function (r) {
          $('#confirmationModal').modal('hide');
          displayPopup(r.message, r.success);
          if (r.success) { setTimeout(function () { location.reload(); }, 1000); }
        }).fail(function () { displayPopup('Could not delete the plan. Try again.', false); }).always(function () { btn.prop('disabled', false); });
      });
    });
  </script>
</body>

</html>
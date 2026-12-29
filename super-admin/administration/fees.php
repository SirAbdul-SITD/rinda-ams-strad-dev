<?php require '../settings.php'; ?>
<?php $activePage = 'fees';
 ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>General Fees - Admin | <?= htmlspecialchars((string) $school_name, ENT_QUOTES, 'UTF-8') ?></title>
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

    .sidebar-active {
      color: #0056b3 !important;
      font-weight: bold;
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
                <h3 class="page-title">General Fees</h3>
              </div>
              <div class="col-auto">
                <button type="button" class="btn  btn-primary" data-toggle="modal" data-target="#newModal"><span
                    class="fe fe-plus fe-16 mr-3"></span>New</button>
                <a class="btn btn-secondary" href="bulk-fees.php">Many classes</a>
              </div>
            </div>
            <?php require_once __DIR__ . '/../../includes/setup-guide.php'; echo setup_first($pdo, 'classes'); ?>
            <div class="row">
              <!-- Striped rows -->
              <div class="col-md-12 my-4">
                <div class="card shadow">
                  <div class="card-body">
                    <!-- table -->
                    <table class="table datatables" id="dataTable-1" data-sum="Category,First Term">
                      <thead>
                        <tr>

                          <th>#</th>
                          <th>Class</th>
                          <th>Category</th>
                          <th>First Term</th>
                          <th>Second Term</th>
                          <th>Third Term</th>
                          <th>Updated By</th>
                          <th>Updated On</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>

                        <?php
                        $query = "SELECT c.*, x.class, CONCAT(a.first_name, ' ', a.last_name) AS full_name, c.id AS fee_id
                        FROM compulsory_fees c 
                        INNER JOIN classes x ON c.class_id = x.id
                        LEFT JOIN super_admin a ON c.updated_by = a.id ORDER BY `type` ASC";
                        $stmt = $pdo->prepare($query);
                        $stmt->execute();
                        $fees_type = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        if (!$fees_type) {
                          implode($fees_type);
                        } else {
                          foreach ($fees_type as $index => $fees): ?>
                            <tr>

                              <td>
                                <input type="hidden" value="<?= htmlspecialchars((string) $fees['fee_id'], ENT_QUOTES, 'UTF-8') ?>" class="edit-fee-id" ?>
                                <input type="hidden" value="<?= htmlspecialchars((string) $fees['type'], ENT_QUOTES, 'UTF-8') ?>" class="edit-fee-type" ?>
                                <input type="hidden" value="<?= htmlspecialchars((string) $fees['first_term'], ENT_QUOTES, 'UTF-8') ?>" class="edit-fee-first_term" ?>
                                <input type="hidden" value="<?= htmlspecialchars((string) $fees['second_term'], ENT_QUOTES, 'UTF-8') ?>" class="edit-fee-second_term" ?>
                                <input type="hidden" value="<?= htmlspecialchars((string) $fees['third_term'], ENT_QUOTES, 'UTF-8') ?>" class="edit-fee-third_term" ?>
                                <input type="hidden" value="<?= htmlspecialchars((string) $fees['annual'], ENT_QUOTES, 'UTF-8') ?>" class="edit-fee-annual">

                                <?= $index + 1 ?>
                              </td>

                              <td>
                                <p class="mb-0 text-muted"><strong>
                                    <?= htmlspecialchars((string) $fees['class'], ENT_QUOTES, 'UTF-8') ?></strong>
                                </p>
                              </td>
                              <td>
                                <p class="mb-0 text-muted">
                                  <?= htmlspecialchars((string) $fees['type'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                              </td>
                              <td>
                                <p class="mb-0 text-muted">
                                  <?php $formatted_amount = '₦' . number_format($fees['first_term'], 2);
                                  echo $formatted_amount;
                                  ?>
                                </p>
                              </td>
                              <td>
                                <p class="mb-0 text-muted">
                                  <?php $formatted_amount = '₦' . number_format($fees['second_term'], 2);
                                  echo $formatted_amount;
                                  ?>
                                </p>
                              </td>
                              <td class="mb-0 text-muted">
                                <?php $formatted_amount = '₦' . number_format($fees['third_term'], 2);
                                echo $formatted_amount;
                                ?>
                              </td>

                              <td class="text-muted">
                                <?= trim((string) $fees['full_name']) !== '' ? htmlspecialchars((string) $fees['full_name'], ENT_QUOTES, 'UTF-8') : '&mdash;' ?>
                              </td>
                              <td class="text-muted">
                                <?php $on = strtotime((string) $fees['updated_on']); ?>
                                <span class="d-none"><?= $on ? date('Y-m-d H:i', $on) : '' ?></span><?= $on ? date('j M Y', $on) : '' ?>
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
              <h5 class="modal-title" id="editModalLabel">Edit Fee</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <form id="editForm">
                <div class="form-group">
                  <label for="edit-fee-type" class="col-form-label">Fee Category:</label>
                  <input type="text" class="form-control" name="edit-fee-type" id="edit-fee-type" maxlength="255">
                  <small class="text-muted">Invoices already made keep the old name. A child who has one is not charged again under the new name.</small>
                </div>

                <div class="form-group">
                  <label for="edit-fee-first_term" class="col-form-label">First Term Amount:</label>
                  <input type="number" class="form-control" name="edit-fee-first_term" id="edit-fee-first_term">
                </div>

                <div class="form-group">
                  <label for="edit-fee-second_term" class="col-form-label">Second Term Amount:</label>
                  <input type="number" class="form-control" name="edit-fee-second_term" id="edit-fee-second_term">
                </div>

                <div class="form-group">
                  <label for="edit-fee-third_term" class="col-form-label">Third Term Amount:</label>
                  <input type="number" class="form-control" name="edit-fee-third_term" id="edit-fee-third_term">
                </div>

                <div class="form-group">
                  <label for="edit-fee-annual" class="col-form-label">Annual Amount:</label>
                  <input type="number" class="form-control" name="edit-fee-annual" id="edit-fee-annual" min="0">
                  <small class="text-muted">Price when paid for the whole year. Leave blank to use the three terms added up.</small>
                </div>

                <input type="hidden" name="edit-fee-id" id="edit-fee-id" value="">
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
              <h5 class="modal-title" id="newModalLabel">Add New Fee Type</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="alert alert-warning d-none" id="newFeeProblem" role="alert"><span></span>
                <button type="button" class="btn btn-sm btn-outline-primary d-block mt-2">Edit that fee</button></div>
              <form id="newForm">
                <div class="form-row">
                  <div class="form-group col-6">
                    <label for="fee-name" class="col-form-label">Fees Type:</label>
                    <input type="text" class="form-control" name="type" id="fee-name" maxlength="100" required>
                  </div>
                  <div class="form-group col-6">
                    <label for="class" class="col-form-label">Class</label>
                    <select id="classSelect" class="form-control" name="class" required>
                      <?php
                      $query = "SELECT c.*, s.id AS section_id, s.section FROM classes c INNER JOIN sections s ON c.section_id = s.id WHERE c.status = 1 ORDER BY c.class ASC";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                      if (count($classes) === 0) {
                        echo '<option value="" disabled>No class added yet!</option>';
                      } else {
                        echo '<option value="" selected disabled>Select Class</option>';
                        foreach ($classes as $class) {
                          $classId = $class['id'];
                          $className = $class['class'];
                          $classSection = $class['section'];
                          echo "<option value='" . (int) $classId . "'>" . htmlspecialchars("$className - $classSection Section", ENT_QUOTES, 'UTF-8') . "</option>";
                        }
                      }
                      ?>

                    </select>
                  </div>
                </div>

                <div class="form-group">
                  <label for="first_term" class="col-form-label">First Term Amount:</label>
                  <input type="number" class="form-control" name="first_term" required>
                </div>

                <div class="form-group">
                  <label for="second_term" class="col-form-label">Second Term Amount:</label>
                  <input type="number" class="form-control" name="second_term" required>
                </div>

                <div class="form-group">
                  <label for="third_term" class="col-form-label">Third Term Amount:</label>
                  <input type="number" class="form-control" name="third_term" required>
                </div>

                <div class="form-group">
                  <label for="annual" class="col-form-label">Annual Amount:</label>
                  <input type="number" class="form-control" name="annual" id="annual" min="0">
                  <small class="text-muted">Price when paid for the whole year. Leave blank to use the three terms added up.</small>
                </div>

              </form>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn mb-2 btn-primary w-100" id="saveBtn">Add
                New Fee</button>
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
              Are you sure you want to delete this fee?
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger confirm-remove">Delete</button>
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
  <script src='../js/jquery.validate.min.js'></script>
  <script>
    $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>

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

    // Save a fee. A very large amount is asked again before it is sent a second time.
    function saveFee(url, form, done, refused) {
      $.ajax({ url: url, type: 'POST', data: form, dataType: 'json' }).done(function (response) {
        if (response.success) { done(response); return; }
        if (response.confirm) {
          rindaAsk(response.confirm).then(function (yes) { if (yes) saveFee(url, form + '&amount_ok=1', done, refused); });
          return;
        }
        refused(response);
      }).fail(function () { displayPopup('Could not save the fee. Please try again.', false); });
    }

    $(document).ready(function () {
      // Event listener for the edit option
      $('.table').on('click', '.dropdown-item.edit', function () {
        openFee($(this).closest('tr'));
      });
      window.openFee = function (row) {
        var feeId = row.find('.edit-fee-id').val();
        var feeName = row.find('.edit-fee-type').val();
        var first_term = row.find('.edit-fee-first_term').val();
        var second_term = row.find('.edit-fee-second_term').val();
        var third_term = row.find('.edit-fee-third_term').val();


        // Update form fields with retrieved data
        $('#edit-fee-id').val(feeId);
        $('#edit-fee-type').val(feeName);
        $('#edit-fee-first_term').val(first_term);
        $('#edit-fee-second_term').val(second_term);
        $('#edit-fee-third_term').val(third_term);
        $('#edit-fee-annual').val(row.find('.edit-fee-annual').val());

        // Show the edit modal
        $('#editModal').modal('show');
      };
    });
  </script>
  <script>
    // Event listener for saving changes
    $('#saveChangesBtn').on('click', function () {

      saveFee('update-fee.php', $('#editForm').serialize(), function (response) {
        displayPopup(response.message, true);
        $('#editModal').modal('hide');
        setTimeout(function () {
          location.reload();
        }, 1000);
      }, function (response) {
        displayPopup(response.message || 'Could not update the fee.', false);
      });
    });
  </script>

  <!-- add fee -->
  <script>
    $(document).ready(function () {

      // Event listener for saving changes
      $('#saveBtn').on('click', function () {

        $('#newFeeProblem').addClass('d-none');
        saveFee('add-fee.php', $('#newForm').serialize(), function (response) {
          displayPopup(response.message, true);
          $('#newModal').modal('hide');
          setTimeout(function () {
            location.reload();
          }, 1000);
        }, function (response) {
          if (!response.fee_id) { displayPopup(response.message, false); return; }
          // This fee is already there: say so, with the way to change it.
          var row = $('#dataTable-1').DataTable().rows().nodes().to$().filter(function () { return $(this).find('.edit-fee-id').val() == response.fee_id; });
          $('#newFeeProblem').removeClass('d-none').find('span').text(response.message);
          $('#newFeeProblem button').off('click').on('click', function () {
            $('#newModal').one('hidden.bs.modal', function () { openFee(row); }).modal('hide');
          }).toggleClass('d-none', !row.length).toggleClass('d-block', !!row.length);
        });
      });
    });
  </script>

  <!-- remove fee -->
  <script>
    // Event delegation for remove action
    $(document).ready(function () {
      // Event listener for the edit option
      $('.table').on('click', '.dropdown-item.remove', function () {

        var row = $(this).closest('tr');
        var feesId = row.find('.edit-fee-id').val();
        var feeName = row.find('.edit-fee-type').val();

        // Show confirmation modal
        $('#confirmationModal .modal-body').text('Delete the fee "' + feeName + '"? Invoices already made are not changed.');
        $('#confirmationModal').modal('show');

        // Add click event listener to the confirmation button
        $('.confirm-remove').off('click').on('click', function () {
          // Send AJAX request to remove the subject
          $.ajax({
            type: 'POST',
            url: 'remove_fee.php',
            data: {
              id: feesId,
              csrf_token: <?= json_encode((string) ($_SESSION['csrf_token'] ?? '')) ?>
            },
            dataType: 'json',
            success: function (response) {
              if (response.success) {
                // Remove the row from the table
                ($.fn.DataTable && $.fn.DataTable.isDataTable('#dataTable-1')) ? $('#dataTable-1').DataTable().row(row).remove().draw(false) : row.remove(); // the list keeps its own copy of the rows
                displayPopup(response.message, true);
              } else {
                displayPopup(response.message, false);
              }
            },
            error: function (error, xhr) {
              displayPopup('Error occurred during request. Contact Admin', false);
            },
          });

          // Hide the modal after action
          $('#confirmationModal').modal('hide');
        });
      });
    });
  </script>

  <script src="../js/apps.js"></script>
</body>

</html>
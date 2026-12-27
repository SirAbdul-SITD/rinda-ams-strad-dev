<?php
require('../settings.php');
require_once __DIR__ . '/../../includes/hr.php';
hr_ensure($pdo);
$leaveYear = (int) date('Y');
$myBalances = hr_leave_balances($pdo, $leaveYear, (int) $user_id);
$leftByCat = array_column($myBalances, 'remaining', 'category_id');
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Request Leave - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

    .leave-status {
      padding: 5px 10px;
      border-radius: 15px;
      font-size: 12px;
      font-weight: 500;
    }

    .status-pending {
      background-color: #fff3e0;
      color: #ef6c00;
    }

    .status-approved {
      background-color: #e8f5e9;
      color: #2e7d32;
    }

    .status-rejected {
      background-color: #ffebee;
      color: #c62828;
    }

    .status-canceled {
      background-color: #f5f5f5;
      color: #757575;
    }

    .leave-type {
      padding: 3px 8px;
      border-radius: 12px;
      font-size: 11px;
      font-weight: 500;
    }

    .type-sick {
      background-color: #ffebee;
      color: #c62828;
    }

    .type-casual {
      background-color: #e3f2fd;
      color: #1565c0;
    }

    .type-annual {
      background-color: #f3e5f5;
      color: #7b1fa2;
    }

    .type-emergency {
      background-color: #fff3e0;
      color: #ef6c00;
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

<body class="vertical light">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" id="modeSwitcher" data-mode="light">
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
            <a class="dropdown-item" href="../profile/edit_profile.php">Edit profile</a>
            <a class="dropdown-item" href="../change-password.php">Change password</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
      <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
        <i class="fe fe-x"><span class="sr-only"></span></i>
      </a>
      <nav class="vertnav navbar navbar-light">
        <div class="w-100 mb-4 d-flex">
          <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
            <span class="avatar avatar-sm mt-2">
              <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
        </div>
        <!-- Dashboard -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Dashboard</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="index.php">
              <i class="fe fe-home fe-16"></i>
              <span class="ml-3 item-text">Overview</span>
            </a>
          </li>
        </ul>

        <!-- Profile Management -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Profile</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="profile.php">
              <i class="fe fe-user fe-16"></i>
              <span class="ml-3 item-text">My Profile</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="edit_profile.php">
              <i class="fe fe-edit-3 fe-16"></i>
              <span class="ml-3 item-text">Edit Profile</span>
            </a>
          </li>
        </ul>

        <!-- Attendance & Leave -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Attendance & Leave</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="my_attendance.php">
              <i class="fe fe-calendar fe-16"></i>
              <span class="ml-3 item-text">My Attendance</span>
            </a>
          </li>
          <li class="nav-item active">
            <a class="nav-link text-primary" href="request_leave.php">
              <i class="fe fe-clock fe-16"></i>
              <span class="ml-3 item-text">Request Leave</span>
            </a>
          </li>
        </ul>

        <!-- Penalties -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Pay &amp; Discipline</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="penalties.php">
              <i class="fe fe-alert-triangle fe-16"></i>
              <span class="ml-3 item-text">Penalties</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="payslips.php">
              <i class="fe fe-dollar-sign fe-16"></i>
              <span class="ml-3 item-text">My Payslips</span>
            </a>
          </li>
        </ul>

        <!-- Navigation -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Navigation</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="../academics/">
              <i class="fe fe-book fe-16"></i>
              <span class="ml-3 item-text">Academics</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="../assessments/">
              <i class="fe fe-check-circle fe-16"></i>
              <span class="ml-3 item-text">Assessments</span>
            </a>
          </li>
        </ul>
      </nav>
    </aside>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Leave Management</h2>
                <p class="text-muted">Request leave and view your leave history</p>
              </div>
            </div>

            <!-- Leave Request Form -->
            <div class="row mb-4">
              <div class="col-12">
                <div class="card shadow">
                  <div class="card-header">
                    <h5 class="card-title mb-0">
                      <i class="fe fe-plus-circle mr-2"></i>New Leave Request
                    </h5>
                  </div>
                  <div class="card-body">
                    <form id="requestLeaveForm" method="post" action="submit_leave.php">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="category_id">Leave Category <span class="text-danger">*</span></label>
                            <select class="form-control" id="category_id" name="category_id" required>
                              <option value="">Select Leave Category</option>
                              <?php
                              try {
                                $query = "SELECT * FROM leave_categories WHERE status = 1 ORDER BY `leave_categories`.`category` ASC";
                                $stmt = $pdo->prepare($query);
                                $stmt->execute();
                                $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($categories) === 0) {
                                  echo '<option value="" selected disabled>No categories available</option>';
                                } else {
                                  foreach ($categories as $category):
                                    $x = (int) $category['id'];
                                    $y = htmlspecialchars($category['category']);
                                    $left = $leftByCat[$x] ?? (int) $category['days'];
                                    echo "<option value='$x'>$y ($left of " . (int) $category['days'] . " days left)</option>";
                                  endforeach;
                                }
                              } catch (Exception $e) {
                                echo '<option value="" selected disabled>Error loading categories</option>';
                              }
                              ?>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label for="start_date">First day <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="start_date" name="start_date" min="<?= date('Y-m-d') ?>" required>
                          </div>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label for="end_date">Last day <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="end_date" name="end_date" min="<?= date('Y-m-d') ?>" required>
                            <small class="form-text text-muted" id="leaveDays"></small>
                          </div>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-12">
                          <div class="form-group">
                            <label for="explanatory_note">Explanatory Note <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="explanatory_note" name="explanatory_note" rows="3"
                              required
                              placeholder="Please provide a detailed explanation for your leave request..."></textarea>
                          </div>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-12">
                          <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                              <i class="fe fe-send mr-2"></i>Apply For Leave
                            </button>
                            <button type="reset" class="btn btn-secondary ml-2">
                              <i class="fe fe-refresh-cw mr-2"></i>Reset Form
                            </button>
                          </div>
                        </div>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            </div>

            <!-- Recent Leave Requests -->
            <div class="row my-4">
              <div class="col-12">
                <div class="card shadow">
                  <div class="card-header">
                    <h5 class="card-title mb-0">
                      <i class="fe fe-clock mr-2"></i>Recent Leave Requests
                    </h5>
                  </div>
                  <div class="card-body">
                    <table class="table datatables" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Leave Category</th>
                          <th>Dates</th>
                          <th>Days</th>
                          <th>Explanatory Note</th>
                          <th>Status</th>
                          <th>Applied On</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        // Fetch leave requests for the logged-in staff - match super-admin structure
                        try {
                          $sql = "SELECT la.*, LOWER(la.status) AS status, lc.category as category_name, lc.days AS cat_days
                                   FROM leave_applications la 
                                   LEFT JOIN leave_categories lc ON la.category_id = lc.id 
                                   WHERE la.staff_id = :user_id 
                                   ORDER BY la.id DESC";
                          $stmt = $pdo->prepare($sql);
                          $stmt->bindParam(':user_id', $user_id);
                          $stmt->execute();
                          $leave_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (Exception $e) {
                          $leave_requests = [];
                        }

                        if (empty($leave_requests)): ?>
                          <?php /* empty: DataTables shows "No leave requests found" (a colspan row breaks it) */ ?>
                        <?php else:
                          foreach ($leave_requests as $index => $leave):
                            $statusClass = $leave['status'] === 'pending' ? 'status-pending' :
                              ($leave['status'] === 'approved' ? 'status-approved' : 'status-rejected');
                            $validStart = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $leave['start_date']);
                            $leaveEnd = $validStart ? hr_leave_end($leave['start_date'], $leave['end_date'] ?: null, $leave['days'] !== null ? (int) $leave['days'] : null, $leave['cat_days'] !== null ? (int) $leave['cat_days'] : null) : null;
                            ?>
                            <tr>
                              <td><?= $index + 1 ?></td>
                              <td><?= htmlspecialchars($leave['category_name'] ?? 'Unknown') ?></td>
                              <td class="text-nowrap"><?= $leaveEnd ? date('j M', strtotime($leave['start_date'])) . ' – ' . date('j M Y', strtotime($leaveEnd)) : htmlspecialchars($leave['start_date']) ?></td>
                              <td><?= $validStart ? hr_leave_row_days($leave) : '' ?></td>
                              <td><?= htmlspecialchars($leave['explanatory_note']) ?><?php if (!empty($leave['decision_note'])): ?><div class="small text-muted">School's note: <?= htmlspecialchars($leave['decision_note']) ?></div><?php endif; ?></td>
                              <td><span
                                  class="leave-status <?= htmlspecialchars((string) $statusClass, ENT_QUOTES, 'UTF-8') ?>"><?= ucfirst($leave['status'] ?? 'pending') ?></span>
                              </td>
                              <td><?= date('M d, Y', strtotime($leave['create_datetime'] ?? 'now')) ?></td>
                              <td>
                                <?php if (($leave['status'] ?? 'pending') === 'pending'): ?>
                                  <button class="btn btn-sm btn-danger" onclick="cancelLeave(<?= $leave['id'] ?>)">
                                    <i class="fe fe-x"></i> Cancel
                                  </button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-info" onclick="viewLeave(<?= $leave['id'] ?>)">
                                  <i class="fe fe-eye"></i> View
                                </button>
                              </td>
                            </tr>
                          <?php endforeach; endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- View Leave Modal -->
  <div class="modal fade" id="viewLeaveModal" tabindex="-1" role="dialog" aria-labelledby="viewLeaveModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="viewLeaveModalLabel">Leave Request Details</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body" id="viewLeaveContent">
          <!-- Content will be loaded here -->
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Notifications modal -->
  <?php include 'footer.php' ?>

  <script src="../js/jquery.min.js"></script>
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
    // Global functions for leave management
    function viewLeave(id) {
      $.ajax({
        url: 'get_leave.php',
        type: 'POST',
        data: { id: id },
        dataType: 'json',
        success: function (response) {
          if (response.success) {
            const leave = response.leave;
            const esc = function (v) { return $('<div>').text(v == null ? '' : String(v)).html(); };
            const fmt = function (d) { return d ? new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { year: 'numeric', month: 'short', day: 'numeric' }) : ''; };
            const statusClass = leave.status === 'pending' ? 'status-pending' :
              (leave.status === 'approved' ? 'status-approved' : 'status-rejected');

            const content = `
              <div class="row">
                <div class="col-md-6">
                  <p><strong>Leave Category:</strong> ${esc(leave.category_name || 'Unknown')}</p>
                  <p><strong>Dates:</strong> ${fmt(leave.start_date)}${leave.end_date ? ' – ' + fmt(leave.end_date) : ''}${leave.days ? ' (' + esc(leave.days) + ' working days)' : ''}</p>
                  <p><strong>Status:</strong> <span class="leave-status ${statusClass}">${(leave.status || 'pending').charAt(0).toUpperCase() + (leave.status || 'pending').slice(1)}</span></p>
                </div>
                <div class="col-md-6">
                  <p><strong>Applied On:</strong> ${new Date(leave.created_at || new Date()).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })}</p>
                </div>
              </div>
              <div class="row mt-3">
                <div class="col-12">
                  <p><strong>Explanatory Note:</strong></p>
                  <div class="border p-3 rounded">${esc(leave.explanatory_note)}</div>
                  ${leave.decision_note ? '<p class="mt-3"><strong>Note from the school:</strong></p><div class="border p-3 rounded">' + esc(leave.decision_note) + '</div>' : ''}
                </div>
              </div>
            `;

            $('#viewLeaveContent').html(content);
            $('#viewLeaveModal').modal('show');
          } else {
            displayPopup(response.message, false);
          }
        },
        error: function (xhr, status, error) {
          console.error(xhr.responseText);
          displayPopup('An error occurred while fetching leave details', false);
        }
      });
    }

    function cancelLeave(id) {
      if (confirm('Are you sure you want to cancel this leave request?')) {
        $.ajax({
          url: 'cancel_leave.php',
          type: 'POST',
          data: { id: id, csrf_token: $('#requestLeaveForm [name=csrf_token]').val() },
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              displayPopup(response.message, true);
              setTimeout(function () {
                location.reload();
              }, 2000);
            } else {
              displayPopup(response.message, false);
            }
          },
          error: function (xhr, status, error) {
            console.error(xhr.responseText);
            displayPopup('An error occurred while canceling leave request', false);
          }
        });
      }
    }

    function displayPopup(message, success) {
      var popup = $('<div class="popup ' + (success ? 'success' : 'error') + '"><i class="fe ' + (success ? 'fe-check-circle' : 'fe-alert-circle') + '"></i><span></span></div>');
      popup.find('span').text(message);
      $('body').append(popup);
      setTimeout(function () {
        popup.fadeOut(500, function () {
          $(this).remove();
        });
      }, 5000);
    }

    $(document).ready(function () {
      // DataTable init
      $('#dataTable-1').DataTable({
        autoWidth: true,
        language: { emptyTable: 'No leave requests found' },
        "lengthMenu": [
          [16, 32, 64, -1],
          [16, 32, 64, "All"]
        ]
      });

      // Working days between the chosen dates (weekends are not counted)
      function leaveDays() {
        var s = $('#start_date').val(), e = $('#end_date').val();
        if (!s || !e || e < s) { $('#leaveDays').text(''); return; }
        var d = new Date(s + 'T00:00:00'), end = new Date(e + 'T00:00:00'), n = 0;
        while (d <= end) { if (d.getDay() % 6) n++; d.setDate(d.getDate() + 1); }
        $('#leaveDays').text(n + ' working day' + (n === 1 ? '' : 's'));
      }
      $('#start_date').on('change', function () {
        if (!$('#end_date').val() || $('#end_date').val() < this.value) $('#end_date').val(this.value);
        $('#end_date').attr('min', this.value); leaveDays();
      });
      $('#end_date').on('change', leaveDays);

      // Request Leave Form Submission
      $('#requestLeaveForm').on('submit', function (e) {
        e.preventDefault();

        // Get form data
        var formData = $(this).serialize();


        $.ajax({
          url: 'submit_leave.php',
          type: 'POST',
          data: formData,
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              displayPopup(response.message, true);
              // Reset the form
              $('#requestLeaveForm')[0].reset();
              setTimeout(function () {
                location.reload();
              }, 2000);
            } else {
              displayPopup(response.message, false);
            }
          },
          error: function (xhr, status, error) {
            console.error(xhr.responseText);
            displayPopup('An error occurred while submitting your leave request', false);
          }
        });
      });
    });
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
<?php
require '../settings.php';

if (session_status() === PHP_SESSION_NONE)
  session_start();
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function e($v): string
{
  return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Attendance | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="../overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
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

    .attendance-status {
      padding: 5px 10px;
      border-radius: 15px;
      font-size: 12px;
      font-weight: 500;
    }

    .status-present {
      background-color: #e8f5e9;
      color: #2e7d32;
    }

    .status-absent {
      background-color: #ffebee;
      color: #c62828;
    }

    .status-late {
      background-color: #fff3e0;
      color: #ef6c00;
    }

    .status-half-day {
      background-color: #e3f2fd;
      color: #1565c0;
    }
  </style>
</head>

<body class="vertical light">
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
            <div class="col-12 text-left">
              <p style="padding: 0%; margin: 0%;"><?= e($full_name ?? '') ?></p>
              <strong><?= e($account_type ?? '') ?></strong>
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
      <div class="container-fluid">
        <div class="row justify-content-between align-items-center mb-4">
          <div class="col-12 col-md-auto">
            <h1 class="h2 mb-2">Attendance Management</h1>
            <p class="text-muted">Mark and manage staff attendance</p>
          </div>
          <div class="col-12 col-md-auto">
            <div class="btn-group">
              <button type="button" class="btn btn-primary" id="markAttendanceBtn">Mark Attendance</button>
              <button type="button" class="btn btn-outline-primary" id="generateReportBtn">Generate Report</button>
              <a class="btn btn-outline-primary" href="attendance-summary.php">Monthly Summary</a>
              <a class="btn btn-outline-primary" href="attendance-import.php">Import Fingerprint Log</a>
            </div>
          </div>
        </div>

        <div class="row mb-4">
          <div class="col-md-12">
            <div class="card shadow">
              <div class="card-body">
                <form id="filterForm" class="row">
                  <div class="col-md-3">
                    <div class="form-group">
                      <label>Date Range</label>
                      <input type="text" class="form-control" id="dateRange">
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label>Department</label>
                      <select class="form-control" id="departmentFilter">
                        <option value="">All Departments</option>
                        <?php
                        $dept_query = "SELECT * FROM departments ORDER BY department";
                        $dept_stmt = $pdo->query($dept_query);
                        while ($dept = $dept_stmt->fetch(PDO::FETCH_ASSOC)) {
                          echo "<option value='" . (int) $dept['id'] . "'>" . e($dept['department']) . "</option>";
                        }
                        ?>
                      </select>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label>Status</label>
                      <select class="form-control" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="present">Present</option>
                        <option value="absent">Absent</option>
                        <option value="late">Late</option>
                        <option value="half-day">Half Day</option>
                      </select>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label>&nbsp;</label>
                      <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-12">
            <div class="card shadow">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">Attendance Management</h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-primary mark-attendance">
                    Mark Attendance
                  </button>
                  <button type="button" class="btn btn-success" id="syncTomprintBtn">
                    Sync Tomprint
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="table-responsive">
                  <table class="table table-hover" id="attendanceTable">
                    <thead>
                      <tr>
                        <th>Date</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Working Hours</th>
                        <th>Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      <!-- IMPORTANT: leave empty because serverSide DataTables will load via get-attendance-data.php -->
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </main>
  </div>

  <div class="modal fade" id="markAttendanceModal" tabindex="-1" role="dialog"
    aria-labelledby="markAttendanceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="markAttendanceModalLabel">Mark Attendance</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body">
          <form id="attendanceForm" method="post">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" id="attendance_id" name="attendance_id">
            <input type="hidden" id="edit_staff_id" name="edit_staff_id">

            <div class="form-group">
              <label>Date</label>
              <input type="date" class="form-control" id="attendance_date" name="date" required>
            </div>

            <div class="table-responsive">
              <table class="table">
                <thead>
                  <tr>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Status</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                  </tr>
                </thead>
                <tbody id="attendanceStaffList">
                  <?php
                  // Everyone, because an old record of someone who has left can still be edited; the
                  // script shows only active staff when marking, and who is on approved leave that day.
                  require_once __DIR__ . '/../../includes/hr.php';
                  $leave_days = [];
                  try {
                    hr_ensure($pdo);
                  } catch (Throwable $e) {
                    error_log('hr attendance: ' . $e->getMessage());
                  }
                  $staff_query = "SELECT s.id, s.first_name, s.last_name, s.status, dp.department
                                 FROM staffs s
                                 LEFT JOIN departments dp ON dp.id = COALESCE(s.department_id, (SELECT dz.department_id FROM designations dz WHERE dz.id = s.designation_id))
                                 ORDER BY s.first_name, s.last_name";
                  $staff_stmt = $pdo->query($staff_query);
                  while ($staff = $staff_stmt->fetch(PDO::FETCH_ASSOC)) {
                    $staff_id = (int) $staff['id'];
                    $staff_name = trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? ''));
                    $department = $staff['department'] ?? '';
                    if ((int) $staff['status'] === 1) {
                      try {
                        $dates = array_keys(hr_leave_dates($pdo, $staff_id, date('Y-m-d', strtotime('-6 months')), date('Y-m-d', strtotime('+1 month'))));
                      } catch (Throwable $e) {
                        error_log('hr attendance leave: ' . $e->getMessage());
                        $dates = [];
                      }
                      if ($dates) {
                        $leave_days[$staff_id] = $dates;
                      }
                    }
                    ?>
                    <tr data-staff-row="<?= $staff_id ?>" data-active="<?= (int) $staff['status'] === 1 ? 1 : 0 ?>">
                      <td>
                        <?= e($staff_name) ?>
                        <input type="hidden" name="staff_ids[]" value="<?= $staff_id ?>">
                        <div class="small text-info on-leave" style="display:none">On approved leave &middot; <a href="#" class="mark-anyway">mark anyway</a></div>
                      </td>
                      <td><?= e($department) ?></td>
                      <td>
                        <select class="form-control" name="status[<?= $staff_id ?>]" required>
                          <option value="present">Present</option>
                          <option value="absent">Absent</option>
                          <option value="late">Late</option>
                          <option value="half-day">Half Day</option>
                        </select>
                      </td>
                      <td><input type="time" class="form-control" name="check_in[<?= $staff_id ?>]"></td>
                      <td><input type="time" class="form-control" name="check_out[<?= $staff_id ?>]"></td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>

          </form>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
          <button type="button" class="btn btn-primary" id="saveAttendanceBtn">Save Attendance</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/daterangepicker.js"></script>
  <script src="../js/jquery.stickOnScroll.js"></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/jquery.dataTables.min.js"></script>
  <script src="../js/dataTables.bootstrap4.min.js"></script>

  <!-- SAFETY: prevent apps.js from crashing if stickOnScroll plugin is missing/older -->
  <script>
    (function ($) {
      if ($ && !$.fn.stickOnScroll) {
        $.fn.stickOnScroll = function () { return this; };
      }
    })(window.jQuery);
  </script>

  <script src="../js/apps.js"></script>

  <script>
    $(document).ready(function () {

      function displayPopup(message, success) {
        var popup = document.createElement('div');
        popup.className = 'popup ' + (success ? 'success' : 'error');

        var iconClass = success ? 'fe fe-check-circle' : 'fe fe-x-octagon';
        var icon = document.createElement('i');
        icon.className = iconClass;
        popup.appendChild(icon);

        var text = document.createElement('span');
        text.textContent = message || (success ? 'Success' : 'Error');
        popup.appendChild(text);

        document.body.appendChild(popup);
        setTimeout(function () { popup.remove(); }, 5000);
      }

      // Date Range Picker
      $('#dateRange').daterangepicker({
        opens: 'left',
        startDate: moment().subtract(29, 'days'),
        endDate: moment(),
        ranges: {
          'Today': [moment(), moment()],
          'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
          'Last 7 Days': [moment().subtract(6, 'days'), moment()],
          'Last 30 Days': [moment().subtract(29, 'days'), moment()],
          'This Month': [moment().startOf('month'), moment().endOf('month')],
          'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
        }
      });

      // DataTable
      var table = $('#attendanceTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
          url: 'get-attendance-data.php',
          type: 'GET',
          data: function (d) {
            var dateRange = $('#dateRange').val() || '';
            var dates = dateRange.split(' - ');

            d.start_date = dates[0] ? moment(dates[0]).format('YYYY-MM-DD') : '';
            d.end_date = dates[1] ? moment(dates[1]).format('YYYY-MM-DD') : '';
            d.department_id = $('#departmentFilter').val();
            d.status = $('#statusFilter').val();
          }
        },
        columns: [
          { data: 'date' },
          { data: 'employee' },
          { data: 'department' },
          { data: 'status' },
          { data: 'check_in' },
          { data: 'check_out' },
          { data: 'working_hours' },
          { data: 'actions', orderable: false, searchable: false }
        ],
        order: [[0, 'desc']],
        pageLength: 25
      });

      // Filter submit
      $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        table.ajax.reload();
      });

      // Open Mark Attendance modal
      // Show every staff row with fresh values (after an edit showed only one).
      function resetAttendanceForm() {
        $('#attendance_id, #edit_staff_id').val('');
        $('#attendanceStaffList tr').show();
        $('#attendanceStaffList select[name^="status["]').val('present').trigger('change');
        $('#attendanceStaffList input[type="time"]').val('');
        $('#markAttendanceModalLabel').text('Mark Attendance');
        showStaffFor('');
      }

      // While marking a day: only active staff, and staff on approved leave that day are left out
      // (nothing is sent for them) unless "mark anyway" is pressed. While editing: just the one row.
      var leaveDays = <?= json_encode((object) $leave_days) ?>;
      function showStaffFor(date) {
        $('#attendanceStaffList tr').each(function () {
          var $r = $(this), id = String($r.data('staff-row')), active = String($r.data('active')) === '1';
          var away = active && $.inArray(date, leaveDays[id] || []) >= 0;
          $r.toggle(active);
          $r.find('.on-leave').toggle(away);
          $r.find('input[name="staff_ids[]"]').prop('disabled', !active || away);
          $r.find('select').prop('disabled', !active || away);
          $r.find('input[type="time"]').prop('disabled', !active || away || $r.find('select').val() === 'absent');
        });
      }
      function enableRow($r) {
        $r.find('.on-leave').hide();
        $r.find('input[name="staff_ids[]"], select').prop('disabled', false);
        $r.find('select').trigger('change');
      }
      $(document).on('click', '.mark-anyway', function (e) { e.preventDefault(); enableRow($(this).closest('tr')); });
      $('#attendance_date').on('change', function () { if (!$('#attendance_id').val()) showStaffFor(this.value); });

      $('#markAttendanceBtn, .mark-attendance').click(function () {
        resetAttendanceForm();
        $('#attendance_date').val(moment().format('YYYY-MM-DD'));
        showStaffFor($('#attendance_date').val());
        $('#markAttendanceModal').modal('show');
      });

      // Edit attendance from table (IMPORTANT: use staff_id, not attendance id for form names)
      $(document).on('click', '.edit-attendance', function () {
        var attendanceId = $(this).data('id');
        var staffId = $(this).data('staff');
        var date = $(this).data('date');
        var status = $(this).data('status');
        var checkin = $(this).data('checkin');
        var checkout = $(this).data('checkout');

        resetAttendanceForm();
        $('#attendance_id').val(attendanceId || '');
        $('#edit_staff_id').val(staffId || '');
        $('#attendance_date').val(date || moment().format('YYYY-MM-DD'));
        $('#markAttendanceModalLabel').text('Edit Attendance');

        if (staffId) {
          var $row = $('#attendanceStaffList').find('tr[data-staff-row="' + staffId + '"]');
          $('#attendanceStaffList tr').not($row).hide();
          if ($row.length) {
            $row.show();
            enableRow($row);
            $row.find('select[name="status[' + staffId + ']"]').val(status || 'present').trigger('change');
            $row.find('input[name="check_in[' + staffId + ']"]').val(String(checkin || '').slice(0, 5));
            $row.find('input[name="check_out[' + staffId + ']"]').val(String(checkout || '').slice(0, 5));
          }
        }

        $('#markAttendanceModal').modal('show');
      });

      // Disable/enable time inputs based on status
      $(document).on('change', 'select[name^="status["]', function () {
        var status = $(this).val();
        var row = $(this).closest('tr');
        var checkInInput = row.find('input[name^="check_in["]');
        var checkOutInput = row.find('input[name^="check_out["]');

        if (status === 'absent') {
          checkInInput.prop('disabled', true).val('');
          checkOutInput.prop('disabled', true).val('');
        } else {
          checkInInput.prop('disabled', false);
          checkOutInput.prop('disabled', false);
        }
      });

      // Init status toggles
      $('select[name^="status["]').each(function () { $(this).trigger('change'); });

      // The Save button is disabled while saving; ready it each time the form opens.
      $('#markAttendanceModal').on('show.bs.modal', function () {
        $('#saveAttendanceBtn').prop('disabled', false);
      });

      // Save Attendance
      $('#saveAttendanceBtn').click(function () {
        var $saveBtn = $(this);
        $saveBtn.prop('disabled', true);

        $.ajax({
          url: 'save-attendance.php',
          type: 'POST',
          data: $('#attendanceForm').serialize(),
          dataType: 'json',
          success: function (response) {
            if (response && response.success) {
              displayPopup(response.message || 'Attendance saved.', true);
              $saveBtn.prop('disabled', false);
              $('#markAttendanceModal').modal('hide');
              table.ajax.reload(null, false);
            } else {
              displayPopup((response && response.message) ? response.message : 'Error saving attendance.', false);
              $saveBtn.prop('disabled', false);
            }
          },
          error: function (xhr) {
            var msg = 'An error occurred while saving attendance.';
            try {
              var j = JSON.parse(xhr.responseText);
              if (j && j.message) msg = j.message;
            } catch (e) { }
            displayPopup(msg, false);
            $saveBtn.prop('disabled', false);
          }
        });
      });

      // Generate report
      $('#generateReportBtn').click(function () {
        var dateRange = $('#dateRange').val() || '';
        var dates = dateRange.split(' - ');
        var startDate = dates[0] ? moment(dates[0]).format('YYYY-MM-DD') : '';
        var endDate = dates[1] ? moment(dates[1]).format('YYYY-MM-DD') : '';

        var reportUrl = 'generate-attendance-report.php?' + $.param({
          start_date: startDate,
          end_date: endDate,
          department_id: $('#departmentFilter').val() || '',
          status: $('#statusFilter').val() || ''
        });

        window.open(reportUrl, '_blank');
      });

      // Tomprint sync (replace toastr with displayPopup to avoid missing lib crashes)
      $('#syncTomprintBtn').click(function () {
        var button = $(this);
        button.prop('disabled', true).text('Syncing...');

        $.ajax({
          url: 'mark-attendance-auto.php',
          method: 'POST',
          data: { csrf_token: $('input[name="csrf_token"]').first().val() },
          dataType: 'json',
          success: function (response) {
            if (response && response.success) {
              displayPopup(response.message || 'Synced successfully.', true);
              table.ajax.reload(null, false);
            } else {
              displayPopup((response && response.message) ? response.message : 'Failed to sync attendance data.', false);
            }
          },
          error: function () {
            displayPopup('Error connecting to the server.', false);
          },
          complete: function () {
            button.prop('disabled', false).text('Sync Tomprint');
          }
        });
      });

    });
  </script>
  <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
</body>

</html>
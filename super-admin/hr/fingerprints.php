<?php require_once '../settings.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Staff Fingerprints | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
</head>

<body class="vertical light">
  <div class="wrapper">
    <!-- Top Navigation -->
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
              <p style="padding: 0%; margin: 0%;"><?= htmlspecialchars((string) $full_name, ENT_QUOTES, 'UTF-8') ?></p>
              <strong><?= htmlspecialchars((string) $account_type, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item text-muted" href="../profile/index.php">Profile</a>
            <a class="dropdown-item text-muted" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>

    <!-- Sidebar -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-between align-items-center mb-4">
          <div class="col-12 col-md-auto">
            <h1 class="h2 mb-2">Staff Fingerprints</h1>
            <p class="text-muted mb-0">Link each person's <strong>device user ID</strong> (the number the clock-in machine gave them) to their staff record, so imported punches land on the right person.</p>
          </div>
          <div class="col-12 col-md-auto">
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#registerFingerprintModal">
              <i class="fe fe-plus"></i> Link staff to device
            </button>
          </div>
        </div>

        <!-- Fingerprints Table -->
        <div class="row">
          <div class="col-md-12">
            <div class="card shadow">
              <div class="card-body">
                <div class="table-responsive">
                  <table class="table table-hover" id="fingerprintsTable">
                    <thead>
                      <tr>
                        <th>Staff Name</th>
                        <th>Department</th>
                        <th>Device user ID</th>
                        <th>Registered On</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $query = "SELECT f.*, s.first_name, s.last_name, d.department 
                               FROM staff_fingerprints f 
                               JOIN staffs s ON f.staff_id = s.id 
                               LEFT JOIN departments d ON d.id = COALESCE(s.department_id, (SELECT dz.department_id FROM designations dz WHERE dz.id = s.designation_id)) 
                               ORDER BY s.first_name";
                      $stmt = $pdo->query($query);
                      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        ?>
                        <tr>
                          <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                          <td><?= htmlspecialchars($row['department'] ?? '') ?></td>
                          <td><?= htmlspecialchars($row['fingerprint_id']) ?></td>
                          <td><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                          <td><?= date('M d, Y H:i', strtotime($row['updated_at'])) ?></td>
                          <td>
                            <button class="btn btn-sm btn-outline-danger delete-fingerprint" data-id="<?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?>"
                              data-staff="<?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>">
                              <i class="fe fe-trash-2"></i>
                            </button>
                          </td>
                        </tr>
                      <?php } ?>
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

  <!-- Register Fingerprint Modal -->
  <div class="modal fade" id="registerFingerprintModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Link staff to the clock-in device</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <form id="fingerprintForm">
            <div class="form-group">
              <label>Select Staff</label>
              <select class="form-control" id="staff_id" name="staff_id" required>
                <option value="">Select Staff Member</option>
                <?php
                $staff_query = "SELECT s.*, d.department 
                              FROM staffs s 
                              LEFT JOIN departments d ON d.id = COALESCE(s.department_id, (SELECT dz.department_id FROM designations dz WHERE dz.id = s.designation_id)) 
                              WHERE s.id NOT IN (SELECT staff_id FROM staff_fingerprints)
                              ORDER BY s.first_name";
                $staff_stmt = $pdo->query($staff_query);
                while ($staff = $staff_stmt->fetch(PDO::FETCH_ASSOC)) {
                  echo "<option value='" . $staff['id'] . "'>" .
                    htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) .
                    ' (' . htmlspecialchars($staff['department'] ?? 'No Department') . ')' .
                    "</option>";
                }
                ?>
              </select>
            </div>
            <div class="form-group">
              <label for="fingerprint_id">Device user ID</label>
              <input type="text" class="form-control" id="fingerprint_id" name="fingerprint_id" maxlength="50" placeholder="e.g. 105" required>
              <small class="form-text text-muted">
                The number this person has on the fingerprint clock. Depending on the brand it is called
                <strong>User ID</strong>, <strong>AC-No</strong>, <strong>Enroll No</strong> or <strong>PIN</strong>, and it is the number
                that appears next to each punch in the exported log.
                <strong class="d-block mt-2">Where to find it:</strong>
                <ol class="mt-1 mb-0 pl-3">
                  <li>On the device: Menu &rsaquo; User Management (or User List), and find the person.</li>
                  <li>Or in the device's PC software (e.g. ZKTeco Attendance Management): the user list.</li>
                  <li>Not enrolled yet? Enrol their finger on the device first; it gives them the next free number.</li>
                </ol>
              </small>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
          <button type="button" class="btn btn-primary" id="saveFingerprintBtn">Save</button>
        </div>
      </div>
    </div>
  </div>
  <!-- .container-fluid -->
  <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>

  <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
  <!-- Scripts -->
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/jquery.dataTables.min.js"></script>
  <script src="../js/dataTables.bootstrap4.min.js"></script>
  <script src="../js/apps.js"></script>

  <script>
    $(document).ready(function () {
      // Initialize DataTable
      $('#fingerprintsTable').DataTable({
        order: [[0, 'asc']],
        pageLength: 25
      });

      // Save Fingerprint
      $('#saveFingerprintBtn').click(function () {
        var formData = $('#fingerprintForm').serialize();
        var $btn = $(this);
        $btn.prop('disabled', true);

        $.ajax({
          url: 'save-fingerprint.php',
          type: 'POST',
          data: formData,
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              location.reload();
            } else {
              alert(response.message || 'Could not save the device user ID');
              $btn.prop('disabled', false);
            }
          },
          error: function () {
            alert('Error connecting to the server');
            $btn.prop('disabled', false);
          }
        });
      });

      // Delete Fingerprint
      $(document).on('click', '.delete-fingerprint', function () {
        if (confirm('Are you sure you want to delete this fingerprint registration?')) {
          var id = $(this).data('id');
          var $btn = $(this);
          $btn.prop('disabled', true);

          $.ajax({
            url: 'delete-fingerprint.php',
            type: 'POST',
            data: { id: id },
            dataType: 'json',
            success: function (response) {
              if (response.success) {
                location.reload();
              } else {
                alert(response.message || 'Error deleting fingerprint');
                $btn.prop('disabled', false);
              }
            },
            error: function () {
              alert('Error connecting to the server');
              $btn.prop('disabled', false);
            }
          });
        }
      });
    });
  </script>
</body>

</html>
<?php require_once '../settings.php'; ?>
<?php $activePage = 'hostel';
 ?>

<?php

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_hostel']) || isset($_POST['update_hostel']))) {
  // Same checks for add and edit: the session's CSRF token, a name, a known type, no negative numbers.
  $__name = trim((string) ($_POST['hostel_name'] ?? ''));
  if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    $error_msg = 'Your session expired. Reload the page and try again.';
  } elseif ($__name === '' || !in_array($_POST['hostel_type'] ?? '', ['Boys', 'Girls'], true)
    || (int) ($_POST['capacity'] ?? 0) < 0 || (int) ($_POST['current_students'] ?? 0) < 0) {
    $error_msg = 'Enter a hostel name, choose Boys or Girls, and use numbers of 0 or more.';
  }
  if (isset($error_msg)) {
    unset($_POST['add_hostel'], $_POST['update_hostel']);
  } else {
    $_POST['hostel_name'] = $__name;
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Add new hostel
  if (isset($_POST['add_hostel'])) {
    $hostel_name = $_POST['hostel_name'];
    $hostel_type = $_POST['hostel_type'];
    $capacity = (int) $_POST['capacity'];
    $current_students = (int) $_POST['current_students'];
    $description = (string) ($_POST['description'] ?? '');
    $occupancy_percentage = ($capacity > 0) ? min(255, ($current_students / $capacity) * 100) : 0;

    try {
      $sql = "INSERT INTO hostels 
                        (hostel_name, hostel_type, capacity, current_students, occupancy_percentage, description) 
                    VALUES 
                        (:hostel_name, :hostel_type, :capacity, :current_students, :occupancy_percentage, :description)";
      $stmt = $pdo->prepare($sql);
      $stmt->execute([
        ':hostel_name' => $hostel_name,
        ':hostel_type' => $hostel_type,
        ':capacity' => $capacity,
        ':current_students' => $current_students,
        ':occupancy_percentage' => $occupancy_percentage,
        ':description' => $description
      ]);
      $success_msg = "Hostel added successfully!";
    } catch (PDOException $e) {
      error_log('hostel.php add: ' . $e->getMessage());
      $error_msg = 'Could not add the hostel. Please try again.';
    }
  }

  // Update hostel
  if (isset($_POST['update_hostel'])) {
    $id = (int) $_POST['hostel_id'];
    $hostel_name = $_POST['hostel_name'];
    $hostel_type = $_POST['hostel_type'];
    $capacity = (int) $_POST['capacity'];
    $current_students = (int) $_POST['current_students'];
    $description = (string) ($_POST['description'] ?? '');
    $occupancy_percentage = ($capacity > 0) ? min(255, ($current_students / $capacity) * 100) : 0;

    try {
      $sql = "UPDATE hostels SET 
                        hostel_name = :hostel_name,
                        hostel_type = :hostel_type,
                        capacity = :capacity,
                        current_students = :current_students,
                        occupancy_percentage = :occupancy_percentage,
                        description = :description
                    WHERE id = :id";
      $stmt = $pdo->prepare($sql);
      $stmt->execute([
        ':hostel_name' => $hostel_name,
        ':hostel_type' => $hostel_type,
        ':capacity' => $capacity,
        ':current_students' => $current_students,
        ':occupancy_percentage' => $occupancy_percentage,
        ':description' => $description,
        ':id' => $id
      ]);
      $success_msg = "Hostel updated successfully!";
    } catch (PDOException $e) {
      error_log('hostel.php update: ' . $e->getMessage());
      $error_msg = 'Could not update the hostel. Please try again.';
    }
  }
}

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
  $id = (int) $_POST['delete_id'];

  try {
    $inUse = $pdo->prepare("SELECT COUNT(*) FROM hostel_members WHERE hostel_id = ?");
    $inUse->execute([$id]);
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
      $_SESSION['hostel_flash'] = ['error', 'Your session expired. Reload the page and try again.'];
    } elseif ($inUse->fetchColumn() > 0) {
      $_SESSION['hostel_flash'] = ['error', 'This hostel has student records (current or past), so it cannot be deleted. Edit it instead.'];
    } else {
      $pdo->prepare('DELETE FROM hostel_rooms WHERE hostel_id = ?')->execute([$id]);
      $stmt = $pdo->prepare("DELETE FROM hostels WHERE id = :id");
      $stmt->execute([':id' => $id]);
      $_SESSION['hostel_flash'] = ['success', 'Hostel deleted successfully!'];
    }
  } catch (PDOException $e) {
    error_log('hostel delete: ' . $e->getMessage());
    $_SESSION['hostel_flash'] = ['error', 'Could not delete the hostel.'];
  }

  header("Location: " . $_SERVER['PHP_SELF']);
  exit();
}

if (!empty($_SESSION['hostel_flash'])) {
  [$__t, $__m] = $_SESSION['hostel_flash'];
  unset($_SESSION['hostel_flash']);
  if ($__t === 'success') { $success_msg = $__m; } else { $error_msg = $__m; }
}

// Get hostel statistics
$total_hostels = 0;
$total_boys = 0;
$total_girls = 0;

try {
  $sql = "SELECT 
                COUNT(*) AS total_hostels,
                SUM(CASE WHEN hostel_type = 'Boys' THEN current_students ELSE 0 END) AS total_boys,
                SUM(CASE WHEN hostel_type = 'Girls' THEN current_students ELSE 0 END) AS total_girls
            FROM hostels";
  $stmt = $pdo->query($sql);
  $stats = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($stats) {
    $total_hostels = $stats['total_hostels'];
    $total_boys = $stats['total_boys'];
    $total_girls = $stats['total_girls'];
  }
} catch (PDOException $e) {
  error_log('hostel.php stats: ' . $e->getMessage());
  $error_msg = 'Could not load the hostel figures.';
}

// Get all hostels
$hostels = [];

try {
  $sql = "SELECT * FROM hostels ORDER BY hostel_name";
  $stmt = $pdo->query($sql);
  $hostels = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  error_log('hostel.php fetch: ' . $e->getMessage());
  $error_msg = 'Could not load the hostels.';
}

// Get hostel data for editing
$edit_hostel = null;
if (isset($_GET['edit_id'])) {
  $id = (int) $_GET['edit_id'];

  try {
    $sql = "SELECT * FROM hostels WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $edit_hostel = $stmt->fetch(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
    error_log('hostel.php edit fetch: ' . $e->getMessage());
    $error_msg = 'Could not load that hostel.';
  }
}
?>


<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Hostels | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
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

    .modal-shortcut .con-item {
      transition: transform 0.2s ease, color 0.2s ease;
    }

    .modal-shortcut .con-item:hover {
      transform: scale(1.05);
    }

    .progress {
      height: 10px;
    }

    .capacity-info {
      font-size: 0.8rem;
      color: #6c757d;
    }

    .badge-boys {
      background-color: #467fd0;
      color: white;
    }

    .badge-girls {
      background-color: #d63384;
      color: white;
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
              <!-- Summary Cards -->
              <div class="col-md-4 mb-4">
                <div class="card shadow">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <h4 class="mb-0"><?= $total_hostels ?></h4>
                        <p class="mb-0 text-muted">Total Hostels</p>
                      </div>
                      <div class="col-4 text-right">
                        <span class="fe fe-home fe-24 text-primary"></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-md-4 mb-4">
                <div class="card shadow">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <h4 class="mb-0"><?= $total_boys ?></h4>
                        <p class="mb-0 text-muted">Boys in Hostels</p>
                      </div>
                      <div class="col-4 text-right">
                        <span class="fe fe-users fe-24 text-info"></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-md-4 mb-4">
                <div class="card shadow">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <h4 class="mb-0"><?= $total_girls ?></h4>
                        <p class="mb-0 text-muted">Girls in Hostels</p>
                      </div>
                      <div class="col-4 text-right">
                        <span class="fe fe-users fe-24 text-danger"></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Hostel Table -->
              <div class="col-md-12 my-4">
                <div class="row align-items-center my-3">
                  <div class="col">
                    <h3 class="page-title">Hostel</h3>
                  </div>
                  <div class="col-auto">
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#hostelModal">
                      <span class="fe fe-plus fe-16 mr-3"></span>New Hostel
                    </button>
                  </div>
                </div>

                <?php if (isset($success_msg)): ?>
                  <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars((string) $success_msg, ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                <?php endif; ?>

                <?php if (isset($error_msg)): ?>
                  <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars((string) $error_msg, ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                <?php endif; ?>

                <div class="card shadow">
                  <div class="card-body">
                    <table class="table table-borderless table-hover" id="hostelTable">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Hostel Name</th>
                          <th>Type</th>
                          <th>Capacity</th>
                          <th>Occupancy</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($hostels as $index => $hostel): ?>
                          <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                              <p class="mb-0 text-muted"><strong><?= htmlspecialchars($hostel['hostel_name']) ?></strong>
                              </p>
                              <small class="text-muted"><?= htmlspecialchars($hostel['description']) ?></small>
                            </td>
                            <td>
                              <?php if ($hostel['hostel_type'] == 'Boys'): ?>
                                <span class="badge badge-boys">Boys</span>
                              <?php else: ?>
                                <span class="badge badge-girls">Girls</span>
                              <?php endif; ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $hostel['current_students'], ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string) $hostel['capacity'], ENT_QUOTES, 'UTF-8') ?>
                              <div class="progress mt-1">
                                <div class="progress-bar 
                                <?= ($hostel['occupancy_percentage'] > 90) ? 'bg-danger' :
                                  (($hostel['occupancy_percentage'] > 70) ? 'bg-warning' : 'bg-success') ?>"
                                  role="progressbar" style="width: <?= htmlspecialchars((string) $hostel['occupancy_percentage'], ENT_QUOTES, 'UTF-8') ?>%"
                                  aria-valuenow="<?= htmlspecialchars((string) $hostel['occupancy_percentage'], ENT_QUOTES, 'UTF-8') ?>" aria-valuemin="0"
                                  aria-valuemax="100">
                                </div>
                              </div>
                              <small class="capacity-info"><?= round($hostel['occupancy_percentage'], 2) ?>%
                                occupied</small>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) $hostel['current_students'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="?edit_id=<?= htmlspecialchars((string) $hostel['id'], ENT_QUOTES, 'UTF-8') ?>">Edit</a>
                                <form method="post" class="m-0" onsubmit="return confirm('Are you sure you want to delete this hostel?')">
                                  <input type="hidden" name="delete_id" value="<?= (int) $hostel['id'] ?>">
                                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="dropdown-item delete-hostel">Remove</button>
                                </form>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Add/Edit Hostel Modal -->
      <div class="modal fade" id="hostelModal" tabindex="-1" role="dialog" aria-labelledby="hostelModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="hostelModalLabel"><?= isset($edit_hostel) ? 'Edit' : 'Add New' ?> Hostel</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <form method="POST" action="">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
              <div class="modal-body">
                <?php if (isset($edit_hostel)): ?>
                  <input type="hidden" name="hostel_id" value="<?= htmlspecialchars((string) $edit_hostel['id'], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="form-group">
                  <label for="hostel_name">Hostel Name</label>
                  <input type="text" class="form-control" id="hostel_name" name="hostel_name"
                    value="<?= isset($edit_hostel) ? htmlspecialchars($edit_hostel['hostel_name']) : '' ?>" required>
                </div>

                <div class="form-group">
                  <label for="hostel_type">Hostel Type</label>
                  <select class="form-control" id="hostel_type" name="hostel_type" required>
                    <option value="">Select Type</option>
                    <option value="Boys" <?= (isset($edit_hostel) && $edit_hostel['hostel_type'] == 'Boys') ? 'selected' : '' ?>>Boys</option>
                    <option value="Girls" <?= (isset($edit_hostel) && $edit_hostel['hostel_type'] == 'Girls') ? 'selected' : '' ?>>Girls</option>
                  </select>
                </div>

                <div class="form-group">
                  <label for="capacity">Total Capacity</label>
                  <input type="number" class="form-control" id="capacity" name="capacity"
                    value="<?= isset($edit_hostel) ? $edit_hostel['capacity'] : '' ?>" min="1" required>
                </div>

                <div class="form-group">
                  <label for="current_students">Current Students</label>
                  <input type="number" class="form-control" id="current_students" name="current_students"
                    value="<?= isset($edit_hostel) ? $edit_hostel['current_students'] : '' ?>" min="0" required>
                  <small class="form-text text-muted">Number of students currently in this hostel</small>
                </div>

                <div class="form-group">
                  <label for="description">Description</label>
                  <textarea class="form-control" id="description" name="description"
                    rows="2"><?= isset($edit_hostel) ? htmlspecialchars($edit_hostel['description']) : '' ?></textarea>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="submit" name="<?= isset($edit_hostel) ? 'update_hostel' : 'add_hostel' ?>"
                  class="btn btn-primary">
                  <?= isset($edit_hostel) ? 'Update' : 'Save' ?> Hostel
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Existing Notification Modal -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>

      <!-- Existing Shortcut Modal -->
      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
    </main>
  </div>

  <!-- Existing JavaScript Includes -->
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
    $(document).ready(function () {
      // Initialize DataTable
      $('#hostelTable').DataTable({
        autoWidth: true,
        "lengthMenu": [
          [10, 25, 50, -1],
          [10, 25, 50, "All"]
        ]
      });

      // Validate current students doesn't exceed capacity
      $('#current_students').on('change', function () {
        var capacity = parseInt($('#capacity').val());
        var current = parseInt($(this).val());

        if (current > capacity) {
          alert('Current students cannot exceed capacity!');
          $(this).val(capacity);
        }
      });

      // Capacity must be at least 1
      $('#capacity').on('change', function () {
        if (parseInt($(this).val()) < 1) {
          alert('Capacity must be at least 1');
          $(this).val(1);
        }
      });

      // Auto-calculate percentage when values change
      $('#capacity, #current_students').on('input', function () {
        var capacity = parseInt($('#capacity').val()) || 0;
        var current = parseInt($('#current_students').val()) || 0;

        if (capacity > 0 && current >= 0) {
          var percentage = (current / capacity) * 100;
          if (percentage > 100) {
            $('#current_students').val(capacity);
            percentage = 100;
          }
        }
      });

      // Auto-open modal if in edit mode
      <?php if (isset($edit_hostel)): ?>
        $('#hostelModal').modal('show');
      <?php endif; ?>
    });
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
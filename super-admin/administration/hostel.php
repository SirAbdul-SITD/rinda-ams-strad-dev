<?php require_once '../settings.php'; ?>
<?php $activePage = 'hostel';
 ?>

<?php

// Handle form submissions. How many children live there is counted from Hostel Membership, never typed.
$typed = null; // what was typed when it could not be saved
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_hostel']) || isset($_POST['update_hostel']))) {
  $editId = isset($_POST['update_hostel']) ? (int) ($_POST['hostel_id'] ?? 0) : 0;
  $typed = ['id' => $editId];
  foreach (['hostel_name', 'hostel_type', 'capacity', 'description'] as $f) {
    $typed[$f] = trim(is_string($_POST[$f] ?? null) ? $_POST[$f] : '');
  }
  try {
    $was = null;
    $places = $full = 0;
    if ($editId) {
      $st = $pdo->prepare('SELECT hostel_name FROM hostels WHERE id = ?');
      $st->execute([$editId]);
      $was = $st->fetchColumn();
      // Fewer places than children is refused only when the number is being lowered, so an old record can still be edited.
      try {
        $st = $pdo->prepare("SELECT h.capacity, (SELECT COUNT(*) FROM hostel_members m INNER JOIN students s ON s.id = m.student_id AND s.status = 1
            WHERE m.hostel_id = h.id AND m.status = 'active' AND m.session = ? AND m.term = ?) FROM hostels h WHERE h.id = ?");
        $st->execute([$curr_session, $term, $editId]);
        [$places, $full] = array_map('intval', $st->fetch(PDO::FETCH_NUM) ?: [0, 0]);
      } catch (PDOException $e) {
        // no Hostel membership on this database yet
      }
    }
    // Two hostels with one name cannot be told apart; an old pair may still be edited in its other fields.
    $same = $pdo->prepare('SELECT 1 FROM hostels WHERE TRIM(hostel_name) = ? AND id <> ? LIMIT 1');
    $same->execute([$typed['hostel_name'], $editId]);
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
      $error_msg = 'Your session expired. Please try again.';
    } elseif ($editId && $was === false || isset($_POST['update_hostel']) && !$editId) {
      $error_msg = 'That hostel no longer exists.';
      $typed = null;
    } elseif ($typed['hostel_name'] === '' || !in_array($typed['hostel_type'], ['Boys', 'Girls'], true) || (int) $typed['capacity'] < 0) {
      $error_msg = 'Enter a hostel name, choose Boys or Girls, and use numbers of 0 or more.';
    } elseif ((!$editId || trim((string) $was) !== $typed['hostel_name']) && $same->fetchColumn()) {
      $error_msg = 'There is already a hostel called ' . $typed['hostel_name'] . '. Choose another name.';
    } elseif ($editId && (int) $typed['capacity'] < min($places, $full)) {
      $error_msg = $full . ' children live in this hostel, so it cannot have fewer places than that.';
    } else {
      $args = [$typed['hostel_name'], $typed['hostel_type'], (int) $typed['capacity'], $typed['description']];
      if ($editId) {
        $pdo->prepare('UPDATE hostels SET hostel_name = ?, hostel_type = ?, capacity = ?, description = ? WHERE id = ?')->execute(array_merge($args, [$editId]));
      } else {
        $pdo->prepare('INSERT INTO hostels (hostel_name, hostel_type, capacity, description, current_students, occupancy_percentage) VALUES (?, ?, ?, ?, 0, 0)')->execute($args);
      }
      $_SESSION['hostel_flash'] = ['success', $editId ? 'Hostel updated successfully!' : 'Hostel added successfully!'];
      header('Location: hostel.php', true, 303);
      exit;
    }
  } catch (PDOException $e) {
    error_log('hostel.php save: ' . $e->getMessage());
    $error_msg = 'Could not save the hostel. Please try again.';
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

// All hostels, with the children who live there this term. A child who has left the school
// but was never checked out does not live there any more: counted apart, so the office can put it right.
// A school that has never used Hostel membership keeps seeing the numbers it typed before.
$counted = false;
try {
  $counted = (bool) $pdo->query('SELECT 1 FROM hostel_members LIMIT 1')->fetchColumn();
} catch (PDOException $e) {
  // no Hostel membership on this database yet
}
$hostels = [];
$total_boys = $total_girls = $left = 0;
try {
  $stmt = !$counted ? $pdo->query('SELECT h.*, COALESCE(h.current_students, 0) AS living, 0 AS gone FROM hostels h ORDER BY h.hostel_name') : $pdo->prepare("SELECT h.*, COALESCE(m.living, 0) AS living, COALESCE(m.gone, 0) AS gone FROM hostels h
      LEFT JOIN (SELECT hm.hostel_id, SUM(s.status = 1) AS living, SUM(COALESCE(s.status, 0) <> 1) AS gone
                 FROM hostel_members hm INNER JOIN students s ON s.id = hm.student_id
                 WHERE hm.status = 'active' AND hm.session = ? AND hm.term = ? GROUP BY hm.hostel_id) m ON m.hostel_id = h.id
      ORDER BY h.hostel_name");
  if ($counted) {
    $stmt->execute([$curr_session, $term]);
  }
  $hostels = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  error_log('hostel.php fetch: ' . $e->getMessage());
  $error_msg = 'Could not load the hostels.';
}
foreach ($hostels as &$one) {
  $one['percent'] = (int) $one['capacity'] > 0 ? round(100 * $one['living'] / $one['capacity']) : 0;
  $left += (int) $one['gone'];
  if ($one['hostel_type'] === 'Boys') { $total_boys += (int) $one['living']; } else { $total_girls += (int) $one['living']; }
}
unset($one);
$total_hostels = count($hostels);

// Get hostel data for editing
$edit_hostel = null;
if ($typed !== null) {
  $edit_hostel = $typed; // not saved: the form opens again with what was typed
} elseif (isset($_GET['edit_id'])) {
  $id = (int) $_GET['edit_id'];

  try {
    $sql = "SELECT * FROM hostels WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $edit_hostel = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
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
                    <h3 class="page-title">Hostels</h3>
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

                <?php if (isset($error_msg) && $typed === null): ?>
                  <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars((string) $error_msg, ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                <?php endif; ?>

                <p class="text-muted"><?php if ($counted): ?>The children are counted from <a href="hostel-membership.php">Hostel membership</a> for this term.<?php else: ?>These are the numbers typed earlier. Put the children in their hostels under <a href="hostel-membership.php">Hostel membership</a> and they are counted for you.<?php endif; ?>
                  <?php if ($left): ?><?= $left ?> <?= $left === 1 ? 'child who has left the school is' : 'children who have left the school are' ?> not counted, but still checked in there. Check them out to free the bed.<?php endif; ?></p>

                <div class="card shadow">
                  <div class="card-body">
                    <table class="table table-borderless table-hover" id="hostelTable" data-sum="Type,Capacity">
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
                              <small class="text-muted"><?= htmlspecialchars((string) $hostel['description']) ?></small>
                            </td>
                            <td>
                              <?php if ($hostel['hostel_type'] == 'Boys'): ?>
                                <span class="badge badge-boys">Boys</span>
                              <?php else: ?>
                                <span class="badge badge-girls">Girls</span>
                              <?php endif; ?>
                            </td>
                            <td>
                              <?= (int) $hostel['living'] ?> / <?= (int) $hostel['capacity'] ?>
                              <div class="progress mt-1">
                                <div class="progress-bar <?= $hostel['percent'] > 90 ? 'bg-danger' : ($hostel['percent'] > 70 ? 'bg-warning' : 'bg-success') ?>"
                                  role="progressbar" style="width: <?= min(100, $hostel['percent']) ?>%"
                                  aria-valuenow="<?= min(100, $hostel['percent']) ?>" aria-valuemin="0" aria-valuemax="100">
                                </div>
                              </div>
                              <small class="capacity-info"><?= $hostel['percent'] ?>% occupied</small>
                            </td>
                            <td>
                              <?= (int) $hostel['living'] ?>
                            </td>
                            <td>
                              <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="?edit_id=<?= htmlspecialchars((string) $hostel['id'], ENT_QUOTES, 'UTF-8') ?>">Edit</a>
                                <form method="post" class="m-0" data-confirm="<?= htmlspecialchars('Delete the hostel ' . $hostel['hostel_name'] . '? Its rooms are deleted too. A hostel that has or had students cannot be deleted.', ENT_QUOTES, 'UTF-8') ?>">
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
              <h5 class="modal-title" id="hostelModalLabel"><?= !empty($edit_hostel['id']) ? 'Edit' : 'Add New' ?> Hostel</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <form method="POST" action="hostel.php">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
              <div class="modal-body">
                <?php if ($typed !== null && isset($error_msg)): ?>
                  <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error_msg) ?></div>
                <?php endif; ?>
                <?php if (!empty($edit_hostel['id'])): ?>
                  <input type="hidden" name="hostel_id" value="<?= htmlspecialchars((string) $edit_hostel['id'], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="form-group">
                  <label for="hostel_name">Hostel Name</label>
                  <input type="text" class="form-control" id="hostel_name" name="hostel_name"
                    value="<?= isset($edit_hostel) ? htmlspecialchars((string) $edit_hostel['hostel_name']) : '' ?>" required>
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
                    value="<?= isset($edit_hostel) ? htmlspecialchars((string) $edit_hostel['capacity']) : '' ?>" min="1" required>
                </div>

                <div class="form-group">
                  <label for="description">Description</label>
                  <textarea class="form-control" id="description" name="description"
                    rows="2"><?= isset($edit_hostel) ? htmlspecialchars((string) $edit_hostel['description']) : '' ?></textarea>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="submit" name="<?= !empty($edit_hostel['id']) ? 'update_hostel' : 'add_hostel' ?>"
                  class="btn btn-primary">
                  <?= !empty($edit_hostel['id']) ? 'Update' : 'Save' ?> Hostel
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Existing Notification Modal -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>

      <!-- Existing Shortcut Modal -->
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

      // Capacity must be at least 1
      $('#capacity').on('change', function () {
        if (parseInt($(this).val()) < 1) {
          alert('Capacity must be at least 1');
          $(this).val(1);
        }
      });

      // Open the form when editing, or again when it could not be saved
      <?php if (isset($edit_hostel)): ?>
        $('#hostelModal').modal('show');
      <?php endif; ?>
    });
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
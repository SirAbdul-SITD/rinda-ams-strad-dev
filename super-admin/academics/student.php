<?php
declare(strict_types=1);

require('../settings.php');

function e(string $v): string
{
  return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

// Ensure CSRF token exists (shared with other pages)
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// ---- Input + CSRF gate ----
// SECURITY: prefer POST only (keep GET support only if you really need it)
$admission_no = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $postedCsrf = $_POST['csrf_token'] ?? '';
  if (!is_string($postedCsrf) || !hash_equals($csrf, $postedCsrf)) {
    http_response_code(419);
    exit('Invalid session. Please refresh and try again.');
  }
  $admission_no = $_POST['admission_no'] ?? null;
} elseif (isset($_GET['admission_no'])) {
  // If you keep GET, sanitize and ALSO require a CSRF token in query string (optional but recommended)
  // For now, allow GET for backwards compatibility but restrict it.
  $admission_no = $_GET['admission_no'];
}

if (!is_string($admission_no) || trim($admission_no) === '') {
  header("Location: students.php");
  exit;
}

$admission_no = trim($admission_no);

// Safe defaults for header
$gender = isset($gender) && is_string($gender) ? $gender : 'Male';
$full_name = isset($full_name) && is_string($full_name) && $full_name !== '' ? $full_name : 'Super Admin';
$account_type = isset($account_type) && is_string($account_type) && $account_type !== '' ? $account_type : 'Super Admin';

// ---- Helpers (moved outside if blocks) ----
function displayIfEmpty(?string $value): string
{
  $v = trim((string) $value);
  return $v === '' ? 'Nill' : $v;
}

function getTermName(int $term): string
{
  return match ($term) {
    1 => 'First Term',
    2 => 'Second Term',
    3 => 'Third Term',
    default => 'Unknown Term',
  };
}

function getSessionName(PDO $pdo, int $sessionId): string
{
  try {
    $stmt = $pdo->prepare("SELECT session FROM sessions WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $sessionId]);
    $row = $stmt->fetch();
    return $row && isset($row['session']) ? (string) $row['session'] : 'Unknown Session';
  } catch (Throwable $e) {
    error_log('[student.php] getSessionName failed: ' . $e->getMessage());
    return 'Unknown Session';
  }
}

// ---- Load student ----
$student = null;
$load_error = false;

try {
  // Select only what you actually use, and alias class name
  $sql = "
    SELECT
      s.id,
      s.admission_no,
      s.firstName,
      s.lastName,
      s.class_id,
      s.gender,
      s.religion,
      s.address,
      s.city,
      s.state,
      s.country,
      s.dob,
      s.email,
      s.phoneNumber,
      s.term,
      s.session,
      s.join_date,
      s.photo,
      s.bloodGroup,
      s.height,
      s.weight,
      s.disorder,
      s.status,
      c.class AS class_name
    FROM students s
    INNER JOIN classes c ON s.class_id = c.id
    WHERE s.admission_no = :admission_no
    LIMIT 1
  ";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([':admission_no' => $admission_no]);
  $student = $stmt->fetch();
} catch (Throwable $e) {
  error_log('[student.php] Failed loading student: ' . $e->getMessage());
  $load_error = true;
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
  <title>Student Profile - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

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

<body class="vertical light">

  <!-- hidden form must be inside body to keep valid HTML -->
  <form id="hiddenForm" method="POST" action="student.php" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="admission_no" value="<?= e($admission_no) ?>">
  </form>

  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>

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
          </a>
        </li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php if ($gender === 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>

          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class="col-12 text-left">
              <p style="padding: 0%; margin: 0%;"><?= e($full_name); ?></p>
              <strong><?= e($account_type); ?></strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>

    <?php include 'sidebar.php'; ?>


    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">

            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="page-title">Student Profile</h2>
              </div>
            </div>

            <?php if ($load_error): ?>
              <div class="alert alert-danger">Could not load student right now. Please refresh.</div>
            <?php endif; ?>

            <div class="col-md-12 mb-12 my-3" id="studentInfoWindow">
              <div class="card profile shadow">
                <div class="card-body my-4">
                  <div class="row align-items-center">

                    <?php if ($student): ?>
                      <div class="col-md-3 text-center mb-5">
                        <a href="#!" class="avatar avatar-xl">
                          <?php if (!empty($student['photo'])): ?>
                            <img
                              src="../../uploads/student-profiles/<?= htmlspecialchars((string) $student['photo'], ENT_QUOTES, 'UTF-8'); ?>"
                              alt="Student Photo" class="avatar-img rounded-circle">

                          <?php elseif ($student['gender'] === 'Male'): ?>
                            <img src="../../uploads/student-profiles/1.jpeg" alt="Male Student"
                              class="avatar-img rounded-circle">

                          <?php elseif ($student['gender'] === 'Female'): ?>
                            <img src="../../uploads/student-profiles/2.jpeg" alt="Female Student"
                              class="avatar-img rounded-circle">

                          <?php else: ?>
                            <img src="../../uploads/student-profiles/1.jpeg" alt="Student"
                              class="avatar-img rounded-circle">
                          <?php endif; ?>
                        </a>
                      </div>

                      <div class="col">
                        <div class="row align-items-center">
                          <div class="col-md-7">
                            <h4 class="mb-1 student-name">
                              <?= e(displayIfEmpty(($student['firstName'] ?? '') . ' ' . ($student['lastName'] ?? ''))); ?>
                            </h4>
                            <p class="mb-3">
                              <span class="badge badge-dark student-grade">
                                <?= e(displayIfEmpty((string) ($student['admission_no'] ?? ''))); ?>
                              </span>
                            </p>
                          </div>
                          <div class="col"></div>
                        </div>

                        <div class="row mb-4">
                          <div class="col-md-7">
                            <div class="row">
                              <p class="text-muted">Class: </p>
                              <p class="student-class"><?= e(displayIfEmpty((string) ($student['class_name'] ?? ''))); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Gender: </p>
                              <p class="student-gender"><?= e(displayIfEmpty((string) ($student['gender'] ?? ''))); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Date of Birth: </p>
                              <p class="student-dob"><?= e(displayIfEmpty((string) ($student['dob'] ?? ''))); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Religion: </p>
                              <p class="student-religion"><?= e(displayIfEmpty((string) ($student['religion'] ?? ''))); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Blood Group: </p>
                              <p class="student-blood-group">
                                <?= e(displayIfEmpty((string) ($student['bloodGroup'] ?? ''))); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Height: </p>
                              <p class="student-height"><?= e(displayIfEmpty((string) ($student['height'] ?? ''))); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Weight: </p>
                              <p class="student-weight"><?= e(displayIfEmpty((string) ($student['weight'] ?? ''))); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Disorder: </p>
                              <p class="student-disorder"><?= e(displayIfEmpty((string) ($student['disorder'] ?? ''))); ?>
                              </p>
                            </div>
                          </div>

                          <div class="col">
                            <div class="row">
                              <p class="text-muted">Email: </p>
                              <p class="student-email"><?= e(displayIfEmpty((string) ($student['email'] ?? ''))); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Phone Number: </p>
                              <p class="student-phone"><?= e(displayIfEmpty((string) ($student['phoneNumber'] ?? ''))); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Admitted Term: </p>
                              <p class="student-admitted-term">
                                <?= e(displayIfEmpty(getTermName((int) ($student['term'] ?? 0)))); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Admitted Session: </p>
                              <p class="student-admitted-session">
                                <?= e(displayIfEmpty(getSessionName($pdo, (int) ($student['session'] ?? 0)))); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Address: </p>
                              <p class="student-address"><?= e(displayIfEmpty((string) ($student['address'] ?? ''))); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">City: </p>
                              <p class="student-city"><?= e(displayIfEmpty((string) ($student['city'] ?? ''))); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">State: </p>
                              <p class="student-state"><?= e(displayIfEmpty((string) ($student['state'] ?? ''))); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Country: </p>
                              <p class="student-country"><?= e(displayIfEmpty((string) ($student['country'] ?? ''))); ?>
                              </p>
                            </div>
                          </div>
                        </div>

                        <div class="row">
                          <div class="col-md-4 mb-2">
                            <span class="mb-0">Admission Date <span
                                id="student-joined"><?= e(displayIfEmpty((string) ($student['join_date'] ?? ''))); ?></span></span>
                          </div>

                          <div class="row mb-2">
                            <form class="m-1" action="edit_student.php" method="post">
                              <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                              <input type="hidden" name="admission_no" value="<?= e((string) $admission_no); ?>">
                              <button type="submit" class="btn mb-2 btn-outline-primary">Edit Profile</button>
                            </form>

                            <form class="m-1" action="parents.php" method="post">
                              <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                              <input type="hidden" name="id" value="<?= (int) $student['id']; ?>">
                              <button type="submit" class="btn mb-2 btn-outline-primary">Manage Parents</button>
                            </form>

                            <form class="m-1" action="class_management.php" method="post">
                              <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                              <input type="hidden" name="id" value="<?= (int) $student['id']; ?>">
                              <button type="submit" class="btn mb-2 btn-outline-primary">Manage Class</button>
                            </form>

                            <?php if ((int) $student['status'] === 1): ?>
                              <form class="m-1" id="change-student-status" method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="studentId" value="<?= (int) $student['id']; ?>">
                                <input type="hidden" name="status" value="0">
                                <button type="submit" class="change-status btn mb-2 btn-outline-danger">Disable
                                  Student</button>
                              </form>
                            <?php else: ?>
                              <form class="m-1" id="change-student-status" method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="studentId" value="<?= (int) $student['id']; ?>">
                                <input type="hidden" name="status" value="1">
                                <button type="submit" class="change-status btn mb-2 btn-outline-success">Enable
                                  Student</button>
                              </form>
                            <?php endif; ?>

                          </div>
                        </div>

                      </div>
                    <?php else: ?>
                      <div class="col-12">
                        <div class="alert alert-warning mb-0">Student data not found.</div>
                      </div>
                    <?php endif; ?>

                  </div>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      <!-- Confirmation modal (unchanged) -->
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
            <div class="modal-body">Are you sure you want to disable this student?</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger confirm-remove">Change Status</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Notification modal (unchanged) -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">
                    <div class="col text-center">
                      <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Notifications modal -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">
                    <div class="col text-center">
                      <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button>
            </div>
          </div>
        </div>
      </div>

      <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Control Panel</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body px-5">
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../administration/" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-cpu fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Dashboard</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-user-plus fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Academics</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../lms" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-trello fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">E-Learning</p>
                  </a>
                </div>
                <div class="col-6 text-center con-item">
                  <a href="../messages" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-mail fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Messages</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../shop" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-shopping-bag fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Shop</p>
                  </a>
                </div>
                <div class="col-6 text-center con-item">
                  <a href="../hr/" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center text-white">
                      <i class="fe fe-users fe-32 align-self-center"></i>
                    </div>
                    <p class="text-secondary control-panel-text">HR</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../assessments" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-check-circle fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Assessments</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-settings fe-32 align-self-center text-muted"></i>
                    </div>
                    <p class="text-muted">Settings</p>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>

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
    document.addEventListener("DOMContentLoaded", function () {
      const removeButtons = document.querySelectorAll('.change-status');

      removeButtons.forEach(function (button) {
        button.addEventListener('click', function (event) {
          event.preventDefault();
          $('#confirmationModal').modal('show');

          $('.confirm-remove').off('click').on('click', function () {
            $.ajax({
              type: 'POST',
              url: 'switch_student_status.php',
              data: $('#change-student-status').serialize(),
              dataType: 'json',
              success: function (response) {
                if (response.success) {
                  displayPopup(response.message, true);
                  setTimeout(function () {
                    document.getElementById('hiddenForm').submit();
                  }, 1200);
                } else {
                  displayPopup(response.message, false);
                }
              },
              error: function () {
                displayPopup('Error occurred during request. Contact Admin', false);
              }
            });

            $('#confirmationModal').modal('hide');
          });
        });
      });
    });

    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var icon = document.createElement('i');
      icon.className = success ? 'fa fa-check-circle' : 'fa fa-times-circle';
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);
      setTimeout(function () { popup.remove(); }, 5000);
    }
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
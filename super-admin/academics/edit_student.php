<?php
declare(strict_types=1);

require('../settings.php');

// Escape helper (don’t assume settings.php has it)
function e(string $v): string
{
  return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

// Ensure CSRF token exists
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// Require POST admission_no + CSRF
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: students.php");
  exit;
}

$postedCsrf = $_POST['csrf_token'] ?? '';
if (!is_string($postedCsrf) || $postedCsrf === '' || !hash_equals($csrf, $postedCsrf)) {
  http_response_code(419);
  exit('Invalid session. Please refresh and try again.');
}

$admission_no = $_POST['admission_no'] ?? '';
if (!is_string($admission_no) || trim($admission_no) === '') {
  header("Location: students.php");
  exit;
}
$admission_no = trim($admission_no);

// Safe header vars
$gender = isset($gender) && is_string($gender) ? $gender : 'Male';
$full_name = isset($full_name) && is_string($full_name) && $full_name !== '' ? $full_name : 'Super Admin';
$account_type = isset($account_type) && is_string($account_type) && $account_type !== '' ? $account_type : 'Super Admin';

// Fetch student
$student = null;
$load_error = false;

try {
  $sql = "
    SELECT
      id, admission_no, firstName, lastName, email, class_id, phoneNumber, address, state,
      likes, dislikes, allergies, disorder, health_info,
      pickup_name1, pickup_relationship1, pickup_number1,
      pickup_name2, pickup_relationship2, pickup_number2,
      pickup_name3, pickup_relationship3, pickup_number3
    FROM students
    WHERE admission_no = :admission_no
    LIMIT 1
  ";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([':admission_no' => $admission_no]);
  $student = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
  error_log('[edit_student.php] Failed loading student: ' . $ex->getMessage());
  $load_error = true;
}

if (!$student) {
  // If not found, exit cleanly (or redirect)
  header("Location: students.php");
  exit;
}

// Assign
$id = (int) $student['id'];
$firstName = (string) $student['firstName'];
$lastName = (string) $student['lastName'];
$email = (string) $student['email'];
$class_id = (string) $student['class_id'];
$phoneNumber = (string) $student['phoneNumber'];
$address = (string) $student['address'];
$studentState = (string) $student['state'];
$likes = (string) $student['likes'];
$dislikes = (string) $student['dislikes'];
$allergies = (string) $student['allergies'];
$disorder = (string) $student['disorder'];
$health_info = (string) $student['health_info'];

$pickup_name1 = (string) $student['pickup_name1'];
$pickup_relationship1 = (string) $student['pickup_relationship1'];
$pickup_number1 = (string) $student['pickup_number1'];

$pickup_name2 = (string) $student['pickup_name2'];
$pickup_relationship2 = (string) $student['pickup_relationship2'];
$pickup_number2 = (string) $student['pickup_number2'];

$pickup_name3 = (string) $student['pickup_name3'];
$pickup_relationship3 = (string) $student['pickup_relationship3'];
$pickup_number3 = (string) $student['pickup_number3'];
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Edit Students - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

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
            <h3 class="page-title">Edit Student Info</h3>
            <p>Use the form below to update student information. All fields marked by an asterisk (*) must be filled.
            </p>

            <div class="card my-4">
              <div class="card-header">
                <strong>Update Form</strong>
              </div>

              <div class="card-body">
                <form id="example-form" action="update-student-info.php" method="POST">
                  <!-- CSRF -->
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                  <input type="hidden" name="admission_no" id="admission_no" value="<?= e($admission_no) ?>">

                  <div id="wizard">
                    <h3>Student's Info</h3>
                    <section>
                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="firstName">First Name *</label>
                            <input id="firstName" name="firstName" value="<?= e($firstName) ?>" type="text"
                              class="form-control">
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="lastName">Last Name *</label>
                            <input id="lastName" name="lastName" value="<?= e($lastName) ?>" type="text"
                              class="form-control">
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="phoneNumber">Phone Number</label>
                            <input id="phoneNumber" name="phoneNumber" value="<?= e($phoneNumber) ?>" type="tel"
                              class="form-control">
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="email">Email</label>
                            <input id="email" name="email" value="<?= e($email) ?>" type="email" class="form-control">
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="class_id">Current Class *</label>
                            <select id="class_id" class="form-control select1" name="class_id">
                              <?php
                              $query = "SELECT c.id, c.class, s.section
                                        FROM classes c
                                        INNER JOIN sections s ON c.section_id = s.id
                                        WHERE s.status = 1 AND c.status = 1
                                        ORDER BY c.section_id ASC";
                              $stmt = $pdo->prepare($query);
                              $stmt->execute();
                              $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                              if (!$classes) {
                                echo '<option value="" selected disabled>No class added Yet!</option>';
                              } else {
                                echo "<option value=''>Select Class</option>";
                                foreach ($classes as $class) {
                                  $x = (string) $class['id'];
                                  $y = (string) $class['class'];
                                  echo '<option value="' . e($x) . '" ' . ($x == $class_id ? 'selected' : '') . '>' . e($y) . '</option>';
                                }
                              }
                              ?>
                            </select>
                          </div>
                        </div>

                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="state">State *</label>
                            <select id="state" name="state" class="form-control">
                              <option value="">Select State</option>
                              <?php
                              $states = [
                                "Abia",
                                "Adamawa",
                                "Akwa Ibom",
                                "Anambra",
                                "Bauchi",
                                "Bayelsa",
                                "Benue",
                                "Borno",
                                "Cross River",
                                "Delta",
                                "Ebonyi",
                                "Edo",
                                "Ekiti",
                                "Enugu",
                                "FCT",
                                "Gombe",
                                "Imo",
                                "Jigawa",
                                "Kaduna",
                                "Kano",
                                "Katsina",
                                "Kebbi",
                                "Kogi",
                                "Kwara",
                                "Lagos",
                                "Nasarawa",
                                "Niger",
                                "Ogun",
                                "Ondo",
                                "Osun",
                                "Oyo",
                                "Plateau",
                                "Rivers",
                                "Sokoto",
                                "Taraba",
                                "Yobe",
                                "Zamfara"
                              ];
                              foreach ($states as $state) {
                                $sel = ($state === $studentState) ? 'selected' : '';
                                echo '<option value="' . e($state) . '" ' . $sel . '>' . e($state) . '</option>';
                              }
                              ?>
                            </select>
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="address">Residential Address *</label>
                            <textarea id="address" name="address" class="form-control"><?= e($address) ?></textarea>
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="likes">Likes</label>
                            <textarea id="likes" name="likes" class="form-control"><?= e($likes) ?></textarea>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="dislikes">Dislikes</label>
                            <textarea id="dislikes" name="dislikes" class="form-control"><?= e($dislikes) ?></textarea>
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="allergies">Allergies</label>
                            <textarea id="allergies" name="allergies"
                              class="form-control"><?= e($allergies) ?></textarea>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="disorder">Any Leaning difficulty?</label>
                            <textarea id="disorder" name="disorder" class="form-control"><?= e($disorder) ?></textarea>
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="health_info">All vital health information</label>
                            <textarea id="health_info" name="health_info"
                              class="form-control"><?= e($health_info) ?></textarea>
                          </div>
                        </div>
                      </div>
                    </section>

                    <h3>Pickup Person(s)</h3>
                    <section>
                      <span id="pickup" class="mt-5">
                        <p class="mb-3">Person 1</p>
                        <div class="row">
                          <div class="col-md-4">
                            <div class="form-group">
                              <label for="pickup_name1">Full Name</label>
                              <input id="pickup_name1" name="pickup_name1" value="<?= e($pickup_name1) ?>" type="text"
                                class="form-control">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                              <label for="pickup_relationship1">Relationship</label>
                              <input id="pickup_relationship1" name="pickup_relationship1"
                                value="<?= e($pickup_relationship1) ?>" type="text" class="form-control">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                              <label for="pickup_number1">Contact Number</label>
                              <input id="pickup_number1" name="pickup_number1" type="tel"
                                value="<?= e($pickup_number1) ?>" class="form-control">
                            </div>
                          </div>
                        </div>

                        <p class="mb-3">Person 2</p>
                        <div class="row">
                          <div class="col-md-4">
                            <div class="form-group">
                              <label for="pickup_name2">Full Name</label>
                              <input id="pickup_name2" name="pickup_name2" value="<?= e($pickup_name2) ?>" type="text"
                                class="form-control">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                              <label for="pickup_relationship2">Relationship</label>
                              <input id="pickup_relationship2" name="pickup_relationship2"
                                value="<?= e($pickup_relationship2) ?>" type="text" class="form-control">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                              <label for="pickup_number2">Contact Number</label>
                              <input id="pickup_number2" name="pickup_number2" value="<?= e($pickup_number2) ?>"
                                type="tel" class="form-control">
                            </div>
                          </div>
                        </div>

                        <p class="mb-3">Person 3</p>
                        <div class="row">
                          <div class="col-md-4">
                            <div class="form-group">
                              <label for="pickup_name3">Full Name</label>
                              <input id="pickup_name3" name="pickup_name3" value="<?= e($pickup_name3) ?>" type="text"
                                class="form-control">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                              <label for="pickup_relationship3">Relationship</label>
                              <input id="pickup_relationship3" name="pickup_relationship3"
                                value="<?= e($pickup_relationship3) ?>" type="text" class="form-control">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                              <label for="pickup_number3">Contact Number</label>
                              <input id="pickup_number3" name="pickup_number3" value="<?= e($pickup_number3) ?>"
                                type="tel" class="form-control">
                            </div>
                          </div>
                        </div>
                      </span>
                      <div class="row">
                        <div class="col-md-12">
                          <div class="help-text text-muted">(*) Mandatory</div>
                        </div>
                      </div>
                    </section>

                    <h3>Profile Picture</h3>
                    <section>
                      <?php $_SESSION['photo_id'] = $id; ?>
                      <div class="row">
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="student_photo">Update profile picture, The last upload will override the
                              previous once</label>
                            <div id="my-dropzone" class="dropzone">
                              <div class="dz-message needsclick">
                                <div class="circle circle-lg bg-primary">
                                  <i class="fe fe-upload fe-24 text-white"></i>
                                </div>
                                <h5 class="text-muted mt-4">Drop file here or click to upload</h5>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </section>

                  </div>
                </form>
              </div>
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

  <script src="../js/apps.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-steps/1.1.0/jquery.steps.min.js"></script>
  <script src="../js/jquery.validate.min.js"></script>
  <script src='../js/select2.min.js'></script>
  <script src='../js/dropzone.min.js'></script>

  <script>
    $(document).ready(function () {

      // popup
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
        setTimeout(function () { popup.remove(); }, 5000);
      }

      // Select2
      $('.select2').select2({ theme: 'bootstrap4' });

      // Wizard
      var form = $("#example-form");

      $("#wizard").steps({
        headerTag: "h3",
        bodyTag: "section",
        transitionEffect: "slideLeft",
        onFinished: function () {
          $.ajax({
            type: form.attr('method'),
            url: form.attr('action'),
            data: form.serialize(),
            dataType: 'json',
            success: function (response) {
              if (response && response.success) {
                displayPopup(response.message || 'Updated successfully', true);
              } else {
                displayPopup((response && response.message) ? response.message : 'Update failed', false);
              }
            },
            error: function () {
              displayPopup('Error occurred during request. Contact Admin', false);
            }
          });
        }
      });

      // Dropzone (add CSRF + admission_no to upload requests)
      Dropzone.autoDiscover = false;
      $("#my-dropzone").dropzone({
        url: "upload.php",
        paramName: "file",
        maxFilesize: 5, // reduce from 50MB unless you truly need 50
        acceptedFiles: "image/jpeg,image/png,image/webp",
        params: {
          csrf_token: <?= json_encode($csrf) ?>,
          admission_no: <?= json_encode($admission_no) ?>
        }
      });

    });
  </script>

</body>

</html>
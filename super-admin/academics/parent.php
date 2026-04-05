<?php
require('../settings.php');

if (isset($_POST['parent_id']) || isset($_GET['parent_id'])) {
  $parent_id = (int) ($_POST['parent_id'] ?? $_GET['parent_id']);
  if ($parent_id <= 0) {
    header("Location: parents.php");
    exit;
  }
} else {
  header("Location: parents.php");
  exit;
}

// Function to display "Nill" if value is empty
function displayIfEmpty($value)
{
  return empty($value) ? 'Nill' : $value;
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
  <title>Parent Profile - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
              <?php if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class="col-12 text-left">
              <p style="padding: 0%; margin: 0%;"><?= $full_name; ?></p>
              <strong><?= $account_type; ?></strong>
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
                <h2 class="page-title">Parent Profile</h2>
              </div>
            </div>

            <div class="col-md-12 mb-12 my-3" id="studentInfoWindow">
              <div class="card profile shadow">
                <div class="card-body my-4">
                  <div class="row align-items-center">
                    <?php
                    $sql = "SELECT p.*,
                              (SELECT COUNT(*) FROM parent_student WHERE parent_id = p.id AND status = 1) AS num_dependents
                            FROM parents p
                            WHERE p.id = :parent_id AND p.status = 1";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(':parent_id', $parent_id, PDO::PARAM_INT);
                    $stmt->execute();
                    $parent = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($parent) {
                      ?>


                      <div class="col-4">
                        <div class="row align-items-center">
                          <div class="col-md-12">
                            <h4 class="mb-1 parent-name">
                              <?= displayIfEmpty(trim(($parent['firstName'] ?? '') . ' ' . ($parent['lastName'] ?? ''))); ?>
                            </h4>
                            <p class="mb-4">
                              <span class="badge badge-dark">
                                <?= displayIfEmpty($parent['occupation'] ?? ''); ?>
                              </span>
                            </p>
                          </div>
                        </div>
                      </div>

                      <div class="col-8">
                        <div class="row mb-4">
                          <div class="col-md-7">
                            <div class="row">
                              <p class="text-muted">First Name: </p>&nbsp;
                              <p class="parent-class"><?= displayIfEmpty($parent['firstName'] ?? ''); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Email: </p>&nbsp;
                              <p class="parent-gender"><?= displayIfEmpty($parent['email'] ?? ''); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Address: </p>&nbsp;
                              <p class="parent-address"><?= displayIfEmpty($parent['address'] ?? ''); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Occupation: </p>&nbsp;
                              <p class="parent-state"><?= displayIfEmpty($parent['occupation'] ?? ''); ?></p>
                            </div>
                          </div>

                          <div class="col">
                            <div class="row">
                              <p class="text-muted">Last Name: </p>&nbsp;
                              <p class="parent-email"><?= displayIfEmpty($parent['lastName'] ?? ''); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Phone Number: </p>&nbsp;
                              <p class="parent-phone"><?= displayIfEmpty($parent['phoneNumber'] ?? ''); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">State: </p>&nbsp;
                              <p class="parent-city"><?= displayIfEmpty($parent['state'] ?? ''); ?></p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Origin: </p>&nbsp;
                              <p class="parent-country"><?= displayIfEmpty($parent['state_of_origin'] ?? ''); ?></p>
                            </div>
                          </div>
                        </div>

                        <div class="row">
                          <div class="col-md-4 mb-2">
                            <span class="mb-0">Number of dependant(s): <span id="parent-joined">
                                <?= displayIfEmpty($parent['num_dependents'] ?? '0'); ?>
                              </span></span>
                          </div>

                          <div class="col mb-2">
                            <!-- Keep buttons working without undefined vars -->
                            <form action="../messages/compile-notification.php" method="post" class="d-inline">
                              <input type="hidden" name="x_id" value="<?= (int) $parent_id ?>">
                              <input type="hidden" name="type" value="parent">
                              <button type="submit" class="btn ml-2 btn-outline-primary">Send Message</button>
                            </form>

                            <form action="link-student.php" method="post" class="d-inline">
                              <input type="hidden" name="parent_name"
                                value="<?= trim(($parent['firstName'] ?? '') . ' ' . ($parent['lastName'] ?? '')) ?>">
                              <input type="hidden" name="parent_id" value="<?= (int) $parent_id ?>">
                              <button type="submit" class="btn ml-2 btn-outline-success">Manage Dependents</button>
                            </form>
                          </div>
                        </div>
                      </div>
                      <?php
                    } else {
                      echo "<div class='col-12'>Parent data not found.</div>";
                    }
                    ?>
                  </div>
                </div>
              </div>

              <hr>

              <?php
              try {
                $sql = "SELECT 
                          ps.student_id,
                          s.id,
                          s.firstName AS student_first_name,
                          s.lastName AS student_last_name,
                          s.gender,
                          s.photo,
                          s.admission_no,
                          ps.parent_id,
                          c.class
                        FROM parent_student ps
                        INNER JOIN students s ON ps.student_id = s.id
                        INNER JOIN classes c ON s.class_id = c.id
                        WHERE ps.parent_id = :parent_id AND ps.status = 1";

                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':parent_id', $parent_id, PDO::PARAM_INT);
                $stmt->execute();
                $dependents = $stmt->fetchAll(PDO::FETCH_ASSOC);
              } catch (PDOException $e) {
                error_log($e->getMessage());
                die();
              }
              ?>

              <h2 class="h5" id="task-section">Dependents</h2>

              <?php if (!$dependents) { ?>
                <p class="text-muted">No dependents linked yet.</p>
              <?php } else { ?>
                <?php foreach ($dependents as $dependent) { ?>
                  <div class="row">
                    <div class="col-12 mb-4">
                      <div class="card shadow mb-3">
                        <div class="card-body py-3">
                          <div class="row align-items-center">
                            <div class="col-auto pr-1">
                              <span class="avatar avatar-sm mt-2">
                                <?php
                                $depPhoto = $dependent['photo'] ?? null;
                                $depGender = strtolower((string) ($dependent['gender'] ?? 'male'));

                                if (empty($depPhoto)) {
                                  if ($depGender === 'female') { ?>
                                    <img src="../../uploads/student-profiles/2.jpeg" alt="Profile picture"
                                      class="avatar-img rounded-circle">
                                  <?php } else { ?>
                                    <img src="../../uploads/student-profiles/1.jpeg" alt="Profile picture"
                                      class="avatar-img rounded-circle">
                                  <?php }
                                } else { ?>
                                  <img
                                    src="../../uploads/student-profiles/<?= htmlspecialchars($depPhoto, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="Profile picture" class="avatar-img rounded-circle">
                                <?php } ?>
                              </span>
                            </div>

                            <div class="col pr-0">
                              <strong><?= htmlspecialchars(($dependent['student_first_name'] ?? '') . ' ' . ($dependent['student_last_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
                              <p class="small text-muted mb-0">
                                <?= htmlspecialchars((string) ($dependent['class'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                              </p>
                            </div>

                            <div class="col-auto">
                              <button class="btn btn-sm dropdown-toggle more-vertical" type="button" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <form action="student.php" method="post">
                                  <input type="hidden" name="admission_no"
                                    value="<?= htmlspecialchars((string) ($dependent['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                  <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                  <button type="submit" class="dropdown-item">View Student Profile</button>
                                </form>

                                <form class="unlink-form" action="#" method="post">
                                  <input type="hidden" class="sid" name="id"
                                    value="<?= (int) ($dependent['student_id'] ?? 0); ?>">
                                  <input type="hidden" class="pid" name="parent_id"
                                    value="<?= (int) ($dependent['parent_id'] ?? 0); ?>">
                                  <button type="submit" class="dropdown-item unlink">Unlink Student</button>
                                </form>
                              </div>
                            </div>

                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php } ?>
              <?php } ?>

            </div>

          </div>
        </div>
      </div>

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
              Are you sure you want to unlink this student from this parent?
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger confirm-remove">Remove</button>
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
  <script src='../js/jquery.validate.min.js'></script>

  <script>
    // Guard: these elements are not on this page (avoid JS crashing)
    const sectionEl = document.getElementById('sectionSelect');
    const classEl = document.getElementById('classSelect');
    const studentEl = document.getElementById('studentSelect');

    if (sectionEl && classEl && studentEl) {
      sectionEl.addEventListener('change', function () {
        var sectionSelect = this.value;

        classEl.innerHTML = '<option value="" selected disabled>Select Class</option>';
        studentEl.innerHTML = '<option value="" selected disabled>Select Student</option>';

        if (sectionSelect !== '') {
          $.ajax({
            type: 'POST',
            url: 'fetch_classes.php',
            data: {
              section_id: sectionSelect
            },
            dataType: 'json',
            success: function (response) {
              if (response.success) {
                response.classes.forEach(function (classInfo) {
                  var option = document.createElement('option');
                  option.value = classInfo.id;
                  option.text = classInfo.class;
                  classEl.appendChild(option);
                });
                classEl.disabled = false;
              }
            }
          });
        } else {
          classEl.disabled = true;
          studentEl.disabled = true;
        }
      });

      classEl.addEventListener('change', function () {
        var classSelect = this.value;

        studentEl.innerHTML = '<option value="" selected disabled>Select Student</option>';

        if (classSelect !== '') {
          $.ajax({
            type: 'POST',
            url: 'fetch_students.php',
            data: {
              class_id: classSelect
            },
            dataType: 'json',
            success: function (response) {
              if (response.success) {
                response.students.forEach(function (student) {
                  var option = document.createElement('option');
                  option.value = student.id;
                  option.text = student.firstName + " " + student.lastName;
                  studentEl.appendChild(option);
                });
                studentEl.disabled = false;
              }
            }
          });
        } else {
          studentEl.disabled = true;
        }
      });
    }
  </script>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      document.querySelectorAll('.unlink').forEach(function (button) {
        button.addEventListener('click', function (event) {
          event.preventDefault();

          const parentCard = event.target.closest('.card');
          const unlinkForm = event.target.closest('.unlink-form');
          const formData = $(unlinkForm).serialize();

          $('#confirmationModal').modal('show');

          $('.confirm-remove').off('click').on('click', function () {
            $.ajax({
              type: 'POST',
              url: 'unlink-student.php',
              data: formData,
              dataType: 'json',
              success: function (response) {
                if (response.success) {
                  parentCard.remove();
                  displayPopup(response.message, true);
                } else {
                  displayPopup(response.message, false);
                }
              },
              error: function () {
                displayPopup('Error occurred during request. Contact Admin', false);
              },
            });

            $('#confirmationModal').modal('hide');
          });
        });
      });
    });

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

      setTimeout(function () {
        popup.remove();
      }, 5000);
    }
  </script>

  <script src="../js/apps.js"></script>
  <script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
      dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'UA-56159088-1');
  </script>
</body>

</html>
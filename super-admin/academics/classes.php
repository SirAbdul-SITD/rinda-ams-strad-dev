<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">


<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>All Classes - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="../overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>

  <style>
    .card { border-radius: 8px; }
    .modal-shortcut .con-item { transition: transform 0.2s ease, color 0.2s ease; }
    .modal-shortcut .con-item:hover { transform: scale(1.05); }
    .popup {
      position: fixed; top: 20px; right: 20px;
      padding: 10px 20px; border-radius: 5px; font-size: 14px;
      z-index: 9999; display: flex; align-items: center;
      background-color: rgba(0, 10, 5, 0.8); color: #fff;
    }
    .popup.success { background-color: #4CAF50; color: #fff; }
    .popup.error { background-color: #F44336; color: white; }
    .popup i { margin-right: 5px; }
    @media (max-width: 768px) { .desktop { display: none; min-width: 720px; } }
    @media (min-width: 768px) { .mobile { display: none; min-width: 720px; } }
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
                <h2 class="page-title">All Classes</h2>
              </div>
              <div class="col-auto">
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#eventModal">Assign</button>
                <button type="button" class="btn btn-success" id="addClassBtn">Add Class</button>
              </div>
            </div>

            <div class="row my-4">
              <!-- Add Class -->
              <div class="col-md-12 mb-2" id="addClassForm" style="display: none;">
                <div class="card shadow">
                  <div class="card-body">
                    <strong>Add New Class</strong>

                    <form class="needs-validation add_class_form" action="" method="post">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                      <div class="form-group">
                        <input type="text" class="form-control" id="ClassName" placeholder="Class Name" required name="class">
                        <div class="valid-feedback">Looks good!</div>
                      </div>

                      <?php
                      $query = "SELECT * FROM sections ORDER BY `sections`.`section` ASC";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

                      if (count($sections) === 0) {
                        echo '<p class="text-center">No section added Yet!</p>';
                      } else {
                        foreach ($sections as $section):
                          $secId = (int) $section['id'];
                          $secName = (string) $section['section'];
                          $radioId = 'section_' . $secId;
                          ?>
                              <div class="custom-control custom-radio">
                                <input type="radio" id="<?= htmlspecialchars($radioId, ENT_QUOTES, 'UTF-8'); ?>"
                                  name="section_id" value="<?= $secId; ?>" class="custom-control-input" required>
                                <label class="custom-control-label" for="<?= htmlspecialchars($radioId, ENT_QUOTES, 'UTF-8'); ?>">
                                  <?= htmlspecialchars($secName, ENT_QUOTES, 'UTF-8'); ?> Section
                                </label>
                              </div>
                          <?php endforeach;
                      } ?>
                      <br>
                      <button type="submit" class="btn mb-2 btn-success w-100">Add Class<span class="fe fe-chevron-right fe-16 ml-2"></span></button>
                    </form>
                  </div>
                </div>
              </div>

              <!-- Classes Table -->
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">

                    <?php
                    $sql = "SELECT c.*, s.section, CONCAT(u.first_name, ' ', u.last_name) AS teacher_name
                            FROM classes c
                            INNER JOIN sections s ON c.section_id = s.id
                            LEFT JOIN assigned_classes a ON c.id = a.class_id
                            LEFT JOIN staffs u ON a.teacher_id = u.id
                            WHERE c.status = 1
                            ORDER BY c.class ASC";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute();
                    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if (count($classes) === 0) {
                      echo '<p class="text-center">None added Yet!</p>';
                    } else {
                      ?>
                        <table class="table datatables" id="dataTable-1">
                          <thead>
                            <tr>
                              <th>#</th>
                              <th>Class</th>
                              <th>Class Teacher</th>
                              <th>Section</th>
                              <th>Students</th>
                              <th>Action</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php foreach ($classes as $index => $class): ?>
                                <?php $classId = (int) $class['id']; ?>
                                <tr data-id="<?= $classId; ?>">
                                  <td><?= $index + 1; ?></td>

                                  <td class="editable-field" data-field="class" data-id="<?= $classId; ?>">
                                    <span><?= htmlspecialchars((string) $class['class'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <div class="input-group" style="display: none;">
                                      <input type="text" class="form-control" value="<?= htmlspecialchars((string) $class['class'], ENT_QUOTES, 'UTF-8'); ?>">
                                      <div class="input-group-append">
                                        <button class="btn btn-danger cancel-button" type="button"><span class="fe fe-x-circle"></span></button>
                                        <button class="btn btn-success save-button" type="button"><span class="fe fe-check-circle"></span></button>
                                      </div>
                                    </div>
                                  </td>

                                  <td><?= $class['teacher_name'] ? htmlspecialchars((string) $class['teacher_name'], ENT_QUOTES, 'UTF-8') : "No teacher"; ?></td>
                                  <td><?= htmlspecialchars((string) $class['section'], ENT_QUOTES, 'UTF-8'); ?> Section</td>

                                  <td>
                                    <?php
                                    // Use COUNT(*) instead of fetching all students
                                    $q = "SELECT COUNT(*) FROM students WHERE class_id = :class_id";
                                    $st = $pdo->prepare($q);
                                    $st->execute([':class_id' => $classId]);
                                    $studentCount = (int) $st->fetchColumn();
                                    echo $studentCount < 1 ? 'Empty' : $studentCount;
                                    ?>
                                  </td>

                                  <td>
                                    <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                      data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                      <span class="text-muted sr-only">Action</span>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                      <a class="dropdown-item edit-action" href="#">Edit</a>
                                      <a class="dropdown-item remove-action" href="#">Remove</a>
                                    </div>
                                  </td>
                                </tr>
                            <?php endforeach ?>
                          </tbody>
                        </table>
                    <?php } ?>
                  </div>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>

      <!-- Assign Class Teacher Modal -->
      <div class="modal fade" id="eventModal" tabindex="-1" role="dialog" aria-labelledby="eventModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="varyModalLabel">Assign Teacher</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>

            <form class="needs-validation assign_class_form">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
              <div class="modal-body p-4">
                <div class="form-row">
                  <div class="form-group col-12">
                    <label for="class">Classes</label>
                    <select id="class" class="form-control select1" required name="class">
                      <?php
                      $query = "SELECT DISTINCT c.id, c.class, s.section
                                FROM classes c
                                INNER JOIN sections s ON c.section_id = s.id
                                WHERE c.status = 1
                                ORDER BY c.class ASC";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $classOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                      if (count($classOptions) === 0) {
                        echo '<option value="" selected disabled>No class added Yet!</option>';
                      } else {
                        echo "<option value=''>Select Class</option>";
                        foreach ($classOptions as $cOpt):
                          $cid = (int) $cOpt['id'];
                          $cname = (string) $cOpt['class'];
                          $sec = (string) $cOpt['section'];
                          echo "<option value='{$cid}'>" . htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') . " - " . htmlspecialchars($sec, ENT_QUOTES, 'UTF-8') . " Section</option>";
                        endforeach;
                      }
                      ?>
                    </select>
                  </div>
                </div>

                <div class="form-row">
                  <div class="form-group col-12">
                    <label for="teacher">Teacher</label>
                    <select id="teacher" class="form-control select2" required name="teacher">
                      <?php
                      $query = "SELECT * FROM staffs";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                      if (count($teachers) === 0) {
                        echo '<option value="" selected disabled>No Teacher added Yet!</option>';
                      } else {
                        echo "<option value=''>Select Teacher</option>";
                        foreach ($teachers as $teacher):
                          $tid = (int) $teacher['id'];
                          $tname = (string) $teacher['first_name'] . ' ' . (string) $teacher['last_name'];
                          $temail = (string) $teacher['email'];
                          echo "<option value='{$tid}'>" . htmlspecialchars($tname, ENT_QUOTES, 'UTF-8') . " - " . htmlspecialchars($temail, ENT_QUOTES, 'UTF-8') . "</option>";
                        endforeach;
                      }
                      ?>
                    </select>
                  </div>
                </div>

                <p class="mb-2">Position</p>
                <div class="form-row">
                  <div class="col-md-6">
                    <div class="custom-control custom-radio">
                      <input type="radio" class="custom-control-input" id="customControlValidation23" name="position" checked required value="1">
                      <label class="custom-control-label" for="customControlValidation23">Class Teacher</label>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="custom-control custom-radio mb-3">
                      <input type="radio" class="custom-control-input" id="customControlValidation34" name="position" required value="2">
                      <label class="custom-control-label" for="customControlValidation34">Asst. Class Teacher</label>
                    </div>
                  </div>
                </div>
              </div>

              <div class="modal-footer d-flex justify-content-between">
                <button type="submit" class="btn mb-2 btn-primary w-100">Assign Class To Teacher</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!--Assign Warning Modal -->
      <div class="modal fade" id="warningModel" tabindex="-1" role="dialog" aria-labelledby="warningModelTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header justify-content-center">
              <h5 class="modal-title text-center" id="warningModelTitle">Class Role Already Assigned</h5>
            </div>
            <div class="modal-body">This Role Is Already Assigned to another teacher, do you want to change teacher assign to this role?</div>
            <div class="modal-footer">
              <button type="button" class="btn mb-2 btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn mb-2 btn-primary" id="force_assign">Change Role</button>
            </div>
          </div>
        </div>
      </div>

      <!-- RemoveConfirmModal -->
      <div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="exampleModalLabel">Confirmation</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">Are you sure you want to delete this class?</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger confirm-remove">Remove</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Notifications modal -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel" aria-hidden="true">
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

      <!-- Menu Modal -->
      <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel" aria-hidden="true">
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
  <script src="../js/daterangepicker.js"></script>
  <script src="../js/jquery.stickOnScroll.js"></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/jquery.dataTables.min.js"></script>
  <script src="../js/dataTables.bootstrap4.min.js"></script>
  <script src="../js/jquery.validate.min.js"></script>

  <script>
    const CSRF_TOKEN = "<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>";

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
      setTimeout(function () { popup.remove(); }, 5000);
    }

    document.addEventListener("DOMContentLoaded", function () {

      // Edit action (fixed: no accumulating listeners)
      document.body.addEventListener('click', function (event) {
        const editLink = event.target.closest('.edit-action');
        if (!editLink) return;

        event.preventDefault();

        const parentTr = editLink.closest('tr');
        const editableField = parentTr.querySelector('.editable-field');
        const spanElement = editableField.querySelector('span');
        const inputGroup = editableField.querySelector('.input-group');
        const inputElement = inputGroup.querySelector('input');
        const classId = editableField.dataset.id;

        // Reset view
        spanElement.style.display = 'none';
        inputGroup.style.display = 'flex';
        inputElement.focus();

        const saveButton = inputGroup.querySelector('.save-button');
        const cancelButton = inputGroup.querySelector('.cancel-button');

        // Prevent stacking
        saveButton.onclick = function () {
          const newName = inputElement.value;

          $.ajax({
            type: 'POST',
            url: 'edit_class.php',
            data: { id: classId, newName: newName, csrf_token: CSRF_TOKEN },
            dataType: 'json',
            success: function (response) {
              if (response.success) {
                displayPopup(response.message, true);
                spanElement.textContent = inputElement.value;
                inputGroup.style.display = 'none';
                spanElement.style.display = 'inline-block';
              } else {
                displayPopup(response.message, false);
              }
            },
            error: function (xhr, status, error) {
              displayPopup('Error occurred during request. ' + status + ': ' + error, false);
            }
          });
        };

        cancelButton.onclick = function () {
          inputGroup.style.display = 'none';
          spanElement.style.display = 'inline-block';
        };
      });

      // Remove action
      document.body.addEventListener('click', function (event) {
        const removeLink = event.target.closest('.remove-action');
        if (!removeLink) return;

        event.preventDefault();
        const parentTr = removeLink.closest('tr');
        const classId = parentTr.dataset.id;

        $('#confirmationModal').modal('show');

        $('.confirm-remove').off('click').on('click', function () {
          $.ajax({
            type: 'POST',
            url: 'remove_class.php',
            data: { id: classId, csrf_token: CSRF_TOKEN },
            dataType: 'json',
            success: function (response) {
              if (response.success) {
                parentTr.remove();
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

      const addClassBtn = $('#addClassBtn');
      const addClassForm = $('#addClassForm');

      addClassBtn.click(function () {
        if (addClassForm.is(':hidden')) {
          addClassForm.slideDown();
          addClassBtn.text('Hide Form');
        } else {
          addClassForm.slideUp();
          addClassBtn.text('Add Class');
        }
      });

      // Add class
      document.querySelectorAll(".add_class_form").forEach(function (form) {
        form.addEventListener("submit", function (event) {
          event.preventDefault();

          $.ajax({
            type: 'POST',
            url: 'add_class.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
              if (response.success) {
                displayPopup(response.message, true);
                setTimeout(function () { location.reload(); }, 2000);
              } else {
                displayPopup(response.message, false);
              }
            },
            error: function () {
              displayPopup('Error occurred during request. Contact Admin', false);
            },
          });
        });
      });

      // Assign class teacher
      document.querySelectorAll(".assign_class_form").forEach(function (form) {
        form.addEventListener("submit", function (event) {
          event.preventDefault();

          $.ajax({
            type: 'POST',
            url: 'assign_class_teacher.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
              $('#eventModal').modal('hide');
              if (response.success) {
                displayPopup(response.message, true);
                setTimeout(function () { location.reload(); }, 2000);
              } else {
                $('#warningModel').modal('show');
              }
            },
            error: function () {
              displayPopup('Error occurred during request. Contact Admin', false);
            },
          });
        });
      });

      document.getElementById("force_assign").addEventListener("click", function () {
        $.ajax({
          type: 'POST',
          url: 'force_assign_class_teacher.php',
          data: $('.assign_class_form').serialize(),
          dataType: 'json',
          beforeSend: function () { $('#warningModel').modal('hide'); },
          success: function (response) {
            if (response.success) {
              displayPopup(response.message, true);
              setTimeout(function () { location.reload(); }, 2000);
            } else {
              displayPopup(response.message, false);
            }
          },
          error: function () {
            displayPopup('Error occurred during request. Contact Admin', false);
          },
        });
      });

    });

    $('#dataTable-1').DataTable({
      autoWidth: true,
      lengthMenu: [[16, 32, 64, -1], [16, 32, 64, "All"]]
    });
  </script>

  <script src="../js/apps.js"></script>
</body>
</html> 
<?php require('../settings.php');
require_once __DIR__ . '/../../includes/admin-permissions.php';
if (!isset($_POST['parent_id']) && isset($_GET['parent_id'])) { $_POST['parent_id'] = (int) $_GET['parent_id']; }
if (!isset($_POST['parent_id'])) { header('Location: parents.php'); exit; }
$parentFlash = $_SESSION['parent_flash'] ?? null;
unset($_SESSION['parent_flash']);
$canEditParent = admin_can($pdo, 'edit_parents'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Parent Profile - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/select2.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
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
                <h2 class="page-title">Parent Profile</h2>
                <?php if (!empty($parentFlash)): ?>
                  <div class="alert alert-info"><?= htmlspecialchars((string) $parentFlash, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-md-12 mb-12 my-3 " id="studentInfoWindow">
              <div class="card profile shadow">
                <div class="card-body my-4">
                  <div class="row align-items-center">

                    <?php
                    // Assuming you have already established a PDO connection named $pdo
                    
                    // Get the admission number from the URL parameter
                    $parent_id = (int) $_POST['parent_id'];

                    // SQL query to fetch student data based on admission number
                    $sql = "SELECT p.*,
                          (SELECT COUNT(*) FROM parent_student WHERE parent_id = p.id AND status = 1) AS num_dependents
                    FROM parents p
                    WHERE p.id = :parent_id";

                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(':parent_id', $parent_id);
                    $stmt->execute();
                    $parent = $stmt->fetch(PDO::FETCH_ASSOC);


                    // Function to display "Nil" if value is empty
                    function displayIfEmpty($value)
                    {
                      return empty($value) ? 'Nil' : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
                    }

                    // Check if student data exists
                    if ($parent) {
                      // Output the student data in the form
                      ?>
                      <?php if ((int) ($parent['status'] ?? 1) !== 1): ?>
                        <div class="col-12"><div class="alert alert-warning">This account is inactive: the parent cannot sign in and is left out of the parents list and of messages.<?= ($canEditParent ? ' Choose Edit Details and set Status to Active to switch it on again.' : '') ?></div></div>
                      <?php endif; ?>
                      <div class="col-12 col-md-4">
                        <div class="row align-items-center">
                          <div class="col-md-7">
                            <h4 class="mb-1 parent-name">
                              <?= displayIfEmpty($parent['firstName'] . ' ' . $parent['lastName']); ?>
                              <p class="mb-4"><span class="badge badge-dark">
                                  <?= displayIfEmpty($parent['occupation']); ?>
                                </span></p>
                            </h4>
                          </div>
                          <div class="col">
                          </div>
                        </div>
                      </div>
                      <div class="col-12 col-md-8 parent-facts">

                        <div class="row mb-4">
                          <div class="col-md-7">
                            <div class="row">
                              <p class="text-muted">First Name: </p>
                              <p class="parent-class">
                                <?= displayIfEmpty($parent['firstName']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Email: </p>
                              <p class="parent-gender">
                                <?= displayIfEmpty($parent['email']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Address: </p>
                              <p class="parent-address">
                                <?= displayIfEmpty($parent['address']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Occupation: </p>
                              <p class="parent-state">
                                <?= displayIfEmpty($parent['occupation']); ?>
                              </p>
                            </div>
                          </div>
                          <div class="col">
                            <div class="row">
                              <p class="text-muted">Last Name: </p>
                              <p class="parent-email">
                                <?= displayIfEmpty($parent['lastName']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Phone Number: </p>
                              <p class="parent-phone">
                                <?= displayIfEmpty($parent['phoneNumber']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">State: </p>
                              <p class="parent-city">
                                <?= displayIfEmpty($parent['state']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Origin: </p>
                              <p class="parent-country">
                                <?= displayIfEmpty($parent['state_of_origin']); ?>
                              </p>
                            </div>
                          </div>
                        </div>
                        <div class="row ">
                          <div class="col-md-4 mb-2">
                            <span class="mb-0">Children: <span id="parent-joined">
                                <?= displayIfEmpty($parent['num_dependents']); ?>
                              </span></span>

                          </div>
                          <div class="row mb-2">
                            <form action="message-parent.php" method="post">
                              <input type="hidden" name="parent_id" value="<?= (int) $parent_id ?>">
                              <button type="submit" class="btn btn-outline-primary">Send Message</button>
                            </form>

                            <?php if ($canEditParent): ?>
                              <a href="edit_parent.php?parent_id=<?= (int) $parent_id ?>" class="btn btn-outline-secondary">Edit Details</a>
                            <?php endif; ?>

                            <form action="link-student.php" method="post">
                              <input type="hidden" name="parent_name"
                                value="<?= htmlspecialchars($parent['firstName'] . ' ' . $parent['lastName'], ENT_QUOTES, 'UTF-8') ?>">
                              <input type="hidden" name="parent_id" value="<?= (int) $parent_id ?>">
                              <button type="submit" class="btn btn-outline-success">Manage Children</button>
                            </form>

                            <!-- <button type="button" class="btn mb-2 btn-outline-danger">Disable</button> -->
                          </div>
                        </div>
                      </div>
                      <?php
                    } else {
                      // If student data not found, display a message
                      echo "Parent data not found.";
                    }
                    ?>

                  </div>
                </div> <!-- / .row- -->
              </div> <!-- / .card-body - -->
              <hr>
              <?php

              try {
                // Prepare SQL statement to fetch parent-student relationships and dependent data with class names
                $sql = "SELECT ps.student_id, s.firstName AS student_first_name, s.lastName AS student_last_name, s.id, ps.parent_id, s.admission_no, c.class, s.photo, s.gender
            FROM parent_student ps
            INNER JOIN students s ON ps.student_id = s.id
            LEFT JOIN classes c ON s.class_id = c.id
            WHERE ps.parent_id = :parent_id AND ps.status = 1";

                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':parent_id', $parent_id);
                $stmt->execute();
                $dependents = $stmt->fetchAll(PDO::FETCH_ASSOC);
              } catch (PDOException $e) {
                // Handle database error
                error_log($e->getMessage());
                die();
              }

              // Display the dependents
              echo '<h2 class="h5" id="task-section">Children</h2>';
              if (!$dependents && $parent) { ?>
                <form action="link-student.php" method="post" class="mb-3"><input type="hidden" name="parent_id" value="<?= (int) $parent_id ?>"><p class="text-muted">No children linked yet, so this parent sees nothing in the parent portal.</p><button type="submit" class="btn btn-outline-primary"><i class="fe fe-link" aria-hidden="true"></i> Link a child</button></form>
              <?php }
              foreach ($dependents as $dependent) {
                //           
                ?>

                <div class="row">
                  <div class="col-12 mb-4">
                    <div class="card shadow mb-3">
                      <div class="card-body py-3">
                        <div class="row align-items-center">
                          <div class="col-auto pr-1">
                            <span class="avatar avatar-sm mt-2">
                              <?php
                              if (empty($dependent['photo'])) {
                                if (strtolower((string) $dependent['gender']) == 'female') { ?>
                                  <img src="../../uploads/student-profiles/2.jpeg" alt="Profile picture"
                                    class="avatar-img rounded-circle">
                                <?php } else { ?>
                                  <img src="../../uploads/student-profiles/1.jpeg" alt="Profile picture"
                                    class="avatar-img rounded-circle">
                                <?php }
                              } else { ?>
                                <img src="../../uploads/student-profiles/<?= htmlspecialchars((string) $dependent['photo'], ENT_QUOTES, 'UTF-8') ?>" alt="Profile picture"
                                  class="avatar-img rounded-circle">
                              <?php } ?>
                            </span>
                            </span>
                          </div>
                          <div class="col pr-0">
                            <strong><?= htmlspecialchars($dependent['student_first_name'] . ' ' . $dependent['student_last_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <p class="small text-muted mb-0"><?= htmlspecialchars((string) ($dependent['class'] ?? 'No class'), ENT_QUOTES, 'UTF-8') ?></p>
                          </div>

                          <div class="col-auto">
                            <button class="btn btn-sm dropdown-toggle more-vertical" type="button" data-toggle="dropdown"
                              aria-haspopup="true" aria-expanded="false">
                              <span class="text-muted sr-only">Action</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-right">
                              <form action="student.php" method="post">
                                <input type="hidden" name="admission_no" value="<?= htmlspecialchars((string) $dependent['admission_no'], ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="dropdown-item">View Student Profile</button>
                              </form>
                              <form class="unlink-form" action="student.php" method="post">
                                <input type="hidden" name="id" value="<?= (int) $dependent['id'] ?>">
                                <input type="hidden" name="parent_id" value="<?= (int) $dependent['parent_id'] ?>">
                                <button type="submit" class="dropdown-item unlink">Unlink Student</button>
                              </form>
                            </div>
                          </div>
                        </div>
                      </div> <!-- / .card-body -->
                    </div> <!-- /.card -->
                  <?php } ?>
                </div> <!-- /.col -->

              </div> <!-- /.row -->


            </div> <!-- / .card- -->

          </div> <!-- / .col- -->

        </div> <!-- .col-12 -->
      </div> <!-- .row -->

  </div> <!-- .container-fluid -->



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

  <!-- Notification Modal -->
  <!-- Assign Warning Modal -->
  <div class="modal fade" id="warningModel" tabindex="-1" role="dialog" aria-labelledby="warningModelTitle"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header justify-content-center">
          <h5 class="modal-title text-center" id="warningModelTitle">Subject Already Assigned</h5>
        </div>
        <div class="modal-body">This Subject Is Already Assigned to another teacher, do you want to change teacher
          assign to this subject?</div>
        <div class="modal-footer">
          <button type="button" class="btn mb-2 btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="button" class="btn mb-2 btn-primary" id="force_assign">Change Role</button>
        </div>
      </div>
    </div>
  </div>
  </main> <!-- main -->

  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/jquery.mask.min.js'></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <script src='../js/jquery.validate.min.js'></script>

  <script>
    document.getElementById('sectionSelect')?.addEventListener('change', function () {
      var sectionSelect = this.value;
      var classSelect = document.getElementById('classSelect');
      var studentSelect = document.getElementById('studentSelect');

      // Clear existing options in the class select field
      classSelect.innerHTML = '<option value="" selected disabled>Select Class</option>';
      studentSelect.innerHTML = '<option value="" selected disabled>Select Student</option>';

      if (sectionSelect !== '') {
        // Make an AJAX request to fetch classes for the selected section
        $.ajax({
          type: 'POST',
          url: 'fetch_classes.php', // Update the URL to your server endpoint
          data: {
            section_id: sectionSelect
          },
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              // Populate the class select field with the retrieved classes
              response.classes.forEach(function (classInfo) {
                var option = document.createElement('option');
                option.value = classInfo.id;
                option.text = classInfo.class;
                classSelect.appendChild(option);
              });
              // Enable the class select field
              classSelect.disabled = false;
            } else {
              // Handle error response
              // console.error('Failed to fetch classes:', response.message);
            }
          },
          error: function (xhr, status, error) {
            // console.error('Error occurred during request:', error);
          }
        });
      } else {
        // Disable the class select field if no section is selected
        classSelect.disabled = true;
        studentSelect.disabled = true;
      }
    });

    document.getElementById('classSelect')?.addEventListener('change', function () {
      var classSelect = this.value;
      var studentSelect = document.getElementById('studentSelect');

      // Clear existing options in the subject select field
      studentSelect.innerHTML = '<option value="" selected disabled>Select Student</option>';

      if (classSelect !== '') {
        // Make an AJAX request to fetch students for the selected class
        $.ajax({
          type: 'POST',
          url: 'fetch_students.php', // Update the URL to your server endpoint
          data: {
            class_id: classSelect
          },
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              // Populate the student select field with the retrieved students
              response.students.forEach(function (student) {
                var option = document.createElement('option');
                option.value = student.id;
                option.text = student.firstName + " " + student.lastName;
                studentSelect.appendChild(option);
              });
              // Enable the student select field
              studentSelect.disabled = false;
            } else {
              // Handle error response
              // console.error('Failed to fetch students:', response.message);
            }
          },
          error: function (xhr, status, error) {
            // console.error('Error occurred during request:', error);
          }
        });
      } else {
        // Disable the student select field if no class is selected
        studentSelect.disabled = true;
      }
    });
  </script>
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const removeButtons = document.querySelectorAll('.unlink');



      removeButtons.forEach(function (button) {
        button.addEventListener('click', function (event) {
          console.log('clicked');
          event.preventDefault();
          const parentCard = event.target.closest('.card');
          const unlinkData = $(event.target.closest('form')).serialize();

          // Show confirmation modal
          $('#confirmationModal').modal('show');

          // Add click event listener to the confirmation button
          $('.confirm-remove').off('click').on('click', function () {
            // Send AJAX request to remove the subject
            $.ajax({
              type: 'POST',
              url: 'unlink-student.php',
              data: unlinkData,
              dataType: 'json',
              success: function (response) {
                if (response.success) {
                  // Remove the row from the table
                  parentCard.remove();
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

    });
  </script>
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




    // Add class form js
    document.querySelectorAll(".add_subject_form").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();

        $.ajax({
          type: 'POST',
          url: 'add_subject.php',
          data: $(this).serialize(),
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              displayPopup(response.message, true);
              // Refresh the page after 2 seconds
              setTimeout(function () {
                location.reload();
              }, 2000);
            } else {
              displayPopup(response.message, false);
            }

          },
          error: function (error, xhr) {
            displayPopup('Error occurred during request. Contact Admin', false);
          },
        });
      });
    });


    // Assign Class Teacher js
    document.querySelectorAll(".assign_subject_form").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();

        $.ajax({
          type: 'POST',
          url: 'assign_subject_form.php',
          data: $(this).serialize(),
          dataType: 'json',
          success: function (response) {
            $('#assignTeacher').modal('hide');
            if (response.success) {
              displayPopup(response.message, true);
              // Refresh the page after 2 seconds
              setTimeout(function () {
                location.reload();
              }, 2000);
            } else {
              $('#warningModel').modal('show');
            }
          },
          error: function (error, xhr) {
            displayPopup('Error occurred during request. Contact Admin', false);
          },
        });
      });
    });


    document.getElementById("force_assign")?.addEventListener("click", function () {
      $.ajax({
        type: 'POST',
        url: 'force_assign_subject_teacher.php',
        data: $('.assign_subject_form').serialize(),
        dataType: 'json',
        beforeSend: function () {
          $('#warningModel').modal('hide');
        },
        success: function (response) {
          if (response.success) {
            displayPopup(response.message, true);
            // Refresh the page after 2 seconds
            setTimeout(function () {
              location.reload();
            }, 2000);
          } else {
            displayPopup(response.message, false);
          }
        },
        error: function (xhr, status, error) {
          displayPopup('Error occurred during request. Contact Admin', false);
          // console.error('Error:', error); // Log the error to the console for debugging
        },
      });
    });


    document.querySelectorAll(".student-info-form").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();

        var studentInfoWindow = document.getElementById('studentInfoWindow');

        $.ajax({
          type: 'POST',
          url: 'get_student_info.php',
          data: $(this).serialize(),
          dataType: 'json',
          beforeSend: function () {
            // $('#warningModel').modal('hide');
          },
          // Update student info window with received data
          success: function (response) {
            if (response.success) {
              // Display student information
              var student = response.student;
              document.getElementById('studentName').innerText = student.firstName + ' ' + student.lastName;
              document.getElementById('student-joined').innerText = student.join_date;
              document.getElementById('studentReg').innerText = student.admission_no;
              document.getElementById('studentGender').innerText = student.gender;
              document.getElementById('studentDOB').innerText = student.dob;
              document.getElementById('studentClass').innerText = student.class;
              document.getElementById('studentAddress').innerText = student.address;
              // document.getElementById('studentParentPhone').innerText = student.parent_phone;

              // Show the student info window
              studentInfoWindow.style.display = 'block';
            } else {
              displayPopup(response.message, false);
            }

          },
          error: function (xhr, status, error) {
            studentInfoWindow.style.display = 'block';
            displayPopup('Error occurred during request. Contact Admin', false);
            // console.error('Error:', error); // Log the error to the console for debugging
          },
        });
      });
    });
  </script>
  <script>
    $('.select2').select2({
      theme: 'bootstrap4',
    });
    $('.select2-multi').select2({
      multiple: true,
      theme: 'bootstrap4',
    });
    $('.drgpicker').daterangepicker({
      singleDatePicker: true,
      timePicker: false,
      showDropdowns: true,
      locale: {
        format: 'MM/DD/YYYY'
      }
    });
    $('.time-input').timepicker({
      'scrollDefault': 'now',
      'zindex': '9999' /* fix modal open */
    });
    /** date range picker */
    if ($('.datetimes').length) {
      $('.datetimes').daterangepicker({
        timePicker: true,
        startDate: moment().startOf('hour'),
        endDate: moment().startOf('hour').add(32, 'hour'),
        locale: {
          format: 'M/DD hh:mm A'
        }
      });
    }
    var start = moment().subtract(29, 'days');
    var end = moment();

    function cb(start, end) {
      $('#reportrange span').html(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'));
    }
    $('#reportrange').daterangepicker({
      startDate: start,
      endDate: end,
      ranges: {
        'Today': [moment(), moment()],
        'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
        'Last 7 Days': [moment().subtract(6, 'days'), moment()],
        'Last 30 Days': [moment().subtract(29, 'days'), moment()],
        'This Month': [moment().startOf('month'), moment().endOf('month')],
        'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
      }
    }, cb);
    cb(start, end);
    $('.input-placeholder').mask("00/00/0000", {
      placeholder: "__/__/____"
    });
    $('.input-zip').mask('00000-000', {
      placeholder: "____-___"
    });
    $('.input-money').mask("#.##0,00", {
      reverse: true
    });
    $('.input-phoneus').mask('(000) 000-0000');
    $('.input-mixed').mask('AAA 000-S0S');
    $('.input-ip').mask('0ZZ.0ZZ.0ZZ.0ZZ', {
      translation: {
        'Z': {
          pattern: /[0-9]/,
          optional: true
        }
      },
      placeholder: "___.___.___.___"
    });
    // editor
    var editor = document.getElementById('editor');
    if (editor) {
      var toolbarOptions = [
        [{
          'font': []
        }],
        [{
          'header': [1, 2, 3, 4, 5, 6, false]
        }],
        ['bold', 'italic', 'underline', 'strike'],
        ['blockquote', 'code-block'],
        [{
          'header': 1
        },
        {
          'header': 2
        }
        ],
        [{
          'list': 'ordered'
        },
        {
          'list': 'bullet'
        }
        ],
        [{
          'script': 'sub'
        },
        {
          'script': 'super'
        }
        ],
        [{
          'indent': '-1'
        },
        {
          'indent': '+1'
        }
        ], // outdent/indent
        [{
          'direction': 'rtl'
        }], // text direction
        [{
          'color': []
        },
        {
          'background': []
        }
        ], // dropdown with defaults from theme
        [{
          'align': []
        }],
        ['clean'] // remove formatting button
      ];
      var quill = new Quill(editor, {
        modules: {
          toolbar: toolbarOptions
        },
        theme: 'snow'
      });
    }
    // Example starter JavaScript for disabling form submissions if there are invalid fields
    (function () {
      'use strict';
      window.addEventListener('load', function () {
        // Fetch all the forms we want to apply custom Bootstrap validation styles to
        var forms = document.getElementsByClassName('needs-validation');
        // Loop over them and prevent submission
        var validation = Array.prototype.filter.call(forms, function (form) {
          form.addEventListener('submit', function (event) {
            if (form.checkValidity() === false) {
              event.preventDefault();
              event.stopPropagation();
            }
            form.classList.add('was-validated');
          }, false);
        });
      }, false);
    })();
  </script>
  <script>
    $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>
  <script src="../js/apps.js"></script>
</body>

</html>
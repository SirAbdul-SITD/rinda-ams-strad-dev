<?php require('../settings.php');

// From a list (posted) or from a link or the search box (?admission_no=)
$admission_no = $_POST['admission_no'] ?? $_GET['admission_no'] ?? '';
if (!is_string($admission_no) || $admission_no === '') {
  header("Location: students.php");
  exit;
}

// A teacher opens the profiles of the pupils they teach: class teacher of the pupil's class
// (first or second), or teaching a subject in it. Anyone else gets the same page as a wrong number.
require_once __DIR__ . '/../assessments/staff-scope.php';
$ownPupil = $pdo->prepare('SELECT id, class_id, `2ndClass_id` AS second_class_id FROM students WHERE admission_no = ?');
$ownPupil->execute([$admission_no]);
$myClasses = staff_class_ids($pdo, $user_id);
$pupil_id = 0;
foreach ($ownPupil->fetchAll(PDO::FETCH_ASSOC) as $r) {
  if (in_array((int) $r['class_id'], $myClasses, true) || in_array((int) $r['second_class_id'], $myClasses, true)) {
    $pupil_id = (int) $r['id'];
    break;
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
  <title>Student Profile - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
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
                <h2 class="page-title">Student Profile</h2>
              </div>
            </div>

            <div class="col-md-12 mb-12 my-3 " id="studentInfoWindow">
              <div class="card profile shadow">
                <div class="card-body my-4">
                  <?php
                  // Assuming you have already established a PDO connection named $pdo
                  


                  // SQL query to fetch student data based on admission number
                  $sql = "SELECT s.*, c.class FROM students s INNER JOIN classes c ON s.class_id = c.id WHERE s.id = :pupil_id";

                  $stmt = $pdo->prepare($sql);
                  $stmt->bindParam(':pupil_id', $pupil_id, PDO::PARAM_INT);
                  $stmt->execute();
                  $student = $stmt->fetch(PDO::FETCH_ASSOC);

                  // Function to display "Nil" if value is empty
                  function displayIfEmpty($value)
                  {
                    return empty($value) ? 'Nil' : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
                  }

                  // Check if student data exists
                  if ($student) {



                    function getSessionName($sessionId)
                    {
                      global $pdo;
                      $query = "SELECT session FROM sessions WHERE id = :sessionId";
                      $stmt = $pdo->prepare($query);
                      $stmt->bindParam(':sessionId', $sessionId, PDO::PARAM_INT);
                      $stmt->execute();
                      $result = $stmt->fetch(PDO::FETCH_ASSOC);
                      // Some pages saved the year itself ("2025/2026"), not its id.
                        if (preg_match('#^\d{4}/\d{4}$#', trim((string) $sessionId))) {
                          return trim((string) $sessionId);
                        }
                        return ($result) ? $result['session'] : "Unknown Session";
                    }



                    function getTermName($term)
                    {
                      switch ($term) {
                        case 1:
                          return "First Term";
                          break;
                        case 2:
                          return "Second Term";
                          break;
                        case 3:
                          return "Third Term";
                          break;
                        default:
                          return "Unknown Term";
                      }
                    }
                    // Output the student data in the form
                    ?>
                    <div class="row align-items-center">
                      <div class="col-md-3 text-center mb-5">
                        <span class="avatar avatar-xl mb-2">
                          <?php
                          if ($student['photo'] == null) {
                            if ($student['gender'] == 'female') { ?>
                              <img src="../../uploads/student-profiles/2.jpeg" alt="Profile picture"
                                class="avatar-img rounded-circle">
                            <?php } else { ?>
                              <img src="../../uploads/student-profiles/1.jpeg" alt="Profile picture"
                                class="avatar-img rounded-circle">
                            <?php }
                          } else { ?>
                            <img src="../../uploads/student-profiles/<?= htmlspecialchars((string) $student['photo'], ENT_QUOTES, 'UTF-8') ?>"
                              alt="Profile picture" class="avatar-img rounded-circle">
                          <?php } ?>
                        </span>
                        <div class="col-12">
                          <h5 class="mt-3 student-name">
                            <?= htmlspecialchars($student['firstName'] . ' ' . $student['lastName'], ENT_QUOTES, 'UTF-8'); ?>
                          </h5>
                          <p class="mt-3"><span class="badge badge-dark student-grade">
                              <?= htmlspecialchars((string) $student['admission_no'], ENT_QUOTES, 'UTF-8'); ?>
                            </span></p>

                        </div>
                      </div>

                      <div class="col">

                        <div class="row mb-4">
                          <div class="col-md-7">
                            <div class="row">
                              <p class="text-muted">Class: </p>
                              <p class="student-class">
                                <?= displayIfEmpty($student['class']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Gender: </p>
                              <p class="student-gender">
                                <?= displayIfEmpty($student['gender']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Date of Birth: </p>
                              <p class="student-dob">
                                <?= displayIfEmpty($student['dob']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Religion: </p>
                              <p class="student-religion">
                                <?= displayIfEmpty($student['religion']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Blood Group: </p>
                              <p class="student-blood-group">
                                <?= displayIfEmpty($student['bloodGroup']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Height: </p>
                              <p class="student-height">
                                <?= displayIfEmpty($student['height']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Weight: </p>
                              <p class="student-weight">
                                <?= displayIfEmpty($student['weight']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Disorder: </p>
                              <p class="student-disorder">
                                <?= displayIfEmpty($student['disorder']); ?>
                              </p>
                            </div>
                          </div>
                          <div class="col">
                            <div class="row">
                              <p class="text-muted">Email: </p>
                              <p class="student-email">
                                <?= displayIfEmpty($student['email']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Phone Number: </p>
                              <p class="student-phone">
                                <?= displayIfEmpty($student['phoneNumber']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Admitted Term: </p>
                              <p class="student-admitted-term">
                                <?= displayIfEmpty(getTermName($student['term'])); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Admitted Session: </p>
                              <p class="student-admitted-session">
                                <?= displayIfEmpty(getSessionName($student['session'])); ?>
                              </p>
                            </div>

                            <div class="row">
                              <p class="text-muted">Address: </p>
                              <p class="student-address">
                                <?= displayIfEmpty($student['address']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">City: </p>
                              <p class="student-city">
                                <?= displayIfEmpty($student['city']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">State: </p>
                              <p class="student-state">
                                <?= displayIfEmpty($student['state']); ?>
                              </p>
                            </div>
                            <div class="row">
                              <p class="text-muted">Country: </p>
                              <p class="student-country">
                                <?= displayIfEmpty($student['country']); ?>
                              </p>
                            </div>
                          </div>
                        </div>

                        <div class="row mb-2">
                          <span class=" mb-0 ">Admission Date <span id="student-joined">
                              <?= displayIfEmpty($student['join_date']); ?>
                            </span></span>
                        </div>
                        <div class="row mb-2">
                          <form class="m-1" action="manage_parents.php" method="post">
                            <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                            <button type="submit" class="btn mb-2 btn-outline-success">View Parents</button>
                          </form>
                        </div>

                        <?php
                        // Changing the photo: only for a pupil in a class this teacher is class
                        // teacher of or teaches a subject in (upload.php checks photo_id).
                        require_once __DIR__ . '/../assessments/staff-scope.php';
                        $canChangePhoto = staff_teaches_class($pdo, $user_id, $student['class_id'])
                          || staff_teaches_class($pdo, $user_id, $student['2ndClass_id'] ?? 0);
                        ?>
                        <?php if ($canChangePhoto): ?>
                        <div class="row mb-2">

                          <button type="submit" class="btn mb-2 btn-outline-success" data-toggle="modal"
                            data-target="#uploadModal">Change Profile Photo</button>

                        </div>
                        <?php endif; ?>

                      </div>

                      <?php
                      if ($canChangePhoto) {
                        $_SESSION['photo_id'] = $student['id'];
                      } else {
                        unset($_SESSION['photo_id']);
                      }
                      ?>
                    </div>
                  </div> <!-- / .row- -->
                </div> <!-- / .card-body - -->

                <!-- RemoveConfirmModal -->
                <div class="modal fade" id="uploadModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
                  aria-hidden="true">
                  <div class="modal-dialog" role="document">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">Upload Profile Photo</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                          <span aria-hidden="true">&times;</span>
                        </button>
                      </div>
                      <div class="modal-body">
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="student_photo">Update profile picture, The last upload will override the previous
                              once
                            </label>
                            <div id="my-dropzone" class="dropzone">

                              <div class="dz-message needsclick">
                                <div class="circle circle-lg bg-primary">
                                  <i class="fe fe-upload fe-24 text-white"></i>
                                </div>
                                <h5 class="text-muted mt-4">Drop file here or click to upload</h5>
                              </div>

                              <div class="d-none" id="uploadPreviewTemplate">
                                <div class="card mt-1 mb-0 shadow-none border">
                                  <div class="p-2">
                                    <div class="row align-items-center">
                                      <div class="col-auto" style="border-radius: 10%;">
                                        <img data-dz-thumbnail src="#" class="avatar-sm rounded bg-light" alt="">
                                      </div>
                                      <div class="col pl-0">
                                        <a href="javascript:void(0);" class="text-muted font-weight-bold"
                                          data-dz-name></a>
                                        <p class="mb-0" data-dz-size></p>
                                      </div>
                                      <div class="col-auto">

                                        Button
                                        <a href="" class="btn btn-link btn-lg text-muted" data-dz-remove>
                                          <i class="dripicons-cross"></i>
                                        </a>
                                      </div>
                                    </div>
                                  </div>
                                </div>
                              </div>
                            </div>

                          </div>
                        </div>
                      </div>
                      <div class="modal-footer col-12">
                        <form action="" method="post" class=" col-12">
                          <input type="hidden" name="admission_no" value="<?= htmlspecialchars((string) $admission_no, ENT_QUOTES, 'UTF-8') ?>">
                          <button type="submit" class="btn btn-success w-100">Refresh </button>
                        </form>
                      </div>
                    </div>
                  </div>
                </div>


                <?php
                  } else {
                    // If student data not found, display a message
                    echo "Student data not found.";
                  }
                  ?>
            </div> <!-- / .card- -->
          </div> <!-- / .col- -->

        </div> <!-- .col-12 -->
      </div> <!-- .row -->
  </div> <!-- .container-fluid -->




  <!-- Notification Modal -->

  <!-- Menu Modal -->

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
  <script src='../js/dropzone.min.js'></script>
  <script src='../../includes/js/photo-dropzone.js'></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script src='../js/jquery.validate.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/jquery.mask.min.js'></script>
  <script>
    Dropzone.autoDiscover = false; // Disable auto initialization

    $(document).ready(function () {
      // Initialize Dropzone on the specific element
      // Photo upload (iPhone HEIC photos are converted to JPG)
      rindaPhotoDropzone('#my-dropzone', {
        photo: '.avatar-xl img',
        params: {
          csrf_token: <?= json_encode($_SESSION['csrf_token'] ?? '') ?>,
          student_id: <?= json_encode((int) ($student['id'] ?? 0)) ?>
        }
      });
    });
  </script>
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
      const editButtons = document.querySelectorAll('.edit-action');
      const removeButtons = document.querySelectorAll('.remove-action');

      editButtons.forEach(function (button) {
        button.addEventListener('click', function (event) {
          event.preventDefault();
          const parentTr = event.target.closest('tr');
          const editableField = parentTr.querySelector('.editable-field');
          const spanElement = editableField.querySelector('span');
          const inputGroup = editableField.querySelector('.input-group');
          const subjectId = editableField.dataset.id; // Get the subject ID

          // Show input field and hide span
          spanElement.style.display = 'none';
          inputGroup.style.display = 'flex';
          const inputElement = inputGroup.querySelector('input');
          inputElement.focus();

          // Save button
          const saveButton = inputGroup.querySelector('.save-button');
          saveButton.addEventListener('click', function () {
            const newName = inputElement.value;

            $.ajax({
              type: 'POST',
              url: 'edit_subject.php',
              data: {
                id: subjectId,
                newName: newName
              }, // Pass subject ID and new name
              dataType: 'json',
              success: function (response) {
                if (response.success) {
                  displayPopup(response.message, true);
                  // Update text with input value
                  spanElement.textContent = inputElement.value;

                  // Hide input field and show span
                  inputGroup.style.display = 'none';
                  spanElement.style.display = 'inline-block';
                } else {
                  displayPopup(response.message, false);
                }
              },
              error: function (error, xhr) {
                displayPopup('Error occurred during request. Contact Admin', false);
              },
            });
          });

          // Cancel button
          const cancelButton = inputGroup.querySelector('.cancel-button');
          cancelButton.addEventListener('click', function () {
            // Hide input field and show span without changing the text
            inputGroup.style.display = 'none';
            spanElement.style.display = 'inline-block';
          });
        });
      });


      removeButtons.forEach(function (button) {
        button.addEventListener('click', function (event) {
          event.preventDefault();
          const parentTr = event.target.closest('tr');
          const subjectId = parentTr.dataset.id;

          // Show confirmation modal
          $('#confirmationModal').modal('show');

          // Add click event listener to the confirmation button
          $('.confirm-remove').off('click').on('click', function () {
            // Send AJAX request to remove the subject
            $.ajax({
              type: 'POST',
              url: 'remove_subject.php',
              data: {
                id: subjectId
              },
              dataType: 'json',
              success: function (response) {
                if (response.success) {
                  // Remove the row from the table
                  parentTr.remove();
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


    document.getElementById("force_assign").addEventListener("click", function () {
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
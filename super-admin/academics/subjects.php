<?php require('../settings.php');
require_once __DIR__ . '/../../includes/subject-teacher.php'; require_once __DIR__ . '/../../includes/class-list.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>All Subjects - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/select2.css">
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
                <h2 class="page-title">Subjects</h2>
              </div>
              <div class="col-auto">
                <button type="button" class="btn btn-primary" data-toggle="modal"
                  data-target="#assignTeacher">Assign</button>
                <button type="button" class="btn btn-success" id="addSubjectBtn">Add Subject</button>
                <a class="btn btn-secondary" href="bulk-subjects.php">Many classes</a>
              </div>
            </div>
            <?php require_once __DIR__ . '/../../includes/setup-guide.php'; echo setup_first($pdo, 'classes'); ?>




            <div class="row my-4">
              <!-- Add New Subject -->
              <div class="col-md-12 mb-2" id="addSubjectForm" style="display: none;">
                <div class="card shadow">
                  <div class="card-body">
                    <strong>Add New Subject</strong>

                    <form class="needs-validation add_subject_form" novalidate>
                      <div class="form-group">
                        <input type="text" class="form-control" id="subjectName" name="subject"
                          placeholder="Subject Title" required>
                        <div class="valid-feedback">Looks good!</div>
                      </div>
                      <div class="form-group">
                        <label for="classSelect">Select Class</label>
                        <select id="classSelect" class="form-control" name="class" required>
                          <?php
                          $query = "SELECT c.*, s.id AS section_id, s.section FROM classes c INNER JOIN sections s ON c.section_id = s.id WHERE c.status = 1 ORDER BY " . class_order_sql();
                          $stmt = $pdo->prepare($query);
                          $stmt->execute();
                          $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                          if (count($classes) === 0) {
                            echo '<option value="" disabled>No class added yet!</option>';
                          } else {
                            echo '<option value="" selected disabled>Select Class</option>';
                            foreach ($classes as $class) {
                              $classId = (int) $class['id'];
                              $className = htmlspecialchars((string) $class['class'], ENT_QUOTES, 'UTF-8');
                              $classSection = htmlspecialchars((string) $class['section'], ENT_QUOTES, 'UTF-8');
                              echo "<option value='$classId'>$className - $classSection Section</option>";
                            }
                          }
                          ?>

                        </select>
                      </div>
                      <button type="submit" class="btn mb-2 btn-success w-100">Add Subject<span
                          class="fe fe-chevron-right fe-16 ml-2"></span></button>
                    </form>
                  </div>
                </div>
              </div>


              <!-- Small table -->
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <?php
                    require_once __DIR__ . '/../../includes/list-page.php';
                    $teacher = subject_teacher_names_sql('s');
                    $subjects = list_page($pdo, [
                      'select' => "s.*, c.class, $teacher AS teacher_name",
                      'from' => 'subjects s INNER JOIN classes c ON s.class_id = c.id WHERE s.status = 1 AND c.status = 1',
                      'order' => ['c.section_id + 0 ASC', 'c.class ASC', 'c.id ASC', 's.subject ASC', 's.id ASC'],
                      'cols' => [1 => 's.subject', 2 => 'c.class', 3 => "COALESCE($teacher, 'No teacher')"],
                      'class' => ['at' => 2],
                    ]);


                    if (count($subjects) === 0) {
                      echo '<p class="text-center text-muted py-3 mb-0">No subjects yet.</p>';
                    } else {
                      ?>
                      <!-- table -->
                      <table class="table datatables" id="dataTable-1">
                        <thead>
                          <tr>
                            <th>#</th>
                            <th>Subject</th>
                            <th>Class</th>
                            <th>Assigned to</th>
                            <th>Action</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php
                          foreach ($subjects as $index => $subject): ?>
                            <tr data-id="<?= (int) $subject['id']; ?>">
                              <td>
                                <?= $index + 1; ?>
                              </td>
                              <td class="editable-field" data-field="subject" data-id="<?= (int) $subject['id']; ?>">
                                <span>
                                  <?= htmlspecialchars((string) $subject['subject'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <div class="input-group" style="display: none;">
                                  <input type="text" class="form-control" value="<?= htmlspecialchars((string) $subject['subject'], ENT_QUOTES, 'UTF-8'); ?>">
                                  <div class="input-group-append">
                                    <button class="btn btn-danger cancel-button" type="button"><span
                                        class="fe fe-x-circle "></span></button>
                                    <button class="btn btn-success save-button" type="button"><span
                                        class="fe fe-check-circle "></span></button>
                                  </div>
                                </div>
                              </td>
                              <td>
                                <?= htmlspecialchars((string) $subject['class'], ENT_QUOTES, 'UTF-8'); ?>
                              </td>
                              <td>
                                <?= $subject['teacher_name'] ? htmlspecialchars((string) $subject['teacher_name'], ENT_QUOTES, 'UTF-8') : "No teacher"; ?>

                              </td>
                              <td>
                                <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                  data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                  <span class="text-muted sr-only">Action</span>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right">
                                  <a class="dropdown-item edit-action" href="#">Edit</a>
                                  <a class="dropdown-item remove-action" href="#">Remove</a>
                                  <?php if (!empty($subject['teacher_name'])): ?><a class="dropdown-item remove-subject-teacher" data-name="<?= htmlspecialchars((string) $subject['teacher_name'], ENT_QUOTES, 'UTF-8') ?>" href="#">Remove teacher</a><?php endif; ?>
                                </div>
                              </td>
                            </tr>
                          <?php endforeach ?>
                        </tbody>
                      </table><?= list_page_end() ?>
                    <?php } ?>
                  </div>


                </div>
              </div> <!-- simple table -->



            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->


      <!-- Assign Modal -->
      <div class="modal fade" id="assignTeacher" tabindex="-1" role="dialog" aria-labelledby="assignTeacherLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="varyModalLabel">Assign Subject Teacher</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <form class="needs-validation assign_subject_form">
              <div class="modal-body p-4">

                <div class="form-row">
                  <div class="form-group col-12">
                    <label for="class">Subjects</label>
                    <select id="class" class="form-control select1" required name="subject">
                      <?php
                      $query = "
                          SELECT s.id, s.subject, c.class 
                          FROM subjects s 
                          INNER JOIN classes c ON s.class_id = c.id 
                          WHERE s.status = 1 AND c.status = 1 
                          ORDER BY s.subject ASC, " . class_order_sql();
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

                      if (count($subjects) === 0) {
                        echo '<option value="" selected disabled>No subject added Yet!</option>';
                      } else {
                        echo "<option value=''>Select Subject</option>";
                        foreach ($subjects as $subject) {
                          $x = htmlspecialchars($subject['id']);
                          $y = htmlspecialchars($subject['subject']);
                          $z = htmlspecialchars($subject['class']);
                          echo "<option value='$x'>$y - $z</option>";
                        }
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
                      $query = "SELECT * FROM staffs WHERE status = 1 ORDER BY `staffs`.`first_name` ASC";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      if (count($teachers) === 0) {
                        echo '<option value="" selected disabled>No Teacher added Yet!</option>';
                      } else {
                        echo "<option value=''>Select Teacher</option>";
                        require_once __DIR__ . '/../../includes/teacher-pick.php';
                        echo teacher_options_email($pdo, $teachers);
                      }
                      ?>
                    </select>
                  </div>
                </div>


              </div>
              <div class="modal-footer d-flex justify-content-between">
                <button type="submit" class="btn mb-2 btn-primary w-100">Assign Subject To Teacher</button>
              </div>
            </form>


          </div>
        </div>
      </div> <!-- new event modal -->

      <!--Assign Warning Modal -->
      <div class="modal fade" id="warningModel" tabindex="-1" role="dialog" aria-labelledby="warningModelTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header justify-content-center">
              <h5 class="modal-title text-center" id="warningModelTitle">Change the teacher?</h5>
            </div>
            <div class="modal-body">Another teacher has this already. Change it to the teacher you chose?</div>
            <div class="modal-footer">
              <button type="button" class="btn mb-2 btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn mb-2 btn-primary" id="force_assign">Change teacher</button>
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
              Are you sure you want to remove this subject?
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger confirm-remove">Remove</button>
            </div>
          </div>
        </div>
      </div>


      <!-- Notification Modal -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>

      <!-- Menu Modal -->

    </main> <!-- main -->

  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
<?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/select2.min.js"></script>
    <script src="../js/jquery.timepicker.js"></script>
    <script src="../js/jquery.mask.min.js"></script>
    <script src="../js/quill.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script src='../js/jquery.validate.min.js'></script>

  <script>
    //Function to display a popup message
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
              }, response.back ? 5000 : 2000);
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


    // Remove the subject's teacher (marks and past results are not touched)
    document.body.addEventListener('click', function (event) {
      const link = event.target.closest('.remove-subject-teacher');
      if (!link) return;
      event.preventDefault();
      const subjectId = link.closest('tr').dataset.id;
      if (!confirm('Remove ' + link.dataset.name + ' as teacher of this subject?')) return;
      $.ajax({
        type: 'POST',
        url: 'remove_subject_teacher.php',
        data: { subject: subjectId },
        dataType: 'json',
        success: function (response) {
          displayPopup(response.message, !!response.success);
          if (response.success) setTimeout(function () { location.reload(); }, 1500);
        },
        error: function (xhr) {
          const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Error occurred during request. Contact Admin';
          displayPopup(msg, false);
        },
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
            } else if (response.invalid) {
              displayPopup(response.message, false);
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
  </script>
  <script>
    document.addEventListener("DOMContentLoaded", function () {

      const addSubjectBtn = $('#addSubjectBtn');
      const addSubjectForm = $('#addSubjectForm');

      addSubjectBtn.click(function () {
        if (addSubjectForm.is(':hidden')) {
          // Show the add subject form
          addSubjectForm.slideDown();
          addSubjectBtn.text('Hide Form'); // Change button text to 'Hide Form'
        } else {
          // Hide the add subject form
          addSubjectForm.slideUp();
          addSubjectBtn.text('Add Subject'); // Change button text back to 'Add Subject'
        }
      });

      // Event delegation for edit action
      document.body.addEventListener('click', function (event) {
        const editLink = event.target.closest('.edit-action');
        if (editLink) {
          event.preventDefault();
          const parentTr = editLink.closest('tr');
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
          // onclick (not addEventListener) so repeated Edit clicks don't stack duplicate saves
          saveButton.onclick = function () {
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
          };

          // Cancel button
          const cancelButton = inputGroup.querySelector('.cancel-button');
          cancelButton.onclick = function () {
            // Hide input field and show span without changing the text
            inputGroup.style.display = 'none';
            spanElement.style.display = 'inline-block';
          };
        }
      });

      // Event delegation for remove action
      let opening = false; // the question names one subject: a second press while it is on its way must not change which one is removed
      document.body.addEventListener('click', function (event) {
        const removeLink = event.target.closest('.remove-action');
        if (removeLink) {
          event.preventDefault();
          if (opening) return;
          opening = true;
          const parentTr = removeLink.closest('tr');
          const subjectId = parentTr.dataset.id;

          // Show confirmation modal, with the name of the subject and what is kept under it
          $.getJSON('remove_subject.php', { id: subjectId }).done(function (r) {
            if (!r.success) { displayPopup(r.message, false); return; }
            $('#confirmationModal .modal-body').text(r.message);
            $('#confirmationModal').modal('show');
          }).fail(function () { displayPopup('Could not open the subject. Please try again.', false); }).always(function () { opening = false; });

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
        }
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
<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>My Classes - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <script src="../js/jquery.min.js"></script>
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
                <h2 class="page-title">My Classes</h2>
              </div>

            </div>



            <?php require_once __DIR__ . '/../../includes/classroom-ui.php'; echo cr_ui_staff_cards($pdo, (int) $user_id); ?>
            <div class="row my-4">

              <!-- Small table -->
              <div class="col-md-12 ">
                <div class="card shadow">
                  <div class="card-body">

                    <?php
                    $sql = "SELECT DISTINCT c.*, s.section, a.teacher_id, c.id AS class_id
                    FROM classes c
                    INNER JOIN sections s ON c.section_id = s.id LEFT JOIN assigned_classes a ON c.id = a.class_id
                    WHERE c.status = 1 AND a.teacher_id = :user
                    ORDER BY c.section_id + 0, c.class";

                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(':user', $user_id);
                    $stmt->execute();
                    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if (count($classes) === 0) {
                      echo ui_empty('You are not a class teacher yet', 'Your classes show here once the school office adds you to them.', 'home');
                    } else {
                      ?>

                      <!-- table -->
                      <table class="table datatables" id="dataTable-1">
                        <thead>
                          <tr>
                            <th>#</th>
                            <th>Class</th>
                            <th>Section</th>
                            <th>Students</th>
                            <th>Action</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php
                          foreach ($classes as $index => $class): ?>
                            <tr data-id="<?= $class['id']; ?>">
                              <td>
                                <?= $index + 1; ?>
                              </td>
                              <td>
                                <?= htmlspecialchars((string) $class['class'], ENT_QUOTES, 'UTF-8') ?>
                              </td>
                              <td>
                                <?= htmlspecialchars((string) $class['section'], ENT_QUOTES, 'UTF-8') ?> Section
                              </td>
                              <td>
                                <?php
                                $class_id = $class['id'];
                                // Active pupils, by main or second (Islamiyyah) class: the same pupils the class list shows.
                                $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?)");
                                $stmt->execute([$class_id, $class_id]);
                                $studentCount = (int) $stmt->fetchColumn();
                                echo $studentCount < 1 ? 'Empty' : $studentCount;
                                ?>
                              </td>
                              <td>
                                <div class="btn-row">
                                  <form action="students.php" method="POST" class="flex-fill">
                                    <input type="hidden" name="class_id" value="<?= $class['id']; ?>">
                                    <button type="submit" class="btn w-100 btn-primary">View students</button>
                                  </form>
                                  <a class="btn btn-secondary flex-fill" href="message-class.php?class_id=<?= (int) $class['id'] ?>">Message parents</a>
                                </div>
                              </td>
                            </tr>
                          <?php endforeach ?>
                        </tbody>
                      </table>

                    <?php } ?>
                  </div>
                </div>
              </div> <!-- simple table -->


            </div> <!-- end desktop section -->

          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->


      <!-- Menu Modal -->


    </main> <!-- main -->

  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script src='../js/jquery.validate.min.js'></script>


  <!-- Edit and remove actions -->
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      // Event delegation for edit action
      document.body.addEventListener('click', function (event) {
        if (event.target.classList.contains('edit-action')) {
          event.preventDefault();
          const parentTr = event.target.closest('tr');
          const editableField = parentTr.querySelector('.editable-field');
          const spanElement = editableField.querySelector('span');
          const inputGroup = editableField.querySelector('.input-group');
          const classId = editableField.dataset.id; // Get the class ID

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
              url: 'edit_class.php',
              data: {
                id: classId,
                newName: newName
              },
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
              error: function (xhr, status, error) {
                var errorMessage = status + ': ' + error;
                displayPopup('Error occurred during request. ' + errorMessage, false);
              }
            });

          });

          // Cancel button
          const cancelButton = inputGroup.querySelector('.cancel-button');
          cancelButton.addEventListener('click', function () {
            // Hide input field and show span without changing the text
            inputGroup.style.display = 'none';
            spanElement.style.display = 'inline-block';
          });
        }
      });

      // Event delegation for remove action
      document.body.addEventListener('click', function (event) {
        if (event.target.classList.contains('remove-action')) {
          event.preventDefault();
          const parentTr = event.target.closest('tr');
          const classId = parentTr.dataset.id;

          // Show confirmation modal
          $('#confirmationModal').modal('show');

          // Add click event listener to the confirmation button
          $('.confirm-remove').off('click').on('click', function () {
            // Send AJAX request to remove the class
            $.ajax({
              type: 'POST',
              url: 'remove_class.php',
              data: {
                id: classId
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

      const addClassBtn = $('#addClassBtn');
      const addClassForm = $('#addClassForm');

      addClassBtn.click(function () {
        if (addClassForm.is(':hidden')) {
          // Show the add class form
          addClassForm.slideDown();
          addClassBtn.text('Hide Form'); // Change button text to 'Hide Form'
        } else {
          // Hide the add class form
          addClassForm.slideUp();
          addClassBtn.text('Add Class'); // Change button text back to 'Add class'
        }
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
              // Refresh the page after 2 seconds
              // setTimeout(function () {
              //   location.reload();
              // }, 2000);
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


    document.getElementById("force_assign") && document.getElementById("force_assign").addEventListener("click", function () {
      $.ajax({
        type: 'POST',
        url: 'force_assign_class_teacher.php',
        data: $('.assign_class_form').serialize(),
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
    if ($.fn.select2) $('.select2').select2({
      theme: 'bootstrap4',
    });
    if ($.fn.select2) $('.select2-multi').select2({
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
    if ($.fn.timepicker) $('.time-input').timepicker({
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
    if ($.fn.mask) $('.input-placeholder').mask("00/00/0000", {
      placeholder: "__/__/____"
    });
    if ($.fn.mask) $('.input-zip').mask('00000-000', {
      placeholder: "____-___"
    });
    if ($.fn.mask) $('.input-money').mask("#.##0,00", {
      reverse: true
    });
    if ($.fn.mask) $('.input-phoneus').mask('(000) 000-0000');
    if ($.fn.mask) $('.input-mixed').mask('AAA 000-S0S');
    if ($.fn.mask) $('.input-ip').mask('0ZZ.0ZZ.0ZZ.0ZZ', {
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
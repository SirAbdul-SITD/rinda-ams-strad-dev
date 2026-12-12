<?php
require_once('../settings.php');
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Edit mode: edit_staff.php loads a staff row into $edit_staff and includes this page.
$edit = isset($edit_staff) && is_array($edit_staff) ? $edit_staff : null;
$fv = function (string $k) use ($edit): string {
  return htmlspecialchars((string) ($edit[$k] ?? ''), ENT_QUOTES, 'UTF-8');
};
$fsel = function (string $k, string $value) use ($edit): string {
  return $edit !== null && (string) ($edit[$k] ?? '') === $value ? ' selected' : '';
};
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title><?= $edit ? 'Edit' : 'Add' ?> - Staffs | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <!-- Include Dropzone.js library -->

  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/select2.css">
  <link rel="stylesheet" href="../css/dropzone.css">
  <link rel="stylesheet" href="../css/uppy.min.css">
  <link rel="stylesheet" href="../css/jquery.steps.css">
  <link rel="stylesheet" href="../css/jquery.timepicker.css">
  <link rel="stylesheet" href="../css/quill.snow.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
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
              <img src="../../uploads/staff-profiles/<?= (($gender ?? '') === 'Female') ? 2 : 1 ?>.jpeg" alt="" class="avatar-img rounded-circle">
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
            <a class="dropdown-item text-muted" href="../profile/index.php">Profile</a>
            <a class="dropdown-item text-muted" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12 col-lg-10">
            <h3 class="page-title"><?= $edit ? 'Edit Staff: ' . $fv('first_name') . ' ' . $fv('last_name') : 'Add Staff' ?></h3>
            <p><?= $edit ? 'Update the details below and select Finish to save.' : 'Use the form below to add a new staff.' ?> All fields marked by asterisk (*) must be filled</p>
            <div class="card my-4">
              <div class="card-header">
                <strong><?= $edit ? 'Staff Details' : 'Admission Form' ?></strong>
              </div>
              <div class="card-body">
                <form id="example-form" action="save-staff.php" method="POST">
                  <div id="wizard">
                    <!-- ====== SECURITY: CSRF field ====== -->
                    <input type="hidden" name="csrf_token"
                      value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <?php if ($edit): ?>
                      <input type="hidden" name="staff_id" value="<?= (int) $edit['id'] ?>">
                    <?php endif; ?>

                    <h3>BASIC INFO</h3>
                    <section>

                      <!-- Designation & Joining Date -->
                      <div class="form-row">
                        <div class="form-group col-md-6">
                          <label for="select-designation">Designation *</label>
                          <select class="custom-select required" id="select-designation" name="designation_id" required>
                            <option value="" <?= $edit ? '' : 'selected' ?> disabled>Select</option>
                            <?php
                            $query = "SELECT d.*, dp.department FROM designations d INNER JOIN departments dp ON d.department_id = dp.id ORDER BY dp.department, d.designation";
                            $stmt = $pdo->prepare($query);
                            $stmt->execute();
                            $designations = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            $groupedDesignations = [];
                            foreach ($designations as $designation) {
                              $groupedDesignations[$designation['department']][] = $designation;
                            }

                            foreach ($groupedDesignations as $department => $designations) {
                              echo '<optgroup label="Department: ' . htmlspecialchars((string) $department) . '">';
                              foreach ($designations as $designation) {
                                echo '<option value="' . (int) $designation['id'] . '"' . $fsel('designation_id', (string) $designation['id']) . '>' . htmlspecialchars((string) $designation['designation']) . '</option>';
                              }
                              echo '</optgroup>';
                            }
                            ?>
                          </select>
                        </div>

                        <div class="form-group col-md-6">
                          <label for="employment_date">Employment Date</label>
                          <input class="form-control" id="employment_date" type="date" name="employment_date" value="<?= $fv('employment_date') ?>">
                        </div>
                      </div>

                      <!-- Names -->
                      <div class="form-row">
                        <div class="form-group col-md-6">
                          <label for="name">First name *</label>
                          <input id="name" name="first_name" type="text" class="form-control required" required value="<?= $fv('first_name') ?>">
                        </div>
                        <div class="form-group col-md-6">
                          <label for="surname">Last name *</label>
                          <input id="surname" name="last_name" type="text" class="form-control required" required value="<?= $fv('last_name') ?>">
                        </div>
                      </div>

                      <!-- Gender &  Date of birth-->
                      <div class="form-row">
                        <div class="form-group col-md-6">
                          <label for="custom-select">Gender *</label>
                          <select class="custom-select required" id="custom-select" name="gender" required>
                            <option value="Male"<?= $fsel('gender', 'Male') ?>>Male</option>
                            <option value="Female"<?= $fsel('gender', 'Female') ?>>Female</option>
                          </select>
                        </div>

                        <div class="form-group col-md-6">
                          <label for="example-date">Date Of Birth </label>
                          <input class="form-control" id="example-date" type="date" name="dob" value="<?= $fv('dob') ?>">
                        </div>
                      </div>

                      <!-- Marital Status &  Email-->
                      <div class="form-row">
                        <div class="form-group col-md-6">
                          <label for="custom-select">Marital Status</label>
                          <select class="custom-select" id="custom-select" name="marital_status">
                            <option value="Single"<?= $fsel('marital_status', 'Single') ?>>Single</option>
                            <option value="Married"<?= $fsel('marital_status', 'Married') ?>>Married</option>
                            <option value="Divorced"<?= $fsel('marital_status', 'Divorced') ?>>Divorced</option>
                          </select>
                        </div>

                        <div class="form-group col-md-6">
                          <label for="email">Email *</label>
                          <input id="email" name="email" type="text" class="form-control required email" required value="<?= $fv('email') ?>">
                          <?php if (!$edit): ?>
                            <div class="custom-control custom-checkbox mt-2">
                              <input type="checkbox" class="custom-control-input" id="send_login" name="send_login" value="1" checked>
                              <label class="custom-control-label" for="send_login">Email the staff portal sign-in details to this address</label>
                            </div>
                            <small class="form-text text-muted">A temporary password is created and shown after saving. They choose their own at first sign-in.</small>
                          <?php endif; ?>
                        </div>
                      </div>

                      <!-- number &  emergency number-->
                      <div class="form-row">
                        <div class="form-group col-md-6">
                          <label for="custom-phone">Mobile Number *</label>
                          <input class="form-control required input-phoneus" id="custom-phone" placeholder="09012345678"
                            name="mobile_number" required value="<?= $fv('mobile_number') ?>">
                        </div>

                        <div class="form-group col-md-6">
                          <label for="custom-phone">Emergency Contact</label>
                          <input class="form-control input-phoneus" id="custom-phone" placeholder="09012345678"
                            name="emergency_contact" value="<?= $fv('emergency_contact') ?>">
                        </div>
                      </div>

                      <!-- addresses-->
                      <div class="form-row">
                        <div class="form-group col-md-6">
                          <label for="form-control">Current Address</label>
                          <textarea class="form-control" name="current_address" id="example-textarea"
                            rows="3"><?= $fv('current_address') ?></textarea>
                        </div>

                        <div class="form-group col-md-6">
                          <label for="form-control">Permanent Address</label>
                          <textarea class="form-control" name="permanent_address" id="example-textarea"
                            rows="3"><?= $fv('permanent_address') ?></textarea>
                        </div>
                      </div>

                      <!-- Qualifications & Experience-->
                      <div class="form-row">
                        <div class="form-group col-md-6">
                          <label for="form-control">Qualifications</label>
                          <textarea class="form-control" name="qualifications" id="example-textarea"
                            rows="4"><?= $fv('qualifications') ?></textarea>
                        </div>

                        <div class="form-group col-md-6">
                          <label for="form-control">Experience</label>
                          <textarea class="form-control" name="experience" id="example-textarea" rows="4"><?= $fv('experience') ?></textarea>
                        </div>
                      </div>
                    </section>


                    <h3>PAYROLL DETAILS</h3>
                    <section>
                      <div class="form-row">
                        <div class="form-group col-md-6">
                          <label for="number">Salary Amount</label>
                          <input id="number" name="salary" type="number" class="form-control required number" value="<?= $fv('salary') ?>">
                        </div>

                        <div class="form-group col-md-6">
                          <label for="custom-select">Contract Type</label>
                          <select class="custom-select required" id="custom-select" name="contract_type">
                            <option value="" <?= $edit && $edit['contract_type'] ? '' : 'selected' ?> disabled>Select</option>
                            <option value="Permanent"<?= $fsel('contract_type', 'Permanent') ?>>Permanent</option>
                            <option value="Contract"<?= $fsel('contract_type', 'Contract') ?>>Contract</option>
                          </select>
                        </div>
                      </div>
                      <?php if ($edit): ?>
                        <div class="form-row">
                          <div class="form-group col-md-6">
                            <label for="staff-status">Employment Status</label>
                            <select class="custom-select" id="staff-status" name="status">
                              <option value="1"<?= (int) $edit['status'] === 1 ? ' selected' : '' ?>>Active</option>
                              <option value="0"<?= (int) $edit['status'] !== 1 ? ' selected' : '' ?>>Inactive (left the school)</option>
                            </select>
                            <small class="form-text text-muted">Inactive staff are kept for records but excluded from payroll and attendance.</small>
                          </div>
                        </div>
                      <?php endif; ?>
                    </section>




                    <h3>BANK DETAILS</h3>
                    <section>
                      <div class="form-group">
                        <label for="text">Bank Name</label>
                        <input id="text" name="bank_name" type="text" class="form-control required text" value="<?= $fv('bank_name') ?>">
                      </div>

                      <div class="form-row">
                        <div class="form-group col-md-6">
                          <label for="text">Account Name</label>
                          <input id="text" name="account_name" type="text" class="form-control required text" value="<?= $fv('account_name') ?>">
                        </div>

                        <div class="form-group col-md-6">
                          <label for="number">Account Number</label>
                          <input id="account_number" name="account_number" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="20" class="form-control required" value="<?= $fv('account_number') ?>">
                        </div>
                      </div>
                    </section>


                    <h3>PHOTO &amp; DOCUMENTS</h3>
                    <section>
                      <p class="text-muted">Optional. <?= $edit ? 'New files are added to what is already on file; to remove or replace one, use the staff page.' : 'You can also add or change these later on the staff page.' ?></p>
                      <div class="form-group">
                        <label for="staff_photo">Passport photo</label>
                        <input type="file" id="staff_photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control-file">
                        <small class="text-muted">JPG, PNG, WEBP or GIF, up to 10MB.<?= $edit && !empty($edit['profile_image']) ? ' Choosing one replaces the current photo.' : '' ?></small>
                      </div>
                      <div class="form-group">
                        <label for="staff_docs">Supporting documents (CV, application letter, certificates, ID...)</label>
                        <input type="file" id="staff_docs" name="documents[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp" class="form-control-file">
                        <small class="text-muted">PDF, Word, Excel or pictures, up to 10MB each. Each is named after its file.</small>
                      </div>
                    </section>



                    <h3>FINISH</h3>
                    <section>


                      <p>Kindly review and confirm the accuracy of the provided information, ensuring it is free from
                        errors. Select "Finish" to <?= $edit ? 'save your changes' : 'proceed with adding a new staff' ?> or "Previous" to review your input.
                      </p>

                    </section>




                  </div>
                </form>
              </div> <!-- .card-body -->
            </div> <!-- .card -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>
      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/d3.min.js"></script>
  <script src="../js/topojson.min.js"></script>
  <script src="../js/datamaps.all.min.js"></script>
  <script src="../js/datamaps-zoomto.js"></script>
  <script src="../js/datamaps.custom.js"></script>
  <script src="../js/Chart.min.js"></script>
  <script>
    /* defind global options */
    Chart.defaults.global.defaultFontFamily = base.defaultFontFamily;
    Chart.defaults.global.defaultFontColor = colors.mutedColor;
  </script>
  <script src="../js/gauge.min.js"></script>
  <script src="../js/jquery.sparkline.min.js"></script>
  <script src="../js/apexcharts.min.js"></script>
  <script src="../js/apexcharts.custom.js"></script>
  <script src='../js/jquery.mask.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <!-- <script src='../js/jquery.step.min.js'></script> -->
  <script src='../js/jquery.validate.min.js'></script>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/dropzone.min.js'></script>
  <script src='../js/uppy.min.js'></script>
  <script src='../js/quill.min.js'></script>
  <script>
    function toggleParentInfo(type) {
      var parentInfo = document.getElementById(type + 'Info');
      var checkbox = document.getElementById('customSwitch' + (type === 'father' ? 1 : (type === 'mother' ? 2 : 3)));
      var label = document.getElementById(type + 'Label');

      if (checkbox.checked) {
        // Add animation to slide down the parent info section
        $(parentInfo).slideDown();
        label.innerText = 'No';
      } else {
        // Add animation to slide up the parent info section
        $(parentInfo).slideUp();
        label.innerText = 'Yes';
      }
    }

    function toggleClassInfo(type) {
      var classInfo = document.getElementById(type + 'Info');
      var checkbox = document.getElementById('customSwitch4');
      var label = document.getElementById(type + 'Label');

      if (checkbox.checked) {
        // Add animation to slide down the parent info section
        $(classInfo).slideDown();
        label.innerText = 'No';
      } else {
        // Add animation to slide up the parent info section
        $(classInfo).slideUp();
        label.innerText = 'Yes';
      }
    }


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
    var uptarg = document.getElementById('drag-drop-area');
    if (uptarg) {
      var uppy = Uppy.Core().use(Uppy.Dashboard, {
        inline: true,
        target: uptarg,
        proudlyDisplayPoweredByUppy: false,
        theme: 'dark',
        width: 770,
        height: 210,
        plugins: ['Webcam']
      }).use(Uppy.Tus, {
        endpoint: 'https://master.tus.io/files/'
      });
      uppy.on('complete', (result) => {
        console.log("Upload complete! We've uploaded these files: ", result.successful)
      });
    }
  </script>
  <script src="../js/apps.js"></script>

  <script src="../js/jquery.steps.min.js"></script>
  <script>
    $(document).ready(function () {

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

      // Function to fetch and populate salary based on selected designation
      function populateSalary(designationId) {
        console.log(designationId);
        // AJAX request to fetch salary amount based on designationId
        $.ajax({
          url: 'fetch-salary.php', // Replace with the actual endpoint
          type: 'GET',
          data: {
            designationId: designationId
          },
          success: function (response) {
            $('#number').val(response); // Populate the input field with salary amount
          },
          error: function (xhr, status, error) {
            console.error('Error fetching salary:', error);
            // Optionally display an error message to the user
          }
        });
      }

      // Event listener for changes in the select element
      $('#select-designation').change(function () {
        var designationId = $(this).val();
        populateSalary(designationId);
      });

      // Initialize wizard after event listener
      $("#wizard").steps({
        headerTag: "h3",
        bodyTag: "section",
        transitionEffect: "slideLeft",
        onStepChanging: function (event, currentIndex, newIndex) {
          form.validate().settings.ignore = ":disabled,:hidden";
          return form.valid();
        },
        onFinishing: function (event, currentIndex) {
          form.validate().ignore;
          return form.valid();
        },
        onFinished: function (event, currentIndex) {
          console.log('printed');
          // Submit the form via AJAX
          $.ajax({
            type: form.attr('method'),
            url: form.attr('action'),
            data: new FormData(document.getElementById('example-form')), // includes the photo and documents
            processData: false,
            contentType: false,
            // beforeSend: function () {
            // $('#warningModel').modal('hide');
            // },
            success: function (response) {
              // Handle success response
              displayPopup(response.message, response.success);
              if (response.success) {
                setTimeout(function () {
                  <?php if ($edit): ?>
                  window.location.href = 'staff.php?id=<?= (int) $edit['id'] ?>';
                  <?php else: ?>
                  if (response.redirect_url) { window.location.href = response.redirect_url; } else { location.reload(); }
                  <?php endif; ?>
                }, 1000);
              }
            },
            error: function (xhr, status, error) {

              let message = "Something went wrong. Please try again.";

              // If backend returns JSON
              if (xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
              }
              // If backend returns text but not auto-parsed
              else if (xhr.responseText) {
                try {
                  const parsed = JSON.parse(xhr.responseText);
                  if (parsed.message) {
                    message = parsed.message;
                  }
                } catch (e) {
                  // An HTML error page or PHP output: don't dump it in the popup
                  message = "The server could not save this (error " + xhr.status + "). Please try again; if it keeps happening, check the server's PHP error log.";
                }
              } else {
                message = "The server could not save this (error " + xhr.status + ") and gave no reason. Please check the server's PHP error log.";
              }

              displayPopup(message, false); // false = error styling
              console.error(xhr.responseText);
            }
          });
        }
      });
    });
  </script>
</body>

</html>
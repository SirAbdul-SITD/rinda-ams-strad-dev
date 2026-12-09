<?php require('../settings.php');
if (isset($_GET['ref'])) {
    $ref = $_GET['ref'];
} else {
    header('Location: applications.php');
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=0.1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="icon" href="../assets/images/logo.jpg">
    <title>Upload Documents | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
    <!-- Simple bar CSS -->
    <link rel="stylesheet" href="../css/simplebar.css">
    <!-- Fonts CSS -->
    <link href="overpass-font.css" rel="stylesheet">
    <!-- Icons CSS -->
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

            <ul class="nav">
                <li class="nav-item">
                    <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
                        <i class="fe fe-sun fe-16"></i>
                    </a>
                </li>

                <li class="nav-item nav-notif">
                    <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
                        <span class="fe fe-bell fe-16"></span>

                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="avatar avatar-sm mt-2">
                            <?php
                            if ($photo != null) { ?>
                                <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/parent-profiles/<?= $photo ?>" alt="..." class="avatar-img rounded-circle">
                            <?php } else { ?>
                                <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/parent-profiles/placeholder.png" alt="..." class="avatar-img rounded-circle">
                            <?php } ?>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
                        <div class=" col-12 text-left">
                            <p style="padding: 0%; margin: 0%;">
                                <?= $full_name; ?>
                            </p>
                            <strong>
                                <?= $account_type; ?>
                            </strong>
                        </div>
                        <hr width="80%">
                        <!-- <a class="dropdown-item" href="../profile">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a> -->
                        <a class="dropdown-item" href="../logout.php">Log out</a>
                    </div>
                </li>
            </ul>
        </nav>
        <aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
            <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
                <i class="fe fe-x"><span class="sr-only"></span></i>
            </a>
            <nav class="vertnav navbar navbar-light">
                <!-- nav bar -->
                <div class="w-100 mb-4 d-flex">
                    <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
                        <span class="avatar avatar-sm mt-2">
                            <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
                        </span>
                    </a>
                </div>

                <!-- Dashboard -->
                <p class="text-muted nav-heading mt-4 mb-1">
                    <span>Dashboard</span>
                </p>
                <ul class="navbar-nav flex-fill w-100 mb-2">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fe fe-codesandbox fe-16"></i>
                            <span class="ml-3 item-text">Dashboard</span>
                            </i>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="invoices.php">
                            <i class="fe fe-dollar-sign  fe-16"></i>
                            <span class="ml-3 item-text">Invoices</span>
                            </i>
                        </a>
                    </li>

                    <!-- Admission -->
                    <p class="text-muted nav-heading mt-4 mb-1">
                        <span>Extras</span>
                    </p>
                    <ul class="navbar-nav flex-fill w-100 mb-2">

                        <li class="nav-item">
                            <a class="nav-link" href="islamiyyah.php">
                                <i class="fe fe-book-open  fe-16"></i>
                                <span class="ml-3 item-text">Islamiyyah</span>
                                </i>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="breakfast.php">
                                <i class="fe fe-coffee  fe-16"></i>
                                <span class="ml-3 item-text">Breakfast</span>
                                </i>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="lunch.php">
                                <i class="fe fe-slack  fe-16"></i>
                                <span class="ml-3 item-text">Lunch</span>
                                </i>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="shuttle.php">
                                <i class="fe fe-truck  fe-16"></i>
                                <span class="ml-3 item-text">Shuttle</span>
                                </i>
                            </a>
                        </li>



                        <li class="nav-item">
                            <a class="nav-link" href="iep.php">
                                <i class="fe fe-briefcase  fe-16"></i>
                                <span class="ml-3 item-text">IEP</span>
                                </i>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="shadow.php">
                                <i class="fe fe-award  fe-16"></i>
                                <span class="ml-3 item-text">Shadow</span>
                                </i>
                            </a>
                        </li>



                        <!-- <li class="nav-item">
              <a class="nav-link" href="all-classes.php">
                <i class="fe fe-credit-card  fe-16"></i>
                <span class="ml-3 item-text">History</span>
                </i>
              </a>
            </li> -->
                    </ul>


                    <!-- Extra -->
                    <p class="text-muted nav-heading mt-4 mb-1">
                        <span>Infomation</span>
                    </p>
                    <ul class="navbar-nav flex-fill w-100 mb-2">
                        <li class="nav-item active">
                            <a class="nav-link text-primary" href="application.php">
                                <i class="fe fe-mail fe-16"></i>
                                <span class="ml-3 item-text">Application</span>
                                </i>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="past-results.php">
                                <i class="fe fe-file-text  fe-16"></i>
                                <span class="ml-3 item-text">Results</span>
                                </i>
                            </a>
                        </li>
                        <li class="nav-item">
                          <a class="nav-link" href="timetable.php">
                            <i class="fe fe-clock fe-16"></i>
                            <span class="ml-3 item-text">Timetable</span>
                          </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="timeline.php">
                                <i class="fe fe-mail fe-16"></i>
                                <span class="ml-3 item-text">Events</span>
                                </i>
                            </a>
                        </li>

                        <!-- <li class="nav-item">
              <a class="nav-link" href="disable-student.php">
                <i class="fe fe-mail fe-16"></i>
                <span class="ml-3 item-text">Messages</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="disable-student.php">
                <i class="fe fe-help-circle  fe-16"></i>
                <span class="ml-3 item-text">Make Enquiry</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="disable-student.php">
                <i class="fe fe-frown fe-16"></i>
                <span class="ml-3 item-text">Send Complaints</span>
                </i>
              </a>
            </li>  -->

                        <li class="nav-item">
                            <a class="nav-link" href="support.php">
                                <i class="fe fe-life-buoy fe-16"></i>
                                <span class="ml-3 item-text">Help &amp; Support</span>
                                </i>
                            </a>
                        </li>

                    </ul>
            </nav>
        </aside>
        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12 ">
                        <h3 class="page-title mt-5">Upload Documents</h3>

                        <div class="card my-4">

                            <div class="card-body">
                                <form id="example-form" action="applications.php" method="POST">
                                    <div id="wizard">

                                        <h3>Documents</h3>
                                        <section>
                                            <!-- Photo Upload -->
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="form-group">
                                                        <label for="student_photo">Upload these documents:
                                                            <span>
                                                                <ul class="ml-4">
                                                                    <li>Child's immunisation card</li>
                                                                    <li>Child's passport photography</li>
                                                                    <li>Child's past result sheet</li>
                                                                    <li>Child's birth certificate</li>
                                                                    <li>Child's health records (only from government or government accreditted hospital)</li>
                                                                    <li>Both parents passport photography</li>
                                                                    <li>Both parents office ID Cards</li>
                                                                    <li>Both parents licence document (Driver's licence or International Passport)</li>
                                                                </ul>
                                                            </span>
                                                        </label>
                                                        <div id="my-dropzone" class="dropzone">

                                                            <div class="dz-message needsclick">
                                                                <div class="circle circle-lg bg-primary">
                                                                    <i class="fe fe-upload fe-24 text-white"></i>
                                                                </div>
                                                                <h5 class="text-muted mt-4">Drop files here or click to upload</h5>
                                                            </div>

                                                            <div class="d-none" id="uploadPreviewTemplate">
                                                                <div class="card mt-1 mb-0 shadow-none border">
                                                                    <div class="p-2">
                                                                        <div class="row align-items-center">
                                                                            <div class="col-auto" style="border-radius: 10%;">
                                                                                <img data-dz-thumbnail src="#" class="avatar-sm rounded bg-light" alt="">
                                                                            </div>
                                                                            <div class="col pl-0">
                                                                                <a href="javascript:void(0);" class="text-muted font-weight-bold" data-dz-name></a>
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


                                        </section>


                                        <h3>Terms and Conditions</h3>
                                        <section>

                                            <ol>
                                                <li>
                                                    <strong>Application Submission:</strong> By submitting this application form, you agree to
                                                    provide accurate and complete information. Any false or misleading information may result in
                                                    the rejection of your application or termination of enrollment if discovered at a later date.
                                                </li>
                                                <li>
                                                    <strong>Application Fee:</strong> A non-refundable application fee will be upon
                                                    submission of this application. Payment details will be provided upon completion of the form.
                                                </li>
                                                <li>
                                                    <strong>Enrollment Process:</strong> Completion of this application does not guarantee
                                                    admission. Admission decisions are made based on various factors including academic
                                                    performance, conduct, and availability of space.
                                                </li>
                                                <li>
                                                    <strong>Acceptance:</strong> If your application is accepted, you agree to adhere to the
                                                    rules, policies, and regulations of the school as outlined in the student handbook. Failure to
                                                    comply may result in disciplinary action.
                                                </li>
                                                <li>
                                                    <strong>Tuition and Fees:</strong> Tuition and fees are subject to change and are payable in
                                                    accordance with the school's schedule. Failure to pay tuition and fees may result in the
                                                    withholding of academic records or dismissal from the school.
                                                </li>
                                                <li>
                                                    <strong>Withdrawal:</strong> If you wish to withdraw your application or enrollment, written
                                                    notice must be provided to the school administration. Refunds, if applicable, will be subject
                                                    to the school's withdrawal policy.
                                                </li>
                                                <li>
                                                    <strong>Health and Safety:</strong> The school reserves the right to require medical
                                                    examinations and immunizations as deemed necessary for the health and safety of all students.
                                                    Parents/guardians are responsible for informing the school of any health concerns or
                                                    conditions.
                                                </li>
                                                <li>
                                                    <strong>Code of Conduct:</strong> Students are expected to conduct themselves in a manner that
                                                    upholds the values and principles of the school community. Any behavior deemed inappropriate
                                                    or disruptive may result in disciplinary action.
                                                </li>
                                                <li>
                                                    <strong>Privacy:</strong> The information provided in this application will be treated
                                                    confidentially and used only for the purpose of admission and enrollment at the school.
                                                    Personal data will be handled in accordance with applicable privacy laws.
                                                </li>
                                                <li>
                                                    <strong>Agreement:</strong> By submitting this application form, you acknowledge that you have
                                                    read, understood, and agree to abide by the terms and conditions outlined above.
                                                </li>
                                            </ol>

                                            <p>Kindly review and confirm the accuracy of the provided information, ensuring it is free from
                                                errors. Select "Finish" to proceed with adding a new student or "Previous" to review the input.
                                            </p>

                                            <input id="acceptTerms" name="acceptTerms" type="checkbox" class="required"> <label for="acceptTerms">Information is accurate.</label>
                                        </section>

                                    </div>
                                </form>
                            </div> <!-- .card-body -->
                        </div> <!-- .card -->
                    </div> <!-- .col-12 -->
                </div> <!-- .row -->
            </div> <!-- .container-fluid -->

            <!-- Notifications modal -->
            <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-sm" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="defaultModalLabel">Notifications</h5> <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span> </button>
                        </div>
                        <div class="modal-body">
                            <div class="list-group list-group-flush my-n3">
                                <div class="list-group-item bg-transparent">
                                    <div class="row align-items-center">
                                        <div class="col text-center"> <small><strong>You're well up to date</strong></small>
                                            <div class="my-0 text-muted small">No notifications available</div>
                                        </div>
                                    </div>
                                </div>
                            </div> <!-- / .list-group -->
                        </div>
                        <div class="modal-footer"> <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button> </div>
                    </div>
                </div>
            </div>

            <!-- Application Form Submimitted -->
            <div class="modal fade" id="successModal" tabindex="-1" role="dialog" aria-labelledby="successModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header justify-content-center">
                            <h5 class="modal-title text-center" id="successModalTitle">Application Form Submimitted</h5>
                        </div>
                        <div class="modal-body">Your Application Was Submitted Successfully, Please Make the <span id='amount'></span> non-refundable application fee payment to the following account.</div>
                        <div class="modal-footer">
                            <a href="application-status.php" class=" w-100">
                                <button type="button" class="btn mb-2 btn-primary w-100">View Application Status</button>
                            </a>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Application Form A;ready Submimitted -->
            <div class="modal fade" id="errorModal" tabindex="-1" role="dialog" aria-labelledby="errorModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header justify-content-center">
                            <h5 class="modal-title text-center" id="errorModalTitle">Application Already Submimitted</h5>
                        </div>
                        <div class="modal-body">You have already submitted this application before. Please make sure to pay the application fee. Use the button below to check your application status</div>
                        <div class="modal-footer">
                            <a href="application-status.php" class=" w-100">
                                <button type="button" class="btn mb-2 btn-primary w-100">View Application Status</button>
                            </a>
                        </div>
                    </div>
                </div>
            </div>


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
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                // Fetch all the forms we want to apply custom Bootstrap validation styles to
                var forms = document.getElementsByClassName('needs-validation');
                // Loop over them and prevent submission
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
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

    <script src="../js/apps.js"></script>

    <!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-steps/1.1.0/jquery.steps.min.js"></script>
    <script>
        $(document).ready(function() {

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

                setTimeout(function() {
                    popup.remove();
                }, 5000);
            }

            // Initialize wizard after event listener
            $("#wizard").steps({
                headerTag: "h3",
                bodyTag: "section",
                transitionEffect: "slideLeft",
                onStepChanging: function(event, currentIndex, newIndex) {
                    form.validate().settings.ignore = ":disabled,:hidden";
                    return form.valid();
                },
                onFinishing: function(event, currentIndex) {
                    form.validate().ignore;
                    return form.valid();
                },
                onFinished: function(event, currentIndex) {

                    displayPopup('Changes Saved', true);
                    setTimeout(function() {
                        window.location.href = 'applications.php';
                    }, 2000);
                    // Submit the form via AJAX
                    // $.ajax({
                    //     type: form.attr('method'),
                    //     url: form.attr('action'),
                    //     data: form.serialize(),
                    //     // beforeSend: function () {
                    //     // $('#warningModel').modal('hide');
                    //     // },
                    //     success: function(response) {
                    //         if (response.success) {
                    //             displayPopup(response.message, true);
                    //             if (response.section == 3) {
                    //                 document.getElementById("amount").innerText = '5,000';
                    //             } else {
                    //                 document.getElementById("amount").innerText = '15,000';
                    //             }
                    //             $('#successModal').modal({
                    //                 backdrop: 'static',
                    //                 keyboard: false
                    //             });

                    //         } else {
                    //             displayPopup(response.message, false);
                    //             $('#errorModal').modal({
                    //                 backdrop: 'static',
                    //                 keyboard: false
                    //             });
                    //         }
                    //     },
                    //     error: function(xhr, status, error) {
                    //         // Handle error
                    //         console.error(xhr.responseText);
                    //     }
                    // });
                }
            });

        });
    </script>
    <script>
        Dropzone.autoDiscover = false; // Disable auto initialization

        $(document).ready(function() {
            // Initialize Dropzone on the specific element
            $("#my-dropzone").dropzone({
                url: "upload.php",
                paramName: "file", // Name of the file parameter to be sent to the server
                maxFilesize: 10, // Maximum file size in MB
                // Add more Dropzone options as needed
            });
        });
    </script>
    <!-- <script>
    $(document).ready(function() {
      $('#application-form').submit(function(event) {
        event.preventDefault(); // Prevent the default form submission

        // Retrieve the reference number from localStorage
        var storedRefNumber = localStorage.getItem('refNumber');

        // Serialize form data
        var formData = $(this).serialize();

        // Append the reference number to the serialized form data
        formData += '&ref=' + storedRefNumber;

        // Submit form data via AJAX
        $.ajax({
          url: 'save-application.php',
          type: 'POST',
          data: formData,
          dataType: 'json',
          success: function(response) {
            // Handle the response
            if (response.success) {
              displayPopup(response.message, true);
              if (response.section == 3) {
                document.getElementById("amount").innerText = '5,000';
              } else {
                document.getElementById("amount").innerText = '15,000';
              }

              $('#successModal').modal({
                backdrop: 'static',
                keyboard: false
              });

            } else {
              // displayPopup(response.message, false);
              $('#successModal').modal({
                backdrop: 'static',
                keyboard: false
              });
            }
          },
          error: function(xhr, status, error) {
            // console.log(xhr.responseText);
            // Handle errors if any
          }
        });
      });
    });
  </script> -->
</body>

</html>
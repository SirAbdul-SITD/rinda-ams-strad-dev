<?php require('db.php');
$statusError = $_SESSION['status_error'] ?? '';
unset($_SESSION['status_error']);
$schoolName = htmlspecialchars((string) ($SCH['name'] ?? 'Rinda AMS'), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="icon" href="<?php require_once __DIR__ . '/../includes/school-logo.php'; echo school_logo_src('logo.jpg'); ?>">
    <title>Admissions | <?= $schoolName ?></title>
    <!-- Fonts CSS -->
    <link href="overpass-font.css" rel="stylesheet">
    <!-- Icons CSS -->
    <link rel="stylesheet" href="css/feather.css">
    <!-- App CSS -->
    <link rel="stylesheet" href="css/app-light.css" id="lightTheme">
    <link rel="stylesheet" href="css/app-dark.css" id="darkTheme" disabled>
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



        .container-fluid::before {
            /* Create the overlay effect */
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('<?= school_logo_src('logo.jpg') ?>');
            background-size: cover;
            background-position: center;
            opacity: 0.1;
        }


        .loader {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            width: 160px;
            height: 160px
        }

        .logo {
            width: 90px;
            /* Adjust the size of the logo as needed */
            height: 90px;
            /* Adjust the size of the logo as needed */
            border-radius: 50%;
            overflow: hidden;
            position: relative;
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .clock {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .hand {
            width: 2px;
            /* Adjust the width of the clock hands as needed */
            height: 40px;
            /* Adjust the height of the clock hands as needed */
            background-color: whitesmoke;
            /* Blue color */
            position: absolute;
            top: 50%;
            left: 50%;
            transform-origin: top;
        }

        .hour {
            animation: rotateHour 12s infinite linear;
        }

        .minute {
            height: 30px;
            /* Adjust the height of the minute hand */
            animation: rotateMinute 70s infinite linear;
        }

        @keyframes rotateHour {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        @keyframes rotateMinute {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .dot-flashing {
            display: inline-block;
            width: 10px;
            height: 10px;
            background-color: green;
            /* Blue color */
            border-radius: 50%;
            animation: dot-flashing 1s infinite;
        }



        @keyframes dot-flashing {

            0%,
            10% {
                opacity: 0;
            }

            20% {
                opacity: 1;
            }

            30% {
                opacity: 0;
            }

            40% {
                opacity: 1;
            }

            50% {
                opacity: 0;
            }

            60% {
                opacity: 1;
            }

            70% {
                opacity: 0;
            }

            100% {
                opacity: 1;
            }
        }
    </style>
</head>

<body class="light  ">
    <div class="wrapper">

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12 ">
                        <div class="my-5 ">
                            <div class="text-center">
                                <h2 class="text-center mb-4">Step into a world of educational possibilities with us</h2>
                                <p class="mb-5">We extend a warm welcome to our application portal, where your child's academic adventure awaits. Select an option below to embark on or progress through your child's application journey</p>
                            </div>
                        </div>

                        <?php if ($statusError !== ''): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($statusError, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                        <div class="row my-4">
                            <div class="col-md-6">
                                <div class="card shadow bg-primary text-center mb-4">
                                    <div class="card-body p-5">
                                        <span class="circle circle-md bg-primary-light">
                                            <i class="fe fe-file-text fe-24 text-white"></i>
                                        </span>
                                        <h3 class="h4 mt-4 mb-1 text-white">Check Application Status</h3>
                                        <p class="text-white mb-4">Have you already submitted an application for your child? Enter your reference number to track the progress of their application and receive updates on its status.</p>
                                        <button id="checkModalButton" class="btn btn-lg bg-primary-light text-white" data-toggle="modal" data-target="#checkModal">Check Status<i class="fe fe-arrow-right fe-16 ml-2"></i></button>
                                    </div> <!-- .card-body -->
                                </div> <!-- .card -->
                            </div> <!-- .col-md-->
                            <div class="col-md-6">
                                <div class="card shadow bg-success text-center mb-4">
                                    <div class="card-body p-5">
                                        <span class="circle circle-md bg-success-light">
                                            <i class="fe fe-file-plus fe-24 text-white"></i>
                                        </span>
                                        <h3 class="h4 mt-4 mb-1 text-white">Apply for Admission</h3>
                                        <p class="text-white mb-4">Ready to take the first step towards securing a bright future for your child? Start our easy online application process today and take the first step towards joining our school community.</p>
                                        <a href="#" class="btn btn-lg bg-success-light text-white" data-toggle="modal" data-target="#startModal">Start Application<i class="fe fe-arrow-right fe-16 ml-2"></i></a>
                                    </div> <!-- .card-body -->
                                </div> <!-- .card -->
                            </div> <!-- .col-md-->

                        </div> <!-- .row -->
                    </div> <!-- .col-12 -->
                </div> <!-- .row -->
            </div> <!-- .container-fluid -->

            <!-- Check Status -->
            <div class="modal fade" id="checkModal" tabindex="-1" role="dialog" aria-labelledby="checkModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <form action="application-status.php" method="post">
                            <div class="modal-header justify-content-center">
                                <h5 class="modal-title text-center" id="checkModalTitle">Check Application Status</h5>
                            </div>
                            <div class="modal-body">
                                <p>Enter your application reference number (sent to your email when you started the application) and the same email address.</p>
                                <label for="ref" class="small mb-1">Reference number</label>
                                <input type="text" name="ref" id="ref" class="form-control w-100 mb-3" required placeholder="Reference number" autocomplete="off">
                                <label for="status_email" class="small mb-1">Email address</label>
                                <input type="email" name="email" id="status_email" class="form-control w-100" required placeholder="example@email.com">
                            </div>
                            <div class="modal-footer">
                                <button type="submit" class="btn mb-2 btn-primary w-100">Check Status</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Start Modal -->
            <div class="modal fade" id="startModal" tabindex="-1" role="dialog" aria-labelledby="startModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header justify-content-center">
                            <h5 class="modal-title text-center" id="startModalTitle">Start Application</h5>
                        </div>
                        <form id="start-new" novalidate>
                            <div class="modal-body">
                                <p>Enter your email to receive your application reference number and subsequent updates on your application.</p>
                                <label for="email" class="small mb-1">Email address</label>
                                <input type="email" name="email" id="email" class="form-control w-100" required maxlength="200" placeholder="example@email.com" aria-describedby="startMsg">
                                <div class="invalid-feedback" id="startMsg" role="alert"></div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" class="btn mb-2 btn-primary w-100">Start An Application</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Start success Modal -->
            <div class="modal fade" id="successModal" tabindex="-1" role="dialog" aria-labelledby="successModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header justify-content-center">
                            <h5 class="modal-title text-center" id="successModalTitle">Start Application</h5>
                        </div>
                        <form id="proceed-new" action="application.php">
                            <div class="modal-body">
                                <p class="text-center">Your application has been started. This is your reference number. We have also sent it to your email address. Press Proceed to fill in the form.</p>
                                <input type="text" disabled name="ref" id="ref_number" class="form-control w-100 text-center" required placeholder="">
                            </div>
                            <div class="modal-footer">
                                <button type="submit" class="btn mb-2 btn-primary w-100">Proceed</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Loading Modal -->
            <div class="modal fade" id="loadingModal" tabindex="-1" role="dialog" aria-labelledby="loadingModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="card col-12 loader">
                        <div class="mt-4" style="align-self: center">
                            <div class="logo mb-3">
                                <img src="<?= school_logo_src('logo.jpg') ?>" alt="">
                                <div class="clock">
                                    <div class="hand hour"></div>
                                    <div class="hand minute"></div>
                                </div>
                            </div>
                            <strong>Processing <span class="dot-flashing"></span></strong>
                        </div>
                    </div>
                </div>
            </div>

        </main> <!-- main -->
    </div> <!-- .wrapper -->
    <script src="js/jquery.min.js"></script>
    <script src="js/popper.min.js"></script>
    <script src="js/bootstrap.min.js"></script>

    <script>
        // Says under the email box what is wrong, in the same window.
        function startMessage(text) {
            $('#email').toggleClass('is-invalid', text !== '');
            $('#startMsg').text(text).toggle(text !== '');
            if (text) $('#email').trigger('focus');
        }
        $(document).ready(function() {
            $('#email').on('input', function() { startMessage(''); });
            $('#startModal').on('shown.bs.modal', function() { $('#email').trigger('focus'); });
            $('#start-new').submit(function(event) {
                event.preventDefault(); // Prevent the default form submission

                startMessage('');
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test($('#email').val().trim())) {
                    startMessage('Please enter a valid email address.');
                    return;
                }
                // Serialize form data
                var formData = $(this).serialize();

                // Submit form data via AJAX
                $.ajax({
                    url: 'start-application.php',
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    beforeSend: function() {
                        $('#loadingModal').modal({
                            backdrop: 'static',
                            keyboard: false
                        });
                        $('#startModal').modal('hide')
                    },
                    success: function(response) {
                        setTimeout(function() {
                            $('#loadingModal').modal('hide');

                            if (response.success) {
                                var ref = response.ref;
                                document.getElementById("ref_number").value = ref;

                                $('#successModal').modal({
                                    backdrop: 'static',
                                    keyboard: false
                                });
                            } else {
                                startMessage(response.message || 'Your application could not be started. Please try again.');
                                $('#startModal').modal('show');
                            }
                        }, 500);
                    },
                    error: function(xhr, status, error) {
                        setTimeout(function() {
                            $('#loadingModal').modal('hide');
                            startMessage('Your application could not be started. Please check your connection and try again.');
                            $('#startModal').modal('show');
                        }, 500);
                    }
                });
            });
        });
    </script>
</body>

</html>
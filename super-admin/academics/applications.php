<?php require_once '../settings.php' ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Students Applications- Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

<body class="vertical  light  ">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <!--<form class="form-inline mr-auto searchform text-muted">-->
      <!--  <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"-->
      <!--    placeholder="Type something..." aria-label="Search">-->
      <!--</form>-->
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
            <span class="fe fe-bell fe-16"></span><?php require_once __DIR__ . '/../includes/attention.php'; echo attention_dot_html($pdo ?? null); ?>

          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php
              if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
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
            <a class="dropdown-item" href="../profile/index.php">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="mb-2 page-title">Applications</h2>
              </div>
              <!-- <div class="col-auto">
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#eventModal"><span
                    class="fe fe-filter fe-12 mr-2"></span>Load All</button>
              </div> -->
            </div>

            <div class="row my-4">
              <!-- Small table -->
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">

                    <!-- table -->
                    <table class="table datatables" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>Application Ref.</th>
                          <th>Applicant Name</th>
                          <th>Class Applied</th>
                          <th>Home Address</th>
                          <th>Fathers Name</th>
                          <th>Mothers Name</th>
                          <th>Applied Date</th>
                          <th>Application Status</th>
                          <th>Action</th>
                        </tr>
                      </thead>

                      <tbody>
                        <?php
                        try {
                          // ?status=Submitted (from the bell) lists only the applications waiting for review.
                          $onlyStatus = ($_GET['status'] ?? '') === 'Submitted' ? 'Submitted' : '';
                          $sql = "SELECT a.*, CONCAT(a.student_firstName, ' ', a.student_lastName) AS student_name, CONCAT(a.father_firstName, ' ', a.father_lastName) AS father_name, CONCAT(a.mother_firstName, ' ', a.mother_lastName) AS mother_name, c.class
            FROM applications a
            INNER JOIN classes c ON a.class_id = c.id" . ($onlyStatus !== '' ? ' WHERE a.status = :only' : '');
                          $stmt = $pdo->prepare($sql);
                          $stmt->execute($onlyStatus !== '' ? [':only' => $onlyStatus] : []);
                          $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                          // Handle database error
                          error_log($e->getMessage());
                          die();
                        }

                        foreach ($applications as $index => $application): ?>
                          <tr>
                            <td>
                              <?= $index + 1 ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) ($application['ref'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) ($application['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) ($application['class'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) ($application['student_address'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) ($application['father_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) ($application['mother_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                              <?= htmlspecialchars((string) ($application['apply_datetime'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                              <?= htmlspecialchars((string) ($application['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <?php if ($application['status'] != 'Admitted') { ?>
                                  <a class="dropdown-item"
                                    href="update-application-status.php?ref=<?= htmlspecialchars(rawurlencode((string) ($application['ref'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">Change status</a>
                                <?php } ?>
                                <a class="dropdown-item" href="application-status.php?ref=<?= htmlspecialchars(rawurlencode((string) ($application['ref'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">View
                                  application</a>
                                <?php if ($application['status'] != 'Admitted') { ?>
                                  <form class='update_form' action="grant-admission.php" method="post">
                                    <input type='hidden' name='ref' value='<?= htmlspecialchars((string) ($application['ref'] ?? ''), ENT_QUOTES, 'UTF-8') ?>'>
                                    <input type='hidden' name='email' value='<?= htmlspecialchars((string) ($application['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>'>
                                    <input type='hidden' name='name' value='<?= htmlspecialchars((string) ($application['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>'>
                                    <input type='hidden' name='class' value='<?= htmlspecialchars((string) ($application['class'] ?? ''), ENT_QUOTES, 'UTF-8') ?>'>
                                    <input type='hidden' name='gender' value='<?= htmlspecialchars((string) ($application['student_gender'] ?? ''), ENT_QUOTES, 'UTF-8') ?>'>
                                    <button class="dropdown-item" type="submit">Grant Admission</button>
                                  </form>
                                <?php } ?>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>

                      </tbody>

                      <!-- <tbody>
                        <tr>
                          <td>1</td>
                          <td>Imani Lara</td>
                          <td>Grade 4</td>
                          <td>Second</td>
                          <td>2023/2024</td>
                          <td>9022 Suspendisse Rd.</td>
                          <td>Jun 8, 2019</td>
                          <td class=" text-success">Called
                            </td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">Change label</a>
                                <a class="dropdown-item" href="#">View application</a>
                                <a class="dropdown-item" href="#">Grant Admission</a>
                              </div>
                            </td>
                          </tr>

                          <tr>
                            <td>1</td>
                            <td>Imani Lara</td>
                            <td>Grade 4</td>
                            <td>Second Term</td>
                            <td>2023/2024</td>
                            <td>9022 Suspendisse Rd.</td>
                            <td>Jun 8, 2019</td>
                            <td class="text-success">Interviewed</td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">Change label</a>
                                <a class="dropdown-item" href="#">View application</a>
                                <a class="dropdown-item" href="#">Grant Admission</a>
                              </div>
                            </td>
                          </tr>

                          <tr>
                            <td>1</td>
                            <td>Imani Lara</td>
                            <td>Grade 4</td>
                            <td>Second Term</td>
                            <td>2023/2024</td>
                            <td>9022 Suspendisse Rd.</td>
                            <td>Jun 8, 2019</td>
                            <td class="text-success">Called</td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">Change label</a>
                                <a class="dropdown-item" href="#">View application</a>
                                <a class="dropdown-item" href="#">Grant Admission</a>
                              </div>
                            </td>
                          </tr>

                          <tr>
                            <td>1</td>
                            <td>Imani Lara</td>
                            <td>Grade 4</td>
                            <td>Second Term</td>
                            <td>2023/2024</td>
                            <td>9022 Suspendisse Rd.</td>
                            <td>Jun 8, 2019</td>
                            <td class="text-danger">Cancelled</td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">Change label</a>
                                <a class="dropdown-item" href="#">View application</a>
                                <a class="dropdown-item" href="#">Grant Admission</a>
                              </div>
                            </td>
                          </tr>

                          <tr>
                            <td>1</td>
                            <td>Imani Lara</td>
                            <td>Grade 4</td>
                            <td>Second Term</td>
                            <td>2023/2024</td>
                            <td>9022 Suspendisse Rd.</td>
                            <td>Jun 8, 2019</td>
                            <td class="text-success">Called</td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">Change label</a>
                                <a class="dropdown-item" href="#">View application</a>
                                <a class="dropdown-item" href="#">Grant Admission</a>
                              </div>
                            </td>
                          </tr>

                          <tr>
                            <td>1</td>
                            <td>Imani Lara</td>
                            <td>Grade 4</td>
                            <td>Second Term</td>
                            <td>2023/2024</td>
                            <td>9022 Suspendisse Rd.</td>
                            <td>Jun 8, 2019</td>
                            <td class="text-success">Called</td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">Change label</a>
                                <a class="dropdown-item" href="#">View application</a>
                                <a class="dropdown-item" href="#">Grant Admission</a>
                              </div>
                            </td>
                          </tr>

                          <tr>
                            <td>1</td>
                            <td>Imani Lara</td>
                            <td>Grade 4</td>
                            <td>Second Term</td>
                            <td>2023/2024</td>
                            <td>9022 Suspendisse Rd.</td>
                            <td>Jun 8, 2019</td>
                            <td class="text-success">Called</td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">Change label</a>
                                <a class="dropdown-item" href="#">View application</a>
                                <a class="dropdown-item" href="#">Grant Admission</a>
                              </div>
                            </td>
                          </tr>

                          <tr>
                            <td>1</td>
                            <td>Imani Lara</td>
                            <td>Grade 4</td>
                            <td>Second Term</td>
                            <td>2023/2024</td>
                            <td>9022 Suspendisse Rd.</td>
                            <td>Jun 8, 2019</td>
                            <td class="text-success">Called</td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">Change label</a>
                                <a class="dropdown-item" href="#">View application</a>
                                <a class="dropdown-item" href="#">Grant Admission</a>
                              </div>
                            </td>
                          </tr>

                          <tr>
                            <td>1</td>
                            <td>Imani Lara</td>
                            <td>Grade 4</td>
                            <td>Second Term</td>
                            <td>2023/2024</td>
                            <td>9022 Suspendisse Rd.</td>
                            <td>Jun 8, 2019</td>
                            <td class="text-success">Called</td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">Change label</a>
                                <a class="dropdown-item" href="#">View application</a>
                                <a class="dropdown-item" href="#">Grant Admission</a>
                              </div>
                            </td>
                          </tr>

                          <tr>
                            <td>1</td>
                            <td>Imani Lara</td>
                            <td>Grade 4</td>
                            <td>Second Term</td>
                            <td>2023/2024</td>
                            <td>9022 Suspendisse Rd.</td>
                            <td>Jun 8, 2019</td>
                            <td class="text-success">Called</td>
                            <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="text-muted sr-only">Action</span>
                              </button>
                              <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">Change label</a>
                                <a class="dropdown-item" href="#">View application</a>
                                <a class="dropdown-item" href="#">Grant Admission</a>
                              </div>
                            </td>
                          </tr>

                      </tbody> -->
                    </table>
                  </div>
                </div>
              </div> <!-- simple table -->
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->

      <!-- Notifications modal -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>


      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>



      <!-- Assign Class Teacher Modal -->
      <div class="modal fade" id="eventModal" tabindex="-1" role="dialog" aria-labelledby="eventModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="varyModalLabel">Change Application Status</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <form class="needs-validation change_status">
              <div class="modal-body p-4">

                <div class="form-row">
                  <div class="form-group col-12">
                    <p>Meanings to Application Status:</p>

                    <p>Initiated: Satrted application process but not yet completely filled the form. This is usually
                      handled by the system</p>
                    <p>Submitted: Completed filling sand submitted the form. This is also handled by the system</p>
                    <p>Paid: Paid the application fees and will?has been called in for interview. This is usually
                      handled manually by the management</p>
                    <p>Interviewed: Interview had been conducted successfully. All handled by the management</p>
                    <p>Admitted: Admitted into te school, now a student of <?= htmlspecialchars($SCH['name']) ?>. Handled by the managemnt
                      also</p>
                    <p>Rejected: Admission was not successful, can contact school for furtherenquiry, handled by the
                      management</p>
                  </div>
                </div>


                <div class="form-row">
                  <div class="form-group col-12">
                    <label for="status">status</label>
                    <select id="status" class="form-control select2" required name="status">
                      <option value=''>Select status</option>
                      <option value='Initiated'>Initiated</option>

                      <option value='Submitted'>Submitted</option>

                      <option value='Paid'>Paid</option>

                      <option value='Interviewed'>Interviewed</option>

                      <option value='Admitted'>Admitted</option>

                      <option value='Rejected'>Rejected</option>

                    </select>
                  </div>
                </div>

              </div>
              <div class="modal-footer d-flex justify-content-between">
                <button type="submit" class="btn mb-2 btn-primary w-100">Update Application Status </button>
              </div>
            </form>
          </div>
        </div>
      </div> <!-- new event modal -->

      <!-- Assign Warning Modal -->
      <div class="modal fade" id="warningModel" tabindex="-1" role="dialog" aria-labelledby="warningModelTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
            <div class="modal-header justify-content-center">
              <h5 class="modal-title text-center" id="warningModelTitle">Confirm Admission</h5>
            </div>
            <div class="modal-body">Are you sure you want to grant admission to this student?</div>
            <div class="modal-footer">
              <button type="button" class="btn mb-2 btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn mb-2 btn-primary" id="link_button">Grant Admission</button>
            </div>
          </div>
        </div>
      </div>




      <!-- Loading Modal -->
      <div class="modal fade" id="loadingModal" tabindex="-1" role="dialog" aria-labelledby="loadingModalTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="card col-12 loader">
            <div class="mt-4" style="align-self: center">
              <div class="logo mb-3">
                <img src="../logo.jpg" alt="Grit Hall Academy Logo">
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
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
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



  <script>
    // Function to display a popup message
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
      }, 3000);
    }


    // Assign Class Teacher js
    document.querySelectorAll(".change_status").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();

        $.ajax({
          type: 'POST',
          url: 'change_application_status.php',
          data: $(this).serialize(),
          dataType: 'json',
          success: function (response) {
            $('#eventModal').modal('hide');
            if (response.success) {
              displayPopup(response.message, true);
              // Refresh the page after 2 seconds
              setTimeout(function () {
                location.reload();
              }, 3000);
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


    $(document).ready(function () {
      // Bound on the document: the list shows 16 rows at a time, and rows on the other pages
      // (or found with Search) are not in the page yet when this runs.
      $(document).on('submit', '.update_form', function (event) {
        event.preventDefault(); // Prevent the default form submission

        // Serialize form data
        var formData = $(this).serialize();

        // Show confirmation modal
        $('#warningModel').modal('show');

        // Add click event listener to the confirmation button
        $('#link_button').off('click').on('click', function grantAdmission() {
          // Submit form data via AJAX
          $.ajax({
            url: 'grant-admission.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            beforeSend: function () {
              $('#loadingModal').modal({
                backdrop: 'static',
                keyboard: false
              });
            },
            success: function (response) {
              setTimeout(function () {
                $('#loadingModal').modal('hide');

                // Handle the response
                if (response.success) {
                  $('#warningModel').modal('hide');
                  displayPopup(response.message, true);
                  setTimeout(function () {
                    location.reload();
                  }, 3000);
                } else if (response.code === 'possible_duplicate') {
                  if (confirm(response.message)) {
                    formData += '&allow_duplicate=1';
                    grantAdmission();
                  }
                } else {
                  displayPopup(response.message, false);
                }
              }, 500)
            },
            error: function (xhr, status, error) {
              console.error(xhr.responseText);
              setTimeout(function () { $('#loadingModal').modal('hide'); }, 500);
              displayPopup((xhr.responseJSON && xhr.responseJSON.message) || 'The request did not go through. Please try again.', false);
            }
          });

        });
      });
    });
  </script>
</body>

</html>
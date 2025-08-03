<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Dashboard | Grithal Academy</title>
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

    .hidden-text1 {
      overflow: hidden;
      transition: height 0.5s ease-in-out;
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
        <!-- <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li> -->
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
                <img src="https://grithallacademy.com.ng/uploads/parent-profiles/<?= $photo ?>" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="https://grithallacademy.com.ng/uploads/parent-profiles/placeholder.png" alt="..." class="avatar-img rounded-circle">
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
          <li class="nav-item active">
            <a class="nav-link text-primary" href="#">
              <i class="fe fe-codesandbox fe-16"></i>
              <span class="ml-3 item-text">Dashboard</span>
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
            <a class="nav-link" href="invoices.php">
              <i class="fe fe-dollar-sign  fe-16"></i>
              <span class="ml-3 item-text">Invoices</span>
              </i>
            </a>
          </li>

          <!-- Admission -->
          <p class="text-muted nav-heading mt-4 mb-1">
            <span>Optional</span>
          </p>
          <ul class="navbar-nav flex-fill w-100 mb-2">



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


          </ul>

          <!-- Store -->
          <p class="text-muted nav-heading mt-4 mb-1">
            <span>Store</span>
          </p>
          <ul class="navbar-nav flex-fill w-100 mb-2">
            <li class="nav-item">
              <a class="nav-link" href="store.php">
                <i class="fe fe-shopping-cart fe-16"></i>
                <span class="ml-3 item-text">Store</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="orders.php">
                <i class="fe fe-shopping-bag  fe-16"></i>
                <span class="ml-3 item-text">Orders</span>
                </i>
              </a>
            </li>


          </ul>

          <!-- Extra -->
          <p class="text-muted nav-heading mt-4 mb-1">
            <span>Extra</span>
          </p>
          <ul class="navbar-nav flex-fill w-100 mb-2">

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
            </li> -->

            <li class="nav-item">
              <a class="nav-link" href="disable-student.php">
                <i class="fe fe-info fe-16"></i>
                <span class="ml-3 item-text">About Grithal</span>
                </i>
              </a>
            </li>

          </ul>
      </nav>
    </aside>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center mb-2">
              <div class="col">
                <h2 class="h5 page-title">Good day <?php
                                                    if ($gender == 'Male') {
                                                      echo 'Mr';
                                                    } elseif ($gender == 'Female') {
                                                      echo 'Mrs';
                                                    } ?>
                  <?= $full_name; ?>
                </h2>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 col-xl-6 mb-4">
                <div class="card shadow bg-primary text-white border-0">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-primary-light">
                          <i class="fe fe-16 fe-user text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-muted mb-0">Dependants</p>
                        <span class="h3 mb-0 text-white">
                          <?php
                          $query = "SELECT * FROM parent_student WHERE parent_id = :user";
                          $stmt = $pdo->prepare($query);
                          $stmt->bindParam(':user', $user_id);
                          $stmt->execute();
                          $my_students = $stmt->fetchAll(PDO::FETCH_ASSOC);

                          if (count($my_students) > 1) {
                            echo count($my_students) . "  <span class='small text-muted'>In Total</span>";
                          } else {
                            echo count($my_students);
                          };
                          ?>
                        </span>

                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-6 col-xl-6 mb-4">
                <div class="card shadow border-0">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-primary">
                          <i class="fe fe-16 fe-book text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-muted mb-0">Invoices</p>
                        <span class="h3 mb-0">
                          <?php
                          $query = "SELECT * FROM invoices WHERE parent_id = :user";
                          $stmt = $pdo->prepare($query);
                          $stmt->bindParam(':user', $user_id);
                          $stmt->execute();
                          $my_invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

                          if (count($my_invoices) > 1) {
                            echo count($my_invoices) . "  <span class='small text-muted'>Invoices</span>";
                          } else {
                            echo count($my_invoices) . "  <span class='small text-primary'>Invoice</span>";
                          };
                          ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>


            </div> <!-- end section -->

            <div class="row">
              <!-- Recent orders -->
              <div class="col-md-8">
                <div class="card shadow">
                  <div class="card-body">

                    <!-- table -->
                    <table class="table table-borderless table-hover">
                      <thead>
                        <tr>

                          <th>Photo</th>
                          <th>Admission No.</th>
                          <th>Name</th>
                          <th>Class</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {
                          $sql = "SELECT DISTINCT s.firstName, s.id, s.admission_no, s.photo, s.gender, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class
                          FROM students s
                          INNER JOIN classes c ON s.class_id = c.id
                          INNER JOIN parent_student p ON p.student_id = s.id
                          WHERE s.status = 1 AND p.parent_id = :user";

                          $stmt = $pdo->prepare($sql);
                          $stmt->bindParam(':user', $user_id);
                          $stmt->execute();
                          $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                          // Handle database error
                          echo 'Error: ' . $e->getMessage();
                          die();
                        }

                        foreach ($students as $index => $student) : ?>

                          <tr>
                            <form action="student.php" method="post">

                              <td>
                                <span class="avatar avatar-sm mb-2">
                                  <?php
                                  if ($student['photo'] == null) {
                                    if ($student['gender'] == 'female') { ?>
                                      <img src="https://grithallacademy.com.ng/uploads/profile-pictures/2.jpeg" alt="Profile picture" class="avatar-img rounded-circle">
                                    <?php } else { ?>
                                      <img src="https://grithallacademy.com.ng/uploads/profile-pictures/1.jpeg" alt="Profile picture" class="avatar-img rounded-circle">
                                    <?php }
                                  } else { ?>
                                    <img src="https://grithallacademy.com.ng/uploads/profile-pictures/<?= $student['photo'] ?>" alt="Profile picture" class="avatar-img rounded-circle">
                                  <?php } ?>
                                </span>
                              </td>
                              <td>
                                <?= $student['admission_no'] ?>
                              </td>
                              <td>
                                <?= $student['full_name'] ?>
                              </td>
                              <td>
                                <?= $student['class'] ?>
                              </td>


                              <input type="hidden" name="admission_no" value="<?= $student['admission_no'] ?>">
                            </form>
                          </tr>
                        <?php endforeach; ?>

                      </tbody>
                    </table>

                  </div>
                </div>
              </div> <!-- / .col-md-8 -->

              <script>
                const trs = document.querySelectorAll('tr');
                trs.forEach(tr => {
                  tr.addEventListener('click', () => {
                    const form = tr.querySelector('form');
                    form.submit();
                  })
                })
              </script>



              <!-- Recent Activity -->
              <div class="col-md-4">
                <div class="card shadow eq-card timeline">
                  <div class="card-header">
                    <strong class="card-title">Holiday Activities</strong>
                    <a class="float-right small text-muted" href="timeline.php">View all</a>
                  </div>
                  <div class="card-body" data-simplebar>
                    <div class="pb-3 timeline-item item-success">
                      <div class="pl-5">
                        <div class="mb-2 small"><strong>Stories of the sahabas</strong></div>
                        <div class="card d-inline-flex mb-2">
                          <div class="card-body bg-light small py-2 px-3 text-container" style="border-radius: 8px;">
                            <span class="visible-text1"></span>
                            <span class="hidden-text1 collapse"></span>
                            <a href="#" style="text-decoration: none;" class="read-more" data-toggle="collapse" data-target=".hidden-text1">Toggle Text</a>
                          </div>
                        </div>
                        <p class="small text-muted">5th - 30th Aug</p>
                      </div>
                    </div>

                    <div class="pb-3 timeline-item item-success">
                      <div class="pl-5">
                        <div class="mb-2 small"><strong>Summer lesson</strong></div>
                        <div class="card d-inline-flex mb-2">
                          <div class="card-body bg-light small py-2 px-3 text-container" style="border-radius: 8px;">
                            <span class="visible-text2"></span>
                            <span class="hidden-text2 collapse"></span>
                            <a href="#" style="text-decoration: none;" class="read-more" data-toggle="collapse" data-target=".hidden-text2">Toggle Text</a>
                          </div>
                        </div>
                        <p class="small text-muted">5th - 30th Aug</p>
                      </div>
                    </div>

                    <script>
                      const text1 = "Join us for an inspiring event, where we delve into the remarkable lives of the companions of the Prophet Muhammad (peace be upon him). Discover their unwavering faith, courage, and dedication as we share captivating tales that highlight their contributions to Islam and humanity. This event promises to be a journey of reflection and inspiration, perfect for all ages. Don’t miss the chance to learn from the exemplary lives of these noble figures and strengthen your connection to our rich Islamic heritage. Mark your calendars and be part of this enlightening experience!";
                      const visibleText1 = text1.split(" ").slice(0, 15).join(" ");
                      const hiddenText1 = text1.split(" ").slice(15).join(" ");

                      document.querySelector(".visible-text1").innerText = visibleText1;
                      document.querySelector(".hidden-text1").innerText = hiddenText1;

                      const text2 = "Get ready for an enriching experience with our Summer Lesson series! This summer, we invite you to engage in a variety of interactive and educational sessions designed to inspire and empower. Whether you're looking to deepen your knowledge, develop new skills, or simply enjoy a fun learning environment, our summer lessons cater to all interests and age groups. Join us for a season of growth, creativity, and connection as we explore exciting topics and foster a love for learning. Don’t miss out on this opportunity to make the most of your summer—enroll today!";
                      const visibleText2 = text2.split(" ").slice(0, 15).join(" ");
                      const hiddenText2 = text2.split(" ").slice(15).join(" ");

                      document.querySelector(".visible-text2").innerText = visibleText2;
                      document.querySelector(".hidden-text2").innerText = hiddenText2;
                    </script>

                    <script>
                      $(document).ready(function() {
                        $('.read-more').on('click', function(event) {
                          event.preventDefault();
                          var $this = $(this);
                          var target = $($this.data('target'));

                          if (target.hasClass('show')) {
                            target.removeClass('show');
                            $this.text('Toggle');
                          } else {
                            target.addClass('show');
                            $this.text('Toggle');
                          }
                        });
                      });
                    </script>
                  </div>
                  <!-- / .card-body -->
                </div> <!-- / .card -->
              </div> <!-- / .col-md-3 -->
            </div> <!-- end section -->

          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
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
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-award fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Dashboard</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../assessments" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-shopping-bag  fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Shop</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../curriculum" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-user-plus  fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Application</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../resources" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-unlock  fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">My Profile</p>
                  </a>
                </div>
              </div>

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
  <script src="../js/apexcharts.index.js"></script>
  <script src='../js/jquery.mask.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <script src='../js/jquery.steps.min.js'></script>
  <script src='../js/jquery.validate.min.js'></script>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/dropzone.min.js'></script>
  <script src='../js/uppy.min.js'></script>
  <script src='../js/quill.min.js'></script>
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
        console.log('Upload complete! We’ve uploaded these files:', result.successful)
      });
    }
  </script>
  <script src="../js/apps.js"></script>
  <!-- Global site tag (gtag.js) - Google Analytics -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=UA-56159088-1"></script>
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
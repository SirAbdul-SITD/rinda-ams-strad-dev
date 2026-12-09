<?php require_once '../settings.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Rinda AMS - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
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
            <span class="dot dot-md bg-success"></span>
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
            <h2 class="h3 mb-0 page-title">Tickets</h2>
            <div class="row align-items-center my-4">
              <div class="col-md-6">
                <div id="chart-box">
                  <div id="donutChartWidget"></div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="row align-items-center my-2">
                  <div class="col">
                    <strong>Completed</strong><br / />
                    <span class="my-0 text-muted small">+85%</span>
                  </div>
                  <div class="col-auto">
                    <strong class="my-0">1200</strong>
                  </div>
                  <div class="col-3">
                    <div class="progress" style="height: 4px;">
                      <div class="progress-bar bg-success" role="progressbar" style="width: 85%" aria-valuenow="85"
                        aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                  </div>
                </div>
                <div class="row align-items-center my-2">
                  <div class="col">
                    <strong>Processing</strong><br / />
                    <span class="my-0 text-muted small">+60%</span>
                  </div>
                  <div class="col-auto">
                    <strong>80</strong>
                  </div>
                  <div class="col-3">
                    <div class="progress" style="height: 4px;">
                      <div class="progress-bar bg-primary" role="progressbar" style="width: 75%" aria-valuenow="75"
                        aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                  </div>
                </div>
                <div class="row align-items-center my-2">
                  <div class="col">
                    <strong>Assigned</strong>
                    <div class="my-0 text-muted small">+2%</div>
                  </div>
                  <div class="col-auto">
                    <strong>262</strong>
                  </div>
                  <div class="col-3">
                    <div class="progress" style="height: 4px;">
                      <div class="progress-bar bg-warning" role="progressbar" style="width: 20%" aria-valuenow="20"
                        aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                  </div>
                </div>
                <div class="row align-items-center my-2">
                  <div class="col">
                    <strong>Pending</strong>
                    <div class="my-0 text-muted small">+6%</div>
                  </div>
                  <div class="col-auto">
                    <strong>26</strong>
                  </div>
                  <div class="col-3">
                    <div class="progress" style="height: 4px;">
                      <div class="progress-bar" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0"
                        aria-valuemax="100"></div>
                    </div>
                  </div>
                </div>
              </div> <!-- .col-md-12 -->
            </div> <!-- .row -->
            <div class="row items-align-center my-4  d-none d-lg-flex">
              <div class="col-md">
                <ul class="nav nav-pills justify-content-start">
                  <li class="nav-item">
                    <a class="nav-link active bg-transparent pr-2 pl-0 text-primary" href="#">All <span
                        class="badge badge-pill bg-primary text-white ml-2">164</span></a>
                  </li>
                  <li class="nav-item">
                    <a class="nav-link text-muted px-2" href="#">Pending <span
                        class="badge badge-pill bg-white border text-muted ml-2">64</span></a>
                  </li>
                  <li class="nav-item">
                    <a class="nav-link text-muted px-2" href="#">Processing <span
                        class="badge badge-pill bg-white border text-muted ml-2">48</span></a>
                  </li>
                  <li class="nav-item">
                    <a class="nav-link text-muted px-2" href="#">Completed <span
                        class="badge badge-pill bg-white border text-muted ml-2">52</span></a>
                  </li>
                </ul>
              </div>
              <div class="col-md-auto ml-auto text-right">
                <span class="small bg-white border py-1 px-2 rounded mr-2">
                  <a href="#" class="text-muted"><i class="fe fe-x mx-1"></i></a>
                  <span class="text-muted">Status : <strong>Pending</strong></span>
                </span>
                <span class="small bg-white border py-1 px-2 rounded mr-2">
                  <a href="#" class="text-muted"><i class="fe fe-x mx-1"></i></a>
                  <span class="text-muted">April 14, 2020 - May 13, 2020</span>
                </span>
                <button type="button" class="btn" data-toggle="modal" data-target=".modal-slide"><span
                    class="fe fe-filter fe-16 text-muted"></span></button>
                <button type="button" class="btn"><span class="fe fe-refresh-ccw fe-16 text-muted"></span></button>
              </div>
            </div>
            <div class="row">
              <div class="col-md-12">
                <!-- table -->
                <table class="table table-borderless table-striped">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th></th>
                      <th>Subject</th>
                      <th>Create At</th>
                      <th>Status</th>
                      <th>Updated At</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td class="text-muted small">2007</td>
                      <td class="text-center"><span class="dot dot-lg bg-secondary mr-2"></span></td>
                      <th scope="col">sed, sapien. Nunc pulvinar arcu et pede. Nunc sed</th>
                      <td class="text-muted small">Apr 29, 2020</td>
                      <td>
                        <span class="small text-muted">Completed</span>
                        <div class="progress mt-2" style="height: 3px;">
                          <div class="progress-bar bg-success" role="progressbar" style="width: 100%"
                            aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </td>
                      <td class="text-muted small">May 9, 2020</td>
                      <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                          <span class="text-muted sr-only">Action</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <a class="dropdown-item" href="#">Edit</a>
                          <a class="dropdown-item" href="#">Remove</a>
                          <a class="dropdown-item" href="#">Assign</a>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted small">2053</td>
                      <td class="text-center"><span class="dot dot-lg bg-success mr-2"></span></td>
                      <th scope="col">lorem eu metus. In lorem. Donec elementum, lorem ut</th>
                      <td class="text-muted small">May 4, 2020</td>
                      <td>
                        <span class="small text-muted">Completed</span>
                        <div class="progress mt-2" style="height: 3px;">
                          <div class="progress-bar bg-success" role="progressbar" style="width: 100%"
                            aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </td>
                      <td class="text-muted small">May 2, 2020</td>
                      <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                          <span class="text-muted sr-only">Action</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <a class="dropdown-item" href="#">Edit</a>
                          <a class="dropdown-item" href="#">Remove</a>
                          <a class="dropdown-item" href="#">Assign</a>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted small">2569</td>
                      <td class="text-center"><span class="dot dot-lg bg-secondary mr-2"></span></td>
                      <th scope="col">sagittis. Duis gravida. Praesent eu</th>
                      <td class="text-muted small">May 7, 2020</td>
                      <td>
                        <span class="small text-muted">Pending</span>
                        <div class="progress mt-2" style="height: 3px;">
                          <div class="progress-bar bg-success" role="progressbar" style="width: 0%" aria-valuenow="0"
                            aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </td>
                      <td class="text-muted small">May 9, 2020</td>
                      <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                          <span class="text-muted sr-only">Action</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <a class="dropdown-item" href="#">Edit</a>
                          <a class="dropdown-item" href="#">Remove</a>
                          <a class="dropdown-item" href="#">Assign</a>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted small">2192</td>
                      <td class="text-center"><span class="dot dot-lg bg-primary mr-2"></span></td>
                      <th scope="col">mattis semper, dui lectus rutrum urna, nec luctus</th>
                      <td class="text-muted small">May 5, 2020</td>
                      <td>
                        <span class="small text-muted">Processing</span>
                        <div class="progress mt-2" style="height: 3px;">
                          <div class="progress-bar bg-primary" role="progressbar" style="width: 50%" aria-valuenow="50"
                            aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </td>
                      <td class="text-muted small">Apr 27, 2020</td>
                      <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                          <span class="text-muted sr-only">Action</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <a class="dropdown-item" href="#">Edit</a>
                          <a class="dropdown-item" href="#">Remove</a>
                          <a class="dropdown-item" href="#">Assign</a>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted small">2028</td>
                      <td class="text-center"><span class="dot dot-lg bg-success mr-2"></span></td>
                      <th scope="col">at arcu. Vestibulum ante ipsum</th>
                      <td class="text-muted small">May 2, 2020</td>
                      <td>
                        <span class="small text-muted">Assigned</span>
                        <div class="progress mt-2" style="height: 3px;">
                          <div class="progress-bar bg-warning" role="progressbar" style="width: 20%" aria-valuenow="20"
                            aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </td>
                      <td class="text-muted small">May 4, 2020</td>
                      <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                          <span class="text-muted sr-only">Action</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <a class="dropdown-item" href="#">Edit</a>
                          <a class="dropdown-item" href="#">Remove</a>
                          <a class="dropdown-item" href="#">Assign</a>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted small">2673</td>
                      <td class="text-center"><span class="dot dot-lg bg-primary mr-2"></span></td>
                      <th scope="col">dui nec urna suscipit nonummy. Fusce fermentum fermentum</th>
                      <td class="text-muted small">May 13, 2020</td>
                      <td>
                        <span class="small text-muted">Processing</span>
                        <div class="progress mt-2" style="height: 3px;">
                          <div class="progress-bar bg-primary" role="progressbar" style="width: 50%" aria-valuenow="50"
                            aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </td>
                      <td class="text-muted small">May 3, 2020</td>
                      <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                          <span class="text-muted sr-only">Action</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <a class="dropdown-item" href="#">Edit</a>
                          <a class="dropdown-item" href="#">Remove</a>
                          <a class="dropdown-item" href="#">Assign</a>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted small">2698</td>
                      <td class="text-center"><span class="dot dot-lg bg-primary mr-2"></span></td>
                      <td>habitant morbi tristique senectus et</td>
                      <td class="text-muted small">May 7, 2020</td>
                      <td>
                        <span class="small text-muted">Completed</span>
                        <div class="progress mt-2" style="height: 3px;">
                          <div class="progress-bar bg-success" role="progressbar" style="width: 100%"
                            aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </td>
                      <td class="text-muted small">May 8, 2020</td>
                      <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                          <span class="text-muted sr-only">Action</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <a class="dropdown-item" href="#">Edit</a>
                          <a class="dropdown-item" href="#">Remove</a>
                          <a class="dropdown-item" href="#">Assign</a>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted small">2382</td>
                      <td class="text-center"><span class="dot dot-lg bg-secondary mr-2"></span></td>
                      <td>arcu. Vestibulum ut eros non enim</td>
                      <td class="text-muted small">May 2, 2020</td>
                      <td>
                        <span class="small text-muted">Assigned</span>
                        <div class="progress mt-2" style="height: 3px;">
                          <div class="progress-bar bg-warning" role="progressbar" style="width: 20%" aria-valuenow="20"
                            aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </td>
                      <td class="text-muted small">Apr 30, 2020</td>
                      <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                          <span class="text-muted sr-only">Action</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <a class="dropdown-item" href="#">Edit</a>
                          <a class="dropdown-item" href="#">Remove</a>
                          <a class="dropdown-item" href="#">Assign</a>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted small">2582</td>
                      <td class="text-center"><span class="dot dot-lg bg-success mr-2"></span></td>
                      <th scope="col">ipsum sodales purus, in molestie tortor nibh</th>
                      <td class="text-muted small">May 2, 2020</td>
                      <td>
                        <span class="small text-muted">Completed</span>
                        <div class="progress mt-2" style="height: 3px;">
                          <div class="progress-bar bg-success" role="progressbar" style="width: 100%"
                            aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </td>
                      <td class="text-muted small">May 6, 2020</td>
                      <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                          <span class="text-muted sr-only">Action</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <a class="dropdown-item" href="#">Edit</a>
                          <a class="dropdown-item" href="#">Remove</a>
                          <a class="dropdown-item" href="#">Assign</a>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted small">2811</td>
                      <td class="text-center"><span class="dot dot-lg bg-secondary mr-2"></span></td>
                      <th scope="col">non, bibendum sed, est. Nunc laoreet lectus quis</th>
                      <td class="text-muted small">Apr 5, 2020</td>
                      <td>
                        <span class="small text-muted">Processing</span>
                        <div class="progress mt-2" style="height: 3px;">
                          <div class="progress-bar bg-primary" role="progressbar" style="width: 50%" aria-valuenow="50"
                            aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                      </td>
                      <td class="text-muted small">May 14, 2020</td>
                      <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                          <span class="text-muted sr-only">Action</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                          <a class="dropdown-item" href="#">Edit</a>
                          <a class="dropdown-item" href="#">Remove</a>
                          <a class="dropdown-item" href="#">Assign</a>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
                <nav aria-label="Table Paging" class="my-3">
                  <ul class="pagination justify-content-end mb-0">
                    <li class="page-item"><a class="page-link" href="#">Previous</a></li>
                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                    <li class="page-item"><a class="page-link" href="#">Next</a></li>
                  </ul>
                </nav>
              </div> <!-- .col -->
            </div> <!-- .row -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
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
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button>
            </div>
          </div>
        </div>
      </div>
      <!-- Menu Modal -->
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
  <script src="../js/apps.js"></script>
  <!-- Global site tag (gtag.js) - Google Analytics -->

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
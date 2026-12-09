<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Curriculum - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
              <img src="../assets/avatars/face-1.jpg" alt="..." class="avatar-img rounded-circle">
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
          <div class="col-12">
            <h2 class="page-title">Nigerian Curriculum</h2>
            <p> </p>
            <div class="row">
              <!-- simple table -->
              <div class="col-md-12 my-4">
                <div class="card shadow">
                  <div class="card-body">
                    <h5 class="card-title">NERDC Curriculum</h5>
                    <p class="card-text"></p>
                    <table class="table table-hover">
                      <thead>
                        <tr>
                          <th>ID</th>
                          <th>Class</th>
                          <th>Category</th>
                          <th>Browse</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr>
                          <td>1</td>
                          <td>Primary One</td>
                          <td>Primary</td>
                          <td><a href="curriculum.php?class=Primary%201" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>
                        <tr>
                          <td>2</td>
                          <td>Primary Two</td>
                          <td>Primary</td>
                          <td><a href="curriculum.php?class=Primary%202" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>
                        <!-- Continue adding rows for Primary Three to SS3 -->
                        <!-- Example for Primary Three -->
                        <tr>
                          <td>3</td>
                          <td>Primary Three</td>
                          <td>Primary</td>
                          <td><a href="curriculum.php?class=Primary%203" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>
                        <tr>
                          <td>4</td>
                          <td>Primary Four</td>
                          <td>Primary</td>
                          <td><a href="curriculum.php?class=Primary%204" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>

                        <!-- Primary Five -->
                        <tr>
                          <td>5</td>
                          <td>Primary Five</td>
                          <td>Primary</td>
                          <td><a href="curriculum.php?class=Primary%205" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>

                        <!-- Primary Six -->
                        <tr>
                          <td>6</td>
                          <td>Primary Six</td>
                          <td>Primary</td>
                          <td><a href="curriculum.php?class=Primary%206" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>

                        <tr>
                          <td>7</td>
                          <td>Jss One</td>
                          <td>Junior Secondary</td>
                          <td><a href="curriculum.php?class=Jss%201" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>
                        <tr>
                          <td>8</td>
                          <td>Jss Two</td>
                          <td>Junior Secondary</td>
                          <td><a href="curriculum.php?class=Jss%202" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>
                        <tr>
                          <td>9</td>
                          <td>Jss Three</td>
                          <td>Junior Secondary</td>
                          <td><a href="curriculum.php?class=Jss%203" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>


                        <tr>
                          <td>10</td>
                          <td>SSS One</td>
                          <td>Senior Secondary</td>
                          <td><a href="curriculum.php?class=SSS%201" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>
                        <tr>
                          <td>11</td>
                          <td>SSSS Two</td>
                          <td>Senior Secondary</td>
                          <td><a href="curriculum.php?class=SSS%202" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>
                        <tr>
                          <td>12</td>
                          <td>SSS Three</td>
                          <td>Senior Secondary</td>
                          <td><a href="curriculum.php?class=SSS%203" style="text-decoration: none;">Explore <span
                                class="fe fe-arrow-right"></span></a></td>

                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div> <!-- simple table -->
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
</body>

</html>
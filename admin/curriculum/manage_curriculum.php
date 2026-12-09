<?php
// Copied from staffs/academics/manage_curriculum.php
require('../settings.php');
if (isset($_GET['class'])) {
  $class = isset($_GET['class']) ? trim($_GET['class']) : '';
} else {
  die("Error: No class selected. Please go back and select a class.");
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
  <title>Curriculum - <?= htmlspecialchars($class) ?> | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
    .card { border-radius: 8px; }
    .main-content { padding-top: 10px !important; margin-top: 0 !important; }
    .container-fluid { padding-top: 0 !important; margin-top: 0 !important; }
  </style>
</head>
<body class="vertical light">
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
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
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
              <?php if ($gender == 'Female') { ?>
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
            <a class="dropdown-item text-muted" href="../profile">Profile</a>
            <a class="dropdown-item text-muted" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../change-password.php">Change password</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php include '../academics/sidebar.php'; ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center mb-4">
              <div class="col">
                <h2 class="mb-2 page-title">Curriculum Management - <?= htmlspecialchars($class) ?></h2>
                <p class="text-muted">Manage courses and materials for <?= htmlspecialchars($class) ?></p>
              </div>
              <div class="col-auto">
                <a href="curriculum.php" class="btn btn-secondary">
                  <i class="fe fe-arrow-left"></i> Back to Class Selection
                </a>
              </div>
            </div>
            <div class="row my-4">
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <h5 class="card-title">
                      <?= htmlspecialchars($class, ENT_QUOTES, 'UTF-8') ?>
                    </h5>
                    <p class="card-text">Choose a subject to view its curriculum</p>
                    <div class="toolbar row mb-3">
                      <div class="col">
                        <form class="form-inline">
                          <div class="form-row">
                            <div class="form-group col-auto ml-3">
                              <label class="my-1 mr-2 sr-only" for="subjectSelect">Status</label>
                              <?php
                              // Fetch subjects for the selected class (case-insensitive)
                              echo "<!-- DEBUG: class = '$class' -->";
                              $statement = $pdo->prepare("SELECT DISTINCT subject FROM curriculums WHERE LOWER(class) = LOWER(:class)");
                              $statement->execute([':class' => $class]);
                              // Create select options
                              echo '<select class="custom-select my-1 mr-sm-2" id="subjectSelect">';
                              echo '<option selected>Choose Subject...</option>';
                              while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                                $subj = htmlspecialchars($row['subject'], ENT_QUOTES, 'UTF-8');
                                echo '<option value="' . \$subj . '">' . \$subj . '</option>';
                              }
                              echo '</select>';
                              ?>
                            </div>
                          </div>
                        </form>
                      </div>
                      <div class="col ml-auto">
                        <div class="dropdown float-right">
                          <div class="form-group col-auto">
                            <label for="search" class="sr-only">Search</label>
                            <input type="text" class="form-control" id="search" value="" placeholder="Search Topics" oninput="filterTopics()">
                          </div>
                        </div>
                      </div>
                    </div>
                    <table class="table table-bordered id">
                      <thead>
                        <tr role="row">
                          <th>ID</th>
                          <th>Topic</th>
                          <th>Lesson Plan</th>
                          <th>Lesson Content</th>
                        </tr>
                      </thead>
                      <tbody id="tableBody">
                        <!-- The table body will be populated dynamically using JavaScript -->
                      </tbody>
                    </table>
                    <nav aria-label="Table Paging" class="mb-0 text-muted">
                      <ul class="pagination justify-content-end mb-0">
                        <li class="page-item"><a class="page-link" href="#">Previous</a></li>
                        <li class="page-item"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                        <li class="page-item"><a class="page-link" href="#">Next</a></li>
                      </ul>
                    </nav>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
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
    // Function to filter topics based on the search input
    function filterTopics() {
      var searchInput = document.getElementById("search").value.toLowerCase();
      var tableBody = document.getElementById("tableBody");
      var rows = tableBody.getElementsByTagName("tr");
      for (var i = 0; i < rows.length; i++) {
        var topicCell = rows[i].getElementsByTagName("td")[1];
        if (topicCell) {
          var topicText = topicCell.textContent || topicCell.innerText;
          if (topicText.toLowerCase().indexOf(searchInput) > -1) {
            rows[i].style.display = "";
          } else {
            rows[i].style.display = "none";
          }
        }
      }
    }
    // Add event listener for subject selection
    document.addEventListener("DOMContentLoaded", function() {
      var subjectSelect = document.getElementById("subjectSelect");
      if(subjectSelect) {
        subjectSelect.addEventListener("change", function() {
          var selectedSubject = this.value;
          populateTable(selectedSubject);
        });
      }
    });
    // Dummy populateTable function (replace with your actual logic)
    function populateTable(selectedSubject) {
      var tableBody = document.getElementById("tableBody");
      tableBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Curriculum topics for "' + selectedSubject + '" will appear here.</td></tr>';
    }
  </script>
  <script src="../js/apps.js"></script>
</body>
</html> 
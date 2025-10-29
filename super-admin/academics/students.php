<?php 
require('../settings.php');

try {
  // Prepare SQL statement to fetch student data
  $sql = "SELECT s.*, c.class
          FROM students s
          INNER JOIN classes c ON s.class_id = c.id
          WHERE s.status = 1";
  $stmt = $pdo->prepare($sql);
  $stmt->execute();
  $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  // Handle database error
  $error_message = 'Error: ' . $e->getMessage();
  $students = []; // Initialize as empty array to prevent errors
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="Student Management - Rinda AMS">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Students | Rinda AMS</title>
  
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
  
  <!-- Custom styles for this page -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary-color: #4e73df;
      --secondary-color: #858796;
      --success-color: #1cc88a;
      --info-color: #36b9cc;
      --warning-color: #f6c23e;
      --danger-color: #e74a3b;
    }

    body {
      font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    }

    .card { 
      border-radius: 12px; 
      box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
    }
    
    .stat-card { 
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
      color: white; 
      border: none;
    }
    
    .stat-card.success { 
      background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); 
    }
    
    .stat-card.warning { 
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); 
    }
    
    .stat-card.info { 
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); 
    }
    
    .circle {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 50px;
      height: 50px;
      border-radius: 50%;
    }
    
    .circle-sm {
      width: 40px;
      height: 40px;
    }
    
    .text-white-50 {
      color: rgba(255, 255, 255, 0.8) !important;
    }

    .card-header {
      background-color: #f8f9fc;
      border-bottom: 1px solid #e3e6f0;
      padding: 1rem 1.25rem;
    }

    .table th {
      border-top: none;
      font-weight: 600;
      font-size: 0.8rem;
      text-transform: uppercase;
      color: #5a5c69;
      background-color: #f8f9fc;
    }

    .table td {
      vertical-align: middle;
      padding: 1rem 0.75rem;
      border-color: #e3e6f0;
    }

    .badge {
      font-weight: 500;
      padding: 0.35em 0.65em;
      font-size: 0.75em;
    }

    .btn-sm {
      padding: 0.25rem 0.5rem;
      font-size: 0.75rem;
    }

    .action-btns .btn {
      margin-right: 0.25rem;
      border-radius: 0.35rem;
    }

    /* Responsive table */
    @media (max-width: 768px) {
      .table-responsive {
        display: block;
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
      }
      
      .table {
        width: 100%;
        margin-bottom: 1rem;
        color: #5a5c69;
      }
      
      .table th, .table td {
        white-space: nowrap;
      }
    }

    /* Status indicators */
    .status-indicator {
      display: inline-block;
      width: 10px;
      height: 10px;
      border-radius: 50%;
      margin-right: 5px;
    }

    .status-active {
      background-color: var(--success-color);
    }

    .status-inactive {
      background-color: var(--secondary-color);
    }

    /* Search and filter */
    .search-box {
      position: relative;
      max-width: 300px;
    }

    .search-box input {
      padding-left: 2.5rem;
      border-radius: 2rem;
      border: 1px solid #d1d3e2;
    }

    .search-box i {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: #b7b9cc;
    }

    /* Custom scrollbar */
    ::-webkit-scrollbar {
      width: 8px;
      height: 8px;
    }

    ::-webkit-scrollbar-track {
      background: #f1f1f1;
    }

    ::-webkit-scrollbar-thumb {
      background: #c1c9d4;
      border-radius: 4px;
    }

    ::-webkit-scrollbar-thumb:hover {
      background: #aab4c0;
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
            <span class="fe fe-bell fe-16"></span>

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
            <a class="dropdown-item" href="../profile">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <?php include 'sidebar.php'; ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <!-- Page Header -->
            <div class="row align-items-center mb-4">
              <div class="col-md-6">
                <h2 class="h3 mb-0 text-gray-800">Student Management</h2>
                <p class="text-muted mb-0">Manage and monitor all student records</p>
              </div>
              <!-- <div class="col-md-6 text-md-right">
                <a href="add_student.php" class="btn btn-primary">
                  <i class="fe fe-plus mr-2"></i>Add New Student
                </a>
              </div> -->
            </div>
            
            <!-- Stats Cards -->
            <div class="row mb-4">
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-users text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-50 mb-0">Total Students</p>
                        <span class="h3 mb-0 text-white"><?= count($students) ?></span>
                        <span class="small text-white-50">Active</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card success">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-check-circle text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-50 mb-0">Active Students</p>
                        <span class="h3 mb-0 text-white"><?= count($students) ?></span>
                        <span class="small text-white-50">Currently Enrolled</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card info">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-venus-mars text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-50 mb-0">Gender Ratio</p>
                        <span class="h3 mb-0 text-white">
                          <?php 
                            $male = count(array_filter($students, function($s) { return $s['gender'] === 'Male'; }));
                            $female = count($students) - $male;
                            echo "$male : $female";
                          ?>
                        </span>
                        <span class="small text-white-50">Male : Female</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow stat-card warning">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-white bg-opacity-25">
                          <i class="fe fe-16 fe-calendar text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-white-50 mb-0">New This Month</p>
                        <span class="h3 mb-0 text-white">0</span>
                        <span class="small text-white-50">Recently Enrolled</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Search and Filter -->
            <div class="card shadow mb-4">
              <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Student Records</h6>
                <div class="dropdown no-arrow">
                  <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                  </a>
                  <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in" aria-labelledby="dropdownMenuLink">
                    <div class="dropdown-header">Export Options:</div>
                    <a class="dropdown-item" href="#"><i class="fas fa-file-pdf text-danger mr-2"></i>Export as PDF</a>
                    <a class="dropdown-item" href="#"><i class="fas fa-file-excel text-success mr-2"></i>Export as Excel</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="#"><i class="fas fa-print text-gray-600 mr-2"></i>Print</a>
                  </div>
                </div>
              </div>
              <div class="card-body">
                <div class="row mb-4">
                  <div class="col-md-6">
                    <div class="search-box">
                      <i class="fe fe-search"></i>
                      <input type="text" class="form-control" id="searchInput" placeholder="Search students...">
                    </div>
                  </div>
                  <div class="col-md-6 text-md-right">
                    <div class="btn-group">
                      <button type="button" class="btn btn-outline-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fe fe-filter mr-2"></i>Filter
                      </button>
                      <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item" href="#">All Students</a>
                        <a class="dropdown-item" href="#">Active</a>
                        <a class="dropdown-item" href="#">Inactive</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="#">By Class</a>
                        <a class="dropdown-item" href="#">By Gender</a>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="table-responsive">
                  <table class="table table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead class="thead-light">
                      <tr>
                        <th>#</th>
                     
                        <th>Adm No.</th>
                           <th>Student</th>
                        <th>Class</th>
                        <th>Gender</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                      </tr>
                    </thead>
                      <tbody>
                        <?php
                        if (isset($error_message)) {
                          echo '<div class="alert alert-danger">' . $error_message . '</div>';
                        }

                        foreach ($students as $index => $student): ?>
                              <tr>
                                <td>
                                  <?= $index + 1 ?>
                                </td>
                                <td>
                                  <?= $student['admission_no'] ?>
                                </td>
                                <td>
                                  <?= $student['firstName'] . ' ' . $student['lastName'] ?>
                                </td>
                                <td>
                                  <?= $student['class'] ?>
                                </td>
                                <td>
                                  <?= $student['gender'] ?>
                                </td>
                                <td>
                                  <?= $student['religion'] ?>
                                </td>
                                <td>
                                  <?= $student['address'] ?>
                                </td>
                                <td>
                                  <button class="btn btn-sm dropdown-toggle more-horizontal" type="button"
                                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <span class="text-muted sr-only">Action</span>
                                  </button>
                                  <div class="dropdown-menu dropdown-menu-right">
                                    <form action="student.php" method="post">
                                      <input type="hidden" name="admission_no" value="<?= $student['admission_no'] ?>">
                                      <button type="submit" class="dropdown-item">View</button>
                                    </form>
                                    <form action="edit_student.php" method="post">
                                      <input type="hidden" name="admission_no" value="<?= $student['admission_no'] ?>">
                                      <button type="submit" class="dropdown-item">Edit</button>
                                    </form>
                                  </div>
                                </td>
                              </tr>
                        <?php endforeach; ?>

                      </tbody>
                    </table>
                  </div>
                </div>
              </div> <!-- simple table -->


            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->



      <!-- Notifications modal -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5> <button type="button" class="close"
                data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span> </button>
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
            <div class="modal-footer"> <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal"
                disabled>Clear All</button> </div>
          </div>
        </div>
      </div>


      <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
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
                <div class="col-6 text-center con-item">
                  <a href="../administration/" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-cpu fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Dashboard</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-user-plus fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Academics</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../lms" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-trello fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">E-Learning</p>
                  </a>
                </div>
                <div class="col-6 text-center con-item">
                  <a href="../messages" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-mail fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Messages</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../shop" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-shopping-bag fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Shop</p>
                  </a>
                </div>
                <div class="col-6 text-center con-item">
                  <a href="../hr/" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center text-white">
                      <i class="fe fe-users fe-32 align-self-center"></i>
                    </div>
                    <p class="text-secondary control-panel-text">HR</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../assessments" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-check-circle fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Assessments</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-settings fe-32 align-self-center text-muted"></i>
                    </div>
                    <p class="text-muted">Settings</p>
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
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script>
    $(document).ready(function() {
      // Initialize DataTable
      var table = $('#dataTable').DataTable({
        responsive: true,
        dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
             "<'row'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
        language: {
          paginate: {
            previous: '<i class="fas fa-angle-left"></i>',
            next: '<i class="fas fa-angle-right"></i>'
          },
          search: "",
          searchPlaceholder: "Search students...",
          lengthMenu: "Show _MENU_ entries",
          info: "Showing _START_ to _END_ of _TOTAL_ entries",
          infoEmpty: "No entries found",
          infoFiltered: "(filtered from _MAX_ total entries)",
          emptyTable: "No data available in table"
        },
        columnDefs: [
          { orderable: false, targets: [0, 7] } // Disable sorting on # and Actions columns
        ],
        order: [[1, 'asc']], // Sort by Student Name by default
        initComplete: function() {
          // Add custom search box
          $('.dataTables_filter input')
            .attr('placeholder', 'Search students...')
            .addClass('form-control form-control-sm')
            .css({
              'width': '250px',
              'display': 'inline-block',
              'margin-left': '10px'
            });
          
          // Initialize tooltips
          $('[data-toggle="tooltip"]').tooltip();
        }
      });

      // Custom search input
      $('#searchInput').on('keyup', function() {
        table.search(this.value).draw();
      });
    });

    // Confirm delete function
    function confirmDelete(admissionNo) {
      if (confirm('Are you sure you want to delete this student?')) {
        // Add your delete logic here
        console.log('Deleting student with admission no: ' + admissionNo);
        // You can make an AJAX call to delete the student
        // window.location.href = 'delete_student.php?admission_no=' + admissionNo;
      }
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
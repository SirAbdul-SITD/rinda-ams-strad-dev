<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Courses - Staff | <?= $school_name ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 8px;
      transition: transform 0.3s ease;
    }
    
    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    
    .stat-card-icon {
      font-size: 2rem;
      opacity: 0.3;
    }
    
    .action-buttons .btn {
      padding: 0.25rem 0.5rem;
      font-size: 0.875rem;
    }

    .sidebar-collapsed .sidebar-left {
      width: 60px;
    }
    .sidebar-collapsed .main-content {
      margin-left: 60px;
    }
    .sidebar-left {
      transition: width 0.3s ease;
    }
    .main-content {
      transition: margin-left 0.3s ease;
    }
    .navbar-toggler {
      cursor: pointer;
    }
    .alert-container {
      position: fixed;
      top: 20px;
      right: 20px;
      z-index: 9999;
    }
  </style>
</head>
<body class="vertical light">
  <div class="wrapper">
    <!-- Alert Container -->
    <div class="alert-container"></div>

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
            <div class="col-12 text-left">
              <p style="padding: 0%; margin: 0%;"><?= $full_name; ?></p>
              <strong><?= $account_type; ?></strong>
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
            <div class="row align-items-center mb-4">
              <div class="col">
                <h2 class="h5 page-title">Courses Management</h2>
                <p class="text-muted">Manage and access course materials</p>
              </div>
              <div class="col-auto">
                <button class="btn btn-primary" data-toggle="modal" data-target="#addCourseModal">
                  <i class="fe fe-plus fe-12 mr-2"></i>Add New Course
                </button>
              </div>
            </div>
            
            <!-- Stats Cards Row -->
            <div class="row mb-4">
              <?php
              // Get statistics data
              try {
                // Total Courses
                $stmt = $pdo->query("SELECT COUNT(*) as total_courses FROM courses");
                $total_courses = $stmt->fetch(PDO::FETCH_ASSOC)['total_courses'];
                
                // Total Students Enrolled (if student_courses table exists)
                $stmt = $pdo->query("SELECT COUNT(DISTINCT student_id) as total_students FROM student_courses");
                $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['total_students'] ?? 0;
                
              } catch (PDOException $e) {
                // Default values if query fails
                $total_courses = 0;
                $total_students = 0;
              }
              ?>
              
              <!-- Total Courses Card -->
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <p class="mb-0 text-muted">Total Courses</p>
                        <h3 class="mb-0"><?= number_format($total_courses) ?></h3>
                        <p class="mb-0 text-success">
                          <span class="text-muted">Available courses</span>
                        </p>
                      </div>
                      <div class="col-4 text-right">
                        <span class="fe fe-book fe-32 text-primary stat-card-icon"></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Students Enrolled Card -->
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <p class="mb-0 text-muted">Students Enrolled</p>
                        <h3 class="mb-0"><?= number_format($total_students) ?></h3>
                        <p class="mb-0 text-success">
                          <span class="text-muted">Active enrollments</span>
                        </p>
                      </div>
                      <div class="col-4 text-right">
                        <span class="fe fe-users fe-32 text-warning stat-card-icon"></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Courses Table -->
            <div class="row">
              <div class="col-md-12 mb-4">
                <div class="card shadow">
                  <div class="card-header">
                    <strong class="card-title">All Courses</strong>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table class="table table-hover" id="coursesTable">
                        <thead class="thead-light">
                          <tr>
                            <th>Thumbnail</th>
                          <th>Course Name</th>
                            <th>Subject</th>
                            <th>Class Level</th>
                            <th>Description</th>
                          <th>Status</th>
                            <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody>
                          <?php
                          // Get all courses (not just active ones)
                          try {
                            $stmt = $pdo->query("
                              SELECT c.*, ct.name as curriculum_type
                              FROM courses c
                              LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
                              ORDER BY c.created_at DESC
                            ");
                            $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (empty($courses)) {
                              echo '<tr><td colspan="7" class="text-center text-muted">No courses found.</td></tr>';
                            } else {
                              foreach ($courses as $course) {
                                $thumbnail = !empty($course['thumbnail']) ? '../../' . $course['thumbnail'] : '../assets/images/default-course.jpg';
                                $statusClass = ($course['status'] ?? 'active') === 'active' ? 'badge-success' : 'badge-secondary';
                                echo '
                                <tr>
                                  <td><img src="' . $thumbnail . '" alt="Course thumbnail" style="max-width: 80px; border-radius: 5px;"></td>
                                  <td>' . htmlspecialchars($course['course_name'] ?? '') . '</td>
                                  <td>' . htmlspecialchars($course['subject'] ?? '') . '</td>
                                  <td>' . htmlspecialchars($course['class_level'] ?? '') . '</td>
                                  <td>' . htmlspecialchars(substr($course['description'] ?? '', 0, 100)) . (strlen($course['description'] ?? '') > 100 ? '...' : '') . '</td>
                                  <td><span class="badge ' . $statusClass . '">' . ucfirst($course['status'] ?? 'active') . '</span></td>
                                  <td class="action-buttons">
                                    <a href="course-details.php?id=' . ($course['course_id'] ?? '') . '" class="btn btn-sm btn-info">
                                      <i class="fe fe-eye"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-primary edit-course" 
                                            data-id="' . ($course['course_id'] ?? '') . '"
                                            data-name="' . htmlspecialchars($course['course_name'] ?? '') . '"
                                            data-code="' . htmlspecialchars($course['course_code'] ?? '') . '"
                                            data-subject="' . htmlspecialchars($course['subject'] ?? '') . '"
                                            data-level="' . htmlspecialchars($course['level'] ?? '') . '"
                                            data-class="' . htmlspecialchars($course['class_level'] ?? '') . '"
                                            data-description="' . htmlspecialchars($course['description'] ?? '') . '"
                                            data-status="' . htmlspecialchars($course['status'] ?? 'active') . '"
                                            data-thumbnail="' . htmlspecialchars($course['thumbnail'] ?? '') . '"
                                            data-curriculum-type="' . htmlspecialchars($course['curriculum_type_id'] ?? '') . '">
                                      <i class="fe fe-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger delete-course" 
                                            data-id="' . ($course['course_id'] ?? '') . '">
                                      <i class="fe fe-trash-2"></i>
                                    </button>
                            </td>
                                </tr>';
                              }
                            }
                          } catch (PDOException $e) {
                            echo '<tr><td colspan="7" class="text-center text-muted">Unable to load courses.</td></tr>';
                          }
                          ?>
                      </tbody>
                    </table>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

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
                <p class="text-success">Academics</p>
              </a>
            </div>
            <div class="col-6 text-center">
              <a href="../assessments" style="text-decoration: none;">
                <div class="squircle bg-secondary justify-content-center">
                  <i class="fe fe-check-square fe-32 align-self-center text-white"></i>
                </div>
                <p class="text-secondary">Assessments</p>
              </a>
            </div>
          </div>
          <div class="row align-items-center">
            <div class="col-6 text-center">
              <a href="../curriculum" style="text-decoration: none;">
                <div class="squircle bg-secondary justify-content-center">
                  <i class="fe fe-book-open fe-32 align-self-center text-white"></i>
                </div>
                <p class="text-secondary">Curriculum</p>
              </a>
            </div>
            <div class="col-6 text-center">
              <a href="../resources" style="text-decoration: none;">
                <div class="squircle bg-secondary justify-content-center">
                  <i class="fe fe-archive fe-32 align-self-center text-white"></i>
                </div>
                <p class="text-secondary">Resources</p>
              </a>
            </div>
          </div>
          <div class="row align-items-center">
            <div class="col-6 text-center">
              <a href="../target" style="text-decoration: none;">
                <div class="squircle bg-secondary justify-content-center">
                  <i class="fe fe-trending-up fe-32 align-self-center text-white"></i>
                </div>
                <p class="text-secondary">Target</p>
              </a>
            </div>
            <div class="col-6 text-center">
              <a href="../profile" style="text-decoration: none;">
                <div class="squircle bg-secondary justify-content-center text-white">
                  <i class="fe fe-user fe-32 align-self-center"></i>
                </div>
                <p class="text-secondary">Profile</p>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Add Course Modal -->
  <div class="modal fade" id="addCourseModal" tabindex="-1" role="dialog" aria-labelledby="addCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addCourseModalLabel">Add New Course</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <form id="addCourseForm" method="post" enctype="multipart/form-data">
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="course_name">Course Name *</label>
                <input type="text" class="form-control" id="course_name" name="course_name" required>
              </div>
              <div class="form-group col-md-6">
                <label for="course_code">Course Code *</label>
                <input type="text" class="form-control" id="course_code" name="course_code" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="subject">Subject *</label>
                <input type="text" class="form-control" id="subject" name="subject" required>
              </div>
              <div class="form-group col-md-6">
                <label for="level">Level *</label>
                <select class="form-control" id="level" name="level" required>
                  <option value="">Select Level</option>
                  <option value="Beginner">Beginner</option>
                  <option value="Intermediate">Intermediate</option>
                  <option value="Advanced">Advanced</option>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="class_level">Class Level *</label>
                <select class="form-control" id="class_level" name="class_level" required>
                  <option value="">Select Class Level</option>
                  <option value="Primary 1">Primary 1</option>
                  <option value="Primary 2">Primary 2</option>
                  <option value="Primary 3">Primary 3</option>
                  <option value="Primary 4">Primary 4</option>
                  <option value="Primary 5">Primary 5</option>
                  <option value="Primary 6">Primary 6</option>
                  <option value="JSS 1">JSS 1</option>
                  <option value="JSS 2">JSS 2</option>
                  <option value="JSS 3">JSS 3</option>
                  <option value="SSS 1">SSS 1</option>
                  <option value="SSS 2">SSS 2</option>
                  <option value="SSS 3">SSS 3</option>
                </select>
              </div>
              <div class="form-group col-md-6">
                <label for="curriculum_type_id">Curriculum Type *</label>
                <select class="form-control" id="curriculum_type_id" name="curriculum_type_id" required>
                  <option value="">Select Curriculum Type</option>
                  <?php
                  try {
                    $stmt = $pdo->query("SELECT id, name FROM curriculum_types ORDER BY name");
                    while ($row = $stmt->fetch()) {
                      echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['name']) . '</option>';
                    }
                  } catch (PDOException $e) {
                    error_log("Error fetching curriculum types: " . $e->getMessage());
                  }
                  ?>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label for="description">Description</label>
              <textarea class="form-control" id="description" name="description" rows="3"></textarea>
            </div>
            <div class="form-group">
              <label for="thumbnail">Course Thumbnail</label>
              <input type="file" class="form-control-file" id="thumbnail" name="thumbnail" accept="image/*">
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary" id="saveCourseBtn">Save Course</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Edit Course Modal -->
  <div class="modal fade" id="editCourseModal" tabindex="-1" role="dialog" aria-labelledby="editCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editCourseModalLabel">Edit Course</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <form id="editCourseForm">
            <input type="hidden" id="editCourseId" name="course_id">
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="editCourseName">Course Name *</label>
                <input type="text" class="form-control" id="editCourseName" name="course_name" required>
              </div>
              <div class="form-group col-md-6">
                <label for="editCourseCode">Course Code *</label>
                <input type="text" class="form-control" id="editCourseCode" name="course_code" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="editSubject">Subject *</label>
                <input type="text" class="form-control" id="editSubject" name="subject" required>
              </div>
              <div class="form-group col-md-6">
                <label for="editLevel">Level *</label>
                <select class="form-control" id="editLevel" name="level" required>
                  <option value="">Select Level</option>
                  <option value="Beginner">Beginner</option>
                  <option value="Intermediate">Intermediate</option>
                  <option value="Advanced">Advanced</option>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="editClassLevel">Class Level *</label>
                <select class="form-control" id="editClassLevel" name="class_level" required>
                  <option value="">Select Class Level</option>
                  <option value="Primary 1">Primary 1</option>
                  <option value="Primary 2">Primary 2</option>
                  <option value="Primary 3">Primary 3</option>
                  <option value="Primary 4">Primary 4</option>
                  <option value="Primary 5">Primary 5</option>
                  <option value="Primary 6">Primary 6</option>
                  <option value="JSS 1">JSS 1</option>
                  <option value="JSS 2">JSS 2</option>
                  <option value="JSS 3">JSS 3</option>
                  <option value="SSS 1">SSS 1</option>
                  <option value="SSS 2">SSS 2</option>
                  <option value="SSS 3">SSS 3</option>
                </select>
              </div>
              <div class="form-group col-md-6">
                <label for="editCurriculumType">Curriculum Type *</label>
                <select class="form-control" id="editCurriculumType" name="curriculum_type_id" required>
                  <option value="">Select Curriculum Type</option>
                  <?php
                  try {
                    $stmt = $pdo->query("SELECT id, name FROM curriculum_types ORDER BY name");
                    while ($row = $stmt->fetch()) {
                      echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['name']) . '</option>';
                    }
                  } catch (PDOException $e) {
                    error_log("Error fetching curriculum types: " . $e->getMessage());
                  }
                  ?>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="editStatus">Status *</label>
                <select class="form-control" id="editStatus" name="status" required>
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                  <option value="draft">Draft</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label for="editDescription">Description</label>
              <textarea class="form-control" id="editDescription" name="description" rows="3"></textarea>
            </div>
            <div class="form-group">
              <label for="editThumbnail">Course Thumbnail</label>
              <input type="file" class="form-control-file" id="editThumbnail" name="thumbnail" accept="image/*">
              <small class="form-text text-muted">Leave blank to keep current thumbnail</small>
              <div id="editThumbnailPreview" class="mt-2"></div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-primary" id="updateCourseBtn">Update Course</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="modal fade" id="deleteCourseModal" tabindex="-1" role="dialog" aria-labelledby="deleteCourseModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-xl" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="deleteCourseModalLabel">Confirm Delete</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="deleteCourseForm" method="post" action="delete-course.php">
          <input type="hidden" id="deleteCourseId" name="course_id">
          <div class="modal-body">
            <p>Are you sure you want to delete this course? This action cannot be undone.</p>
            <p class="text-danger"><strong>Warning:</strong> All related topics, materials, and enrollments will also be deleted.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger">Delete Course</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Scripts -->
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
  <script src="../js/select2.min.js"></script>
  <script src="../js/apps.js"></script>

  <script>
    // Function to show notifications
    function showNotification(type, message) {
      // Remove any existing alerts
      $('.alert').remove();
      
      // Create alert HTML
      var alertHtml = '<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' +
        message +
        '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
        '<span aria-hidden="true">&times;</span>' +
        '</button>' +
        '</div>';
      
      // Add the alert at the top of the page
      $('.container-fluid').prepend(alertHtml);
      
      // Scroll to the alert
      $('html, body').animate({
        scrollTop: $('.alert').offset().top - 20
      }, 500);
      
      // Auto-dismiss after 5 seconds
      setTimeout(function() {
        $('.alert').alert('close');
      }, 5000);
    }

    $(document).ready(function() {
      // Initialize SimpleBar for sidebar
      new SimpleBar(document.getElementById('leftSidebar'));

      // Menu button functionality
      $('.collapseSidebar').on('click', function() {
        $('.wrapper').toggleClass('sidebar-collapsed');
        $('.sidebar-left').toggleClass('sidebar-collapsed');
        $('.main-content').toggleClass('sidebar-collapsed');
      });

      // Initialize DataTable
      var table = $('#coursesTable').DataTable({
        "order": [[1, "desc"]],
        "pageLength": 10,
        "language": {
          "search": "Search courses:",
          "lengthMenu": "Show _MENU_ courses per page",
          "info": "Showing _START_ to _END_ of _TOTAL_ courses",
          "infoEmpty": "No courses found",
          "infoFiltered": "(filtered from _MAX_ total courses)"
        }
      });

      // Handle form submission for adding new course
      $('#addCourseForm').on('submit', function(e) {
        e.preventDefault();
        console.log('Form submitted');
        
        const formData = new FormData(this);
        
        // Log form data for debugging
        for (let pair of formData.entries()) {
          console.log(pair[0] + ': ' + pair[1]);
        }
        
        // Disable submit button and show loading state
        const submitBtn = $('#saveCourseBtn');
        const originalBtnText = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Adding...');
        
        $.ajax({
          url: 'save-course.php',
          type: 'POST',
          data: formData,
          processData: false,
          contentType: false,
          dataType: 'json',
          success: function(response) {
            console.log('Server response:', response);
            if (response.success) {
              // Show success message
              showNotification('success', response.message);
              // Close modal and reset form
              $('#addCourseModal').modal('hide');
              $('#addCourseForm')[0].reset();
              // Reload the page
              setTimeout(function() {
                location.reload();
              }, 1500);
            } else {
              // Show error message
              showNotification('danger', response.message || 'Error adding course');
              // Re-enable submit button
              submitBtn.prop('disabled', false).html(originalBtnText);
            }
          },
          error: function(xhr, status, error) {
            console.error('AJAX Error:', {
              status: status,
              error: error,
              response: xhr.responseText
            });
            
            let errorMessage = 'Error processing server response. Please try again.';
            
            try {
              // Try to parse the response as JSON
              const response = JSON.parse(xhr.responseText);
              if (response.message) {
                errorMessage = response.message;
              }
            } catch (e) {
              console.error('Error parsing error response:', e);
              // If we can't parse the response, use the raw response text
              if (xhr.responseText) {
                errorMessage = 'Server error: ' + xhr.responseText.substring(0, 100);
              }
            }
            
            showNotification('danger', errorMessage);
            // Re-enable submit button
            submitBtn.prop('disabled', false).html(originalBtnText);
          }
        });
      });

      // Handle edit course button click
      $(document).on('click', '.edit-course', function() {
        var courseId = $(this).data('id');
        var courseName = $(this).data('name');
        var courseCode = $(this).data('code');
        var subject = $(this).data('subject');
        var level = $(this).data('level');
        var classLevel = $(this).data('class');
        var description = $(this).data('description');
        var status = $(this).data('status');
        var thumbnail = $(this).data('thumbnail');
        var curriculumTypeId = $(this).data('curriculum-type');
        
        // Populate the edit form
        $('#editCourseId').val(courseId);
        $('#editCourseName').val(courseName);
        $('#editCourseCode').val(courseCode);
        $('#editSubject').val(subject);
        $('#editLevel').val(level);
        $('#editClassLevel').val(classLevel);
        $('#editDescription').val(description);
        $('#editCurriculumType').val(curriculumTypeId);
        $('#editStatus').val(status);
        
        // Show current thumbnail if exists
        if (thumbnail) {
          $('#editThumbnailPreview').html('<img src="../../' + thumbnail + '" alt="Current thumbnail" class="img-thumbnail" style="max-width: 200px;">');
        } else {
          $('#editThumbnailPreview').html('');
        }
        
        // Show the edit modal
        $('#editCourseModal').modal('show');
      });

      // Handle update course button click
      $('#updateCourseBtn').click(function() {
        // Disable the update button to prevent double submission
        $(this).prop('disabled', true);
        
        // Get form data
        var formData = new FormData($('#editCourseForm')[0]);
        
        // Validate required fields
        if (!formData.get('course_id') || !formData.get('course_name') || !formData.get('subject') || !formData.get('class_level')) {
          showNotification('danger', 'Please fill in all required fields');
          $(this).prop('disabled', false);
          return;
        }
        
        // Log the form data being sent
        console.log('Sending form data:', Object.fromEntries(formData));
        
        $.ajax({
          url: 'update-course.php',
          type: 'POST',
          data: formData,
          processData: false,
          contentType: false,
          dataType: 'json',
          success: function(response) {
            console.log('Server response:', response);
            
            if (response.success) {
              showNotification('success', response.message);
              // Close the modal
              $('#editCourseModal').modal('hide');
              // Reload the page after a short delay to show the success message
              setTimeout(function() {
                location.reload();
              }, 1500);
            } else {
              showNotification('danger', response.message || 'Failed to update course');
              // Re-enable the update button
              $('#updateCourseBtn').prop('disabled', false);
            }
          },
          error: function(xhr, status, error) {
            console.error('AJAX Error:', {
              status: status,
              error: error,
              response: xhr.responseText
            });
            
            var errorMessage = 'Error updating course';
            try {
              var response = JSON.parse(xhr.responseText);
              if (response.message) {
                errorMessage = response.message;
              }
            } catch (e) {
              console.error('Error parsing error response:', e);
              errorMessage += ': ' + error;
            }
            
            showNotification('danger', errorMessage);
            // Re-enable the update button
            $('#updateCourseBtn').prop('disabled', false);
          }
        });
      });

      // Handle delete course
      $(document).on('click', '.delete-course', function() {
        var courseId = $(this).data('id');
        $('#deleteCourseId').val(courseId);
        $('#deleteCourseModal').modal('show');
      });

      // Handle delete confirmation
      $('#deleteCourseForm').submit(function(e) {
        e.preventDefault();
        var courseId = $('#deleteCourseId').val();
        
        $.ajax({
          url: 'delete-course.php',
          type: 'POST',
          data: { course_id: courseId },
          success: function(response) {
            try {
              var result = JSON.parse(response);
              if (result.success) {
                $('#deleteCourseModal').modal('hide');
                location.reload(); // Reload the page to show updated data
                showNotification('success', 'Course deleted successfully!');
              } else {
                showNotification('danger', result.message || 'Error deleting course');
              }
            } catch (e) {
              showNotification('danger', 'Error processing server response');
            }
          },
          error: function() {
            showNotification('danger', 'Error connecting to server');
          }
        });
      });
    });
  </script>

</body>
</html> 
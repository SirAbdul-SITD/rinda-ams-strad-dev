<?php require_once('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Lessons Management - Staff | <?= $school_name ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="overpass-font.css" rel="stylesheet">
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
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }

    .stat-card-icon {
      font-size: 2rem;
      opacity: 0.3;
    }

    .action-buttons .btn {
      padding: 0.25rem 0.5rem;
      font-size: 0.875rem;
    }

    .modal-xl {
      max-width: 90%;
      /* Adjust width as needed */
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
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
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
            <a class="dropdown-item" href="../change-password.php">Change password</a>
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
            </a>
          </li>
        </ul>

        <!-- Academics -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Academics</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="students.php">
              <i class="fe fe-users fe-16"></i>
              <span class="ml-3 item-text">My Students</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="subjects.php">
              <i class="fe fe-server fe-16"></i>
              <span class="ml-3 item-text">My Subjects</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="classes.php">
              <i class="fe fe-home fe-16"></i>
              <span class="ml-3 item-text">My Classes</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="mark_attendance.php">
              <i class="fe fe-calendar fe-16"></i>
              <span class="ml-3 item-text">Mark Student Attendance</span>
            </a>
          </li>
        </ul>

        <!-- Learning -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Learning</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item active">
            <a class="nav-link text-primary" href="courses.php">
              <i class="fe fe-book fe-16"></i>
              <span class="ml-3 item-text">Lessons</span>
            </a>
          </li>
        </ul>

        <!-- General -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>General</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="all-students.php">
              <i class="fe fe-users fe-16"></i>
              <span class="ml-3 item-text">All Students</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="all-subjects.php">
              <i class="fe fe-server fe-16"></i>
              <span class="ml-3 item-text">All Subjects</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="all-classes.php">
              <i class="fe fe-home fe-16"></i>
              <span class="ml-3 item-text">All Classes</span>
            </a>
          </li>
        </ul>

      </nav>
    </aside>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center mb-4">
              <div class="col">
                <h2 class="h5 page-title">Lessons Management</h2>
              </div>
              <div class="col-auto">
                <button class="btn btn-primary" data-toggle="modal" data-target="#addCourseModal">
                  <i class="fe fe-plus fe-12 mr-2"></i>Add New Lesson
                </button>
              </div>
            </div>

            <!-- Stats Cards Row -->
            <div class="row mb-4">
              <?php
              // Get statistics data
              try {
                // Total Lessons created by this staff member
                try {
                  // Check which columns exist
                  $hasStaffId = false;
                  $hasCreatedBy = false;
                  try {
                    $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'staff_id'");
                    $hasStaffId = (bool) $stmt->fetch();
                    $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'created_by'");
                    $hasCreatedBy = (bool) $stmt->fetch();
                  } catch (PDOException $e) {
                    // Ignore column check errors
                  }
                  
                  if ($hasStaffId && $hasCreatedBy) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_lessons FROM courses WHERE staff_id = :user_id OR created_by = :user_id");
                    $stmt->execute([':user_id' => $user_id]);
                    $total_lessons = $stmt->fetch(PDO::FETCH_ASSOC)['total_lessons'] ?? 0;
                  } elseif ($hasCreatedBy) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_lessons FROM courses WHERE created_by = :user_id");
                    $stmt->execute([':user_id' => $user_id]);
                    $total_lessons = $stmt->fetch(PDO::FETCH_ASSOC)['total_lessons'] ?? 0;
                  } elseif ($hasStaffId) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_lessons FROM courses WHERE staff_id = :user_id");
                    $stmt->execute([':user_id' => $user_id]);
                    $total_lessons = $stmt->fetch(PDO::FETCH_ASSOC)['total_lessons'] ?? 0;
                  } else {
                    $total_lessons = 0;
                  }
                } catch (PDOException $e) {
                  $total_lessons = 0;
                }

                // Assessments Submitted for staff's assigned classes
                $stmt = $pdo->prepare("\n                  SELECT COUNT(*) AS total_submissions\n                  FROM assessment_marks am\n                  WHERE am.class_id IN (\n                    SELECT ac.class_id\n                    FROM assigned_classes ac\n                    WHERE ac.teacher_id = :user_id2\n                  )\n                ");
                $stmt->execute([':user_id2' => $user_id]);
                $total_submissions = $stmt->fetch(PDO::FETCH_ASSOC)['total_submissions'] ?? 0;

              } catch (PDOException $e) {
                // Default values if query fails
                $total_lessons = 0;
                $total_submissions = 0;
              }
              ?>

              <!-- Total Courses Card -->
              <div class="col-md-6 col-xl-6 mb-4">
                <div class="card shadow">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <p class="mb-0 text-muted">Total Lessons</p>
                        <h3 class="mb-0"><?= number_format($total_lessons) ?></h3>
                        <p class="mb-0 text-success">
                          <span class="text-muted">Available lessons</span>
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
              <div class="col-md-6 col-xl-6 mb-4">
                <div class="card shadow">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <p class="mb-0 text-muted">Assessments Submitted</p>
                        <h3 class="mb-0"><?= number_format($total_submissions) ?></h3>
                        <p class="mb-0 text-success">
                          <span class="text-muted">Total submissions</span>
                        </p>
                      </div>
                      <div class="col-4 text-right">
                        <span class="fe fe-check-square fe-32 text-warning stat-card-icon"></span>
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
                    <strong class="card-title">All Lessons</strong>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table class="table table-hover" id="coursesTable">
                        <thead class="thead-light">
                          <tr>
                            <th>Thumbnail</th>
                            <th>Lesson Name</th>
                            <th>Subject</th>
                            <th>Class Level</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Actions</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php
                          // Get courses created by this staff member
                          try {
                            $courses = [];
                            
                            // Check if staff_id and created_by columns exist
                            $hasStaffId = false;
                            $hasCreatedBy = false;
                            try {
                              $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'staff_id'");
                              $hasStaffId = (bool) $stmt->fetch();
                              $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'created_by'");
                              $hasCreatedBy = (bool) $stmt->fetch();
                            } catch (PDOException $e) {
                              // Ignore column check errors
                            }
                            
                            // Primary query: Get courses by staff ID
                            if ($hasStaffId && $hasCreatedBy) {
                              // Use both staff_id and created_by for maximum coverage
                              $stmt = $pdo->prepare("
                                SELECT c.*, ct.name as curriculum_type
                                FROM courses c
                                LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
                                WHERE c.staff_id = :user_id OR c.created_by = :user_id
                                ORDER BY c.created_at DESC
                              ");
                              $stmt->execute([':user_id' => $user_id]);
                              $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            } elseif ($hasCreatedBy) {
                              // Use created_by only
                              $stmt = $pdo->prepare("
                                SELECT c.*, ct.name as curriculum_type
                                FROM courses c
                                LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
                                WHERE c.created_by = :user_id
                                ORDER BY c.created_at DESC
                              ");
                              $stmt->execute([':user_id' => $user_id]);
                              $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            } elseif ($hasStaffId) {
                              // Use staff_id only
                              $stmt = $pdo->prepare("
                                SELECT c.*, ct.name as curriculum_type
                                FROM courses c
                                LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
                                WHERE c.staff_id = :user_id
                                ORDER BY c.created_at DESC
                              ");
                              $stmt->execute([':user_id' => $user_id]);
                              $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            } else {
                              // Fallback: No staff tracking columns available
                              $courses = [];
                            }

                            // Debug info (only show in development)
                            if (isset($_GET['debug']) && $_GET['debug'] == '1') {
                              echo '<tr><td colspan="7" class="text-center text-info">Debug: Found ' . count($courses) . ' courses for user ID ' . $user_id . '</td></tr>';
                            }
                            
                            if (empty($courses)) {
                              // Don't add the "no data" row here - let DataTables handle it
                              // echo '<tr><td colspan="7" class="text-center text-muted">No lessons found yet.</td></tr>';
                            } else {
                              foreach ($courses as $course) {
                                // Ensure all required fields have default values
                                $course_id = $course['course_id'] ?? 0;
                                $course_name = $course['course_name'] ?? 'Untitled Course';
                                $course_code = $course['course_code'] ?? '';
                                $subject = $course['subject'] ?? 'General';
                                $class_level = $course['class_level'] ?? 'N/A';
                                $description = $course['description'] ?? 'No description';
                                $status = $course['status'] ?? 'active';
                                $level = $course['level'] ?? '';
                                $curriculum_type_id = $course['curriculum_type_id'] ?? '';
                                // Truncate description if too long
                                $short_description = strlen($description) > 50 ? substr($description, 0, 50) . '...' : $description;
                                
                                echo '<tr>';
                                // Use icon or image for thumbnail
                                if (!empty($course['thumbnail'])) {
                                  $thumbnail = '../../' . $course['thumbnail'];
                                  echo '<td><img src="' . htmlspecialchars($thumbnail) . '" alt="Course thumbnail" style="max-width: 80px; height: 60px; object-fit: cover; border-radius: 5px;" onerror="this.innerHTML=\'<div class=\\\"d-flex align-items-center justify-content-center bg-primary text-white\\\" style=\\\"width: 80px; height: 60px; border-radius: 5px;\\\"><i class=\\\"fe fe-book fe-24\\\"></i></div>\'"></td>';
                                } else {
                                  echo '<td><div class="d-flex align-items-center justify-content-center bg-primary text-white" style="width: 80px; height: 60px; border-radius: 5px;"><i class="fe fe-book fe-24"></i></div></td>';
                                }
                                echo '<td>' . htmlspecialchars($course_name) . '</td>';
                                echo '<td>' . htmlspecialchars($subject) . '</td>';
                                echo '<td>' . htmlspecialchars($class_level) . '</td>';
                                echo '<td title="' . htmlspecialchars($description) . '">' . htmlspecialchars($short_description) . '</td>';
                                echo '<td><span class="badge badge-' . ($status === 'active' ? 'success' : ($status === 'inactive' ? 'secondary' : 'warning')) . '">' . ucfirst($status) . '</span></td>';
                                echo '<td class="action-buttons">';
                                echo '<a href="course-details.php?id=' . $course_id . '" class="btn btn-sm btn-info" title="View Details"><i class="fe fe-eye"></i></a> ';
                                echo '<button type="button" class="btn btn-sm btn-primary edit-course" title="Edit Course"';
                                echo ' data-id="' . $course_id . '"';
                                echo ' data-name="' . htmlspecialchars($course_name) . '"';
                                echo ' data-code="' . htmlspecialchars($course_code) . '"';
                                echo ' data-subject="' . htmlspecialchars($subject) . '"';
                                echo ' data-level="' . htmlspecialchars($level) . '"';
                                echo ' data-class="' . htmlspecialchars($class_level) . '"';
                                echo ' data-description="' . htmlspecialchars($description) . '"';
                                echo ' data-status="' . htmlspecialchars($status) . '"';
                                echo ' data-thumbnail="' . htmlspecialchars($course['thumbnail'] ?? '') . '"';
                                echo ' data-curriculum-type="' . htmlspecialchars($curriculum_type_id) . '">';
                                echo '<i class="fe fe-edit"></i></button>';
                                echo '</td>';
                                echo '</tr>';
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

  <!-- Add Course Modal -->
  <div class="modal fade" id="addCourseModal" tabindex="-1" role="dialog" aria-labelledby="addCourseModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-xl" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addCourseModalLabel">Add New Lesson</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="addCourseForm" method="post" action="save-course.php" enctype="multipart/form-data">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="courseName">Lesson Name *</label>
                  <input type="text" class="form-control" id="courseName" name="course_name" required>
                </div>
                <div class="form-group d-none">
                  <label for="courseCode">Course Code</label>
                  <input type="text" class="form-control" id="courseCode" name="course_code">
                </div>
                <div class="form-group d-none">
                  <label for="curriculumType">Curriculum Type</label>
                  <select class="form-control" id="curriculumType" name="curriculum_type_id">
                    <option value="">Select Type</option>
                    <?php
                    // Get curriculum types from database
                    try {
                      $stmt = $pdo->query("SELECT id, name FROM curriculum_types ORDER BY name");
                      $types = $stmt->fetchAll(PDO::FETCH_ASSOC);

                      foreach ($types as $type) {
                        echo '<option value="' . $type['id'] . '">' . htmlspecialchars($type['name']) . '</option>';
                      }
                    } catch (PDOException $e) {
                      // Handle error
                    }
                    ?>
                  </select>
                </div>
                <div class="form-group">
                  <label for="subject">Subject *</label>
                  <select class="form-control" id="subject" name="subject" required>
                    <option value="">Select Subject</option>
                    <?php
                    try {
                      // Try with teacher_id; fallback to staff_id; avoid strict status filter
                      try {
                        $stmt = $pdo->prepare("\n                          SELECT DISTINCT s.subject\n                          FROM subjects s\n                          INNER JOIN assigned_subjects asub ON s.id = asub.subject_id\n                          WHERE asub.teacher_id = :user_id\n                          ORDER BY s.subject ASC\n                        ");
                        $stmt->execute([':user_id' => $user_id]);
                        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        if (!$subjects) { throw new Exception('Empty'); }
                      } catch (Throwable $ex) {
                        try {
                          $stmt = $pdo->prepare("\n                            SELECT DISTINCT s.subject\n                            FROM subjects s\n                            INNER JOIN assigned_subjects asub ON s.id = asub.subject_id\n                            WHERE asub.teacher_id = :user_id\n                            ORDER BY s.subject ASC\n                          ");
                          $stmt->execute([':user_id' => $user_id]);
                          $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (Throwable $ex2) {
                          $subjects = [];
                        }
                      }
                      foreach ($subjects as $subj) {
                        echo '<option value="' . htmlspecialchars($subj['subject']) . '">' . htmlspecialchars($subj['subject']) . '</option>';
                      }
                    } catch (PDOException $e) {
                      // Handle error silently in UI
                    }
                    ?>
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group d-none">
                  <label for="level">Level</label>
                  <input type="text" class="form-control" id="level" name="level">
                </div>
                <div class="form-group">
                  <label for="classLevel">Class Level *</label>
                  <select class="form-control" id="classLevel" name="class_level" required>
                    <option value="">Select Class</option>
                    <?php
                    // Get only classes assigned to this teacher
                    try {
                      $stmt = $pdo->prepare("
                        SELECT DISTINCT c.class 
                        FROM classes c
                        INNER JOIN assigned_classes ac ON c.id = ac.class_id
                        WHERE ac.teacher_id = ?
                        ORDER BY c.class
                      ");
                      $stmt->execute([$user_id]);
                      $assigned_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                      foreach ($assigned_classes as $class) {
                        echo '<option value="' . htmlspecialchars($class['class']) . '">' . htmlspecialchars($class['class']) . '</option>';
                      }
                    } catch (PDOException $e) {
                      // Handle error
                    }
                    ?>
                  </select>
                </div>
                <div class="form-group">
                  <label for="thumbnail">Course Thumbnail</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="thumbnail" name="thumbnail" accept="image/*">
                    <label class="custom-file-label" for="thumbnail">Choose file</label>
                  </div>
                  <small class="form-text text-muted">Recommended size: 600x400 pixels</small>
                  <div id="thumbnailPreview" class="preview-thumbnail d-none"></div>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label for="description">Description</label>
              <textarea class="form-control" id="description" name="description" rows="3"></textarea>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary" id="saveCourseBtn">Save Lesson</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Edit Lesson Modal -->
  <div class="modal fade" id="editCourseModal" tabindex="-1" role="dialog" aria-labelledby="editCourseModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-xl" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editCourseModalLabel">Edit Course</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="editCourseForm" method="post" action="update-course.php" enctype="multipart/form-data">
          <input type="hidden" id="editCourseId" name="course_id">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="editCourseName">Course Name *</label>
                  <input type="text" class="form-control" id="editCourseName" name="course_name" required>
                </div>
                <div class="form-group d-none">
                  <label for="editCourseCode">Course Code</label>
                  <input type="text" class="form-control" id="editCourseCode" name="course_code">
                </div>
                <div class="form-group d-none">
                  <label for="editCurriculumType">Curriculum Type</label>
                  <select class="form-control" id="editCurriculumType" name="curriculum_type_id">
                    <?php
                    // Get curriculum types from database
                    try {
                      $stmt = $pdo->query("SELECT id, name FROM curriculum_types ORDER BY name");
                      $types = $stmt->fetchAll(PDO::FETCH_ASSOC);

                      foreach ($types as $type) {
                        echo '<option value="' . $type['id'] . '">' . htmlspecialchars($type['name']) . '</option>';
                      }
                    } catch (PDOException $e) {
                      // Handle error
                    }
                    ?>
                  </select>
                </div>
                <div class="form-group">
                  <label for="editSubject">Subject *</nlabel>
                  <select class="form-control" id="editSubject" name="subject" required>
                    <option value="">Select Subject</option>
                    <?php
                    try {
                      $stmt = $pdo->prepare("\n                        SELECT s.subject\n                        FROM subjects s\n                        INNER JOIN assigned_subjects asub ON s.id = asub.subject_id\n                        WHERE asub.teacher_id = :user_id AND s.status = 1\n                        ORDER BY s.subject ASC\n                      ");
                      $stmt->execute([':user_id' => $user_id]);
                      $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      foreach ($subjects as $subj) {
                        echo '<option value="' . htmlspecialchars($subj['subject']) . '">' . htmlspecialchars($subj['subject']) . '</option>';
                      }
                    } catch (PDOException $e) {
                      // Handle error silently in UI
                    }
                    ?>
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group d-none">
                  <label for="editLevel">Level</label>
                  <input type="text" class="form-control" id="editLevel" name="level">
                </div>
                <div class="form-group">
                  <label for="editClassLevel">Class Level *</label>
                  <select class="form-control" id="editClassLevel" name="class_level" required>
                    <option value="">Select Class</option>
                    <?php
                    // Get only classes assigned to this teacher
                    try {
                      $stmt = $pdo->prepare("
                        SELECT DISTINCT c.class 
                        FROM classes c
                        INNER JOIN assigned_classes ac ON c.id = ac.class_id
                        WHERE ac.teacher_id = ?
                        ORDER BY c.class
                      ");
                      $stmt->execute([$user_id]);
                      $assigned_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                      foreach ($assigned_classes as $class) {
                        echo '<option value="' . htmlspecialchars($class['class']) . '">' . htmlspecialchars($class['class']) . '</option>';
                      }
                    } catch (PDOException $e) {
                      // Handle error
                    }
                    ?>
                  </select>
                </div>
                <div class="form-group">
                  <label for="editThumbnail">Course Thumbnail</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="editThumbnail" name="thumbnail" accept="image/*">
                    <label class="custom-file-label" for="editThumbnail">Choose file</label>
                  </div>
                  <small class="form-text text-muted">Leave blank to keep current thumbnail</small>
                  <div id="editThumbnailPreview" class="preview-thumbnail"></div>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label for="editDescription">Description</label>
              <textarea class="form-control" id="editDescription" name="description" rows="3"></textarea>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-primary" id="updateCourseBtn">Update Lesson</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="modal fade" id="deleteCourseModal" tabindex="-1" role="dialog" aria-labelledby="deleteCourseModalLabel"
    aria-hidden="true" data-backdrop="static" data-keyboard="false">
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
            <p class="text-danger"><strong>Warning:</strong> All related topics, materials, and enrollments will also be
              deleted.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger">Delete Course</button>
          </div>
        </form>
      </div>
    </div>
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
  <script src='../js/datatables-init.js'></script>
  <script src="../js/select2.min.js"></script>
  <script src="../js/apps.js"></script>



  <script>
$(document).ready(function() {
    // Initialize DataTable with proper validation
    function initCoursesTable() {
        var table = $('#coursesTable');
        
        if (!table.length) {
            console.error('Table #coursesTable not found');
            return;
        }
        
        // Get table structure info
        var headerCols = table.find('thead tr:first th').length;
        var bodyRows = table.find('tbody tr');
        
        console.log('Courses table - Header columns:', headerCols, 'Body rows:', bodyRows.length);
        
        // Fix any row column mismatches instead of failing
        bodyRows.each(function(index) {
            var row = $(this);
            var rowCols = row.find('td').length;
            if (rowCols !== headerCols && rowCols > 0) {
                console.log('Fixing row ' + index + ': ' + rowCols + ' -> ' + headerCols + ' columns');
                
                if (rowCols < headerCols) {
                    // Add missing cells
                    for (var i = rowCols; i < headerCols; i++) {
                        row.append('<td></td>');
                    }
                } else if (rowCols > headerCols) {
                    // Remove extra cells
                    row.find('td').slice(headerCols).remove();
                }
            }
        });
        
        // Initialize DataTable
        try {
            // Destroy existing instance if it exists
            if ($.fn.DataTable.isDataTable('#coursesTable')) {
                table.DataTable().destroy();
            }
            
            table.DataTable({
                responsive: true,
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]],
                "columnDefs": [
                    { "orderable": false, "targets": [0, 6] },
                    { "searchable": false, "targets": [0, 6] }
                ],
                "order": [[ 1, "asc" ]],
                "language": {
                    "emptyTable": "No lessons found yet.",
                    "zeroRecords": "No matching lessons found."
                },
                "destroy": true,
                "autoWidth": false
            });
            
            console.log('DataTable initialized successfully');
        } catch (error) {
            console.error('DataTable initialization error:', error);
        }
    }
    
    // Wait for DOM to be ready, then initialize
    setTimeout(initCoursesTable, 200);
    
    // Thumbnail preview for add course
    $('#thumbnail').change(function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#thumbnailPreview').html('<img src="' + e.target.result + '" class="img-fluid" style="max-height: 150px;">')
                                    .removeClass('d-none');
            }
            reader.readAsDataURL(file);
        }
    });
    
    // Thumbnail preview for edit course
    $('#editThumbnail').change(function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#editThumbnailPreview').html('<img src="' + e.target.result + '" class="img-fluid" style="max-height: 150px;">');
            }
            reader.readAsDataURL(file);
        }
    });
    
    // Edit Course Button Click
    $('.edit-course').click(function() {
        var courseId = $(this).data('id');
        var courseName = $(this).data('name');
        var courseCode = $(this).data('code');
        var subject = $(this).data('subject');
        var level = $(this).data('level');
        var classLevel = $(this).data('class');
        var description = $(this).data('description');
        var status = $(this).data('status');
        var thumbnail = $(this).data('thumbnail');
        var curriculumType = $(this).data('curriculum-type');
        
        $('#editCourseId').val(courseId);
        $('#editCourseName').val(courseName);
        $('#editCourseCode').val(courseCode);
        $('#editLevel').val(level);
        $('#editClassLevel').val(classLevel);
        $('#editDescription').val(description);
        $('#editCurriculumType').val(curriculumType);
        $('#editSubject').val(subject);
        
        // Set thumbnail preview if exists
        if (thumbnail) {
            $('#editThumbnailPreview').html('<img src="../' + thumbnail + '" class="img-fluid" style="max-height: 150px;">');
        } else {
          $('#editThumbnailPreview').html('');
        }
        
        $('#editCourseModal').modal('show');
    });
    
    // Delete Course Button Click
    $('.delete-course').click(function() {
        var courseId = $(this).data('id');
        $('#deleteCourseId').val(courseId);
        $('#deleteCourseModal').modal('show');
    });
    
    // Update Course Button Click
    $('#updateCourseBtn').click(function() {
        var form = $('#editCourseForm');
        var url = form.attr('action');
        var formData = new FormData(form[0]);
        var submitBtn = $(this);
        
        // Disable submit button to prevent multiple submissions
        submitBtn.prop('disabled', true);
        submitBtn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...');
        
        $.ajax({
            type: "POST",
            url: url,
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showToast('success', response.message);
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showToast('danger', response.message || 'An error occurred');
                }
            },
            error: function(xhr, status, error) {
                var errorMessage = 'An error occurred';
                try {
                    var response = JSON.parse(xhr.responseText);
                    errorMessage = response.message || errorMessage;
                } catch (e) {
                    errorMessage = xhr.statusText || errorMessage;
                }
                showToast('danger', errorMessage);
            },
            complete: function() {
                submitBtn.prop('disabled', false);
                submitBtn.html('Update Course');
            }
        });
    });
    
    // Form submission handling with AJAX
    $('#addCourseForm, #editCourseForm, #deleteCourseForm').submit(function(e) {
        e.preventDefault();
        var form = $(this);
        var url = form.attr('action');
        var formData = new FormData(form[0]); // Use FormData to handle file uploads
        var submitBtn = form.find('button[type="submit"]');
        
        console.log('Form submission started for:', form.attr('id'));
        console.log('Action URL:', url);
        console.log('Form data entries:');
        for (var pair of formData.entries()) {
            console.log(pair[0] + ': ' + pair[1]);
        }
        
        // Disable submit button to prevent multiple submissions
        submitBtn.prop('disabled', true);
        submitBtn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...');
        
        $.ajax({
            type: "POST",
            url: url,
            data: formData,
            processData: false, // Don't process the files
            contentType: false, // Set content type to false as jQuery will tell the server its a query string request
            dataType: 'json', // Expect JSON response
            success: function(response) {
                console.log('AJAX Success:', response);
                if (response.success) {
                    // Show success message with toast notification
                    showToast('success', response.message);
                    // Reload the page after 1.5 seconds to see changes
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    // Show error message
                    showToast('danger', response.message || 'An error occurred');
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX Error:', xhr, status, error);
                console.log('Response text:', xhr.responseText);
                var errorMessage = 'An error occurred';
                try {
                    var response = JSON.parse(xhr.responseText);
                    errorMessage = response.message || errorMessage;
                } catch (e) {
                    errorMessage = xhr.statusText || errorMessage;
                }
                showToast('danger', errorMessage);
            },
            complete: function() {
                submitBtn.prop('disabled', false);
                submitBtn.html(form.attr('id') === 'deleteCourseForm' ? 'Delete Course' : 'Save Course');
            }
        });
    });
    
    // Toast notification function (Bootstrap 4 compatible)
    function showToast(type, message) {
        // Remove any existing alerts first
        $('.alert-container .alert').fadeOut(300, function() {
            $(this).remove();
        });
        
        // Create Bootstrap 4 alert
        var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        var iconClass = type === 'success' ? 'fe-check-circle' : 'fe-alert-circle';
        
        var alert = $('<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' +
                     '<i class="fe ' + iconClass + ' mr-2"></i>' + message +
                     '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
                     '<span aria-hidden="true">&times;</span>' +
                     '</button>' +
                     '</div>');
        
        $('.alert-container').append(alert);
        
        // Auto-hide after 5 seconds
        setTimeout(function() {
            alert.fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    // Add alert container styling if it doesn't exist
    if ($('.alert-container').length === 0) {
        $('body').prepend('<div class="alert-container position-fixed" style="top: 80px; right: 20px; z-index: 1050; max-width: 400px;"></div>');
    }
});
</script>
</body>
</html>
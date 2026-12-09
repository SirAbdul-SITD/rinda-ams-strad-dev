<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
?>
<?php 
require_once('../settings.php');


// Check if course ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: courses.php');
    exit();
}

$courseId = $_GET['id'];

// Get course details and check if staff can access it
try {
    // First, get the course details
    $stmt = $pdo->prepare("
        SELECT c.*, ct.name as curriculum_type 
        FROM courses c
        LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
        WHERE c.course_id = ?
    ");
    $stmt->execute([$courseId]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$course) {
        header('Location: courses.php');
        exit();
    }
    
    // Check if staff has access to this course (by staff_id or created_by)
    $hasAccess = false;
    
    // Check if staff_id and created_by columns exist
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'staff_id'");
        $hasStaffId = (bool) $stmt->fetch();
        $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'created_by'");
        $hasCreatedBy = (bool) $stmt->fetch();
        
        if ($hasStaffId && isset($course['staff_id']) && $course['staff_id'] == $user_id) {
            $hasAccess = true;
        }
        if ($hasCreatedBy && isset($course['created_by']) && $course['created_by'] == $user_id) {
            $hasAccess = true;
        }
        
        // If no staff tracking columns, allow access (fallback)
        if (!$hasStaffId && !$hasCreatedBy) {
            $hasAccess = true;
        }
    } catch (PDOException $e) {
        // If column check fails, allow access (fallback)
        $hasAccess = true;
    }
    
    if (!$hasAccess) {
        header('Location: courses.php');
        exit();
    }

    // Get topics for this course
    $stmt = $pdo->prepare("
        SELECT * FROM course_topics 
        WHERE course_id = ?
        ORDER BY `order` ASC, created_at ASC
    ");
    $stmt->execute([$courseId]);
    $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get materials for each topic
    foreach ($topics as &$topic) {
        $stmt = $pdo->prepare("
            SELECT * FROM course_materials 
            WHERE topic_id = ?
            ORDER BY `order` ASC, created_at ASC
        ");
        $stmt->execute([$topic['id']]);
        $topic['materials'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($topic); // Break the reference

} catch (PDOException $e) {
    die("Error fetching course details: " . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Debug: Log all POST data
    error_log("Course Details POST: " . print_r($_POST, true));
    error_log("Course Details FILES: " . print_r($_FILES, true));
    if (isset($_POST['add_topic'])) {
        // Add new topic
        try {
            $stmt = $pdo->prepare("
                INSERT INTO course_topics 
                (course_id, title, description, `order`) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $courseId,
                $_POST['topic_title'],
                $_POST['topic_description'] ?? null,
                $_POST['topic_order'] ?? 0
            ]);
            header("Location: course-details.php?id=$courseId&success=topic_added");
            exit();
        } catch (PDOException $e) {
            header("Location: course-details.php?id=$courseId&error=" . urlencode("Error adding topic: " . $e->getMessage()));
            exit();
        }
      } elseif (isset($_POST['add_material'])) {
        // Add new material
        try {
            // Validate topic_id exists and is a positive integer
            if (empty($_POST['topic_id']) || !ctype_digit($_POST['topic_id'])) {
                throw new Exception("Invalid topic ID specified");
            }
            $topic_id = (int)$_POST['topic_id'];
            
            $uploadPath = null;
            $externalUrl = null;
            
            // Get course folder path (relative to the root)
            $courseFolder = './uploads/courses/' . preg_replace('/[^a-zA-Z0-9-_]/', '_', $course['course_name']) . '_' . $courseId;
            
            if ($_POST['material_type'] != 'link' && !empty($_FILES['material_file']['name'])) {
                // Create course folder if it doesn't exist
                if (!file_exists($courseFolder)) {
                    if (!mkdir($courseFolder, 0755, true)) {
                        throw new Exception("Failed to create course folder: " . $courseFolder);
                    }
                }
                
                // Create subfolder by material type if it doesn't exist
                $typeFolder = $courseFolder . '/' . $_POST['material_type'] . 's';
                if (!file_exists($typeFolder)) {
                    if (!mkdir($typeFolder, 0755, true)) {
                        throw new Exception("Failed to create material type folder: " . $typeFolder);
                    }
                }
                
                $fileExt = pathinfo($_FILES['material_file']['name'], PATHINFO_EXTENSION);
                $fileName = 'material_' . time() . '_' . uniqid() . '.' . $fileExt;
                $targetPath = $typeFolder . '/' . $fileName;
                
                if (move_uploaded_file($_FILES['material_file']['tmp_name'], $targetPath)) {
                    // Store relative path (from the root) in database
                    $uploadPath = 'uploads/courses/' . preg_replace('/[^a-zA-Z0-9-_]/', '_', $course['course_name']) . '_' . $courseId . '/' . $_POST['material_type'] . 's/' . $fileName;
                } else {
                    throw new Exception("Failed to upload material file. Check folder permissions.");
                }
            } elseif ($_POST['material_type'] == 'link') {
                $externalUrl = $_POST['external_url'];
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO course_materials 
                (topic_id, title, type, file_path, external_url, description, duration, `order`) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $topic_id, // Use the validated integer value
                $_POST['material_title'],
                $_POST['material_type'],
                $uploadPath,
                $externalUrl,
                $_POST['material_description'] ?? null,
                $_POST['duration'] ?? null,
                $_POST['material_order'] ?? 0
            ]);
            
            header("Location: course-details.php?id=$courseId&success=material_added");
            exit();
        } catch (PDOException $e) {
            header("Location: course-details.php?id=$courseId&error=" . urlencode("Database error: " . $e->getMessage()));
            exit();
        } catch (Exception $e) {
            header("Location: course-details.php?id=$courseId&error=" . urlencode($e->getMessage()));
            exit();
        }
    } elseif (isset($_POST['add_material_direct'])) {
        // Add material directly to course (create a default topic first)
        try {
            $uploadPath = null;
            $externalUrl = null;
            
            // First, check if there's a default "General Materials" topic for this course
            $stmt = $pdo->prepare("SELECT id FROM course_topics WHERE course_id = ? AND title = 'General Materials' LIMIT 1");
            $stmt->execute([$courseId]);
            $defaultTopic = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$defaultTopic) {
                // Create a default topic for direct materials
                $stmt = $pdo->prepare("INSERT INTO course_topics (course_id, title, description, `order`) VALUES (?, 'General Materials', 'General lesson materials', 0)");
                $stmt->execute([$courseId]);
                $defaultTopicId = $pdo->lastInsertId();
            } else {
                $defaultTopicId = $defaultTopic['id'];
            }
            
            // Get course folder path
            $courseFolder = './uploads/courses/' . preg_replace('/[^a-zA-Z0-9-_]/', '_', $course['course_name']) . '_' . $courseId;
            
            if ($_POST['material_type'] != 'link' && !empty($_FILES['material_file']['name'])) {
                // Create course folder if it doesn't exist
                if (!file_exists($courseFolder)) {
                    if (!mkdir($courseFolder, 0755, true)) {
                        throw new Exception("Failed to create course folder: " . $courseFolder);
                    }
                }
                
                // Create subfolder by material type
                $typeFolder = $courseFolder . '/' . $_POST['material_type'] . 's';
                if (!file_exists($typeFolder)) {
                    if (!mkdir($typeFolder, 0755, true)) {
                        throw new Exception("Failed to create material type folder: " . $typeFolder);
                    }
                }
                
                $fileExt = pathinfo($_FILES['material_file']['name'], PATHINFO_EXTENSION);
                $fileName = 'material_' . time() . '_' . uniqid() . '.' . $fileExt;
                $targetPath = $typeFolder . '/' . $fileName;
                
                if (move_uploaded_file($_FILES['material_file']['tmp_name'], $targetPath)) {
                    $uploadPath = 'uploads/courses/' . preg_replace('/[^a-zA-Z0-9-_]/', '_', $course['course_name']) . '_' . $courseId . '/' . $_POST['material_type'] . 's/' . $fileName;
                } else {
                    throw new Exception("Failed to upload material file. Check folder permissions.");
                }
            } elseif ($_POST['material_type'] == 'link') {
                $externalUrl = $_POST['external_url'];
            }
            
            // Insert into course_materials table using the default topic
            $stmt = $pdo->prepare("
                INSERT INTO course_materials 
                (topic_id, title, type, file_path, external_url, description, duration, `order`) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $defaultTopicId,
                $_POST['material_title'],
                $_POST['material_type'],
                $uploadPath,
                $externalUrl,
                $_POST['material_description'] ?? null,
                $_POST['duration'] ?? null,
                $_POST['material_order'] ?? 0
            ]);
            
            header("Location: course-details.php?id=$courseId&success=material_added");
            exit();
        } catch (PDOException $e) {
            header("Location: course-details.php?id=$courseId&error=" . urlencode("Database error: " . $e->getMessage()));
            exit();
        } catch (Exception $e) {
            header("Location: course-details.php?id=$courseId&error=" . urlencode($e->getMessage()));
            exit();
        }
    } elseif (isset($_POST['add_assessment'])) {
        // Add new assignment using existing assignments table
        try {
            // Get class_id and subject_id from the course
            $stmt = $pdo->prepare("
                SELECT c.class_level, c.subject 
                FROM courses c 
                WHERE c.course_id = ?
            ");
            $stmt->execute([$courseId]);
            $courseInfo = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Get class_id from class name
            $stmt = $pdo->prepare("SELECT id FROM classes WHERE class = ? LIMIT 1");
            $stmt->execute([$courseInfo['class_level']]);
            $classInfo = $stmt->fetch(PDO::FETCH_ASSOC);
            $class_id = $classInfo ? $classInfo['id'] : null;
            
            // Get subject_id from subject name
            $stmt = $pdo->prepare("SELECT id FROM subjects WHERE subject = ? LIMIT 1");
            $stmt->execute([$courseInfo['subject']]);
            $subjectInfo = $stmt->fetch(PDO::FETCH_ASSOC);
            $subject_id = $subjectInfo ? $subjectInfo['id'] : null;
            
            // Calculate due date (default to 1 week from now if not specified)
            $due_date = isset($_POST['due_date']) ? $_POST['due_date'] : date('Y-m-d H:i:s', strtotime('+1 week'));
            
            $stmt = $pdo->prepare("
                INSERT INTO assignments 
                (title, description, class_id, subject_id, teacher_id, due_date, max_score, date_created) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $_POST['assessment_title'],
                $_POST['assessment_description'] ?? null,
                $class_id,
                $subject_id,
                $user_id,
                $due_date,
                $_POST['total_marks']
            ]);
            
            header("Location: course-details.php?id=$courseId&success=assignment_added");
            exit();
        } catch (PDOException $e) {
            header("Location: course-details.php?id=$courseId&error=" . urlencode("Error adding assignment: " . $e->getMessage()));
            exit();
        }
    } elseif (isset($_POST['delete_material_direct'])) {
        // Delete material from course_materials table
        try {
            // First get the topic_id to verify it belongs to this course
            $stmt = $pdo->prepare("
                SELECT cm.id FROM course_materials cm 
                INNER JOIN course_topics ct ON cm.topic_id = ct.id 
                WHERE cm.id = ? AND ct.course_id = ?
            ");
            $stmt->execute([$_POST['material_id'], $courseId]);
            
            if ($stmt->fetch()) {
                $stmt = $pdo->prepare("DELETE FROM course_materials WHERE id = ?");
                $stmt->execute([$_POST['material_id']]);
                
                header("Location: course-details.php?id=$courseId&success=material_deleted");
                exit();
            } else {
                header("Location: course-details.php?id=$courseId&error=" . urlencode("Material not found or access denied"));
                exit();
            }
        } catch (PDOException $e) {
            header("Location: course-details.php?id=$courseId&error=" . urlencode("Error deleting material: " . $e->getMessage()));
            exit();
        } catch (Exception $e) {
            header("Location: course-details.php?id=$courseId&error=" . urlencode($e->getMessage()));
            exit();
        }
    } elseif (isset($_POST['delete_assessment'])) {
        // Delete assignment
        try {
            $stmt = $pdo->prepare("DELETE FROM assignments WHERE id = ? AND teacher_id = ?");
            $stmt->execute([$_POST['assessment_id'], $user_id]);
            
            header("Location: course-details.php?id=$courseId&success=assignment_deleted");
            exit();
        } catch (PDOException $e) {
            header("Location: course-details.php?id=$courseId&error=" . urlencode("Error deleting assignment: " . $e->getMessage()));
            exit();
        }
    }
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
  <title><?= htmlspecialchars($course['course_name']) ?> - Staff | <?= $school_name ?></title>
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
    .course-header {
      background-color: #f8f9fa;
      border-radius: 8px;
      padding: 20px;
      margin-bottom: 30px;
    }
    .course-thumbnail-lg {
      width: 100%;
      max-height: 300px;
      object-fit: cover;
      border-radius: 8px;
    }
    .topic-card {
      margin-bottom: 20px;
      border-radius: 8px;
      transition: all 0.3s ease;
    }
    .topic-card:hover {
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    .topic-header {
      cursor: pointer;
      padding: 15px;
      background-color: #f1f1f1;
      border-radius: 8px 8px 0 0;
    }
    .material-item {
      padding: 10px;
      border-bottom: 1px solid #eee;
    }
    .material-item:last-child {
      border-bottom: none;
    }
    .material-icon {
      font-size: 1.5rem;
      margin-right: 10px;
    }
    .video-icon { color: #ff0000; }
    .pdf-icon { color: #d32f2f; }
    .audio-icon { color: #1976d2; }
    .link-icon { color: #4caf50; }
    .document-icon { color: #607d8b; }
    .toast {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 1100;
    }
  </style>
</head>
<body class="vertical light">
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
              <span class="ml-3 item-text">Lesson</span>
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

  <div class="wrapper">
    
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center mb-4">
              <div class="col">
                <h2 class="h5 page-title">Course Details</h2>
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="courses.php">Courses</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($course['course_name']) ?></li>
                  </ol>
                </nav>
              </div>
              <div class="col-auto">
                <a href="courses.php" class="btn btn-secondary">
                  <i class="fe fe-arrow-left fe-12 mr-2"></i>Back to Courses
                </a>
              </div>
            </div>
            
            <div class="course-header">
              <div class="row">
                <div class="col-md-3">
                  <?php if (!empty($course['thumbnail'])): ?>
                    <img src="../../<?= htmlspecialchars($course['thumbnail']) ?>" 
                         alt="Course thumbnail" class="course-thumbnail-lg img-fluid"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="d-none align-items-center justify-content-center bg-primary text-white course-thumbnail-lg" style="border-radius: 8px;">
                      <i class="fe fe-book" style="font-size: 4rem;"></i>
                    </div>
                  <?php else: ?>
                    <div class="d-flex align-items-center justify-content-center bg-primary text-white course-thumbnail-lg" style="border-radius: 8px;">
                      <i class="fe fe-book" style="font-size: 4rem;"></i>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="col-md-9">
                  <h1><?= htmlspecialchars($course['course_name']) ?></h1>
                  <p class="lead"><?= htmlspecialchars($course['course_code']) ?></p>
                  <div class="row">
                    <div class="col-md-6">
                      <p><strong>Curriculum Type:</strong> <?= htmlspecialchars($course['curriculum_type']) ?></p>
                      <p><strong>Level:</strong> <?= htmlspecialchars($course['level']) ?></p>
                    </div>
                    <div class="col-md-6">
                      <p><strong>Created:</strong> <?= date('M j, Y', strtotime($course['created_at'])) ?></p>
                      <p><strong>Last Updated:</strong> <?= date('M j, Y', strtotime($course['updated_at'])) ?></p>
                    </div>
                  </div>
                  <div class="mt-3">
                    <a href="edit-course.php?id=<?= $courseId ?>" class="btn btn-primary mr-2">
                      <i class="fe fe-edit fe-12 mr-2"></i>Edit Course
                    </a>
                    <button class="btn btn-danger" data-toggle="modal" data-target="#deleteCourseModal">
                      <i class="fe fe-trash-2 fe-12 mr-2"></i>Delete Course
                    </button>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Course Description -->
            <div class="card shadow mb-4">
              <div class="card-header">
                <h3 class="card-title">Description</h3>
              </div>
              <div class="card-body">
                <?= $course['description'] ? nl2br(htmlspecialchars($course['description'])) : '<p class="text-muted">No description provided.</p>' ?>
              </div>
            </div>
            
            <!-- Lesson Materials -->
            <div class="card shadow mb-4">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Lesson Materials</h3>
                <div>
                  <button class="btn btn-sm btn-success mr-2" data-toggle="modal" data-target="#addMaterialDirectModal">
                    <i class="fe fe-file-plus fe-12 mr-1"></i>Add Material
                  </button>
                  <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addTopicModal">
                    <i class="fe fe-plus fe-12 mr-1"></i>Add Topic
                  </button>
                </div>
              </div>
              <div class="card-body">
                <?php if (empty($topics)): ?>
                  <p class="text-muted">No topics added yet.</p>
                <?php else: ?>
                  <div class="accordion" id="topicsAccordion">
                    <?php foreach ($topics as $topic): ?>
                      <div class="topic-card card mb-2">
                        <div class="topic-header d-flex justify-content-between align-items-center" 
                             id="topicHeading<?= $topic['id'] ?>" 
                             data-toggle="collapse" 
                             data-target="#topicCollapse<?= $topic['id'] ?>" 
                             aria-expanded="true" 
                             aria-controls="topicCollapse<?= $topic['id'] ?>">
                          <h4 class="mb-0"><?= htmlspecialchars($topic['title']) ?></h4>
                          <div>
                            <span class="badge badge-light"><?= count($topic['materials']) ?> materials</span>
                            <i class="fe fe-chevron-down"></i>
                          </div>
                        </div>
                        
                        <div id="topicCollapse<?= $topic['id'] ?>" class="collapse" aria-labelledby="topicHeading<?= $topic['id'] ?>" data-parent="#topicsAccordion">
                          <div class="card-body">
                            <?php if ($topic['description']): ?>
                              <p><?= nl2br(htmlspecialchars($topic['description'])) ?></p>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between align-items-center mb-3">
                              <h5>Materials</h5>
                              <button class="btn btn-sm btn-success" 
                                      data-toggle="modal" 
                                      data-target="#addMaterialModal"
                                      data-topic-id="<?= $topic['id'] ?>"
                                      data-topic-title="<?= htmlspecialchars($topic['title']) ?>">
                                <i class="fe fe-plus fe-12 mr-1"></i>Add Material
                              </button>
                            </div>
                            
                            <?php if (empty($topic['materials'])): ?>
                              <p class="text-muted">No materials added for this topic.</p>
                            <?php else: ?>
                              <div class="list-group">
                                <?php foreach ($topic['materials'] as $material): ?>
                                  <div class="material-item list-group-item list-group-item-action">
                                    <div class="d-flex align-items-center">
                                      <?php 
                                      $iconClass = '';
                                      $icon = '';
                                      switch ($material['type']) {
                                        case 'video':
                                          $iconClass = 'video-icon';
                                          $icon = 'fe fe-film';
                                          break;
                                        case 'pdf':
                                          $iconClass = 'pdf-icon';
                                          $icon = 'fe fe-file-text';
                                          break;
                                        case 'audio':
                                          $iconClass = 'audio-icon';
                                          $icon = 'fe fe-music';
                                          break;
                                        case 'link':
                                          $iconClass = 'link-icon';
                                          $icon = 'fe fe-link';
                                          break;
                                        default:
                                          $iconClass = 'document-icon';
                                          $icon = 'fe fe-file';
                                      }
                                      ?>
                                      <div class="material-icon <?= $iconClass ?>">
                                        <i class="<?= $icon ?>"></i>
                                      </div>
                                      <div class="flex-grow-1">
                                        <h6 class="mb-1"><?= htmlspecialchars($material['title']) ?></h6>
                                        <small class="text-muted">
                                          <?php if ($material['type'] == 'link'): ?>
                                            <a href="<?= htmlspecialchars($material['external_url']) ?>" target="_blank">
                                              <?= htmlspecialchars($material['external_url']) ?>
                                            </a>
                                          <?php else: ?>
                                            <?= ucfirst($material['type']) ?> 
                                            <?php if ($material['duration']): ?>
                                              • <?= $material['duration'] ?> min
                                            <?php endif; ?>
                                          <?php endif; ?>
                                        </small>
                                      </div>
                                      <div>
                                        <?php if ($material['type'] != 'link' && $material['file_path']): ?>
                                          <a href="<?= htmlspecialchars($material['file_path']) ?>" 
                                             class="btn btn-sm btn-outline-success mr-1" 
                                             target="_blank">
                                            <i class="fe fe-download"></i>
                                          </a>
                                        <?php endif; ?>
                                        <a href="#" class="btn btn-sm btn-outline-primary mr-1 edit-material"
                                           data-id="<?= $material['id'] ?>"
                                           data-title="<?= htmlspecialchars($material['title']) ?>"
                                           data-type="<?= $material['type'] ?>"
                                           data-file-path="<?= htmlspecialchars($material['file_path'] ?? '') ?>"
                                           data-external-url="<?= htmlspecialchars($material['external_url'] ?? '') ?>"
                                           data-description="<?= htmlspecialchars($material['description'] ?? '') ?>"
                                           data-duration="<?= $material['duration'] ?? '' ?>"
                                           data-order="<?= $material['order'] ?? '' ?>">
                                          <i class="fe fe-edit"></i>
                                        </a>
                                        <a href="#" class="btn btn-sm btn-outline-danger delete-material"
                                           data-id="<?= $material['id'] ?>">
                                          <i class="fe fe-trash-2"></i>
                                        </a>
                                      </div>
                                    </div>
                                    <?php if ($material['description']): ?>
                                      <div class="mt-2">
                                        <p class="mb-0 small"><?= nl2br(htmlspecialchars($material['description'])) ?></p>
                                      </div>
                                    <?php endif; ?>
                                  </div>
                                <?php endforeach; ?>
                              </div>
                            <?php endif; ?>
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
                

              </div>
            </div>
            
            <!-- Lesson Assignments -->
            <div class="card shadow mb-4">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Lesson Assignments</h3>
                <button class="btn btn-sm btn-warning" data-toggle="modal" data-target="#addAssessmentModal">
                  <i class="fe fe-clipboard fe-12 mr-1"></i>Add Assignment
                </button>
              </div>
              <div class="card-body">
                <?php
                // Get assignments for this course using existing assignments table
                try {
                  // Get class_id and subject_id from the course
                  $stmt = $pdo->prepare("
                    SELECT c.class_level, c.subject 
                    FROM courses c 
                    WHERE c.course_id = ?
                  ");
                  $stmt->execute([$courseId]);
                  $courseInfo = $stmt->fetch(PDO::FETCH_ASSOC);
                  
                  if ($courseInfo) {
                    // Get class_id from class name
                    $stmt = $pdo->prepare("SELECT id FROM classes WHERE class = ? LIMIT 1");
                    $stmt->execute([$courseInfo['class_level']]);
                    $classInfo = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Get subject_id from subject name
                    $stmt = $pdo->prepare("SELECT id FROM subjects WHERE subject = ? LIMIT 1");
                    $stmt->execute([$courseInfo['subject']]);
                    $subjectInfo = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($classInfo && $subjectInfo) {
                      $stmt = $pdo->prepare("
                        SELECT * FROM assignments 
                        WHERE class_id = ? AND subject_id = ? AND teacher_id = ?
                        ORDER BY created_at DESC
                      ");
                      $stmt->execute([$classInfo['id'], $subjectInfo['id'], $user_id]);
                      $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    } else {
                      $assessments = [];
                    }
                  } else {
                    $assessments = [];
                  }
                } catch (PDOException $e) {
                  $assessments = [];
                }
                ?>
                
                <?php if (empty($assessments)): ?>
                  <p class="text-muted">No assignments created yet.</p>
                <?php else: ?>
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr>
                          <th>Assignment Title</th>
                          <th>Type</th>
                          <th>Max Score</th>
                          <th>Due Date</th>
                          <th>Status</th>
                          <th>Created</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($assessments as $assessment): ?>
                          <tr>
                            <td>
                              <strong><?= htmlspecialchars($assessment['title']) ?></strong>
                              <?php if ($assessment['description']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars(substr($assessment['description'], 0, 100)) ?>...</small>
                              <?php endif; ?>
                            </td>
                            <td>
                              <span class="badge badge-primary">
                                Assignment
                              </span>
                            </td>
                            <td><?= $assessment['max_score'] ?></td>
                            <td><?= $assessment['due_date'] ? date('M j, Y', strtotime($assessment['due_date'])) : 'No due date' ?></td>
                            <td>
                              <span class="badge badge-success">
                                Active
                              </span>
                            </td>
                            <td><?= date('M j, Y', strtotime($assessment['created_at'])) ?></td>
                            <td>
                              <a href="assignment-details.php?id=<?= $assessment['id'] ?>" class="btn btn-sm btn-info" title="View Details">
                                <i class="fe fe-eye"></i>
                              </a>
                              <button class="btn btn-sm btn-primary edit-assessment" title="Edit Assignment"
                                      data-id="<?= $assessment['id'] ?>"
                                      data-title="<?= htmlspecialchars($assessment['title']) ?>"
                                      data-description="<?= htmlspecialchars($assessment['description']) ?>"
                                      data-max-score="<?= $assessment['max_score'] ?>"
                                      data-due-date="<?= $assessment['due_date'] ?>">
                                <i class="fe fe-edit"></i>
                              </button>
                              <button class="btn btn-sm btn-danger delete-assessment" title="Delete Assignment"
                                      data-id="<?= $assessment['id'] ?>"
                                      data-title="<?= htmlspecialchars($assessment['title']) ?>">
                                <i class="fe fe-trash-2"></i>
                              </button>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Add Topic Modal -->
  <div class="modal fade" id="addTopicModal" tabindex="-1" role="dialog" aria-labelledby="addTopicModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg" role="document"> <!-- Changed to modal-lg for larger size -->
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addTopicModalLabel">Add New Topic</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="post" action="">
          <input type="hidden" name="add_topic" value="1">
          <div class="modal-body">
            <div class="form-group">
              <label for="topicTitle">Topic Title *</label>
              <input type="text" class="form-control" id="topicTitle" name="topic_title" required>
            </div>
            <div class="form-group">
              <label for="topicDescription">Description</label>
              <textarea class="form-control" id="topicDescription" name="topic_description" rows="3"></textarea>
            </div>
            <div class="form-group">
              <label for="topicOrder">Order</label>
              <input type="number" class="form-control" id="topicOrder" name="topic_order" min="0" value="0">
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Add Topic</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Add Material Directly Modal -->
  <div class="modal fade" id="addMaterialDirectModal" tabindex="-1" role="dialog" aria-labelledby="addMaterialDirectModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addMaterialDirectModalLabel">Add Lesson Material</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="post" action="" enctype="multipart/form-data">
          <input type="hidden" name="add_material_direct" value="1">
          <div class="modal-body">
            <div class="form-group">
              <label for="directMaterialTitle">Material Title *</label>
              <input type="text" class="form-control" id="directMaterialTitle" name="material_title" required>
            </div>
            <div class="form-group">
              <label for="directMaterialType">Material Type *</label>
              <select class="form-control" id="directMaterialType" name="material_type" required>
                <option value="">Select Type</option>
                <option value="video">Video (MP4, AVI, MOV, WMV)</option>
                <option value="audio">Audio (MP3, WAV, M4A, OGG)</option>
                <option value="document">Document (PDF, DOC, DOCX, TXT)</option>
                <option value="image">Image (JPG, PNG, GIF, BMP)</option>
                <option value="presentation">Presentation (PPT, PPTX)</option>
                <option value="link">External Link</option>
              </select>
            </div>
            <div class="form-group" id="directFileUploadGroup">
              <label for="directMaterialFile">Upload File *</label>
              <div class="custom-file">
                <input type="file" class="custom-file-input" id="directMaterialFile" name="material_file">
                <label class="custom-file-label" for="directMaterialFile">Choose file</label>
              </div>
              <small class="form-text text-muted">
                <strong>Supported formats:</strong><br>
                • Video: MP4, AVI, MOV, WMV (max 100MB)<br>
                • Audio: MP3, WAV, M4A, OGG (max 50MB)<br>
                • Document: PDF, DOC, DOCX, TXT (max 25MB)<br>
                • Image: JPG, PNG, GIF, BMP (max 10MB)<br>
                • Presentation: PPT, PPTX (max 50MB)
              </small>
            </div>
            <div class="form-group d-none" id="directExternalUrlGroup">
              <label for="directExternalUrl">External URL *</label>
              <input type="url" class="form-control" id="directExternalUrl" name="external_url" placeholder="https://example.com">
              <small class="form-text text-muted">Enter a valid URL for external resources (YouTube, Google Drive, etc.)</small>
            </div>
            <div class="form-group">
              <label for="directMaterialDescription">Description</label>
              <textarea class="form-control" id="directMaterialDescription" name="material_description" rows="3" placeholder="Brief description of the material..."></textarea>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="directDuration">Duration (minutes)</label>
                  <input type="number" class="form-control" id="directDuration" name="duration" min="1" placeholder="e.g., 30">
                  <small class="form-text text-muted">Estimated time to complete (optional)</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="directMaterialOrder">Display Order</label>
                  <input type="number" class="form-control" id="directMaterialOrder" name="material_order" min="0" value="0">
                  <small class="form-text text-muted">Lower numbers appear first</small>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success">Add Material</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Add Material to Topic Modal -->
  <div class="modal fade" id="addMaterialModal" tabindex="-1" role="dialog" aria-labelledby="addMaterialModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addMaterialModalLabel">Add Material to <span id="materialTopicTitle"></span></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="post" action="" enctype="multipart/form-data">
          <input type="hidden" name="add_material" value="1">
          <input type="hidden" name="topic_id" id="materialTopicId">
          <div class="modal-body">
            <div class="form-group">
              <label for="materialTitle">Material Title *</label>
              <input type="text" class="form-control" id="materialTitle" name="material_title" required>
            </div>
            <div class="form-group">
              <label for="materialType">Material Type *</label>
              <select class="form-control" id="materialType" name="material_type" required>
                <option value="">Select Type</option>
                <option value="video">Video (MP4, AVI, MOV)</option>
                <option value="audio">Audio (MP3, WAV, M4A)</option>
                <option value="document">Document (PDF, DOC, DOCX)</option>
                <option value="image">Image (JPG, PNG, GIF)</option>
                <option value="presentation">Presentation (PPT, PPTX)</option>
                <option value="link">External Link</option>
              </select>
            </div>
            <div class="form-group" id="fileUploadGroup">
              <label for="materialFile">Upload File *</label>
              <div class="custom-file">
                <input type="file" class="custom-file-input" id="materialFile" name="material_file">
                <label class="custom-file-label" for="materialFile">Choose file</label>
              </div>
            </div>
            <div class="form-group d-none" id="externalUrlGroup">
              <label for="externalUrl">External URL *</label>
              <input type="url" class="form-control" id="externalUrl" name="external_url">
            </div>
            <div class="form-group">
              <label for="materialDescription">Description</label>
              <textarea class="form-control" id="materialDescription" name="material_description" rows="3"></textarea>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="duration">Duration (minutes)</label>
                  <input type="number" class="form-control" id="duration" name="duration" min="1">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="materialOrder">Display Order</label>
                  <input type="number" class="form-control" id="materialOrder" name="material_order" min="0" value="0">
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success">Add Material</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Add Assessment Modal -->
  <div class="modal fade" id="addAssessmentModal" tabindex="-1" role="dialog" aria-labelledby="addAssessmentModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addAssessmentModalLabel">Add Assignment</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="post" action="" id="addAssessmentForm">
          <input type="hidden" name="add_assessment" value="1">
          <div class="modal-body">
            <div class="form-group">
              <label for="assessmentTitle">Assignment Title *</label>
              <input type="text" class="form-control" id="assessmentTitle" name="assessment_title" required>
            </div>
            <div class="form-group">
              <label for="assessmentDescription">Description</label>
              <textarea class="form-control" id="assessmentDescription" name="assessment_description" rows="4" placeholder="Describe the assignment objectives and instructions..."></textarea>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="totalMarks">Max Score *</label>
                  <input type="number" class="form-control" id="totalMarks" name="total_marks" min="1" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="dueDate">Due Date</label>
                  <input type="datetime-local" class="form-control" id="dueDate" name="due_date">
                  <small class="form-text text-muted">Leave empty for 1 week from now</small>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-warning">Create Assignment</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Material Modal -->
  <div class="modal fade" id="editMaterialModal" tabindex="-1" role="dialog" aria-labelledby="editMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editMaterialModalLabel">Edit Material</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="post" action="update-material.php" enctype="multipart/form-data">
          <input type="hidden" name="material_id" id="editMaterialId">
          <input type="hidden" name="course_id" value="<?= $courseId ?>">
          <div class="modal-body">
            <div class="form-group">
              <label for="editMaterialTitle">Material Title *</label>
              <input type="text" class="form-control" id="editMaterialTitle" name="material_title" required>
            </div>
            <div class="form-group">
              <label for="editMaterialType">Type *</label>
              <select class="form-control" id="editMaterialType" name="material_type" required>
                <option value="video">Video</option>
                <option value="pdf">PDF</option>
                <option value="audio">Audio</option>
                <option value="link">External Link</option>
                <option value="document">Document</option>
              </select>
            </div>
            <div class="form-group" id="editFileUploadGroup">
              <label for="editMaterialFile">File</label>
              <div class="custom-file">
                <input type="file" class="custom-file-input" id="editMaterialFile" name="material_file">
                <label class="custom-file-label" for="editMaterialFile">Choose new file (leave blank to keep current)</label>
              </div>
              <small class="form-text text-muted" id="currentFilePath"></small>
            </div>
            <div class="form-group d-none" id="editExternalUrlGroup">
              <label for="editExternalUrl">External URL *</label>
              <input type="url" class="form-control" id="editExternalUrl" name="external_url">
            </div>
            <div class="form-group">
              <label for="editDuration">Duration (minutes)</label>
              <input type="number" class="form-control" id="editDuration" name="duration" min="1">
            </div>
            <div class="form-group">
              <label for="editMaterialDescription">Description</label>
              <textarea class="form-control" id="editMaterialDescription" name="material_description" rows="3"></textarea>
            </div>
            <div class="form-group">
              <label for="editMaterialOrder">Order</label>
              <input type="number" class="form-control" id="editMaterialOrder" name="material_order" min="0">
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Update Material</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete Material Modal -->
  <div class="modal fade" id="deleteMaterialModal" tabindex="-1" role="dialog" aria-labelledby="deleteMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="deleteMaterialModalLabel">Confirm Delete</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="post" action="delete-material.php">
          <input type="hidden" name="material_id" id="deleteMaterialId">
          <input type="hidden" name="course_id" value="<?= $courseId ?>">
          <div class="modal-body">
            <p>Are you sure you want to delete this material?</p>
            <p class="text-danger"><strong>Note:</strong> This action cannot be undone.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger">Delete Material</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete Course Modal -->
  <div class="modal fade" id="deleteCourseModal" tabindex="-1" role="dialog" aria-labelledby="deleteCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="deleteCourseModalLabel">Confirm Delete</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="post" action="delete-course.php">
          <input type="hidden" name="course_id" value="<?= $courseId ?>">
          <div class="modal-body">
            <p>Are you sure you want to delete the course "<?= htmlspecialchars($course['course_name']) ?>"?</p>
            <p class="text-danger"><strong>Warning:</strong> This will also delete all topics and materials associated with this course.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger">Delete Course</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Toast Container -->
  <div id="toastContainer" style="position: fixed; bottom: 20px; right: 20px; z-index: 1100;"></div>

  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/jquery.dataTables.min.js"></script>
  <script src="../js/dataTables.bootstrap4.min.js"></script>
  <script src="../../super-admin/js/jquery.stickOnScroll.js"></script>
  <script src="../js/apps.js"></script>
  
  <script>
    $(document).ready(function() {
      // Handle material type change in add modal
      $('#materialType').change(function() {
        if ($(this).val() === 'link') {
          $('#fileUploadGroup').addClass('d-none');
          $('#externalUrlGroup').removeClass('d-none');
          $('#externalUrl').prop('required', true);
          $('#materialFile').prop('required', false);
        } else {
          $('#fileUploadGroup').removeClass('d-none');
          $('#externalUrlGroup').addClass('d-none');
          $('#externalUrl').prop('required', false);
          $('#materialFile').prop('required', true);
        }
      });
      
      // Handle material type change in edit modal
      $('#editMaterialType').change(function() {
        if ($(this).val() === 'link') {
          $('#editFileUploadGroup').addClass('d-none');
          $('#editExternalUrlGroup').removeClass('d-none');
          $('#editExternalUrl').prop('required', true);
        } else {
          $('#editFileUploadGroup').removeClass('d-none');
          $('#editExternalUrlGroup').addClass('d-none');
          $('#editExternalUrl').prop('required', false);
        }
      });
      
      // Handle add material modal opening
      $('#addMaterialModal').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var topicId = button.data('topic-id');
        var topicTitle = button.data('topic-title');
        
        var modal = $(this);
        modal.find('#materialTopicId').val(topicId);
        modal.find('#materialTopicTitle').text(topicTitle);
        
        // Reset form
        modal.find('form')[0].reset();
        $('#fileUploadGroup').removeClass('d-none');
        $('#externalUrlGroup').addClass('d-none');
        $('#externalUrl').prop('required', false);
        $('#materialFile').prop('required', true);
      });
      
      // Handle edit material button click
      $(document).on('click', '.edit-material', function(e) {
        e.preventDefault();
        
        var materialId = $(this).data('id');
        var materialTitle = $(this).data('title');
        var materialType = $(this).data('type');
        var filePath = $(this).data('file-path');
        var externalUrl = $(this).data('external-url');
        var description = $(this).data('description');
        var duration = $(this).data('duration');
        var order = $(this).data('order');
        
        $('#editMaterialId').val(materialId);
        $('#editMaterialTitle').val(materialTitle);
        $('#editMaterialType').val(materialType);
        $('#editDuration').val(duration);
        $('#editMaterialDescription').val(description);
        $('#editMaterialOrder').val(order);
        
        if (materialType === 'link') {
          $('#editFileUploadGroup').addClass('d-none');
          $('#editExternalUrlGroup').removeClass('d-none');
          $('#editExternalUrl').val(externalUrl);
        } else {
          $('#editFileUploadGroup').removeClass('d-none');
          $('#editExternalUrlGroup').addClass('d-none');
          $('#currentFilePath').text('Current file: ' + (filePath || 'None'));
        }
        
        $('#editMaterialModal').modal('show');
      });

      // Handle delete material button click
      $(document).on('click', '.delete-material', function(e) {
        e.preventDefault();
        
        var materialId = $(this).data('id');
        $('#deleteMaterialId').val(materialId);
        $('#deleteMaterialModal').modal('show');
      });
      
      // Custom file input
      $('.custom-file-input').on('change', function() {
        var fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass("selected").html(fileName);
      });
      
      // Handle form submissions with AJAX
      $('#editMaterialModal form, #deleteMaterialModal form').submit(function(e) {
        e.preventDefault();
        var form = $(this);
        var url = form.attr('action');
        var formData = new FormData(form[0]); // Use FormData to handle file uploads
        var submitBtn = form.find('button[type="submit"]');
        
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
                    // Show success message
                    showToast('success', response.message);
                    // Redirect after 1.5 seconds
                    setTimeout(function() {
                        window.location.href = response.redirect || 'course-details.php?id=<?= $courseId ?>';
                    }, 1500);
                } else {
                    // Show error message
                    showToast('danger', response.message);
                }
            },
            error: function(xhr) {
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
                submitBtn.html(form.attr('id').includes('delete') ? 'Delete Material' : 'Update Material');
            }
        });
      });
      
      // Show error messages if they exist
      <?php if (isset($topicError)): ?>
        showToast('danger', '<?= addslashes($topicError) ?>');
      <?php endif; ?>
      
      <?php if (isset($materialError)): ?>
        showToast('danger', '<?= addslashes($materialError) ?>');
        $('#addMaterialModal').modal('show');
      <?php endif; ?>
      
      // Toast notification function
      function showToast(type, message) {
          var toast = $('<div class="toast align-items-center text-white bg-' + type + ' border-0" role="alert" aria-live="assertive" aria-atomic="true">' +
                       '<div class="d-flex">' +
                       '<div class="toast-body">' + message + '</div>' +
                       '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
                       '</div></div>');
          
          $('#toastContainer').append(toast);
          var bsToast = new bootstrap.Toast(toast[0]);
          bsToast.show();
          
          // Remove toast after it hides
          toast.on('hidden.bs.toast', function() {
              $(this).remove();
          });
      }
    });
    console.log("Setting topic_id:", topicId);

    // Debug: Check if modal button exists
    console.log('Add Material button exists:', $('[data-target="#addMaterialDirectModal"]').length);
    
    // Debug: Modal click handler
    $('[data-target="#addMaterialDirectModal"]').click(function() {
      console.log('Add Material button clicked');
    });
    
    // Debug: Modal show event
    $('#addMaterialDirectModal').on('show.bs.modal', function() {
      console.log('Add Material Direct Modal is opening');
    });
    
    // Handle material type change for direct material modal
    $('#directMaterialType').change(function() {
      var type = $(this).val();
      console.log('Material type changed to:', type);
      if (type === 'link') {
        $('#directFileUploadGroup').addClass('d-none');
        $('#directExternalUrlGroup').removeClass('d-none');
        $('#directMaterialFile').removeAttr('required');
        $('#directExternalUrl').attr('required', 'required');
      } else {
        $('#directFileUploadGroup').removeClass('d-none');
        $('#directExternalUrlGroup').addClass('d-none');
        $('#directMaterialFile').attr('required', 'required');
        $('#directExternalUrl').removeAttr('required');
      }
    });

    // Success message handling
    <?php if (isset($_GET['success'])): ?>
      var successType = <?= json_encode(htmlspecialchars($_GET['success'] ?? '', ENT_QUOTES, 'UTF-8')) ?>;
      var message = '';
      switch(successType) {
        case 'topic_added':
          message = 'Topic added successfully!';
          break;
        case 'material_added':
          message = 'Material added successfully!';
          break;
        case 'material_deleted':
          message = 'Material deleted successfully!';
          break;
        case 'assignment_added':
          message = 'Assignment created successfully!';
          break;
        case 'assignment_deleted':
          message = 'Assignment deleted successfully!';
          break;
        default:
          message = 'Operation completed successfully!';
      }
      
      showAlert('success', message);
      
      // Remove success parameter from URL
      if (window.history.replaceState) {
        var url = window.location.href.split('?')[0] + '?id=<?= $courseId ?>';
        window.history.replaceState({}, document.title, url);
      }
    <?php endif; ?>

    // Error message handling
    <?php if (isset($_GET['error'])): ?>
      var errorMessage = <?= json_encode(htmlspecialchars($_GET['error'] ?? '', ENT_QUOTES, 'UTF-8')) ?>;
      showAlert('danger', errorMessage);
      
      // Remove error parameter from URL
      if (window.history.replaceState) {
        var url = window.location.href.split('?')[0] + '?id=<?= $courseId ?>';
        window.history.replaceState({}, document.title, url);
      }
    <?php endif; ?>

    // Enhanced alert function
    function showAlert(type, message) {
      var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
      var iconClass = type === 'success' ? 'fe-check-circle' : 'fe-alert-circle';
      
      var alert = $('<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' +
                   '<i class="fe ' + iconClass + ' mr-2"></i>' + message +
                   '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
                   '<span aria-hidden="true">&times;</span>' +
                   '</button>' +
                   '</div>');
      
      // Add to top of main content
      $('.main-content .container-fluid').prepend(alert);
      
      // Auto-hide after 5 seconds
      setTimeout(function() {
        alert.fadeOut(300, function() {
          $(this).remove();
        });
      }, 5000);
    }

    // Delete direct material confirmation
    $('.delete-direct-material').click(function(e) {
      e.preventDefault();
      var materialId = $(this).data('id');
      if (confirm('Are you sure you want to delete this material?')) {
        // Create a form and submit it
        var form = $('<form method="post" action="">' +
                    '<input type="hidden" name="delete_material_direct" value="1">' +
                    '<input type="hidden" name="material_id" value="' + materialId + '">' +
                    '</form>');
        $('body').append(form);
        form.submit();
      }
    });

    // Delete assessment confirmation
    $('.delete-assessment').click(function(e) {
      e.preventDefault();
      var assessmentId = $(this).data('id');
      var assessmentTitle = $(this).data('title');
      if (confirm('Are you sure you want to delete the assignment "' + assessmentTitle + '"?')) {
        // Create a form and submit it
        var form = $('<form method="post" action="">' +
                    '<input type="hidden" name="delete_assessment" value="1">' +
                    '<input type="hidden" name="assessment_id" value="' + assessmentId + '">' +
                    '</form>');
        $('body').append(form);
        form.submit();
      }
    });

    // Handle file input label update
    $('.custom-file-input').on('change', function() {
      var fileName = $(this).val().split('\\').pop();
      $(this).siblings('.custom-file-label').addClass('selected').html(fileName);
      
      // Validate file size
      var file = this.files[0];
      if (file) {
        var maxSize = 100 * 1024 * 1024; // 100MB
        if (file.size > maxSize) {
          showAlert('danger', 'File size too large. Maximum size is 100MB.');
          $(this).val('');
          $(this).siblings('.custom-file-label').removeClass('selected').html('Choose file');
        }
      }
    });

    // Form validation before submission
    $('#addTopicModal form').submit(function(e) {
      var title = $('#topicTitle').val().trim();
      if (!title) {
        e.preventDefault();
        showAlert('danger', 'Topic title is required.');
        $('#topicTitle').focus();
        return false;
      }
    });

    $('#addMaterialModal form, #addMaterialDirectModal form').submit(function(e) {
      console.log('Material form submitted');
      var title = $(this).find('input[name="material_title"]').val().trim();
      var type = $(this).find('select[name="material_type"]').val();
      
      console.log('Title:', title, 'Type:', type);
      
      if (!title) {
        e.preventDefault();
        showAlert('danger', 'Material title is required.');
        $(this).find('input[name="material_title"]').focus();
        return false;
      }
      
      if (!type) {
        e.preventDefault();
        showAlert('danger', 'Material type is required.');
        $(this).find('select[name="material_type"]').focus();
        return false;
      }
      
      if (type === 'link') {
        var url = $(this).find('input[name="external_url"]').val().trim();
        console.log('External URL:', url);
        if (!url) {
          e.preventDefault();
          showAlert('danger', 'External URL is required for link type.');
          $(this).find('input[name="external_url"]').focus();
          return false;
        }
      } else {
        var file = $(this).find('input[name="material_file"]')[0].files[0];
        console.log('File selected:', file);
        if (!file) {
          e.preventDefault();
          showAlert('danger', 'Please select a file to upload.');
          $(this).find('input[name="material_file"]').focus();
          return false;
        }
      }
      
      console.log('Form validation passed, submitting...');
    });

    $('#addAssessmentForm').submit(function(e) {
      var title = $('#assessmentTitle').val().trim();
      var marks = $('#totalMarks').val();
      
      if (!title) {
        e.preventDefault();
        showAlert('danger', 'Assignment title is required.');
        $('#assessmentTitle').focus();
        return false;
      }
      
      if (!marks || marks < 1) {
        e.preventDefault();
        showAlert('danger', 'Max score must be at least 1.');
        $('#totalMarks').focus();
        return false;
      }
    });

    // Debug: Add a simple test button
    if ($('#debugTest').length === 0) {
      $('body').append('<button id="debugTest" style="position: fixed; top: 10px; right: 10px; z-index: 9999; background: red; color: white; padding: 10px;">Test Add Material</button>');
    }
    
    $('#debugTest').click(function() {
      console.log('Debug test clicked');
      // Create a simple form and submit it
      var testForm = $('<form method="post" action="" style="display: none;">' +
        '<input type="hidden" name="add_material_direct" value="1">' +
        '<input type="hidden" name="material_title" value="Test Material">' +
        '<input type="hidden" name="material_type" value="link">' +
        '<input type="hidden" name="external_url" value="https://example.com">' +
        '<input type="hidden" name="material_description" value="Test description">' +
        '</form>');
      $('body').append(testForm);
      testForm.submit();
    });

    // Handle all form submissions with loading states
    $('form').submit(function() {
      console.log('Form submitted:', $(this).attr('id') || 'no-id');
      var submitBtn = $(this).find('button[type="submit"]');
      var originalText = submitBtn.text();
      
      // Show loading state
      submitBtn.prop('disabled', true);
      submitBtn.html('<span class="spinner-border spinner-border-sm mr-2" role="status"></span>Processing...');
      
      // Re-enable after 10 seconds as fallback
      setTimeout(function() {
        submitBtn.prop('disabled', false);
        submitBtn.text(originalText);
      }, 10000);
    });

  </script>
</body>
</html>
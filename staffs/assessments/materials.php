<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Materials - <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="../overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .material-card {
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.07);
      margin-bottom: 24px;
      transition: box-shadow 0.2s;
    }
    .material-card:hover {
      box-shadow: 0 4px 16px rgba(0,0,0,0.13);
    }
    .material-icon {
      font-size: 2.5rem;
      width: 56px;
      height: 56px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      background: #f5f6fa;
      margin-right: 20px;
    }
    .material-type-label {
      font-size: 13px;
      font-weight: 500;
      border-radius: 12px;
      padding: 2px 10px;
      margin-right: 8px;
    }
    .type-audio { background: #e3f2fd; color: #1976d2; }
    .type-document { background: #f3e5f5; color: #7b1fa2; }
    .type-video { background: #fff3e0; color: #ef6c00; }
    .type-other { background: #e0f2f1; color: #00897b; }
    .material-actions .btn { padding: 0.25rem 0.5rem; font-size: 0.9rem; }
    .card-title { font-size: 1.1rem; font-weight: 600; }
    .material-meta { font-size: 0.95rem; color: #888; }
    .material-grid { display: flex; flex-wrap: wrap; gap: 24px; }
    .material-card { flex: 1 1 320px; max-width: 370px; min-width: 300px; }
    @media (max-width: 900px) { .material-grid { flex-direction: column; } .material-card { max-width: 100%; } }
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
        <!-- nav bar -->
        <div class="w-100 mb-4 d-flex">
          <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
            <span class="avatar avatar-sm mt-2">
              <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
        </div>

        <!-- Assessments -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Assessment</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="index.php">
              <i class="fe fe-check-circle fe-16"></i>
              <span class="ml-3 item-text">Mark by subject</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="students.php">
              <i class="fe fe-user-check fe-16"></i>
              <span class="ml-3 item-text">Mark by student</span>
            </a>
          </li>
        </ul>

        <!-- Questions -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Questions</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="question-bank.php">
              <i class="fe fe-codesandbox fe-16"></i>
              <span class="ml-3 item-text">Bank</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="generate.php">
              <i class="fe fe-sliders fe-16"></i>
              <span class="ml-3 item-text">Generate</span>
            </a>
          </li>
        </ul>

        <!-- Results -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Results</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="add-remarks.php">
              <i class="fe fe-edit-3 fe-16"></i>
              <span class="ml-3 item-text">Process result</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="past-results.php">
              <i class="fe fe-tool fe-16"></i>
              <span class="ml-3 item-text">Edit past results</span>
            </a>
          </li>
        </ul>

        <!-- Assignments & Materials -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Teaching Resources</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="assignments.php">
              <i class="fe fe-edit fe-16"></i>
              <span class="ml-3 item-text">Assignments</span>
            </a>
          </li>
          <li class="nav-item active">
            <a class="nav-link text-primary" href="materials.php">
              <i class="fe fe-file-text fe-16"></i>
              <span class="ml-3 item-text">Materials</span>
            </a>
          </li>
        </ul>
      </nav>
    </aside>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="mb-2 page-title">My Materials</h2>
          </div>
          <div class="col-auto">
            <button class="btn btn-primary" data-toggle="modal" data-target="#uploadMaterialModal">
              <i class="fe fe-plus"></i> Upload Material
            </button>
          </div>
        </div>
        <div class="material-grid">
          <?php
          // Fetch materials for the staff's assigned subjects/classes
          $sql = "SELECT m.*, s.subject, c.class, u.first_name, u.last_name
                  FROM materials m
                  INNER JOIN subjects s ON m.subject_id = s.id
                  INNER JOIN classes c ON m.class_id = c.id
                  INNER JOIN staffs u ON m.uploaded_by = u.id
                  INNER JOIN assigned_subjects asub ON s.id = asub.subject_id
                  WHERE (m.uploaded_by = :user_id OR asub.teacher_id = :user_id)
                  ORDER BY m.uploaded_at DESC";
          $stmt = $pdo->prepare($sql);
          $stmt->bindParam(':user_id', $user_id);
          $stmt->execute();
          $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
          if (count($materials) === 0) {
            echo '<div class="w-100 text-center text-muted py-5">No materials uploaded yet.</div>';
          }
          foreach ($materials as $material) :
            $type = strtolower($material['type']);
            $typeClass = $type === 'audio' ? 'type-audio' : ($type === 'document' ? 'type-document' : ($type === 'video' ? 'type-video' : 'type-other'));
            $icon = $type === 'audio' ? 'fe fe-mic' : ($type === 'document' ? 'fe fe-file-text' : ($type === 'video' ? 'fe fe-video' : 'fe fe-file'));
            $fileUrl = '../lms/uploads/' . $material['file_path'];
          ?>
          <div class="card material-card">
            <div class="card-body d-flex align-items-center">
              <div class="material-icon <?= $typeClass ?> mr-3"><i class="<?= $icon ?>"></i></div>
              <div style="flex:1;">
                <div class="card-title mb-1"><?= htmlspecialchars($material['title']) ?></div>
                <div class="material-meta mb-1">
                  <span class="material-type-label <?= $typeClass ?>"><?= ucfirst($type) ?></span>
                  <span>Subject: <b><?= htmlspecialchars($material['subject']) ?></b></span> |
                  <span>Class: <b><?= htmlspecialchars($material['class']) ?></b></span>
                </div>
                <div class="material-meta mb-1">Uploaded by: <?= htmlspecialchars($material['first_name'] . ' ' . $material['last_name']) ?> | <?= date('M d, Y', strtotime($material['uploaded_at'])) ?></div>
                <a class="btn btn-sm btn-info mt-1" href="<?= $fileUrl ?>" target="_blank">View/Download</a>
                <?php if ($material['uploaded_by'] == $user_id) : ?>
                  <button class="btn btn-sm btn-danger mt-1" onclick="deleteMaterial(<?= $material['id'] ?>)">Delete</button>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </main>
  </div>

  <!-- Upload Material Modal -->
  <div class="modal fade" id="uploadMaterialModal" tabindex="-1" role="dialog" aria-labelledby="uploadMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="uploadMaterialModalLabel">Upload New Material</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="uploadMaterialForm" enctype="multipart/form-data" method="post" action="upload_material.php">
          <div class="modal-body">
            <div class="form-group">
              <label for="title">Title</label>
              <input type="text" class="form-control" id="title" name="title" required>
            </div>
            <div class="form-group">
              <label for="type">Type</label>
              <select class="form-control" id="type" name="type" required>
                <option value="">Select Type</option>
                <option value="audio">Audio</option>
                <option value="document">Document</option>
                <option value="video">Video</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="subject_id">Subject</label>
                  <select class="form-control" id="subject_id" name="subject_id" required>
                    <option value="">Select Subject</option>
                    <?php
                    $stmt = $pdo->prepare("SELECT s.*, c.class FROM subjects s INNER JOIN classes c ON s.class_id = c.id INNER JOIN assigned_subjects asub ON s.id = asub.subject_id WHERE asub.teacher_id = :user_id AND s.status = 1");
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->execute();
                    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($subjects as $subject) {
                      echo "<option value='{$subject['id']}'>{$subject['subject']} - {$subject['class']}</option>";
                    }
                    ?>
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="class_id">Class</label>
                  <select class="form-control" id="class_id" name="class_id" required>
                    <option value="">Select Class</option>
                    <?php
                    $stmt = $pdo->prepare("SELECT DISTINCT c.id, c.class FROM classes c INNER JOIN assigned_classes a ON c.id = a.class_id WHERE a.teacher_id = :user_id");
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->execute();
                    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($classes as $class) {
                      echo "<option value='{$class['id']}'>{$class['class']}</option>";
                    }
                    ?>
                  </select>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label for="file">File</label>
              <input type="file" class="form-control" id="file" name="file" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Upload</button>
          </div>
        </form>
      </div>
    </div>
  </div>
 <!-- RemoveConfirmModal -->
 <div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="exampleModalLabel">Confirmation</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              Are you sure you want to remove this subject?
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger confirm-remove">Remove</button>
            </div>
          </div>
        </div>
      </div>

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
                  <a href="../academics" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-award fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Academics</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-check-square fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Assessments</p>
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

  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script>
    function deleteMaterial(id) {
      if (confirm('Are you sure you want to delete this material?')) {
        $.ajax({
          type: 'POST',
          url: 'delete_material.php',
          data: { id: id },
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              location.reload();
            } else {
              alert(response.message);
            }
          },
          error: function() {
            alert('Error occurred while deleting material');
          }
        });
      }
    }
  </script>
</body>
</html> 
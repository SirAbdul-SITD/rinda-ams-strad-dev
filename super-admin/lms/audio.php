<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require_once('../settings.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Debug logging

require_once __DIR__ . '/upload-paths.php';

// Audio lives in lms/uploads/audio/<folder name>/; the database keeps the path relative to lms/uploads/
function audio_folder_dir($pdo, $folder_id): string
{
    if ($folder_id === null || $folder_id === '') {
        return 'audio';
    }
    $stmt = $pdo->prepare("SELECT name FROM folders WHERE id = ?");
    $stmt->execute([$folder_id]);
    $name = $stmt->fetchColumn();
    if ($name === false) {
        throw new Exception("The selected folder no longer exists.");
    }
    return 'audio/' . lms_clean_folder_name($name);
}

function audio_remove_empty_dir(string $abs_file): void
{
    $dir = dirname($abs_file);
    if (strpos($dir . '/', LMS_UPLOAD_DIR . 'audio/') === 0 && rtrim($dir, '/') !== rtrim(LMS_UPLOAD_DIR . 'audio', '/')
        && is_dir($dir) && count(scandir($dir)) == 2) {
        @rmdir($dir);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['action'])) {
        try {
            $action = $_POST['action'];

            if ($action === 'upload_audio') {
                if (empty($_POST['title'])) throw new Exception("Title is required.");
                if (!isset($_FILES['audio_file']) || $_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
                    $errorCode = $_FILES['audio_file']['error'] ?? 'No file';
                    throw new Exception($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE
                        ? "The audio file is too large for the server's upload limit."
                        : "Please choose an audio file to upload.");
                }

                $title = trim($_POST['title']);
                $subject = $_POST['subject'] ?? NULL;
                $topic = $_POST['topic'] ?? NULL;
                $course_id = ($_POST['course_id'] ?? '') !== '' ? $_POST['course_id'] : NULL;
                $folder_id = ($_POST['folder_id'] ?? '') !== '' ? $_POST['folder_id'] : NULL;
                $status = $_POST['status'] ?? 'draft';

                $file_ext = strtolower(pathinfo($_FILES['audio_file']['name'], PATHINFO_EXTENSION));
                $allowed_ext = ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'oga', 'webm', 'mp4'];
                $file_type = $_FILES['audio_file']['type'];
                if (!in_array($file_ext, $allowed_ext, true) || ($file_type !== '' && strpos($file_type, 'audio/') !== 0 && $file_type !== 'video/mp4' && $file_type !== 'video/webm' && $file_type !== 'application/octet-stream')) {
                    throw new Exception("Only audio files (MP3, WAV, OGG, M4A, AAC) can be uploaded.");
                }

                $sub_dir = audio_folder_dir($pdo, $folder_id);
                $dir = lms_ensure_dir($sub_dir);
                $filename = uniqid('audio_') . '.' . $file_ext;

                if (!move_uploaded_file($_FILES['audio_file']['tmp_name'], $dir . $filename)) {
                    throw new Exception("Failed to save the uploaded file on the server.");
                }

                $file_path = $sub_dir . '/' . $filename;
                $file_size = filesize($dir . $filename);

                // Insert into DB
                $stmt = $pdo->prepare("INSERT INTO lms_audio (title, subject, topic, course_id, folder_id, file_path, status, size, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                try {
                    $stmt->execute([$title, $subject, $topic, $course_id, $folder_id, $file_path, $status, $file_size]);
                } catch (PDOException $e) {
                    lms_delete_file($file_path); // don't leave an orphan file behind
                    throw $e;
                }

                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Audio file uploaded successfully!'];
            }

            elseif ($action === 'update_audio') {
                $id = $_POST['id'];
                $title = $_POST['title'] ?? '';
                $subject = $_POST['subject'] ?? NULL;
                $topic = $_POST['topic'] ?? NULL;
                $course_id = ($_POST['course_id'] ?? '') !== '' ? $_POST['course_id'] : NULL;
                $new_folder_id = ($_POST['folder_id'] ?? '') !== '' ? $_POST['folder_id'] : NULL;
                $status = $_POST['status'] ?? 'draft';

                $stmt = $pdo->prepare("SELECT file_path, folder_id FROM lms_audio WHERE id = ?");
                $stmt->execute([$id]);
                $audio = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$audio) throw new Exception("Audio file not found.");

                if ((string) $new_folder_id !== (string) $audio['folder_id']) {
                    $sub_dir = audio_folder_dir($pdo, $new_folder_id);
                    $new_file_path = $sub_dir . '/' . basename(lms_rel_path($audio['file_path']));
                    $old_abs = lms_abs_path($audio['file_path']);

                    // Move the file if it is on this server; otherwise just record the new folder
                    if ($old_abs !== '' && is_file($old_abs)) {
                        $dir = lms_ensure_dir($sub_dir);
                        if (!rename($old_abs, $dir . basename($old_abs))) {
                            throw new Exception("Failed to move file to new folder.");
                        }
                        audio_remove_empty_dir($old_abs);
                    } else {
                        $new_file_path = $audio['file_path'];
                    }

                    $stmt = $pdo->prepare("UPDATE lms_audio SET title = ?, subject = ?, topic = ?, course_id = ?, folder_id = ?, file_path = ?, status = ? WHERE id = ?");
                    $stmt->execute([$title, $subject, $topic, $course_id, $new_folder_id, $new_file_path, $status, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE lms_audio SET title = ?, subject = ?, topic = ?, course_id = ?, status = ? WHERE id = ?");
                    $stmt->execute([$title, $subject, $topic, $course_id, $status, $id]);
                }

                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Audio updated successfully.'];
            }

            elseif ($action === 'delete_audio') {
                $id = $_POST['id'];

                $stmt = $pdo->prepare("SELECT file_path, folder_id FROM lms_audio WHERE id = ?");
                $stmt->execute([$id]);
                $audio = $stmt->fetch(PDO::FETCH_ASSOC);

                $abs = $audio ? lms_abs_path($audio['file_path']) : '';
                if ($abs !== '' && is_file($abs)) {
                    @unlink($abs);
                    audio_remove_empty_dir($abs);
                }

                $stmt = $pdo->prepare("DELETE FROM lms_audio WHERE id = ?");
                $stmt->execute([$id]);

                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Audio file deleted successfully!'];
            }

            header("Location: audio.php");
            exit();

        } catch (Exception $e) {
            error_log('audio.php: ' . $e->getMessage());
            $msg = $e instanceof PDOException ? 'A database error occurred. Please try again.' : $e->getMessage();
            $_SESSION['toast'] = ['type' => 'danger', 'message' => $msg];
            header("Location: audio.php");
            exit();
        }
    }
}

// ======= GET DATA =======
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_audio FROM lms_audio");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_audio = $row['total_audio'] ?? 0;

    $stmt = $pdo->query("SELECT SUM(plays) as total_plays FROM audio_stats WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_plays = $row['total_plays'] ?? 0;

    $stmt = $pdo->query("SELECT a.*, f.name as folder_name 
                         FROM lms_audio a 
                         LEFT JOIN folders f ON a.folder_id = f.id 
                         ORDER BY a.created_at DESC");
    $audio_files = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("SELECT course_id, course_name FROM courses");
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("SELECT id, name FROM folders ORDER BY name");
    $folders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $total_audio = 0;
    $total_plays = 0;
    $audio_files = [];
    $courses = [];
    $folders = [];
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
  <title>LMS Audio Management - Admin | <?= $school_name ?></title>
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
  <!-- Noty CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/noty/3.1.4/noty.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Overpass:wght@300;400;700&display=swap" rel="stylesheet">
  <style>
        body {
      font-family: 'Overpass', sans-serif;
    }
    .audio-player-container {
      max-width: 100%;
      background: #f8f9fa;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 15px;
    }
    
    .audio-thumbnail {
      width: 80px;
      height: 80px;
      background: #6c757d;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 2rem;
      border-radius: 4px;
    }
    
    .audio-details {
      flex: 1;
      padding-left: 15px;
    }
    
    .audio-controls {
      display: flex;
      align-items: center;
    }
    
    .audio-progress {
      flex: 1;
      margin: 0 10px;
    }
    
    .audio-duration {
      min-width: 60px;
      text-align: right;
    }
    
    .file-upload-container {
      border: 2px dashed #dee2e6;
      border-radius: 8px;
      padding: 20px;
      text-align: center;
      cursor: pointer;
      transition: all 0.3s;
    }
    
    .file-upload-container:hover {
      border-color: #6c757d;
      background: #f8f9fa;
    }
    
    .file-upload-container.dragover {
      border-color: #007bff;
      background: rgba(0, 123, 255, 0.05);
    }
    
    .file-upload-preview {
      margin-top: 15px;
      display: none;
    }
    
    .audio-card {
      transition: all 0.3s;
    }
    
    .audio-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    
    /* Fix for DataTables search box */
    .dataTables_filter input {
      margin-left: 0.5em;
      display: inline-block;
      width: auto;
    }
    
    /* Loading spinner */
    .spinner-container {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      z-index: 9999;
      justify-content: center;
      align-items: center;
    }
    
    .spinner-container.show {
      display: flex;
    }
  </style>
</head>

<body class="vertical light">
  <!-- Loading spinner -->
  <div class="spinner-container" id="loadingSpinner">
    <div class="spinner-border text-primary" role="status">
      <span class="sr-only">Loading...</span>
    </div>
  </div>
  
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <form class="form-inline mr-auto searchform text-muted">
        <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"
          placeholder="Search audio files..." aria-label="Search">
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
            <div class="row align-items-center mb-4">
              <div class="col">
                <h2 class="h5 page-title">Audio Management</h2>
              </div>
              <div class="col-auto">
                <button class="btn btn-primary" data-toggle="modal" data-target="#uploadAudioModal">
                  <i class="fe fe-upload mr-2"></i>Upload Audio
                </button>
              </div>
            </div>
            
            <!-- Stats Cards Row -->
            <div class="row">
              <!-- Total Audio Files Card -->
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow audio-card">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <p class="mb-0 text-muted">Total Audio Files</p>
                        <h3 class="mb-0"><?= number_format($total_audio) ?></h3>
                        <p class="mb-0 text-muted small">All uploaded audio</p>
                      </div>
                      <div class="col-4 text-right">
                        <span class="fe fe-music fe-32 text-primary stat-card-icon"></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Total Plays Card -->
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow audio-card">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <p class="mb-0 text-muted">Total Plays</p>
                        <h3 class="mb-0"><?= number_format($total_plays) ?></h3>
                        <p class="mb-0 text-muted small">Last 30 days</p>
                      </div>
                      <div class="col-4 text-right">
                        <span class="fe fe-headphones fe-32 text-warning stat-card-icon"></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Published Audio Card -->
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow audio-card">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <p class="mb-0 text-muted">Published</p>
                        <h3 class="mb-0">
                          <?php 
                            $stmt = $pdo->query("SELECT COUNT(*) as published FROM lms_audio WHERE status = 'published'");
                            $row = $stmt->fetch(PDO::FETCH_ASSOC);
                            echo number_format($row['published'] ?? 0);
                          ?>
                        </h3>
                        <p class="mb-0 text-muted small">Publicly available</p>
                      </div>
                      <div class="col-4 text-right">
                        <span class="fe fe-check-circle fe-32 text-success stat-card-icon"></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Storage Usage Card -->
              <div class="col-md-6 col-xl-3 mb-4">
                <div class="card shadow audio-card">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-8">
                        <p class="mb-0 text-muted">Storage Used</p>
                        <h3 class="mb-0">
                          <?php
                            try {
                                $stmt = $pdo->query("SELECT ROUND(SUM(size)/1048576, 2) as total_size FROM lms_audio");
                                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                                echo $row['total_size'] ?? '0';
                                echo ' MB';
                            } catch (PDOException $e) {
                                echo 'N/A';
                            }
                          ?>
                        </h3>
                        <p class="mb-0 text-muted small">Audio files</p>
                      </div>
                      <div class="col-4 text-right">
                        <span class="fe fe-hard-drive fe-32 text-info stat-card-icon"></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Audio Files Table -->
            <div class="row">
              <div class="col-md-12 mb-4">
                <div class="card shadow">
                  <div class="card-header">
                    <strong class="card-title">Audio Files</strong>
                  </div>
                  <div class="card-body">
                    <?php if (!empty($audio_files)): ?>
                      <div class="table-responsive">
                        <table class="table table-hover" id="audioTable">
                          <thead>
                            <tr>
                              <th>Title</th>
                              <th>Subject</th>
                              <th>Topic</th>
                              <th>Course</th>
                              <th>Folder</th>
                              <th>Status</th>
                              <th>Uploaded</th>
                              <th>Actions</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php foreach ($audio_files as $audio): 
                              // Get course name
                              $course_name = '';
                              foreach ($courses as $course) {
                                if ($course['course_id'] == $audio['course_id']) {
                                  $course_name = $course['course_name'];
                                  break;
                                }
                              }
                              
                              $uploaded_time = date('M j, Y', strtotime($audio['created_at']));
                            ?>
                              <tr>
                                <td>
                                  <div class="d-flex align-items-center">
                                    <div class="audio-thumbnail mr-3">
                                      <i class="fe fe-music"></i>
                                    </div>
                                    <div>
                                      <strong><?= htmlspecialchars($audio['title']) ?></strong><br>
                                      <small class="text-muted"><?= htmlspecialchars(pathinfo($audio['file_path'], PATHINFO_EXTENSION)) ?></small>
                                    </div>
                                  </div>
                                </td>
                                <td><?= htmlspecialchars($audio['subject'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($audio['topic'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($course_name ?: 'N/A') ?></td>
                                <td><?= htmlspecialchars($audio['folder_name'] ?: 'Root') ?></td>
                                <td>
                                  <span class="badge badge-<?= $audio['status'] == 'published' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($audio['status']) ?>
                                  </span>
                                </td>
                                <td><?= $uploaded_time ?></td>
                                <td>
                                  <button class="btn btn-sm btn-outline-primary play-audio" 
                                          data-audio="<?= htmlspecialchars(lms_url($audio['file_path'])) ?>"
                                          data-title="<?= htmlspecialchars($audio['title']) ?>"
                                          data-id="<?= $audio['id'] ?>">
                                    <i class="fe fe-play"></i>
                                  </button>
                                  <button class="btn btn-sm btn-outline-secondary edit-audio" 
                                          data-id="<?= $audio['id'] ?>"
                                          data-title="<?= htmlspecialchars($audio['title']) ?>"
                                          data-subject="<?= htmlspecialchars($audio['subject'] ?? '') ?>"
                                          data-topic="<?= htmlspecialchars($audio['topic'] ?? '') ?>"
                                          data-course="<?= $audio['course_id'] ?>"
                                          data-folder="<?= $audio['folder_id'] ?>"
                                          data-status="<?= $audio['status'] ?>">
                                    <i class="fe fe-edit-2"></i>
                                  </button>
                                  <button class="btn btn-sm btn-outline-danger delete-audio" 
                                          data-id="<?= $audio['id'] ?>"
                                          data-title="<?= htmlspecialchars($audio['title']) ?>">
                                    <i class="fe fe-trash-2"></i>
                                  </button>
                                </td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                        </table>
                      </div>
                    <?php else: ?>
                      <div class="alert alert-info">
                        No audio files found. Upload your first audio file using the button above.
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Upload Audio Modal -->
  <div class="modal fade" id="uploadAudioModal" tabindex="-1" role="dialog" aria-labelledby="uploadAudioModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-xl" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="uploadAudioModalLabel">Upload Audio File</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="uploadAudioForm" method="post" enctype="multipart/form-data">
          <input type="hidden" name="action" value="upload_audio">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="audioTitle">Title *</label>
                  <input type="text" class="form-control" id="audioTitle" name="title" required>
                </div>
                
                <div class="form-group">
                  <label for="audioSubject">Subject</label>
                  <input type="text" class="form-control" id="audioSubject" name="subject">
                </div>
                
                <div class="form-group">
                  <label for="audioTopic">Topic</label>
                  <input type="text" class="form-control" id="audioTopic" name="topic">
                </div>
              </div>
              
              <div class="col-md-6">
                <div class="form-group">
                  <label for="audioCourse">Course</label>
                  <select class="form-control" id="audioCourse" name="course_id">
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $course): ?>
                      <option value="<?= $course['course_id'] ?>"><?= htmlspecialchars($course['course_name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                
                <div class="form-group">
                  <label for="audioFolder">Folder</label>
                  <select class="form-control" id="audioFolder" name="folder_id">
                    <option value="">-- Select Folder --</option>
                    <?php foreach ($folders as $folder): ?>
                      <option value="<?= $folder['id'] ?>"><?= htmlspecialchars($folder['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                
                <div class="form-group">
                  <label for="audioStatus">Status</label>
                  <select class="form-control" id="audioStatus" name="status">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                    <option value="archived">Archived</option>
                  </select>
                </div>
              </div>
            </div>
            
            <div class="form-group">
              <label>Audio File *</label>
              <div class="file-upload-container" id="fileUploadContainer">
                <input type="file" id="audioFile" name="audio_file" accept="audio/*" style="display: none;" required>
                <div id="fileUploadContent">
                  <i class="fe fe-upload fe-24 mb-3"></i>
                  <h5>Drag and drop audio file here</h5>
                  <p class="text-muted">or click to browse files</p>
                  <p class="small text-muted">Supported formats: MP3, WAV, OGG, M4A (Max 50MB)</p>
                </div>
                <div id="fileUploadPreview" class="file-upload-preview">
                  <audio controls class="w-100"></audio>
                  <p class="mt-2 mb-0"><strong id="fileName"></strong> (<span id="fileSize"></span>)</p>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">
              <span class="upload-btn-text">Upload Audio</span>
              <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  
  <!-- Edit Audio Modal -->
  <div class="modal fade" id="editAudioModal" tabindex="-1" role="dialog" aria-labelledby="editAudioModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-xl" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editAudioModalLabel">Edit Audio Details</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="editAudioForm" method="post">
          <input type="hidden" name="action" value="update_audio">
          <input type="hidden" name="id" id="editAudioId">
          <div class="modal-body">
            <div class="form-group">
              <label for="editAudioTitle">Title *</label>
              <input type="text" class="form-control" id="editAudioTitle" name="title" required>
            </div>
            
            <div class="form-group">
              <label for="editAudioSubject">Subject</label>
              <input type="text" class="form-control" id="editAudioSubject" name="subject">
            </div>
            
            <div class="form-group">
              <label for="editAudioTopic">Topic</label>
              <input type="text" class="form-control" id="editAudioTopic" name="topic">
            </div>
            
            <div class="form-group">
              <label for="editAudioCourse">Course</label>
              <select class="form-control" id="editAudioCourse" name="course_id">
                <option value="">-- Select Course --</option>
                <?php foreach ($courses as $course): ?>
                  <option value="<?= $course['course_id'] ?>"><?= htmlspecialchars($course['course_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            
            <div class="form-group">
              <label for="editAudioFolder">Folder</label>
              <select class="form-control" id="editAudioFolder" name="folder_id">
                <option value="">-- Select Folder --</option>
                <?php foreach ($folders as $folder): ?>
                  <option value="<?= $folder['id'] ?>"><?= htmlspecialchars($folder['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            
            <div class="form-group">
              <label for="editAudioStatus">Status</label>
              <select class="form-control" id="editAudioStatus" name="status">
                <option value="draft">Draft</option>
                <option value="published">Published</option>
                <option value="archived">Archived</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">
              <span class="save-btn-text">Save Changes</span>
              <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  
  <!-- Delete Audio Modal -->
  <div class="modal fade" id="deleteAudioModal" tabindex="-1" role="dialog" aria-labelledby="deleteAudioModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="deleteAudioModalLabel">Confirm Deletion</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="deleteAudioForm" method="post">
          <input type="hidden" name="action" value="delete_audio">
          <input type="hidden" name="id" id="deleteAudioId">
          <div class="modal-body">
            <p>Are you sure you want to delete the audio file "<strong id="deleteAudioTitle"></strong>"?</p>
            <p class="text-danger">This action cannot be undone. All associated data will be permanently removed.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger">
              <span class="delete-btn-text">Delete Permanently</span>
              <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  
  <!-- Audio Player Modal -->
  <div class="modal fade" id="audioPlayerModal" tabindex="-1" role="dialog" aria-labelledby="audioPlayerModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="audioPlayerModalLabel">Audio Player</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="audio-player-container">
            <h4 id="audioPlayerTitle"></h4>
            <audio controls id="modalAudioPlayer" class="w-100">
              Your browser does not support the audio element.
            </audio>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/daterangepicker.js"></script>
  <script src="../js/jquery.stickOnScroll.js"></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/jquery.dataTables.min.js"></script>
  <script src="../js/dataTables.bootstrap4.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/noty/3.1.4/noty.min.js"></script>
  
  <script>
  $(document).ready(function () {
    // Initialize DataTable
    var table = $('#audioTable').DataTable({
      order: [[6, 'desc']],
      responsive: true,
      dom: '<"top"lf>rt<"bottom"ip>',
      language: {
        search: "_INPUT_",
        searchPlaceholder: "Search audio files...",
        lengthMenu: "Show _MENU_ entries",
        info: "Showing _START_ to _END_ of _TOTAL_ entries",
        paginate: {
          previous: "Previous",
          next: "Next"
        }
      }
    });

    // Show toast notification if exists
    <?php if (isset($_SESSION['toast'])): ?>
      new Noty({
        type: <?= json_encode(htmlspecialchars((string)($_SESSION['toast']['type'] ?? ''), ENT_QUOTES, 'UTF-8')) ?>,
        text: <?= json_encode(htmlspecialchars((string)($_SESSION['toast']['message'] ?? ''), ENT_QUOTES, 'UTF-8')) ?>,
        timeout: 3000,
        progressBar: true,
        layout: 'topRight'
      }).show();
      <?php unset($_SESSION['toast']); ?>
    <?php endif; ?>

    // File upload drag and drop
    const fileUploadContainer = document.getElementById('fileUploadContainer');
    const fileInput = document.getElementById('audioFile');
    const fileUploadContent = document.getElementById('fileUploadContent');
    const fileUploadPreview = document.getElementById('fileUploadPreview');
    const audioPreview = fileUploadPreview.querySelector('audio');
    const fileName = document.getElementById('fileName');
    const fileSize = document.getElementById('fileSize');

    if (fileUploadContainer && fileInput) {
      fileUploadContainer.addEventListener('click', () => fileInput.click());

      fileInput.addEventListener('change', function (e) {
        if (this.files.length) {
          const file = this.files[0];
          updateFilePreview(file);
        }
      });

      fileUploadContainer.addEventListener('dragover', (e) => {
        e.preventDefault();
        fileUploadContainer.classList.add('dragover');
      });

      fileUploadContainer.addEventListener('dragleave', () => {
        fileUploadContainer.classList.remove('dragover');
      });

      fileUploadContainer.addEventListener('drop', (e) => {
        e.preventDefault();
        fileUploadContainer.classList.remove('dragover');

        if (e.dataTransfer.files.length) {
          fileInput.files = e.dataTransfer.files;
          updateFilePreview(e.dataTransfer.files[0]);
        }
      });

      function updateFilePreview(file) {
        const maxSize = 50 * 1024 * 1024; // 50MB
        const validTypes = ['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/mp3', 'audio/x-m4a'];
        
        if (!validTypes.includes(file.type)) {
          alert('Invalid file type. Please upload an audio file (MP3, WAV, OGG, M4A).');
          return;
        }
        
        if (file.size > maxSize) {
          alert('File is too large. Maximum size is 50MB.');
          return;
        }

        const fileURL = URL.createObjectURL(file);
        audioPreview.src = fileURL;
        fileName.textContent = file.name;
        fileSize.textContent = formatFileSize(file.size);

        fileUploadContent.style.display = 'none';
        fileUploadPreview.style.display = 'block';
      }

      function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
      }
    }

    // Play audio with proper error handling
    $(document).on('click', '.play-audio', function() {
      const audioPath = $(this).data('audio'); 
      const audioTitle = $(this).data('title');
      const audioId = $(this).data('id');
      const audioUrl = audioPath.startsWith('/') ?
          window.location.origin + audioPath : 
          audioPath;
      
      console.log("Attempting to play:", audioUrl);
      
      $.ajax({
          url: audioUrl,
          type: 'HEAD',
          success: function() {
              const player = document.getElementById('modalAudioPlayer');
              player.src = audioUrl;
              $('#audioPlayerTitle').text(audioTitle);
              $('#audioPlayerModal').modal('show');
              
              player.play().catch(e => console.error("Play failed:", e));
              // Count the play (audio_stats daily total + dashboard log).
              $.post('update_audio_stats.php', { audio_id: audioId, action: 'play' });
          },
          error: function() {
              alert("Audio file not found at:\n" + audioUrl);
          }
      });
    });

    // Edit audio
    $(document).on('click', '.edit-audio', function() {
      const id = $(this).data('id');
      const title = $(this).data('title');
      const subject = $(this).data('subject');
      const topic = $(this).data('topic');
      const course = $(this).data('course');
      const folder = $(this).data('folder');
      const status = $(this).data('status');

      $('#editAudioId').val(id);
      $('#editAudioTitle').val(title);
      $('#editAudioSubject').val(subject);
      $('#editAudioTopic').val(topic);
      $('#editAudioCourse').val(course);
      $('#editAudioFolder').val(folder);
      $('#editAudioStatus').val(status);

      $('#editAudioModal').modal('show');
    });

    // Delete audio
    $(document).on('click', '.delete-audio', function () {
      const id = $(this).data('id');
      const title = $(this).data('title');

      $('#deleteAudioId').val(id);
      $('#deleteAudioTitle').text(title);
      $('#deleteAudioModal').modal('show');
    });

    // Reset file upload modal
    $('#uploadAudioModal').on('hidden.bs.modal', function () {
      $('#uploadAudioForm')[0].reset();
      if (fileUploadContent) fileUploadContent.style.display = 'block';
      if (fileUploadPreview) fileUploadPreview.style.display = 'none';
      if (audioPreview) audioPreview.src = '';
    });

    // AJAX form submission with loading states
    $('#uploadAudioForm, #editAudioForm, #deleteAudioForm').on('submit', function (e) {
      e.preventDefault();
      const form = $(this);
      const formData = new FormData(this);
      const submitBtn = form.find('button[type="submit"]');
      const spinner = submitBtn.find('.spinner-border');
      const btnText = submitBtn.find('.upload-btn-text, .save-btn-text, .delete-btn-text');

      // Show loading state
      btnText.addClass('d-none');
      spinner.removeClass('d-none');
      submitBtn.prop('disabled', true);
      
      // Show global loading spinner
      $('#loadingSpinner').addClass('show');

      $.ajax({
        url: form.attr('action') || window.location.href,
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
          window.location.reload();
        },
        error: function (xhr, status, error) {
          // Reset button states
          btnText.removeClass('d-none');
          spinner.addClass('d-none');
          submitBtn.prop('disabled', false);
          
          // Hide global loading spinner
          $('#loadingSpinner').removeClass('show');
          
          let errorMsg = 'Error: ' + error;
          if (xhr.responseJSON && xhr.responseJSON.message) {
            errorMsg = xhr.responseJSON.message;
          } else if (xhr.responseText) {
            errorMsg = xhr.responseText;
          }
          
          new Noty({
            type: 'error',
            text: errorMsg,
            timeout: 5000,
            progressBar: true,
            layout: 'topRight'
          }).show();
          
          console.error('AJAX Error:', error, xhr);
        }
      });
    });
  });
</script>

  <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
</body>
</html>
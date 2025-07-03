<?php
require('../settings.php');

// Check if course ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: courses.php');
    exit();
}
$courseId = $_GET['id'];

// Fetch course details
try {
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
} catch (PDOException $e) {
    die('Error fetching course details: ' . $e->getMessage());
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
  <title><?= htmlspecialchars($course['course_name']) ?> - Course Details | <?= $school_name ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="../overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card { border-radius: 8px; }
    .topic-card { margin-bottom: 20px; border-radius: 8px; transition: all 0.3s ease; }
    .topic-card:hover { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .topic-header { cursor: pointer; padding: 15px; background-color: #f1f1f1; border-radius: 8px 8px 0 0; }
    .material-item { padding: 10px; border-bottom: 1px solid #eee; }
    .material-item:last-child { border-bottom: none; }
    .material-icon { font-size: 1.5rem; margin-right: 10px; }
    .video-icon { color: #ff0000; }
    .pdf-icon { color: #d32f2f; }
    .audio-icon { color: #1976d2; }
    .link-icon { color: #4caf50; }
    .document-icon { color: #607d8b; }
  </style>
</head>
<body class="vertical light">
  <div class="wrapper">
    <!-- Navigation and sidebar here (reuse from courses.php) -->

  </div>
</body>
</html> 
<?php
require_once('../settings.php');
require_once __DIR__ . '/../../includes/result-class.php';
require_once __DIR__ . '/../../includes/result-print.php';
require_once __DIR__ . '/../../includes/result-summary.php';
require_once __DIR__ . '/../../includes/result-release.php';
require_once __DIR__ . '/../includes/own-results.php';


if (!isset($_POST['id'])) {
  header("Location: past-results.php");
  exit;
} else {
  $id = (int) $_POST['id'];
}
// A parent may only see the results of their own children.
$own = $pdo->prepare("SELECT COUNT(*) FROM parent_student WHERE parent_id = ? AND student_id = ? AND status = 1");
$own->execute([$user_id, (int) $id]);
if (!$own->fetchColumn()) {
  header("Location: past-results.php");
  exit;
}

// Without a session and term there is no result to show: let the parent pick them.
if (!is_string($_POST['session'] ?? null) || !in_array((int) ($_POST['term'] ?? 0), [1, 2, 3], true)) {
  header("Location: past-results.php?child=$id");
  exit;
} else {
  $session = $_POST['session'];
  $term = (int) $_POST['term'];

  if ($term == 1) {
    $term_name = 'First Term';
  } elseif ($term == 2) {
    $term_name = 'Second Term';
  } elseif ($term == 3) {
    $term_name = 'Third Term';
  }
}

// The year exactly as the school wrote it, so another spelling can't slip past the check below.
$known = $pdo->prepare('SELECT session FROM sessions WHERE session = ? LIMIT 1');
$known->execute([$session]);
$session = $known->fetchColumn();
if ($session === false) {
  header("Location: past-results.php?child=$id");
  exit;
}
$session = (string) $session;

// Results the school has not released yet (Assessments > Release Results).
$kid = $pdo->prepare('SELECT s.*, c.class FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?');
$kid->execute([$id]);
$kid = $kid->fetch(PDO::FETCH_ASSOC);
if (!release_open($pdo, $kid ? result_term_classes($pdo, $kid, $session, $term)['class_id'] : 0, $session, $term)) {
  $_SESSION['results_wait'] = ($kid ? trim((string) $kid['firstName']) . "'s" : 'The') . " $term_name $session results are not out yet. The school will tell you when they are ready.";
  header("Location: past-results.php?child=$id");
  exit;
}
// A term with nothing on the report card gets a clear answer, not an empty report.
if (!parent_term_has_results($pdo, $id, $session, $term)) {
  $_SESSION['results_wait'] = "No marks have been entered for $term_name $session yet" . ($kid ? ' for ' . trim((string) $kid['firstName']) : '') . '.';
  header("Location: past-results.php?child=$id");
  exit;
}
require_once __DIR__ . '/../../includes/ui.php';
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content=" initial-scale=0.1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="<?= htmlspecialchars(ui_logo_url()) ?>">
  <title>Results | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
  <!-- the light style of the parent pages, see includes/head.php -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/app-page.css?v=<?= (int) @filemtime(__DIR__ . '/../css/app-page.css') ?>">
  <style>
    .card {
      border-radius: 8px;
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
  <?= result_print_css() . result_summary_css() ?>
  <?php rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['back' => 'dashboard/past-results.php?child=' . $id]); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
<?php $resultViewer = 'parent'; require __DIR__ . '/../../student/includes/result-body.php'; ?>






  <!-- Notification Modal -->
  <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>

  <!-- Menu Modal -->

  </main> <!-- main -->

  </div> <!-- .wrapper -->
  <?php $page_light = true; include('../includes/footer.php'); ?>
</body>

</html>
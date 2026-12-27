<?php
// Academic Timeline: coming and past events from the school calendar that are for parents.
require('../settings.php');
require_once __DIR__ . '/../includes/own-timeline.php';
$page_title = 'Academic Timeline | ' . ($SCH['name'] ?? 'Rinda');

$upcoming = parent_calendar_events($pdo, date('Y-m-d'), 50);
$past = parent_calendar_events($pdo, date('Y-m-d'), 20, true);
$notices = parent_board_notices($pdo);
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/sidebar.php'); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row align-items-center my-3">
          <div class="col">
            <h2 class="page-title mb-0">Academic Timeline</h2>
            <p class="text-muted mb-0">Exams, holidays and events from the school calendar.</p>
          </div>
        </div>
        <?php if ($notices): ?>
          <div class="card shadow timeline mb-4">
            <div class="card-header"><strong class="card-title">Notices from the school</strong></div>
            <div class="card-body"><?= parent_timeline_html($notices) ?></div>
          </div>
        <?php endif; ?>
        <div class="card shadow timeline mb-4">
          <div class="card-header"><strong class="card-title">Coming up</strong></div>
          <div class="card-body">
            <?= $upcoming ? parent_timeline_html($upcoming) : '<p class="text-muted mb-0">Nothing is planned yet.</p>' ?>
          </div>
        </div>
        <?php if ($past): ?>
          <div class="card shadow timeline mb-4">
            <div class="card-header"><strong class="card-title">Earlier</strong></div>
            <div class="card-body"><?= parent_timeline_html($past) ?></div>
          </div>
        <?php endif; ?>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
</body>
</html>

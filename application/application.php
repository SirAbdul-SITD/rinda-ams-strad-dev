<?php require('db.php');
$ref = $_SESSION['ref'] ?? '';
if (empty($ref)) {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/../includes/application-form.php';
$st = $pdo->prepare('SELECT * FROM applications WHERE ref = ? LIMIT 1');
$st->execute([$ref]);
$application = $st->fetch(PDO::FETCH_ASSOC);
if (!$application) {
    unset($_SESSION['ref']);
    header('Location: index.php');
    exit;
}
if ($application['status'] !== 'Initiated') { // sent already: show how far it is
    header('Location: application-status.php');
    exit;
}
$saved = application_may_refill($ref) ? $application : [];
$answered = trim((string) ($saved['student_firstName'] ?? '')) !== '';
$docs = $pdo->prepare('SELECT COUNT(*) FROM application_uploads WHERE ref = ?');
$docs->execute([$ref]);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="<?php require_once __DIR__ . '/../includes/school-logo.php'; echo school_logo_src('logo.jpg'); ?>">
  <title>Application form | <?= htmlspecialchars((string) ($SCH['name'] ?? 'Rinda AMS')) ?></title>
  <!-- Fonts CSS -->
  <link href="overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="css/feather.css">
  <link rel="stylesheet" href="css/dropzone.css">
  <link rel="stylesheet" href="css/jquery.steps.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 8px;
    }
    body {
      font-size: 1rem;
    }
    .text-muted {
      color: #5c677d !important;
    }
    .app-form .wizard > .steps .done a {
      background: #1f7a55;
    }
    @media (max-width: 767.98px) {
      .main-content {
        padding: 0;
      }
      .card-body {
        padding: 1rem;
      }
    }
  </style>
</head>

<body class="light">
  <div class="wrapper">

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12 col-xl-10">
            <h1 class="page-title h3 mt-4">New student admission</h1>
            <p>Questions marked with * must be answered. Your answers are saved each time you press "Next".</p>
            <p>Your reference number: <strong><?= application_h($ref) ?></strong>. Keep it: with it and your email address you can come back and go on.</p>
            <?php if ($answered): ?>
              <div class="alert alert-info">We kept the answers you gave before. Please check them and go on.</div>
            <?php endif; ?>
            <div class="card my-4">
              <div class="card-body">
                <?= application_form_html($pdo, $SCH, ['saved' => $saved, 'hidden' => ['ref' => $ref], 'draft' => true, 'docs' => (int) $docs->fetchColumn()]) ?>
              </div> <!-- .card-body -->
            </div> <!-- .card -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="js/jquery.min.js"></script>
  <script src="js/popper.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script src="js/dropzone.min.js"></script>
  <script>
    Dropzone.autoDiscover = false; // it is started here, with our own settings
    $(function() {
      $("#my-dropzone").dropzone({
        url: "upload.php",
        paramName: "file",
        maxFilesize: 15, // MB, as in upload.php
        dictFileTooBig: "This file is too large. The largest allowed is 15 MB."
      });
    });
  </script>
</body>

</html>

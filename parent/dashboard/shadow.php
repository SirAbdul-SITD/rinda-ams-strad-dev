<?php
require_once('../settings.php');
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../includes/own-signup.php';

// Subscribe only this parent's own children (the student id comes from the form).
if (isset($_POST['shadow_id'], $_POST['student_id'], $_POST['amount_fare'], $_POST['duration']) && parent_owns_student($pdo, $user_id, $_POST['student_id'])
  && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {

  // Price and option come from the server's quote (subscribe-shadow-proccess.php),
  // not from the browser, so the amount can't be edited.
  $quote = sub_quote_get('shadow', $_POST['student_id']);
  if (!$quote) {
    parent_service_back('shadow', false, 'That price is no longer held. Nothing was saved. Tap Subscribe and choose again.', (int) $_POST['student_id']);
  }
  $saved = service_subscribe($pdo, 'shadow', $quote, (int) $_POST['student_id'], (int) $user_id, (string) $curr_session, (int) $term);
  parent_service_result($pdo, 'shadow', (int) $_POST['student_id'], $saved, (string) $curr_session, (int) $term);
} elseif (isset($_POST['shadow_id'])) {
  parent_service_back('shadow', false, 'That did not go through, so nothing was saved. Please try again.');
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
  <title>Support teacher (Shadow) | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <style>
    .card {
      border-radius: 8px;
    }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?= parent_service_head('shadow') ?>
        <?= parent_signup_block($pdo, 'shadow', (int) $user_id) ?>
        <?php
        // The price shown is the one agreed when subscribing (the school's list shows the same).
        $rows = service_subscriptions($pdo, 'shadow', (int) $user_id, (string) $curr_session, (int) $term);
        if (!$rows): ?>
          <?= parent_service_empty('shadow') ?>
        <?php else: ?>
          <section class="block">
            <table class="table" data-title="Child" data-sum="Duration,Fee">
              <thead><tr><th>#</th><th>Child</th><th>Duration</th><th>Fee</th><th>Start Date</th><th>End Date</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($rows as $index => $r):
                  // The subscription starts when the school records the payment.
                  $begin = service_first_paid($pdo, 'shadow', $r); // with part payments: the first one
                  $started = $begin !== null;
                  $length = service_duration_label('shadow', $r['duration']);
                  $ends = stripos($length, 'session') !== false ? 'End of session'
                    : (stripos($length, 'month') !== false ? ($started ? date('j M Y', strtotime($begin . ' +1 month')) : '') : 'End of term'); ?>
                  <tr>
                    <td><?= $index + 1 ?></td>
                    <?= parent_service_child((string) $r['full_name'], (string) $r['status']) ?>
                    <td><?= htmlspecialchars($length, ENT_QUOTES, 'UTF-8') ?></td>
                    <td>₦<?= number_format((float) $r['fee'], 2) ?></td>
                    <td><?= $started ? date('j M Y', strtotime($begin)) : 'Not started' ?></td>
                    <td><?= $started ? $ends : 'Not started' ?></td>
                    <?= parent_service_status((string) $r['status'], (int) $r['student_id'], 'shadow', $r) ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </section>
        <?php endif; ?>
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script src="../js/apps.js"></script>
</body>

</html>
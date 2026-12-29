<?php
require_once('../settings.php');
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../includes/own-signup.php';
$page_title = "Breakfast | " . ($SCH['name'] ?? 'Rinda');

// Subscribe only this parent's own children (the student id comes from the form).
if (isset($_POST['breakfast_id'], $_POST['student_id'], $_POST['amount_fare']) && parent_owns_student($pdo, $user_id, $_POST['student_id'])
  && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {

  // Price and option come from the server's quote (subscribe-breakfast-proccess.php),
  // not from the browser, so the amount can't be edited.
  $quote = sub_quote_get('breakfast', $_POST['student_id']);
  if (!$quote) {
    parent_service_back('breakfast', false, 'That price is no longer held. Nothing was saved. Tap Subscribe and choose again.', (int) $_POST['student_id']);
  }
  $saved = service_subscribe($pdo, 'breakfast', $quote, (int) $_POST['student_id'], (int) $user_id, (string) $curr_session, (int) $term);
  parent_service_result($pdo, 'breakfast', (int) $_POST['student_id'], $saved, (string) $curr_session, (int) $term);
} elseif (isset($_POST['breakfast_id'])) {
  parent_service_back('breakfast', false, 'That did not go through, so nothing was saved. Please try again.');
}
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?= parent_service_head('breakfast') ?>
        <?= parent_signup_block($pdo, 'breakfast', (int) $user_id) ?>
        <?php
        // The price shown is the one agreed when subscribing (the school's list shows the same).
        $rows = service_subscriptions($pdo, 'breakfast', (int) $user_id, (string) $curr_session, (int) $term);
        if (!$rows): ?>
          <?= parent_service_empty('breakfast') ?>
        <?php else: ?>
          <section class="block">
            <table class="table" data-title="Child" data-sum="Plan,Fee">
              <thead><tr><th>#</th><th>Child</th><th>Plan</th><th>Fee</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($rows as $index => $r):
                  $plan = trim((string) $r['category']) . ((string) $r['duration'] !== '' ? ' (' . $r['duration'] . ')' : ''); ?>
                  <tr>
                    <td><?= $index + 1 ?></td>
                    <?= parent_service_child((string) $r['full_name'], (string) $r['status']) ?>
                    <td><?= htmlspecialchars($plan, ENT_QUOTES, 'UTF-8') ?></td>
                    <td>₦<?= number_format(service_state($r)['amount'], 2) ?></td>
                    <?= parent_service_status((string) $r['status'], (int) $r['student_id'], 'breakfast', $r) ?>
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

  <?php include('../includes/footer.php'); ?>
</body>

</html>
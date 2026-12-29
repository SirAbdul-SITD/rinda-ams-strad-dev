<?php
require_once('../settings.php');
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../includes/own-signup.php';

// Subscribe only this parent's own children (the student id comes from the form).
if (isset($_POST['route_id'], $_POST['student_id'], $_POST['amount_fare']) && parent_owns_student($pdo, $user_id, $_POST['student_id'])
  && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {

  $student_id = $_POST['student_id'];
  // Price and option come from the server's quote (subscribe-shuttle-proccess.php),
  // not from the browser, so the amount can't be edited.
  $quote = sub_quote_get('shuttle', $student_id);
  if (!$quote) {
    parent_service_back('shuttle', false, 'That price is no longer held. Nothing was saved. Tap Subscribe and choose again.', (int) $student_id);
  }
  $route_id = $quote['id'];
  $fare = $quote['amount'];

  $student_id = (int) $student_id;
  if (!service_lock($pdo, $student_id)) { // the office or the other parent is signing this child up right now
    parent_service_back('shuttle', false, 'Please try again in a moment.', $student_id);
  }
  try {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM shuttle_members WHERE route_id = ? AND student_id = ? AND session = ? AND term = ?');
    $stmt->execute([$route_id, $student_id, $curr_session, $term]);
    $saved = (int) $stmt->fetchColumn() === 0;
    if ($saved) {
      $pdo->prepare('INSERT INTO shuttle_members (route_id, parent_id, student_id, fare, session, term) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$route_id, (int) $user_id, $student_id, $fare, $curr_session, $term]);
      service_signup_note($pdo, 'shuttle', (int) $pdo->lastInsertId(), $student_id, (int) $user_id);
      unset($_SESSION['sub_quote']['shuttle'][$student_id]); // used: sending the page again must not sign up again
    }
  } finally {
    service_lock($pdo, $student_id, false);
  }
  parent_service_result($pdo, 'shuttle', (int) $student_id, $saved, (string) $curr_session, (int) $term);
} elseif (isset($_POST['route_id'])) {
  parent_service_back('shuttle', false, 'That did not go through, so nothing was saved. Please try again.');
}
$page_title = "School shuttle | " . ($SCH['name'] ?? 'Rinda');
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
        <?= parent_service_head('shuttle') ?>
        <?= parent_signup_block($pdo, 'shuttle', (int) $user_id) ?>
        <?php
        // m.fare is the fare agreed when subscribing (the school's list shows the same).
        $query = "SELECT s.id, m.id AS item_id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, m.student_id, m.parent_id, m.route_id, m.status, m.paid_amount, m.payment_date, r.route, r.type, r.category, m.fare, p.student_id, p.parent_id FROM students s INNER JOIN parent_student p ON s.id = p.student_id INNER JOIN shuttle_members m ON m.student_id = s.id LEFT JOIN routes r ON r.id = m.route_id WHERE s.status = 1 AND p.status = 1 AND p.parent_id = :user AND m.session = :session AND m.term = :term";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':user', $user_id);
        $stmt->bindParam(':session', $curr_session);
        $stmt->bindParam(':term', $term);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows): ?>
          <?= parent_service_empty('shuttle') ?>
        <?php else: ?>
          <section class="block">
            <table class="table" data-title="Child" data-sum="Route,Fare">
              <thead><tr><th>#</th><th>Child</th><th>Route</th><th>Type</th><th>Category</th><th>Fare</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($rows as $index => $r): ?>
                  <tr>
                    <td><?= $index + 1 ?></td>
                    <?= parent_service_child((string) $r['full_name'], (string) $r['status']) ?>
                    <td><?= htmlspecialchars((string) $r['route'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $r['type'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $r['category'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>₦<?= number_format((float) $r['fare'], 2) ?></td>
                    <?= parent_service_status((string) $r['status'], (int) $r['id'], 'shuttle', ['id' => $r['item_id'], 'fee' => $r['fare']] + $r) ?>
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

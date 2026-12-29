<?php
// Results: the child, then the released terms that have marks for that child, newest first.
// results.php shows the report and makes the same checks again.
require_once '../settings.php';
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../includes/children.php';
require_once __DIR__ . '/../includes/own-results.php';
$page_title = 'Results | ' . ($SCH['name'] ?? 'Rinda');
$page_light = true; // see includes/head.php

$kids = $terms = $db_sessions = [];
$kid = null;
$loadError = false;
try {
  $kids = parent_children($pdo, (int) $user_id);
  $id = $_POST['id'] ?? $_GET['child'] ?? null;
  if ($id !== null) {
    // Only this parent's own children; anything else goes back to the list.
    if (!is_scalar($id) || !parent_owns_student($pdo, $user_id, $id)) {
      header('Location: past-results.php');
      exit;
    }
    $id = (int) $id;
  } elseif (count($kids) === 1) {
    $id = (int) $kids[0]['id'];
  }
  if ($id) {
    $st = $pdo->prepare('SELECT s.*, c.class FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?');
    $st->execute([$id]);
    $kid = $st->fetch(PDO::FETCH_ASSOC) ?: null;
  }
  if ($kid) {
    $terms = parent_result_terms($pdo, $kid);
    $db_sessions = $pdo->query('SELECT session FROM sessions ORDER BY session DESC')->fetchAll(PDO::FETCH_COLUMN);
  }
} catch (PDOException $e) {
  // The details go to the server log, not to the page.
  error_log('parent past-results: ' . $e->getMessage());
  $loadError = true;
}
$wait = (string) ($_SESSION['results_wait'] ?? '');
unset($_SESSION['results_wait']);
$h = 'ui_e';
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top($kid && count($kids) > 1 ? ['back' => 'dashboard/past-results.php'] : []); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead"><div>
          <h1 class="page-title">Results<?= $kid ? ' for ' . $h(parent_child_name($kid)) : '' ?></h1>
          <p><?= $kid ? 'Choose a term to see the report.' : 'Choose a child to see their results.' ?></p>
        </div></div>
        <?php if ($wait !== ''): ?>
          <div class="alert alert-info" role="status"><?= $h($wait) ?></div>
        <?php endif; ?>

        <?php if ($loadError): ?>
          <div class="alert alert-danger">This information could not be loaded. Please try again later.</div>
        <?php elseif (!$kid): ?>
          <?= parent_children_rows($kids, fn($k) => 'past-results.php?child=' . (int) $k['id']) ?>
        <?php else: ?>
          <section class="block">
            <?php if (!$terms): ?>
              <?= ui_empty('No results to show yet', 'The school will tell you when results are ready.', 'award') ?>
            <?php else: ?>
              <ul class="rows">
                <?php foreach ($terms as $t): $label = release_term_name($t['term']) . ' ' . $t['session']; ?>
                  <li>
                    <span class="row-ico is-accent"><i class="fe fe-award" aria-hidden="true"></i></span>
                    <span class="row-main"><strong><?= $h(release_term_name($t['term'])) ?></strong><small><?= $h($t['session']) ?></small></span>
                    <form method="POST" action="results.php" class="m-0">
                      <input type="hidden" name="id" value="<?= (int) $kid['id'] ?>">
                      <input type="hidden" name="session" value="<?= $h($t['session']) ?>">
                      <input type="hidden" name="term" value="<?= (int) $t['term'] ?>">
                      <button type="submit" class="btn btn-primary" aria-label="View <?= $h($label) ?>">View</button>
                    </form>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </section>

          <section class="block px-3"><details class="fold border-0">
            <summary>Another term</summary>
            <form id="results" method="POST" action="results.php">
              <p class="text-muted">Only terms with results are listed above. If you expected another one, choose it here.</p>
              <div class="row">
                <div class="col-md-6 form-group">
                  <label for="session">Session</label>
                  <select class="form-control" required name="session" id="session">
                    <option value="" selected disabled><?= $db_sessions ? 'Select Session' : 'No Previous Session Exist' ?></option>
                    <?php foreach ($db_sessions as $s): ?>
                      <option value="<?= $h($s) ?>"><?= $h($s) ?> Session</option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6 form-group">
                  <label for="term">Term</label>
                  <select class="form-control" required name="term" id="term">
                    <option value="" selected disabled>Select Term</option>
                    <option value="1">First Term</option>
                    <option value="2">Second Term</option>
                    <option value="3">Third Term</option>
                  </select>
                </div>
              </div>
              <input type="hidden" name="id" value="<?= (int) $kid['id'] ?>">
              <button type="submit" class="btn btn-secondary">Show results</button>
            </form>
          </details></section>
        <?php endif; ?>
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <?php include('../includes/footer.php'); ?>
</body>

</html>

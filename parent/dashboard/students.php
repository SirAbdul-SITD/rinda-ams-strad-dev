<?php
// My children: every child linked to this account, each opening their profile.
require('../settings.php');
require_once __DIR__ . '/../includes/children.php';
$page_title = 'My children | ' . ($SCH['name'] ?? 'Rinda');

$kids = [];
$loadError = false;
try {
  $kids = parent_children($pdo, (int) $user_id);
} catch (PDOException $e) {
  // The details go to the server log, not to the page.
  error_log('parent students: ' . $e->getMessage());
  $loadError = true;
}
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['title' => 'My children']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="phead"><div>
          <h1 class="page-title">My children</h1>
          <p>Choose a child to see their details, results and fees.</p>
        </div><?php if ($kids): ?><div class="phead-actions"><a class="btn btn-outline-primary" href="link-child.php"><i class="fe fe-user-plus" aria-hidden="true"></i>Link another child</a></div><?php endif; ?></div>
        <?php if ($loadError): ?>
          <div class="alert alert-danger">This information could not be loaded. Please try again later.</div>
        <?php else: ?>
          <?= parent_children_rows($kids, fn($k) => 'student.php?admission_no=' . rawurlencode((string) $k['admission_no'])) ?>
        <?php endif; ?>
      </div> <!-- .container-fluid -->
      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->
  </div> <!-- .wrapper -->

  <?php include('../includes/footer.php'); ?>
</body>

</html>

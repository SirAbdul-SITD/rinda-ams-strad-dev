<?php
// Everything the bell has told this parent lately.
require('../settings.php');
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/notices.php';
$html = notice_page_html($pdo, 'parent', (int) $user_id);
$page_title = 'Notifications | ' . ($SCH['name'] ?? 'Rinda');
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['title' => 'Notifications']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid"><?= $html ?></div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
</body>
</html>

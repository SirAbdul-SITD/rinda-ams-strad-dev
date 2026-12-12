<?php
// E-Learning > Assignments: homework set by every teacher, with marking.
// Shared code: includes/assignments-ui.php (the staff portal uses it too).
declare(strict_types=1);

$pageTitle  = 'Assignments';
$activePage = 'assignments';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/assignments-ui.php';

$asgViewer = ['kind' => 'super-admin', 'id' => (int) $user_id, 'self' => 'assignments.php', 'file' => 'assignment-file.php', 'name' => (string) $full_name];
asg_ui_post($pdo, $asgViewer);

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <?= asg_ui_html($pdo, $asgViewer) ?>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';

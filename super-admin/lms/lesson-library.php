<?php
// E-Learning > Ready-made notes: read them, and choose which ones fit a subject of the school. Teachers use them in the staff portal.
declare(strict_types=1);

$pageTitle  = 'Ready-made notes';
$activePage = 'lesson-library';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/lesson-library-ui.php';

$lnViewer = ['kind' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name, 'self' => 'lesson-library.php', 'scheme' => 'scheme.php', 'notes' => 'lesson-notes.php'];
lib_ui_post($pdo, $lnViewer);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <?= lib_ui_html($pdo, $lnViewer) ?>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';

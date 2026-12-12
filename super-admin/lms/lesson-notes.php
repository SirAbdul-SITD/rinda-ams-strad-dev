<?php
// E-Learning > Lesson notes: approve or return what teachers submit; choose
// which teachers may approve too. Teachers write notes in the staff portal.
declare(strict_types=1);

$pageTitle  = 'Lesson Notes';
$activePage = 'lesson-notes';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/lesson-notes-ui.php';

$lnViewer = ['kind' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name, 'self' => 'lesson-notes.php', 'scheme' => 'scheme.php', 'notes' => 'lesson-notes.php'];
ln_ui_post($pdo, $lnViewer);

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <?= ln_ui_html($pdo, $lnViewer) ?>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';

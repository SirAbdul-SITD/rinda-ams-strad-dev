<?php
// E-Learning > Materials: one library for documents, pictures, audio, video,
// links and written notes, each with "who can see this" (management, teachers,
// or parents of the class). The list and the rules live in includes/lms-portal.php.
declare(strict_types=1);

$pageTitle  = 'Learning Materials';
$activePage = 'materials';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/lms-portal.php';

$lmsViewer = ['kind' => 'super-admin', 'id' => (int) $user_id, 'list' => 'materials.php', 'add' => 'upload.php', 'file' => 'file.php'];
lms_portal_post($pdo, $lmsViewer, 'materials.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''));

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <?= lms_portal_list_html($pdo, $lmsViewer) ?>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';

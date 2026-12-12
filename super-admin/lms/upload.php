<?php
// E-Learning > Add material: a file, a web link or a written note.
declare(strict_types=1);

$pageTitle  = 'Add Material';
$activePage = 'upload';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/lms-portal.php';

$lmsViewer = ['kind' => 'super-admin', 'id' => (int) $user_id, 'list' => 'materials.php', 'add' => 'upload.php', 'file' => 'file.php'];
lms_portal_post($pdo, $lmsViewer, 'upload.php');

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <?= lms_portal_upload_html($pdo, $lmsViewer) ?>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';

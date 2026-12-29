<?php
// Assessments > Missing marks: which pupils miss which C.A. or exam, and a reminder to the teacher (includes/marks-missing-ui.php).
declare(strict_types=1);

$pageTitle  = 'Missing marks';
$activePage = 'missing-marks';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/marks-missing-ui.php';
$mm = marks_missing_page($pdo, 'super-admin', (int) $user_id, $full_name, $SCH);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
<?= marks_missing_html($mm) ?>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';

<?php
// Assessments > Class remarks: remarks and days present of a whole class, one page (includes/class-remarks-ui.php).
declare(strict_types=1);

$pageTitle  = 'Class remarks';
$activePage = 'class-remarks';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/class-remarks-ui.php';
$cr = class_remarks_page($pdo, 'super-admin', (int) $user_id, $full_name);

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
<?= class_remarks_html($cr) ?>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';

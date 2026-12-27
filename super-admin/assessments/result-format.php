<?php
// Assessments > Result format: the school's own report card designs.
declare(strict_types=1);

$pageTitle  = 'Result format';
$activePage = 'result-format';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/report-card-ui.php';
$html = rf_html(rf_page($pdo, 'super-admin', trim((string) ($full_name ?? '')) ?: 'School office'));
$extraHead = rf_styles();

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
<?= $html ?>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';

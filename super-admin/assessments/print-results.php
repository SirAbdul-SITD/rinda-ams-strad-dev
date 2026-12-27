<?php
// Assessments > Print results: a class's report cards in the school's own format.
declare(strict_types=1);

$pageTitle  = 'Print results';
$activePage = 'print-results';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/report-card-ui.php';
$html = rc_print_html(rc_print_run($pdo, 'super-admin', null), true);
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

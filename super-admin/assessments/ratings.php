<?php
// Assessments > Behaviour and skills: the ratings printed on report cards.
declare(strict_types=1);

$pageTitle  = 'Behaviour and skills';
$activePage = 'ratings';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/report-card-ui.php';
$html = rr_html(rr_page($pdo, 'super-admin', null, trim((string) ($full_name ?? '')) ?: 'School office'), true);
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

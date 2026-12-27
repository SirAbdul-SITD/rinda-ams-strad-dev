<?php
// The drag and drop report card builder. Saves through draft-result-format.php.
declare(strict_types=1);

$pageTitle  = 'Edit result format';
$activePage = 'result-format';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/report-card-ui.php';
$html = rf_editor_html($pdo, 'super-admin', is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0);
if ($html === null) {
    header('Location: result-format.php');
    exit;
}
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

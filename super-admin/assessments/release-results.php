<?php
// Assessments > Release Results: which classes' report cards parents may see (includes/result-release.php).
declare(strict_types=1);

$pageTitle  = 'Release Results';
$activePage = 'release-results';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/result-release-ui.php';
$rel = release_page($pdo, trim((string) ($full_name ?? '')) ?: 'School office', $school_name ?: 'School');

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
<?= release_html($rel) ?>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';

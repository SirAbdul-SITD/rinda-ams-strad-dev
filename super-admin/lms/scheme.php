<?php
// E-Learning > Scheme of work: weekly topics per class, subject and term.
declare(strict_types=1);

$pageTitle  = 'Scheme of Work';
$activePage = 'scheme';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/lesson-notes-ui.php';

$lnViewer = ['kind' => 'super-admin', 'id' => (int) $user_id, 'name' => (string) $full_name, 'self' => 'scheme.php', 'scheme' => 'scheme.php', 'notes' => 'lesson-notes.php'];
ln_scheme_post($pdo, $lnViewer);

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <?= ln_scheme_html($pdo, $lnViewer) ?>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';

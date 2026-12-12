<?php
// E-Learning > Curriculum: NERDC topics for each class level (one shared page:
// includes/curriculum-ui.php, same data as the scheme of work).
declare(strict_types=1);

$pageTitle  = 'Curriculum';
$activePage = 'curriculum';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/curriculum-ui.php';

$curViewer = ['self' => 'curriculum.php', 'notes' => null, 'scheme' => 'scheme.php'];

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <?= cur_html($curViewer) ?>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';

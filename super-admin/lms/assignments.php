<?php
// E-Learning > Assignments: homework set by every teacher, with marking.
// Shared code: includes/assignments-ui.php (the staff portal uses it too).
declare(strict_types=1);

$pageTitle  = 'Assignments';
$activePage = 'assignments';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/assignments-ui.php';

$asgViewer = ['kind' => 'super-admin', 'id' => (int) $user_id, 'self' => 'assignments.php', 'file' => 'assignment-file.php', 'name' => (string) $full_name];
// An attachment above the server's request limit arrives as an empty form, which the
// shared handler takes for a plain page view: say so and go back to the form.
require_once __DIR__ . '/../csrf-check.php';
if (($tooLarge = csrf_post_too_large()) !== '') {
    asg_ui_flash('That attachment is too large: this server accepts at most ' . $tooLarge
        . ' at a time. Please choose a smaller file and try again.', 'danger');
    $backQuery = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_QUERY);
    header('Location: assignments.php' . (preg_match('/^(new=1|edit=\d+)$/', $backQuery) ? '?' . $backQuery : ''));
    exit;
}
asg_ui_post($pdo, $asgViewer);

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <?= asg_ui_html($pdo, $asgViewer) ?>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';

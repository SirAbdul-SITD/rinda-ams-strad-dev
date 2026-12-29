<?php
// Settings > Set up your school: every step of a new school, with what is done and what is not (includes/setup-guide.php).
declare(strict_types=1);

$pageTitle  = 'Set up your school';
$activePage = 'setup-guide';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/setup-guide.php';
require_once __DIR__ . '/../../includes/academic-year.php';

$csrf = (string) $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$flash = $_SESSION['setup_guide_flash'] ?? null;
unset($_SESSION['setup_guide_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    $go = static function (string $message, string $type = 'success', string $to = 'setup-guide.php'): void {
        if ($message !== '') {
            $_SESSION['setup_guide_flash'] = ['type' => $type, 'message' => $message];
        }
        header('Location: ' . $to);
        exit;
    };
    if (!hash_equals($csrf, $in('csrf_token'))) {
        $go('Your session expired. Please try again.', 'danger');
    }
    if (in_array($in('action'), ['skip', 'unskip'], true)) {
        $step = $in('step');
        $all = setup_guide_steps($pdo);
        if ($in('list') === 'setup' && isset($all[$step]) && !$all[$step]['must']) {
            steps_skip($pdo, 'setup', $step, $in('action') === 'skip');
            $go('', '', 'setup-guide.php#step-' . $step);
        }
    } elseif ($in('action') === 'hide') {
        setup_guide_save($pdo, 'hidden');
        unset($_SESSION['attention_cache']);
        activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Set-up guide hidden', 'settings/setup-guide.php');
        $go('The set-up guide is hidden. It does not come back by itself.');
    } elseif ($in('action') === 'show' && setup_guide_value($pdo) === 'hidden') {
        setup_guide_save($pdo, 'on');
        unset($_SESSION['attention_cache']);
        $go('The set-up guide is on the dashboard again.');
    }
    $go('Unknown action.', 'danger');
}

$steps = setup_guide_steps($pdo);
$left = steps_next($steps);
$value = setup_guide_value($pdo);
$on = setup_guide_on($pdo);

$extraHead = steps_css();
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-9">
        <?= dash_header('Set up your school', 'Work from the top to the bottom. You can stop at any time and go on later.') ?>
        <?php if ($flash): ?>
          <div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?></div>
        <?php endif; ?>
        <?php if (!$left): ?>
          <div class="alert alert-success">Your school is set up. <a class="alert-link" href="../administration/index.php">Open the dashboard</a></div>
        <?php elseif (!$on && $value !== 'hidden'): ?>
          <div class="alert alert-info">Your school already works with Rinda, so this list is not shown on the dashboard. You can still use it to see what is not filled in.</div>
        <?php endif; ?>
        <section class="block">
          <header class="block-head"><h2>Steps</h2></header>
          <div class="block-body"><?= steps_meter($steps) ?></div>
          <?= steps_html($steps, 'setup', $csrf) ?>
        </section>
        <?php if ($on || $value === 'hidden'): ?>
          <form method="post"<?= $on ? ' onsubmit="return confirm(\'Hide the set-up guide for good? Nothing that you filled in is lost.\')"' : '' ?>>
            <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
            <button class="btn btn-link px-0" name="action" value="<?= $on ? 'hide' : 'show' ?>"><?= $on ? 'Hide this guide for good' : 'Show this guide on the dashboard again' ?></button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?= $steps['year']['state'] === 'done' ? '' : year_window($pdo, $csrf, 'setup') ?>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';

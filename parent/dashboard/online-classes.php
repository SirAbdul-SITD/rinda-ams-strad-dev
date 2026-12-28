<?php
// Online classes of the parent's children. A parent can press Join for a child; the school sees that a parent joined.
require('../settings.php');
require_once __DIR__ . '/../../includes/online-classes-page.php';
require_once __DIR__ . '/../includes/children.php';
if (!oc_ready($pdo)) { // the school has not turned online classes on
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../csrf-check.php';
    try {
        if (!csrf_ok()) {
            throw new OcError('This page was open for too long. Please press Join again.');
        }
        $kid = oc_child($pdo, (int) $user_id, is_string($_POST['child'] ?? null) ? (int) $_POST['child'] : 0);
        if (!$kid) {
            throw new OcError('You cannot join this class.');
        }
        oc_go(oc_join($pdo, $kid, is_string($_POST['class'] ?? null) ? (int) $_POST['class'] : 0, (int) $user_id));
    } catch (OcError $e) {
        $_SESSION['oc_flash'] = $e->getMessage();
    } catch (PDOException $e) {
        error_log('online class join: ' . $e->getMessage());
        $_SESSION['oc_flash'] = 'That did not work. Please press Join again.';
    }
    header('Location: online-classes.php', true, 303);
    exit;
}

$kids = oc_for_parent($pdo, (int) $user_id);
uasort($kids, static fn($a, $b) => ($a['classes']['first']['starts_at'] ?? PHP_INT_MAX) <=> ($b['classes']['first']['starts_at'] ?? PHP_INT_MAX)); // the child whose class is on or comes next stands first
$flash = (string) ($_SESSION['oc_flash'] ?? '');
unset($_SESSION['oc_flash']);
$page_title = 'Online classes | ' . ($SCH['name'] ?? 'Rinda');
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <?= oc_page_css() ?>
  <div class="wrapper">
    <?php rinda_ui_top(['title' => 'Online classes']); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?php if ($flash !== ''): ?><div class="alert alert-warning" role="status"><?= sp_h($flash) ?></div><?php endif; ?>
        <header class="phead"><div><h1 class="page-title">Online classes</h1><p>Join opens 10 minutes before the start. If your child has no phone, join here for your child. The teacher sees that you did.</p></div></header>
        <?php if (oc_demo()): ?><div class="alert alert-info">In the demo, Join opens the front page of Google Meet, not a real class.</div><?php endif; ?>
        <?php if (!$kids): ?><?= parent_children_rows([], 'strval') ?><?php endif; ?>
        <?php foreach ($kids as $id => ['child' => $kid, 'classes' => $classes]): ?>
          <section class="oc-kid" id="child<?= (int) $id ?>">
            <h2 class="h5 mb-3"><?= sp_h(parent_child_name($kid)) ?> <small class="text-muted"><?= sp_h($kid['class'] ?? 'No class') ?></small></h2>
            <?= oc_page_blocks($classes, $kid, true) ?>
          </section>
        <?php endforeach; ?>
      </div>
    </main>
  </div>
  <?php include('../includes/footer.php'); ?>
  <?= oc_page_script() ?>
</body>
</html>

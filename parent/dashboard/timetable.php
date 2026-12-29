<?php
// Timetable: the weekly class timetable of the parent's children.
require('../settings.php');
require_once __DIR__ . '/../../includes/timetable-print.php';
require_once __DIR__ . '/../../includes/timetable-phone.php';
$page_title = 'Timetable | ' . ($SCH['name'] ?? 'Rinda');

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$st = $pdo->prepare("SELECT s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.class_id, TRIM(c.class) AS class,
        NULLIF(s.`2ndClass_id`, 0) AS second_id, TRIM(c2.class) AS second_class
    FROM parent_student p INNER JOIN students s ON s.id = p.student_id LEFT JOIN classes c ON c.id = s.class_id
    LEFT JOIN classes c2 ON c2.id = s.`2ndClass_id`
    WHERE p.parent_id = ? AND p.status = 1 AND s.status = 1 ORDER BY s.firstName");
$st->execute([$user_id]);
$children = $st->fetchAll(PDO::FETCH_ASSOC);
$periods = timetable_periods($pdo);
$sheets = []; // on paper every child, and a second class, has its own page
foreach ($children as $c) {
    foreach ([[$c['class_id'], $c['class']], [$c['second_id'], $c['second_class']]] as [$id, $class]) {
        if ($id) {
            $sheets[] = ['title' => $c['name'] . ', ' . $class, 'grid' => timetable_grid($pdo, 'class', (int) $id), 'show' => 'class'];
        }
    }
}
?>
<!doctype html>
<html lang="en">
<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <?= timetable_css() . timetable_phone_css() ?>
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?php timetable_sheets($pdo, $periods, $sheets); ?>
        <div class="row align-items-center my-3">
          <div class="col"><h2 class="page-title mb-0">Timetable</h2></div>
          <?php if ($children && $periods): ?>
            <div class="col-auto no-print"><button type="button" class="btn btn-outline-secondary" onclick="window.print()">
              <span class="fe fe-printer mr-2"></span>Print</button></div>
          <?php endif; ?>
        </div>
        <?php if (!$children): ?>
          <div class="card shadow"><div class="card-body text-muted">No children are linked to your account yet.</div></div>
        <?php elseif (!$periods): ?>
          <div class="card shadow"><div class="card-body text-muted">The school has not published a timetable yet.</div></div>
        <?php else: ?>
          <?php foreach ($children as $c): ?>
            <div class="card shadow mb-4">
              <div class="card-body">
                <h5 class="mb-3"><?= $h($c['name']) ?> <small class="text-muted">&middot; <?= $h($c['class'] ?? '') ?></small></h5>
                <?php if ($c['class_id']): echo timetable_both($periods, timetable_grid($pdo, 'class', (int) $c['class_id']), 'a' . (int) $c['id']);
                else: ?><p class="text-muted mb-0">No class yet.</p><?php endif; ?>
                <?php if ($c['second_id']): // the child's second (e.g. Islamiyya) class ?>
                  <h6 class="mt-4 mb-3"><?= $h($c['second_class'] ?? '') ?></h6>
                  <?= timetable_both($periods, timetable_grid($pdo, 'class', (int) $c['second_id']), 'b' . (int) $c['id']) ?>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </main>
  </div>
  <?= timetable_phone_script() ?>
  <?php include('../includes/footer.php'); ?>
</body>
</html>

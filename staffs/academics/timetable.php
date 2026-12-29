<?php
// Academics > My Timetable: this teacher's week, and the timetable of any class they are class teacher of.
ini_set('display_errors', '0');

require('../settings.php');
require_once __DIR__ . '/../../includes/timetable-print.php';
$page_title = 'My Timetable - Rinda AMS';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$periods = timetable_periods($pdo);
$mine = timetable_grid($pdo, 'teacher', (int) $user_id);

$st = $pdo->prepare('SELECT DISTINCT c.id, TRIM(c.class) AS class FROM assigned_classes a
    INNER JOIN classes c ON c.id = a.class_id WHERE a.teacher_id = ? AND c.status = 1 ORDER BY 2');
$st->execute([(int) $user_id]);
$myClasses = $st->fetchAll(PDO::FETCH_KEY_PAIR);
$classId = (int) ($_GET['class_id'] ?? 0);
if (!isset($myClasses[$classId])) {
    $classId = 0;
}

include 'header.php';
echo timetable_css();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <?php timetable_sheets($pdo, $periods, array_merge($mine || !$classId ? [['title' => $full_name, 'grid' => $mine, 'show' => 'teacher']] : [],
        $classId ? [['title' => $myClasses[$classId], 'grid' => timetable_grid($pdo, 'class', $classId), 'show' => 'class']] : [])); ?>
    <div class="row align-items-center my-3">
      <div class="col"><h2 class="page-title mb-0">My Timetable</h2></div>
      <div class="col-auto no-print"><button type="button" class="btn btn-outline-secondary" onclick="window.print()">
        <span class="fe fe-printer mr-2"></span>Print</button></div>
    </div>
    <div class="card shadow mb-4">
      <div class="card-body">
        <h5 class="mb-3">My lessons</h5>
        <?php if ($periods && !$mine): ?>
          <p class="text-muted">You have no lessons on the timetable yet.</p>
        <?php endif; ?>
        <?php timetable_render($periods, $mine, 'teacher'); ?>
      </div>
    </div>
    <?php if ($myClasses): ?>
      <form method="get" class="form-inline mb-3 no-print">
        <label for="class_id" class="mr-2">Class timetable</label>
        <select class="custom-select" id="class_id" name="class_id" onchange="this.form.submit()">
          <option value="">Choose one of my classes</option>
          <?php foreach ($myClasses as $id => $name): ?>
            <option value="<?= (int) $id ?>" <?= (int) $id === $classId ? 'selected' : '' ?>><?= $h($name) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <?php if ($classId): ?>
        <div class="card shadow mb-4">
          <div class="card-body">
            <h5 class="mb-3"><?= $h($myClasses[$classId]) ?></h5>
            <?php timetable_render($periods, timetable_grid($pdo, 'class', $classId), 'class'); ?>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>
<?php include 'footer.php'; ?>

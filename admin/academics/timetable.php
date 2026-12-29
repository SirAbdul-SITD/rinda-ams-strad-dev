<?php
// Academics > Timetable (admin portal): any class's or teacher's week, read only.
// The owner edits it under Academics > Timetable. Shared drawing: includes/timetable.php.
declare(strict_types=1);
require '../settings.php';
require_once __DIR__ . '/../../includes/timetable-print.php';
require_once __DIR__ . '/../../includes/class-list.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$periods = timetable_periods($pdo);
$classes = class_list_names($pdo);
$teachers = $pdo->query("SELECT id, TRIM(CONCAT(first_name, ' ', last_name)) AS name FROM staffs WHERE status = 1 ORDER BY first_name, last_name")->fetchAll(PDO::FETCH_KEY_PAIR);
$classId = is_scalar($_GET['class_id'] ?? null) ? (int) $_GET['class_id'] : 0;
$teacherId = is_scalar($_GET['teacher_id'] ?? null) ? (int) $_GET['teacher_id'] : 0;
if (!isset($classes[$classId])) {
    $classId = 0;
}
// With nothing picked, start with this person's own lessons.
if (!$classId && !isset($teachers[$teacherId])) {
    $teacherId = isset($teachers[(int) $user_id]) ? (int) $user_id : 0;
}
$heading = $classId ? $classes[$classId] : ($teachers[$teacherId] ?? '');
$grid = $classId ? timetable_grid($pdo, 'class', $classId) : ($teacherId ? timetable_grid($pdo, 'teacher', $teacherId) : []);
$all = ($_GET['view'] ?? '') === 'print'; // every class, for paper
$sheets = $all ? timetable_class_sheets($pdo, $classes) : ($heading !== '' ? [['title' => $heading, 'grid' => $grid, 'show' => $classId ? 'class' : 'teacher']] : []);

$pageTitle = 'Timetable';
$extraHead = timetable_css();
require __DIR__ . '/../includes/page-top.php';
?>
      <div class="container-fluid">
        <?php timetable_sheets($pdo, $periods, $sheets); ?>
        <div class="row align-items-center my-3">
          <div class="col"><h2 class="page-title mb-0">Timetable</h2></div>
          <div class="col-auto no-print mt-2 mt-md-0"><?php if ($sheets && !$all): ?><button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <span class="fe fe-printer mr-2"></span>Print</button><?php endif; ?>
            <a class="btn btn-outline-secondary" href="timetable.php<?= $all ? '' : '?view=print' ?>"><?= $all ? 'Back to the timetable' : 'Print all classes' ?></a></div>
        </div>
        <?php if ($all): ?><?= timetable_print_all($periods, $classes, $sheets) ?><?php else: ?>
        <div class="row no-print">
          <form method="get" class="col-md-6 form-group">
            <label for="class_id">Class</label>
            <select class="custom-select" id="class_id" name="class_id" onchange="this.form.submit()">
              <option value="">Choose a class</option>
              <?php foreach ($classes as $id => $name): ?>
                <option value="<?= (int) $id ?>" <?= (int) $id === $classId ? 'selected' : '' ?>><?= $h($name) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
          <form method="get" class="col-md-6 form-group">
            <label for="teacher_id">Teacher</label>
            <select class="custom-select" id="teacher_id" name="teacher_id" onchange="this.form.submit()">
              <option value="">Choose a teacher</option>
              <?php foreach ($teachers as $id => $name): ?>
                <option value="<?= (int) $id ?>" <?= !$classId && (int) $id === $teacherId ? 'selected' : '' ?>><?= $h($name) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>
        <div class="card shadow mb-4">
          <div class="card-body">
            <h5 class="mb-3"><?= $h($heading) ?></h5>
            <?php if ($periods && !$grid): ?>
              <p class="text-muted">No lessons on the timetable yet.</p>
            <?php endif; ?>
            <?php timetable_render($periods, $grid, $classId ? 'class' : 'teacher'); ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>

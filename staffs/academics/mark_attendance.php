<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require('../settings.php');
$page_title = 'Mark Student Attendance - Rinda AMS';
include 'header.php';

// Fetch classes assigned to this staff
$user_id = $_SESSION['user_id'];
$classes = [];
$stmt = $pdo->prepare('SELECT c.id, c.class FROM classes c INNER JOIN assigned_classes a ON c.id = a.class_id WHERE a.teacher_id = ?');
$stmt->execute([$user_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Only the classes this teacher is assigned to.
$classIds = array_map('intval', array_column($classes, 'id'));
$today = date('Y-m-d');
$validDate = function ($d) use ($today) {
    $dt = DateTime::createFromFormat('Y-m-d', (string) $d);
    return ($dt && $dt->format('Y-m-d') === $d && $d <= $today) ? $d : null;
};

// Handle attendance submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['class_id'], $_POST['attendance_date'], $_POST['attendance'])) {
    $class_id = (int) $_POST['class_id'];
    $attendance_date = $validDate((string) $_POST['attendance_date']);
    $attendance = is_array($_POST['attendance']) ? $_POST['attendance'] : []; // [student_id => status]
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
        $message = '<div class="alert alert-danger">Your session expired. Reload the page and save again.</div>';
    } elseif (!in_array($class_id, $classIds, true)) {
        $message = '<div class="alert alert-danger">You can only mark attendance for your own classes.</div>';
    } elseif ($attendance_date === null) {
        $message = '<div class="alert alert-danger">Choose a valid date (today or earlier).</div>';
    } else {
        // Students actually in this class (main or second class).
        $in = $pdo->prepare('SELECT id FROM students WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?)');
        $in->execute([$class_id, $class_id]);
        $classStudents = array_map('intval', $in->fetchAll(PDO::FETCH_COLUMN));
        $find = $pdo->prepare('SELECT id FROM attendance WHERE student_id = ? AND class_id = ? AND date = ? ORDER BY id LIMIT 1');
        $upd = $pdo->prepare('UPDATE attendance SET status = ?, marked_by = ? WHERE student_id = ? AND class_id = ? AND date = ?');
        $ins = $pdo->prepare('INSERT INTO attendance (student_id, class_id, date, status, marked_by) VALUES (?, ?, ?, ?, ?)');
        $saved = 0; $skipped = 0;
        try {
            $pdo->beginTransaction();
            foreach ($attendance as $student_id => $status) {
                $student_id = (int) $student_id;
                if (!in_array($student_id, $classStudents, true) || !in_array($status, ['Present', 'Absent'], true)) {
                    $skipped++;
                    continue;
                }
                // Re-saving the same day updates that day's mark instead of adding another row.
                $find->execute([$student_id, $class_id, $attendance_date]);
                $existing = $find->fetchColumn();
                if ($existing) {
                    $upd->execute([$status, $user_id, $student_id, $class_id, $attendance_date]); // every row of that day, should it have been saved twice
                } else {
                    $ins->execute([$student_id, $class_id, $attendance_date, $status, $user_id]);
                }
                $saved++;
            }
            $pdo->commit();
            $message = '<div class="alert alert-success">Attendance saved for ' . $saved . ' student(s) on ' . htmlspecialchars($attendance_date) . '.'
                . ($skipped ? ' ' . $skipped . ' entr' . ($skipped === 1 ? 'y was' : 'ies were') . ' skipped.' : '') . '</div>';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('mark_attendance: ' . $e->getMessage());
            $message = '<div class="alert alert-danger">Error saving attendance.</div>';
        }
    }
}

// Fetch students for selected class
$students = [];
$selClass = (int) ($_GET['class_id'] ?? 0);
$selDate = $validDate((string) ($_GET['attendance_date'] ?? '')) ?? $today;
if ($selClass && in_array($selClass, $classIds, true)) {
    $stmt = $pdo->prepare('SELECT id, firstName, lastName FROM students WHERE (class_id = ? OR `2ndClass_id` = ?) AND status = 1 ORDER BY firstName, lastName');
    $stmt->execute([$selClass, $selClass]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// Marks already saved for this class and day: the form starts from them. (It used to start
// with everyone Present, so opening a marked day and saving turned the absents into Present.)
$marked = [];
if ($students) {
    $stmt = $pdo->prepare('SELECT student_id, status FROM attendance WHERE class_id = ? AND date = ? ORDER BY id');
    $stmt->execute([$selClass, $selDate]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $marked[(int) $r['student_id']] = $r['status'];
    }
}
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="page-title">Mark Student Attendance</h2>
          <a href="view_attendance.php" class="btn btn-info">View Attendance</a>
        </div>
        <?= $message ?>
        <form method="get" class="mb-4">
          <div class="form-row align-items-end">
            <div class="form-group col-md-4">
              <label for="class_id">Class</label>
              <select class="form-control" id="class_id" name="class_id" required onchange="this.form.submit()">
                <option value="">-- Select Class --</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= (int) $c['id'] ?>" <?= $selClass === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['class']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-3">
              <label for="attendance_date">Date</label>
              <input type="date" class="form-control" id="attendance_date" name="attendance_date" value="<?= htmlspecialchars($selDate) ?>" max="<?= htmlspecialchars((string) $today, ENT_QUOTES, 'UTF-8') ?>" required onchange="if (this.form.class_id.value) this.form.submit()">
            </div>
          </div>
        </form>
        <?php if ($students): ?>
        <form method="post">
          <input type="hidden" name="class_id" value="<?= $selClass ?>">
          <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($selDate) ?>">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
          <p class="text-muted">Marking attendance for <strong><?= htmlspecialchars(date('l, j F Y', strtotime($selDate))) ?></strong>.<?php if ($marked): ?> This day has already been marked: the saved marks are shown, and saving again updates them.<?php endif; ?></p>
          <table class="table table-bordered table-stack is-pairs no-fold">
            <thead>
              <tr>
                <th>Student Name</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($students as $student): ?>
                <tr>
                  <td><?= htmlspecialchars($student['firstName'] . ' ' . $student['lastName']) ?></td>
                  <td>
                    <select name="attendance[<?= (int) $student['id'] ?>]" class="form-control" required>
                      <option value="Present">Present</option>
                      <option value="Absent"<?= ($marked[(int) $student['id']] ?? '') === 'Absent' ? ' selected' : '' ?>>Absent</option>
                    </select>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <button type="submit" class="btn btn-primary">Save Attendance</button>
        </form>
        <?php elseif ($selClass): ?>
          <div class="alert alert-warning">No students found for this class.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php include 'footer.php'; ?> 
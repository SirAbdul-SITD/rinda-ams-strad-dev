<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require('../settings.php');
$page_title = 'Mark Student Attendance - Rinda AMS';

// Fetch classes assigned to this staff
$user_id = $_SESSION['user_id'];
$classes = [];
$stmt = $pdo->prepare('SELECT c.id, c.class FROM classes c INNER JOIN assigned_classes a ON c.id = a.class_id WHERE a.teacher_id = ?');
$stmt->execute([$user_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle attendance submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['class_id'], $_POST['attendance_date'], $_POST['attendance'])) {
    $class_id = $_POST['class_id'];
    $attendance_date = $_POST['attendance_date'];
    $attendance = $_POST['attendance']; // [student_id => status]
    $success = true;
    foreach ($attendance as $student_id => $status) {
        // Whitelist allowed statuses to match DB enum
        if (!in_array($status, ['Present','Absent'], true)) {
            $status = 'Absent';
        }
        // Upsert attendance record
        $stmt = $pdo->prepare('REPLACE INTO attendance (student_id, class_id, date, status, marked_by) VALUES (?, ?, ?, ?, ?)');
        if (!$stmt->execute([$student_id, $class_id, $attendance_date, $status, $user_id])) {
            $success = false;
        }
    }
    if ($success) {
        // Redirect to avoid resubmission and ensure clean rendering
        $redir_date = urlencode($attendance_date);
        header('Location: mark_attendance.php?class_id=' . urlencode($class_id) . '&attendance_date=' . $redir_date . '&saved=1');
        exit;
    } else {
        $message = '<div class="alert alert-danger">Error saving attendance.</div>';
    }
}

// Fetch students for selected class
$students = [];
if (isset($_GET['class_id']) && $_GET['class_id']) {
    $stmt = $pdo->prepare('SELECT id, firstName, lastName FROM students WHERE class_id = ? AND status = 1');
    $stmt->execute([$_GET['class_id']]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<?php include 'header.php'; ?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="page-title">Mark Student Attendance</h2>
          <a href="view_attendance.php" class="btn btn-info">View Attendance</a>
        </div>
        <?= isset($_GET['saved']) ? '<div class="alert alert-success">Attendance saved successfully!</div>' : $message ?>
        <form method="get" class="mb-4">
          <div class="form-row align-items-end">
            <div class="form-group col-md-4">
              <label for="class_id">Class</label>
              <select class="form-control" id="class_id" name="class_id" required onchange="this.form.submit()">
                <option value="">-- Select Class --</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= $c['id'] ?>" <?= (isset($_GET['class_id']) && $_GET['class_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['class']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-3">
              <label for="attendance_date">Date</label>
              <?php $selected_date = isset($_GET['attendance_date']) && $_GET['attendance_date'] ? $_GET['attendance_date'] : date('Y-m-d'); ?>
              <input type="date" class="form-control" id="attendance_date" name="attendance_date" value="<?= htmlspecialchars($selected_date) ?>" required>
            </div>
          </div>
        </form>
        <?php if ($students): ?>
        <form method="post">
          <input type="hidden" name="class_id" value="<?= htmlspecialchars($_GET['class_id']) ?>">
          <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($selected_date) ?>">
          <table class="table table-bordered">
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
                    <select name="attendance[<?= $student['id'] ?>]" class="form-control" required>
                      <option value="Present">Present</option>
                      <option value="Absent">Absent</option>
                    </select>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <button type="submit" class="btn btn-primary">Save Attendance</button>
        </form>
        <?php elseif(isset($_GET['class_id'])): ?>
          <div class="alert alert-warning">No students found for this class.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php include 'footer.php'; ?> 
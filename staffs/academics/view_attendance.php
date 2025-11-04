<?php
require('../settings.php');

// Export logic
if (isset($_GET['class_id']) && ($_GET['export_student'] ?? false || $_GET['export_all'] ?? false)) {
    $class_id = $_GET['class_id'];
    $filename = 'attendance_export_' . date('Ymd_His') . '.csv';
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    if ($output) {
        echo "Student Name,Date,Status\n";
        if (isset($_GET['export_student'])) {
            $student_id = $_GET['export_student'];
            $stmt = $pdo->prepare('SELECT s.firstName, s.lastName, a.date, a.status
                                     FROM attendance a
                                     JOIN students s ON a.student_id = s.id
                                     JOIN (
                                       SELECT student_id, class_id, date, MAX(id) AS max_id
                                       FROM attendance
                                       WHERE class_id = ? AND student_id = ?
                                       GROUP BY student_id, class_id, date
                                     ) latest ON latest.max_id = a.id
                                     ORDER BY a.date DESC');
            $stmt->execute([$class_id, $student_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo trim($row['firstName']) . ' ' . trim($row['lastName']) . ',' . $row['date'] . ',' . $row['status'] . "\n";
            }
        } elseif (isset($_GET['export_all'])) {
            $stmt = $pdo->prepare('SELECT s.firstName, s.lastName, a.date, a.status
                                     FROM attendance a
                                     JOIN students s ON a.student_id = s.id
                                     JOIN (
                                       SELECT student_id, class_id, date, MAX(id) AS max_id
                                       FROM attendance
                                       WHERE class_id = ?
                                       GROUP BY student_id, class_id, date
                                     ) latest ON latest.max_id = a.id
                                     ORDER BY s.lastName, s.firstName, a.date DESC');
            $stmt->execute([$class_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo trim($row['firstName']) . ' ' . trim($row['lastName']) . ',' . $row['date'] . ',' . $row['status'] . "\n";
            }
        }
    }
    exit;
}

include 'header.php';
$page_title = 'View Student Attendance - Rinda AMS';

// Fetch all classes assigned to this staff
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT c.id, c.class FROM classes c INNER JOIN assigned_classes a ON c.id = a.class_id WHERE a.teacher_id = ?');
$stmt->execute([$user_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle class filter
$class_id = isset($_GET['class_id']) ? $_GET['class_id'] : '';
$students = [];
$attendance_records = [];
if ($class_id) {
    // Fetch students in class
    $stmt = $pdo->prepare('SELECT id, firstName, lastName FROM students WHERE class_id = ? AND status = 1');
    $stmt->execute([$class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Fetch attendance records for students in class
    $student_ids = array_column($students, 'id');
    if ($student_ids) {
        $in = str_repeat('?,', count($student_ids) - 1) . '?';
        $stmt = $pdo->prepare("SELECT * FROM attendance WHERE student_id IN ($in) ORDER BY date DESC");
        $stmt->execute($student_ids);
        $attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <h2 class="page-title">View Student Attendance</h2>
        <form method="get" class="mb-4">
          <div class="form-row align-items-end">
            <div class="form-group col-md-4">
              <label for="class_id">Class</label>
              <select class="form-control" id="class_id" name="class_id" required onchange="this.form.submit()">
                <option value="">-- Select Class --</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= $c['id'] ?>" <?= ($class_id == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['class']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </form>
        <?php if ($class_id && $students): ?>
        <div class="card shadow mb-4">
          <div class="card-body">
            <table id="attendanceTable" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>Student Name</th>
                  <th>Date</th>
                  <th>Status</th>
                  <th>Export</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($students as $student): ?>
                  <?php $student_attendance = array_filter($attendance_records, function($a) use ($student) { return $a['student_id'] == $student['id']; }); ?>
                  <?php foreach ($student_attendance as $record): ?>
                    <tr>
                      <td><?= htmlspecialchars($student['firstName'] . ' ' . $student['lastName']) ?></td>
                      <td><?= htmlspecialchars($record['date']) ?></td>
                      <td><?= htmlspecialchars($record['status']) ?></td>
                      <td><a href="?class_id=<?= $class_id ?>&export_student=<?= $student['id'] ?>" class="btn btn-sm btn-outline-primary">Export</a></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </tbody>
            </table>
            <a href="?class_id=<?= $class_id ?>&export_all=1" class="btn btn-success mt-3">Export All Students</a>
          </div>
        </div>
        <?php elseif($class_id): ?>
          <div class="alert alert-warning">No students or attendance records found for this class.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
<script src="../js/jquery.min.js"></script>
<script src="../js/jquery.dataTables.min.js"></script>
<script src="../js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script>
$(document).ready(function() {
  $('#attendanceTable').DataTable({
    dom: 'Bfrtip',
    buttons: [
      'copy', 'csv', 'excel', 'pdf', 'print'
    ]
  });
});
</script>
<?php include 'footer.php'; ?> 
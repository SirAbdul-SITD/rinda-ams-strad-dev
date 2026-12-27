<?php
require('../settings.php');
$page_title = 'View Student Attendance - Rinda AMS';

// Only the classes this teacher is assigned to (the list the Class box shows).
// Checked here, before the page and the export links below read class_id.
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT c.id, c.class FROM classes c INNER JOIN assigned_classes a ON c.id = a.class_id WHERE a.teacher_id = ?');
$stmt->execute([$user_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
$notOwnClass = false;
if (isset($_GET['class_id']) && $_GET['class_id'] !== '') {
    $reqClassId = is_scalar($_GET['class_id']) ? (int) $_GET['class_id'] : 0;
    if (in_array($reqClassId, array_map('intval', array_column($classes, 'id')), true)) {
        $_GET['class_id'] = $reqClassId;
    } else {
        unset($_GET['class_id']);
        $notOwnClass = true;
    }
}

// Export links that still point at this page (view_attendance.php?class_id=..&export_all=1) are
// answered by the export file, which sends a clean CSV. (This page used to print the CSV after
// its own HTML had started, so the downloaded file began with HTML.) The class was checked above.
if (isset($_GET['class_id']) && (!empty($_GET['export_student']) || !empty($_GET['export_all']))) {
    $to = 'export_attendance.php?class_id=' . (int) $_GET['class_id'];
    if (!empty($_GET['export_student']) && is_scalar($_GET['export_student'])) {
        $to .= '&export_student=' . (int) $_GET['export_student'];
    }
    header('Location: ' . $to);
    exit;
}

include 'header.php';

// $classes (this teacher's classes) was loaded at the top.

// Handle class filter
$class_id = isset($_GET['class_id']) ? $_GET['class_id'] : '';
$students = [];
$attendance_records = [];
if ($class_id) {
    // Fetch students in class
    $stmt = $pdo->prepare('SELECT id, firstName, lastName FROM students WHERE (class_id = ? OR `2ndClass_id` = ?) AND status = 1 ORDER BY firstName, lastName');
    $stmt->execute([$class_id, $class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Fetch attendance records for students in class
    $student_ids = array_column($students, 'id');
    if ($student_ids) {
        $in = str_repeat('?,', count($student_ids) - 1) . '?';
        // Marks for this class, plus those from a class the pupil was in before a move. Marks from
        // the pupil's other current class (Islamiyyah) belong to that class's own list.
        $stmt = $pdo->prepare("SELECT DISTINCT a.student_id, a.date, a.status FROM attendance a INNER JOIN students s ON s.id = a.student_id
            WHERE a.student_id IN ($in) AND (a.class_id = ? OR (s.class_id = ? AND a.class_id <> COALESCE(s.`2ndClass_id`, 0)))
            ORDER BY a.date DESC, a.student_id ASC");
        $stmt->execute(array_merge($student_ids, [$class_id, $class_id]));
        $attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12">
        <h2 class="page-title">View Student Attendance</h2>
        <?php if ($notOwnClass): ?>
          <div class="alert alert-danger">You can only view attendance for your own classes.</div>
        <?php endif; ?>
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
                      <td><a href="export_attendance.php?class_id=<?= $class_id ?>&export_student=<?= $student['id'] ?>" class="btn btn-sm btn-outline-primary">Export</a></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </tbody>
            </table>
            <div class="mt-3">
              <a href="export_attendance.php?class_id=<?= $class_id ?>" class="btn btn-success">Export All Students CSV</a>
              <button onclick="exportTableToCSV('attendance_<?= date('Ymd_His') ?>.csv')" class="btn btn-secondary ml-2">Backup Export</button>
            </div>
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
  // Same rule as sheet_cell() (includes/spreadsheet.php): a name that starts with = + - @
  // must not run as a formula when the copied or downloaded rows are opened in Excel.
  var safeCell = function (data, row, column, node) {
    var text = String(node && node.textContent != null ? node.textContent : data).replace(/\s+/g, ' ').trim();
    return (/^[=+\-@]/.test(text) && isNaN(Number(text))) ? "'" + text : text;
  };
  $('#attendanceTable').DataTable({
    dom: 'Bfrtip',
    buttons: [
      { extend: 'copy', exportOptions: { format: { body: safeCell } } },
      { extend: 'csv', exportOptions: { format: { body: safeCell } } },
      'excel', 'pdf', 'print'
    ]
  });
});

// Backup CSV export function
function exportTableToCSV(filename) {
  var csv = [];
  // Every row of the table, not only the page of it that is on screen.
  var rows = document.querySelectorAll("#attendanceTable thead tr");
  rows = Array.prototype.slice.call(rows).concat($('#attendanceTable').DataTable().rows({ search: 'applied', order: 'applied' }).nodes().toArray());
  
  for (var i = 0; i < rows.length; i++) {
    var row = [], cols = rows[i].querySelectorAll("td, th");
    
    for (var j = 0; j < cols.length - 1; j++) { // Skip last column (Export button)
      var cellText = cols[j].innerText;
      // Same rule as sheet_cell() (includes/spreadsheet.php): a name that starts
      // with = + - @ must not run as a formula when the file is opened in Excel.
      if (/^[=+\-@\t\r]/.test(cellText) && isNaN(Number(cellText))) {
        cellText = "'" + cellText;
      }
      cellText = cellText.replace(/"/g, '""'); // Escape quotes
      row.push('"' + cellText + '"');
    }
    
    csv.push(row.join(","));
  }
  
  // Download CSV file
  var csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
  var downloadLink = document.createElement("a");
  downloadLink.download = filename;
  downloadLink.href = window.URL.createObjectURL(csvFile);
  downloadLink.style.display = "none";
  document.body.appendChild(downloadLink);
  downloadLink.click();
  document.body.removeChild(downloadLink);
}
</script>
<?php include 'footer.php'; ?> 
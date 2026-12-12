<?php
require('../settings.php');
include 'header.php';
$page_title = 'View Student Attendance - Rinda AMS';

// Debug mode - show what data would be exported
if (isset($_GET['debug']) && isset($_GET['class_id']) && ($_GET['export_student'] ?? false || $_GET['export_all'] ?? false)) {
    $class_id = intval($_GET['class_id']);
    echo "<div class='container mt-4'><h3>Debug: Export Data Preview</h3>";
    
    try {
        if (isset($_GET['export_student'])) {
            $student_id = intval($_GET['export_student']);
            $stmt = $pdo->prepare('
                SELECT DISTINCT s.firstName, s.lastName, a.date, a.status 
                FROM attendance a 
                JOIN students s ON a.student_id = s.id 
                WHERE a.class_id = ? AND a.student_id = ? 
                ORDER BY a.date DESC
            ');
            $stmt->execute([$class_id, $student_id]);
            echo "<p>Query for student ID: $student_id in class ID: $class_id</p>";
        } else {
            $stmt = $pdo->prepare('
                SELECT DISTINCT s.firstName, s.lastName, a.date, a.status 
                FROM attendance a 
                JOIN students s ON a.student_id = s.id 
                WHERE a.class_id = ? 
                ORDER BY s.lastName, s.firstName, a.date DESC
            ');
            $stmt->execute([$class_id]);
            echo "<p>Query for all students in class ID: $class_id</p>";
        }
        
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Found " . count($rows) . " records</p>";
        
        // Show the actual SQL query for debugging
        echo "<p><strong>SQL Query:</strong> " . htmlspecialchars($stmt->queryString) . "</p>";
        echo "<p><strong>Parameters:</strong> class_id=" . $class_id;
        if (isset($student_id)) echo ", student_id=" . $student_id;
        echo "</p>";
        
        if (count($rows) > 0) {
            echo "<table class='table table-sm'><thead><tr><th>Student Name</th><th>Date</th><th>Status</th></tr></thead><tbody>";
            foreach ($rows as $row) {
                echo "<tr><td>" . htmlspecialchars($row['firstName'] . ' ' . $row['lastName']) . "</td>";
                echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                echo "<td>" . htmlspecialchars($row['status']) . "</td></tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "<p class='text-warning'>No records found!</p>";
        }
        
    } catch (Exception $e) {
        echo "<p class='text-danger'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    echo "<a href='?class_id=$class_id' class='btn btn-secondary'>Back to Attendance</a></div>";
    exit;
}

// Test export - simple version
if (isset($_GET['test']) && isset($_GET['class_id'])) {
    $class_id = intval($_GET['class_id']);
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="test_export.csv"');
    
    echo "Student Name,Date,Status\n";
    echo "Test Student,2025-11-07,Present\n";
    echo "Another Student,2025-11-07,Absent\n";
    exit;
}

// Export logic - simplified version like the working test
if (isset($_GET['class_id']) && ($_GET['export_student'] ?? false || $_GET['export_all'] ?? false)) {
    $class_id = intval($_GET['class_id']);
    
    // Use same headers as working test export
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_export_' . date('Ymd_His') . '.csv"');
    
    // Start CSV output
    echo "Student Name,Date,Status\n";
    
    try {
        if (isset($_GET['export_student'])) {
            // Export single student
            $student_id = intval($_GET['export_student']);
            $stmt = $pdo->prepare('
                SELECT DISTINCT s.firstName, s.lastName, a.date, a.status 
                FROM attendance a 
                JOIN students s ON a.student_id = s.id 
                WHERE a.class_id = ? AND a.student_id = ? 
                ORDER BY a.date DESC
            ');
            $stmt->execute([$class_id, $student_id]);
            
        } elseif (isset($_GET['export_all'])) {
            // Export all students
            $stmt = $pdo->prepare('
                SELECT DISTINCT s.firstName, s.lastName, a.date, a.status 
                FROM attendance a 
                JOIN students s ON a.student_id = s.id 
                WHERE a.class_id = ? 
                ORDER BY s.lastName, s.firstName, a.date DESC
            ');
            $stmt->execute([$class_id]);
        }
        
        // Output each row
        $count = 0;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $studentName = $row['firstName'] . ' ' . $row['lastName'];
            $date = $row['date'];
            $status = $row['status'];
            
            // Escape commas and quotes in CSV
            $studentName = '"' . str_replace('"', '""', $studentName) . '"';
            $date = '"' . str_replace('"', '""', $date) . '"';
            $status = '"' . str_replace('"', '""', $status) . '"';
            
            echo "$studentName,$date,$status\n";
            $count++;
        }
        
        // If no records found
        if ($count === 0) {
            echo '"No attendance records found","",""\n';
        }
        
    } catch (Exception $e) {
        echo '"Error: ' . str_replace('"', '""', $e->getMessage()) . '","",""\n';
        error_log("Attendance Export Error: " . $e->getMessage());
    }
    
    exit;
}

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
        $stmt = $pdo->prepare("SELECT student_id, date, status FROM attendance WHERE student_id IN ($in) GROUP BY student_id, date, status ORDER BY date DESC, student_id ASC");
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
                      <td><a href="export_attendance.php?class_id=<?= $class_id ?>&export_student=<?= $student['id'] ?>" class="btn btn-sm btn-outline-primary">Export</a></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </tbody>
            </table>
            <div class="mt-3">
              <a href="export_attendance.php?class_id=<?= $class_id ?>" class="btn btn-success">Export All Students CSV</a>
              <a href="?class_id=<?= $class_id ?>&export_all=1&debug=1" class="btn btn-info ml-2">Debug Export</a>
              <button onclick="exportTableToCSV('attendance_<?= date('Ymd_His') ?>.csv')" class="btn btn-secondary ml-2">Backup Export</button>
              <a href="?class_id=<?= $class_id ?>&export_all=1&test=1" class="btn btn-warning ml-2">Test Export</a>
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
  $('#attendanceTable').DataTable({
    dom: 'Bfrtip',
    buttons: [
      'copy', 'csv', 'excel', 'pdf', 'print'
    ]
  });
});

// Backup CSV export function
function exportTableToCSV(filename) {
  var csv = [];
  var rows = document.querySelectorAll("#attendanceTable tr");
  
  for (var i = 0; i < rows.length; i++) {
    var row = [], cols = rows[i].querySelectorAll("td, th");
    
    for (var j = 0; j < cols.length - 1; j++) { // Skip last column (Export button)
      var cellText = cols[j].innerText.replace(/"/g, '""'); // Escape quotes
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
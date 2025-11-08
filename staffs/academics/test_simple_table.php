<?php require_once('../settings.php'); ?>
<!DOCTYPE html>
<html>
<head>
    <title>Simple Table Test</title>
    <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
    <script src="../js/jquery.min.js"></script>
    <script src='../js/jquery.dataTables.min.js'></script>
    <script src='../js/dataTables.bootstrap4.min.js'></script>
</head>
<body>
    <h2>Simple Courses Table Test</h2>
    
    <table class="table table-hover" id="testCoursesTable">
        <thead class="thead-light">
            <tr>
                <th>Thumbnail</th>
                <th>Lesson Name</th>
                <th>Subject</th>
                <th>Class Level</th>
                <th>Description</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            try {
                // Simple query to get courses
                $stmt = $pdo->prepare("SELECT * FROM courses LIMIT 5");
                $stmt->execute();
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (empty($courses)) {
                    // No data row - this might be causing the issue
                    // echo '<tr><td colspan="7" class="text-center">No data</td></tr>';
                } else {
                    foreach ($courses as $course) {
                        echo '<tr>';
                        echo '<td>IMG</td>'; // Column 1
                        echo '<td>' . htmlspecialchars($course['course_name'] ?? 'N/A') . '</td>'; // Column 2
                        echo '<td>' . htmlspecialchars($course['subject'] ?? 'N/A') . '</td>'; // Column 3
                        echo '<td>' . htmlspecialchars($course['class_level'] ?? 'N/A') . '</td>'; // Column 4
                        echo '<td>' . htmlspecialchars(substr($course['description'] ?? 'N/A', 0, 30)) . '</td>'; // Column 5
                        echo '<td>' . htmlspecialchars($course['status'] ?? 'active') . '</td>'; // Column 6
                        echo '<td>ACTIONS</td>'; // Column 7
                        echo '</tr>';
                    }
                }
            } catch (PDOException $e) {
                echo '<tr><td colspan="7">Error: ' . $e->getMessage() . '</td></tr>';
            }
            ?>
        </tbody>
    </table>

    <script>
    $(document).ready(function() {
        console.log('Initializing test table...');
        
        var table = $('#testCoursesTable');
        var headerCols = table.find('thead tr:first th').length;
        console.log('Header columns:', headerCols);
        
        table.find('tbody tr').each(function(index) {
            var rowCols = $(this).find('td').length;
            console.log('Row', index, 'has', rowCols, 'columns');
        });
        
        try {
            table.DataTable({
                "destroy": true,
                "autoWidth": false
            });
            console.log('DataTable initialized successfully');
        } catch (error) {
            console.error('DataTable error:', error);
        }
    });
    </script>
</body>
</html>
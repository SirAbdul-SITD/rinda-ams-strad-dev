<?php
// Debug script to check courses table structure and data
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Courses Table Debug Information</h2>";

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$database = "rinda_ams";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Database connection successful!<br><br>";
    
    // Check table structure
    echo "<h3>Courses Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE courses");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // Check for required columns
    $required_columns = ['course_id', 'course_name', 'subject', 'class_level', 'status', 'staff_id', 'created_by'];
    $existing_columns = array_column($columns, 'Field');
    
    echo "<h3>Required Columns Check:</h3>";
    foreach ($required_columns as $col) {
        $exists = in_array($col, $existing_columns);
        echo ($exists ? "✓" : "❌") . " $col" . ($exists ? "" : " (MISSING)") . "<br>";
    }
    echo "<br>";
    
    // Check sample data
    echo "<h3>Sample Course Data:</h3>";
    $stmt = $pdo->query("SELECT * FROM courses LIMIT 5");
    $sample_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($sample_courses)) {
        echo "No courses found in the database.<br>";
    } else {
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr>";
        foreach (array_keys($sample_courses[0]) as $header) {
            echo "<th>" . htmlspecialchars($header) . "</th>";
        }
        echo "</tr>";
        
        foreach ($sample_courses as $course) {
            echo "<tr>";
            foreach ($course as $value) {
                echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table><br>";
    }
    
    // Check for data integrity issues
    echo "<h3>Data Integrity Check:</h3>";
    
    // Check for NULL values in important fields
    $null_checks = [
        'course_name' => 'SELECT COUNT(*) FROM courses WHERE course_name IS NULL OR course_name = ""',
        'subject' => 'SELECT COUNT(*) FROM courses WHERE subject IS NULL OR subject = ""',
        'class_level' => 'SELECT COUNT(*) FROM courses WHERE class_level IS NULL OR class_level = ""'
    ];
    
    foreach ($null_checks as $field => $query) {
        $stmt = $pdo->query($query);
        $count = $stmt->fetchColumn();
        echo ($count > 0 ? "⚠" : "✓") . " $field: $count records with NULL/empty values<br>";
    }
    
    // Check staff assignments
    echo "<br><h3>Staff Assignment Check:</h3>";
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_courses,
            COUNT(staff_id) as with_staff_id,
            COUNT(created_by) as with_created_by
        FROM courses
    ");
    $assignment_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "Total courses: " . $assignment_stats['total_courses'] . "<br>";
    echo "Courses with staff_id: " . $assignment_stats['with_staff_id'] . "<br>";
    echo "Courses with created_by: " . $assignment_stats['with_created_by'] . "<br>";
    
    if ($assignment_stats['total_courses'] > 0) {
        $unassigned = $assignment_stats['total_courses'] - max($assignment_stats['with_staff_id'], $assignment_stats['with_created_by']);
        if ($unassigned > 0) {
            echo "⚠ $unassigned courses are not assigned to any staff member.<br>";
        } else {
            echo "✓ All courses are properly assigned to staff members.<br>";
        }
    }
    
    echo "<br><strong>Debug completed!</strong><br>";
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
    echo "Error Code: " . $e->getCode() . "<br>";
}
?>
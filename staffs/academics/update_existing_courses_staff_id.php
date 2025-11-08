<?php
// Update existing courses to set staff_id based on created_by or other logic
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Updating Existing Courses with staff_id</h2>";

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$database = "rinda_ams";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Database connection successful!<br><br>";
    
    // Check if staff_id column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'staff_id'");
    $staff_id_exists = $stmt->fetch();
    
    if (!$staff_id_exists) {
        echo "❌ staff_id column doesn't exist. Please run fix_courses_staff_id.php first.<br>";
        exit;
    }
    
    // Check if created_by column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'created_by'");
    $created_by_exists = $stmt->fetch();
    
    if ($created_by_exists) {
        // Update staff_id from created_by where staff_id is NULL
        echo "Updating staff_id from created_by column...<br>";
        $stmt = $pdo->prepare("UPDATE courses SET staff_id = created_by WHERE staff_id IS NULL AND created_by IS NOT NULL");
        $result = $stmt->execute();
        $updated_count = $stmt->rowCount();
        echo "✓ Updated $updated_count courses with staff_id from created_by.<br>";
    }
    
    // For courses that still don't have staff_id, we need to assign them to someone
    // Let's check how many courses don't have staff_id
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM courses WHERE staff_id IS NULL");
    $unassigned_count = $stmt->fetchColumn();
    
    if ($unassigned_count > 0) {
        echo "<br>Found $unassigned_count courses without staff_id.<br>";
        
        // Get the first active staff member as a fallback
        $stmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) as name FROM staffs WHERE status = 'Active' LIMIT 1");
        $fallback_staff = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($fallback_staff) {
            echo "Assigning unassigned courses to: " . htmlspecialchars($fallback_staff['name']) . " (ID: " . $fallback_staff['id'] . ")<br>";
            
            $stmt = $pdo->prepare("UPDATE courses SET staff_id = ? WHERE staff_id IS NULL");
            $result = $stmt->execute([$fallback_staff['id']]);
            $updated_count = $stmt->rowCount();
            echo "✓ Assigned $updated_count courses to fallback staff member.<br>";
        } else {
            echo "⚠ Warning: No active staff found to assign unassigned courses to.<br>";
        }
    } else {
        echo "✓ All courses already have staff_id assigned.<br>";
    }
    
    // Show summary of courses by staff
    echo "<br><h3>Courses Summary by Staff:</h3>";
    $stmt = $pdo->query("
        SELECT 
            c.staff_id,
            CONCAT(s.first_name, ' ', s.last_name) as staff_name,
            COUNT(*) as course_count
        FROM courses c
        LEFT JOIN staffs s ON c.staff_id = s.id
        WHERE c.staff_id IS NOT NULL
        GROUP BY c.staff_id, staff_name
        ORDER BY course_count DESC
    ");
    $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($summary)) {
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>Staff ID</th><th>Staff Name</th><th>Course Count</th></tr>";
        foreach ($summary as $row) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['staff_id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['staff_name'] ?? 'Unknown Staff') . "</td>";
            echo "<td>" . htmlspecialchars($row['course_count']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No courses found with staff assignments.<br>";
    }
    
    echo "<br><strong>✓ Course staff_id update completed successfully!</strong><br>";
    echo "Now staff members should only see courses they created.<br>";
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
    echo "Error Code: " . $e->getCode() . "<br>";
}
?>
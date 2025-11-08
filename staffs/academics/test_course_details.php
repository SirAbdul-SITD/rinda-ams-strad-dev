<?php
session_start();
require_once '../db.php';
require_once '../settings.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Please log in to test this functionality.');
}

$user_id = $_SESSION['user_id'];

echo "<h2>Testing Course Details Access</h2>";
echo "<p>Logged in as User ID: $user_id</p>";

try {
    // Get all courses for this staff member
    echo "<h3>Available Courses for This Staff Member:</h3>";
    
    // Check which columns exist
    $hasStaffId = false;
    $hasCreatedBy = false;
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'staff_id'");
        $hasStaffId = (bool) $stmt->fetch();
        $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'created_by'");
        $hasCreatedBy = (bool) $stmt->fetch();
    } catch (PDOException $e) {
        // Ignore column check errors
    }
    
    $courses = [];
    
    if ($hasStaffId && $hasCreatedBy) {
        $stmt = $pdo->prepare("
            SELECT c.*, ct.name as curriculum_type
            FROM courses c
            LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
            WHERE c.staff_id = :user_id OR c.created_by = :user_id
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([':user_id' => $user_id]);
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($hasCreatedBy) {
        $stmt = $pdo->prepare("
            SELECT c.*, ct.name as curriculum_type
            FROM courses c
            LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
            WHERE c.created_by = :user_id
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([':user_id' => $user_id]);
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($hasStaffId) {
        $stmt = $pdo->prepare("
            SELECT c.*, ct.name as curriculum_type
            FROM courses c
            LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
            WHERE c.staff_id = :user_id
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([':user_id' => $user_id]);
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if (empty($courses)) {
        echo "<p>No courses found for this staff member.</p>";
        echo "<p><a href='courses.php'>Go to Courses page to create one</a></p>";
    } else {
        echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Course ID</th><th>Course Name</th><th>Subject</th><th>Class Level</th><th>Actions</th></tr>";
        
        foreach ($courses as $course) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($course['course_id']) . "</td>";
            echo "<td>" . htmlspecialchars($course['course_name']) . "</td>";
            echo "<td>" . htmlspecialchars($course['subject'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($course['class_level'] ?? 'N/A') . "</td>";
            echo "<td>";
            echo "<a href='course-details.php?id=" . $course['course_id'] . "' class='btn btn-sm btn-primary'>View Details</a>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test database structure
    echo "<br><h3>Database Structure Check:</h3>";
    
    // Check courses table structure
    try {
        $stmt = $pdo->query("DESCRIBE courses");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Courses Table Columns:</h4>";
        echo "<ul>";
        foreach ($columns as $column) {
            echo "<li>" . $column['Field'] . " (" . $column['Type'] . ")</li>";
        }
        echo "</ul>";
    } catch (PDOException $e) {
        echo "<p>Error checking courses table: " . $e->getMessage() . "</p>";
    }
    
    // Check curriculum_types table
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM curriculum_types");
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "<p>Curriculum Types table has $count records</p>";
    } catch (PDOException $e) {
        echo "<p>Curriculum Types table issue: " . $e->getMessage() . "</p>";
    }
    
    echo "<br><p><a href='courses.php'>← Back to Courses</a></p>";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}
?>
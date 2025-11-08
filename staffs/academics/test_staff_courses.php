<?php
session_start();
require_once '../db.php';
require_once '../settings.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Please log in to test this functionality.');
}

$user_id = $_SESSION['user_id'];

echo "<h2>Testing Staff Courses Filtering</h2>";
echo "<p>Logged in as User ID: $user_id</p>";

try {
    // Check if staff_id and created_by columns exist
    echo "<h3>1. Database Structure Check</h3>";
    $hasStaffId = false;
    $hasCreatedBy = false;
    
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'staff_id'");
        $hasStaffId = (bool) $stmt->fetch();
        echo ($hasStaffId ? "✓" : "❌") . " staff_id column " . ($hasStaffId ? "exists" : "missing") . "<br>";
        
        $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'created_by'");
        $hasCreatedBy = (bool) $stmt->fetch();
        echo ($hasCreatedBy ? "✓" : "❌") . " created_by column " . ($hasCreatedBy ? "exists" : "missing") . "<br>";
    } catch (PDOException $e) {
        echo "❌ Error checking columns: " . $e->getMessage() . "<br>";
    }
    
    // Test the courses query
    echo "<br><h3>2. Courses Query Test</h3>";
    $courses = [];
    
    if ($hasStaffId && $hasCreatedBy) {
        echo "Using both staff_id and created_by columns...<br>";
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
        echo "Using created_by column only...<br>";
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
        echo "Using staff_id column only...<br>";
        $stmt = $pdo->prepare("
            SELECT c.*, ct.name as curriculum_type
            FROM courses c
            LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
            WHERE c.staff_id = :user_id
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([':user_id' => $user_id]);
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        echo "❌ No staff tracking columns available<br>";
    }
    
    echo "<strong>Found " . count($courses) . " courses for this staff member</strong><br>";
    
    if (!empty($courses)) {
        echo "<br><h3>3. Course Details</h3>";
        echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Subject</th><th>Class</th><th>Staff ID</th><th>Created By</th><th>Created At</th></tr>";
        
        foreach ($courses as $course) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($course['course_id'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($course['course_name'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($course['subject'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($course['class_level'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($course['staff_id'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($course['created_by'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($course['created_at'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<br><h3>3. No Courses Found</h3>";
        echo "<p>This could mean:</p>";
        echo "<ul>";
        echo "<li>You haven't created any courses yet</li>";
        echo "<li>The staff_id/created_by columns are not properly set</li>";
        echo "<li>There's an issue with the database structure</li>";
        echo "</ul>";
        
        // Show all courses to help debug
        echo "<h4>All Courses in Database (for debugging):</h4>";
        try {
            $stmt = $pdo->query("SELECT course_id, course_name, staff_id, created_by FROM courses ORDER BY created_at DESC LIMIT 10");
            $allCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($allCourses)) {
                echo "<table border='1' cellpadding='5' cellspacing='0'>";
                echo "<tr><th>ID</th><th>Name</th><th>Staff ID</th><th>Created By</th></tr>";
                foreach ($allCourses as $course) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($course['course_id']) . "</td>";
                    echo "<td>" . htmlspecialchars($course['course_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($course['staff_id'] ?? 'NULL') . "</td>";
                    echo "<td>" . htmlspecialchars($course['created_by'] ?? 'NULL') . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } else {
                echo "<p>No courses found in database at all.</p>";
            }
        } catch (PDOException $e) {
            echo "<p>Error fetching all courses: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<br><h3>4. Recommendations</h3>";
    if (!$hasStaffId && !$hasCreatedBy) {
        echo "❌ <strong>Critical:</strong> Run the fix_courses_staff_id.php script to add missing columns<br>";
    } elseif (empty($courses)) {
        echo "⚠ <strong>Action needed:</strong> Create a new course to test the functionality<br>";
    } else {
        echo "✓ <strong>Success:</strong> Staff filtering is working correctly<br>";
    }
    
    echo "<br><p><a href='courses.php'>← Back to Courses</a> | <a href='courses.php?debug=1'>View Courses with Debug</a></p>";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}
?>
<?php
// Test page to verify the courses staff filtering fix
session_start();
require_once '../db.php';
require_once '../settings.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Please log in to test this functionality.');
}

$user_id = $_SESSION['user_id'];

echo "<h2>Testing Courses Staff Filtering Fix</h2>";
echo "<p>Logged in as User ID: $user_id</p>";

try {
    // Test 1: Check if required columns exist
    echo "<h3>Test 1: Database Structure Check</h3>";
    $required_columns = ['staff_id', 'created_by', 'subject', 'class_level', 'status'];
    $existing_columns = [];
    
    foreach ($required_columns as $col) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE '$col'");
            $exists = $stmt->fetch();
            $existing_columns[$col] = (bool) $exists;
            echo ($exists ? "✓" : "❌") . " Column '$col' " . ($exists ? "exists" : "missing") . "<br>";
        } catch (PDOException $e) {
            echo "❌ Error checking column '$col': " . $e->getMessage() . "<br>";
        }
    }
    
    // Test 2: Check staff assignments
    echo "<br><h3>Test 2: Staff Class Assignments</h3>";
    $stmt = $pdo->prepare("
        SELECT c.class, ac.pos 
        FROM assigned_classes ac 
        INNER JOIN classes c ON ac.class_id = c.id 
        WHERE ac.teacher_id = ?
    ");
    $stmt->execute([$user_id]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($assignments)) {
        echo "⚠ No class assignments found for this user. You need to be assigned to classes to see courses.<br>";
    } else {
        echo "✓ Found " . count($assignments) . " class assignments:<br>";
        foreach ($assignments as $assignment) {
            echo "- " . htmlspecialchars($assignment['class']) . " (" . htmlspecialchars($assignment['pos']) . ")<br>";
        }
    }
    
    // Test 3: Check subject assignments
    echo "<br><h3>Test 3: Staff Subject Assignments</h3>";
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT s.subject 
            FROM subjects s 
            INNER JOIN assigned_subjects asub ON s.id = asub.subject_id 
            WHERE asub.teacher_id = ? OR asub.staff_id = ?
        ");
        $stmt->execute([$user_id, $user_id]);
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($subjects)) {
            echo "⚠ No subject assignments found for this user.<br>";
        } else {
            echo "✓ Found " . count($subjects) . " subject assignments:<br>";
            foreach ($subjects as $subject) {
                echo "- " . htmlspecialchars($subject['subject']) . "<br>";
            }
        }
    } catch (PDOException $e) {
        echo "❌ Error checking subject assignments: " . $e->getMessage() . "<br>";
    }
    
    // Test 4: Test the main courses query
    echo "<br><h3>Test 4: Courses Query Test</h3>";
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, ct.name as curriculum_type
            FROM courses c
            LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
            INNER JOIN assigned_classes ac ON c.class_level = (
              SELECT class FROM classes WHERE id = ac.class_id
            )
            WHERE ac.teacher_id = :user_id
              AND (c.staff_id = :user_id OR c.created_by = :user_id)
            ORDER BY c.created_at DESC
        ");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "✓ Main query executed successfully. Found " . count($courses) . " courses.<br>";
        
        if (!empty($courses)) {
            echo "<table border='1' cellpadding='5' cellspacing='0'>";
            echo "<tr><th>ID</th><th>Name</th><th>Subject</th><th>Class</th><th>Staff ID</th><th>Created By</th></tr>";
            foreach ($courses as $course) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($course['course_id']) . "</td>";
                echo "<td>" . htmlspecialchars($course['course_name']) . "</td>";
                echo "<td>" . htmlspecialchars($course['subject'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($course['class_level'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($course['staff_id'] ?? 'NULL') . "</td>";
                echo "<td>" . htmlspecialchars($course['created_by'] ?? 'NULL') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } catch (PDOException $e) {
        echo "❌ Main query failed: " . $e->getMessage() . "<br>";
        
        // Try fallback queries
        echo "Trying fallback queries...<br>";
        
        try {
            $stmt = $pdo->prepare("
                SELECT c.*, ct.name as curriculum_type
                FROM courses c
                LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
                INNER JOIN assigned_classes ac ON c.class_level = (
                  SELECT class FROM classes WHERE id = ac.class_id
                )
                WHERE ac.teacher_id = :user_id
                  AND c.created_by = :user_id
                ORDER BY c.created_at DESC
            ");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "✓ Fallback query 1 (created_by only) worked. Found " . count($courses) . " courses.<br>";
        } catch (PDOException $e2) {
            echo "❌ Fallback query 1 failed: " . $e2->getMessage() . "<br>";
            
            try {
                $stmt = $pdo->prepare("
                    SELECT c.*, ct.name as curriculum_type
                    FROM courses c
                    LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
                    INNER JOIN assigned_classes ac ON c.class_level = (
                      SELECT class FROM classes WHERE id = ac.class_id
                    )
                    WHERE ac.teacher_id = :user_id
                    ORDER BY c.created_at DESC
                ");
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo "✓ Fallback query 2 (class only) worked. Found " . count($courses) . " courses.<br>";
            } catch (PDOException $e3) {
                echo "❌ All queries failed. Last error: " . $e3->getMessage() . "<br>";
            }
        }
    }
    
    echo "<br><h3>Recommendations:</h3>";
    
    if (!$existing_columns['staff_id'] && !$existing_columns['created_by']) {
        echo "❌ Run fix_courses_staff_id.php to add missing columns.<br>";
    }
    
    if (empty($assignments)) {
        echo "⚠ Assign this user to classes in the admin panel.<br>";
    }
    
    if (empty($subjects)) {
        echo "⚠ Assign this user to subjects in the admin panel.<br>";
    }
    
    echo "<br><strong>Test completed!</strong><br>";
    echo "<a href='courses.php'>Go to Courses Page</a><br>";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}
?>
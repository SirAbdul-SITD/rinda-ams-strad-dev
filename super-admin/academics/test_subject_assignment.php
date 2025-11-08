<?php
require('../settings.php');

echo "<h2>Subject Assignment Test</h2>";

// Test data - you can modify these values
$test_teacher_id = 1; // Change this to a valid teacher ID
$test_subject_id = 1; // Change this to a valid subject ID

echo "<h3>Test Parameters</h3>";
echo "<p><strong>Teacher ID:</strong> $test_teacher_id</p>";
echo "<p><strong>Subject ID:</strong> $test_subject_id</p>";

try {
    // Get teacher info
    $teacherQuery = "SELECT id, first_name, last_name FROM staffs WHERE id = :teacher_id";
    $teacherStmt = $pdo->prepare($teacherQuery);
    $teacherStmt->bindParam(':teacher_id', $test_teacher_id, PDO::PARAM_INT);
    $teacherStmt->execute();
    $teacher = $teacherStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get subject info
    $subjectQuery = "SELECT s.id, s.subject, c.class FROM subjects s INNER JOIN classes c ON s.class_id = c.id WHERE s.id = :subject_id";
    $subjectStmt = $pdo->prepare($subjectQuery);
    $subjectStmt->bindParam(':subject_id', $test_subject_id, PDO::PARAM_INT);
    $subjectStmt->execute();
    $subject = $subjectStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($teacher && $subject) {
        echo "<h3>Found Records</h3>";
        echo "<p><strong>Teacher:</strong> " . htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']) . "</p>";
        echo "<p><strong>Subject:</strong> " . htmlspecialchars($subject['subject']) . " (Class: " . htmlspecialchars($subject['class']) . ")</p>";
        
        // Check if assignment already exists
        $checkQuery = "SELECT * FROM assigned_subjects WHERE subject_id = :subject_id AND teacher_id = :teacher_id";
        $checkStmt = $pdo->prepare($checkQuery);
        $checkStmt->bindParam(':subject_id', $test_subject_id, PDO::PARAM_INT);
        $checkStmt->bindParam(':teacher_id', $test_teacher_id, PDO::PARAM_INT);
        $checkStmt->execute();
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            echo "<p>⚠️ <strong>Assignment already exists!</strong></p>";
            echo "<p>Assignment ID: " . $existing['id'] . "</p>";
            echo "<p>Created: " . $existing['created_at'] . "</p>";
        } else {
            echo "<p>✅ <strong>No existing assignment found. Ready to assign.</strong></p>";
            
            // Simulate the assignment (uncomment to actually perform)
            /*
            $insertQuery = "INSERT INTO assigned_subjects (subject_id, teacher_id, modified_by) VALUES (:subject_id, :teacher_id, 1)";
            $insertStmt = $pdo->prepare($insertQuery);
            $insertStmt->bindParam(':subject_id', $test_subject_id, PDO::PARAM_INT);
            $insertStmt->bindParam(':teacher_id', $test_teacher_id, PDO::PARAM_INT);
            $insertStmt->execute();
            
            echo "<p>✅ <strong>Assignment created successfully!</strong></p>";
            */
            echo "<p><em>To actually perform the assignment, uncomment the code in this script.</em></p>";
        }
        
        // Show what the staff would see
        echo "<h3>Staff Dashboard Query Test</h3>";
        $staffQuery = "
            SELECT s.*, c.class, CONCAT(u.first_name, ' ', u.last_name) AS teacher_name 
            FROM subjects s 
            INNER JOIN classes c ON s.class_id = c.id 
            INNER JOIN assigned_subjects asub ON s.id = asub.subject_id
            LEFT JOIN staffs u ON asub.teacher_id = u.id
            WHERE s.status = 1 AND c.status = 1 AND asub.teacher_id = :user_id
            ORDER BY s.class_id ASC, s.subject ASC
        ";
        
        $staffStmt = $pdo->prepare($staffQuery);
        $staffStmt->bindParam(':user_id', $test_teacher_id, PDO::PARAM_INT);
        $staffStmt->execute();
        $staffSubjects = $staffStmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p><strong>Subjects this teacher would see in their dashboard:</strong> " . count($staffSubjects) . "</p>";
        
        if (count($staffSubjects) > 0) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>Subject</th><th>Class</th><th>Teacher</th></tr>";
            
            foreach ($staffSubjects as $staffSubject) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($staffSubject['subject']) . "</td>";
                echo "<td>" . htmlspecialchars($staffSubject['class']) . "</td>";
                echo "<td>" . htmlspecialchars($staffSubject['teacher_name']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No subjects found for this teacher.</p>";
        }
        
    } else {
        if (!$teacher) {
            echo "<p>❌ <strong>Teacher not found with ID: $test_teacher_id</strong></p>";
        }
        if (!$subject) {
            echo "<p>❌ <strong>Subject not found with ID: $test_subject_id</strong></p>";
        }
    }
    
} catch (PDOException $e) {
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
}

// Show available teachers and subjects for reference
echo "<h3>Available Teachers</h3>";
try {
    $teachersQuery = "SELECT id, first_name, last_name FROM staffs WHERE status = 1 ORDER BY first_name, last_name LIMIT 10";
    $teachersStmt = $pdo->prepare($teachersQuery);
    $teachersStmt->execute();
    $teachers = $teachersStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($teachers) > 0) {
        echo "<ul>";
        foreach ($teachers as $t) {
            echo "<li>ID: " . $t['id'] . " - " . htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) . "</li>";
        }
        echo "</ul>";
    }
} catch (PDOException $e) {
    echo "<p>Error fetching teachers: " . $e->getMessage() . "</p>";
}

echo "<h3>Available Subjects</h3>";
try {
    $subjectsQuery = "SELECT s.id, s.subject, c.class FROM subjects s INNER JOIN classes c ON s.class_id = c.id WHERE s.status = 1 ORDER BY c.class, s.subject LIMIT 10";
    $subjectsStmt = $pdo->prepare($subjectsQuery);
    $subjectsStmt->execute();
    $subjects = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($subjects) > 0) {
        echo "<ul>";
        foreach ($subjects as $s) {
            echo "<li>ID: " . $s['id'] . " - " . htmlspecialchars($s['subject']) . " (Class: " . htmlspecialchars($s['class']) . ")</li>";
        }
        echo "</ul>";
    }
} catch (PDOException $e) {
    echo "<p>Error fetching subjects: " . $e->getMessage() . "</p>";
}
?>
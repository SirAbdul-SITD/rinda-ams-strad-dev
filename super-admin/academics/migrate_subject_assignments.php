<?php
require('../settings.php');

echo "<h2>Subject Assignment Migration</h2>";

try {
    // Check if there are any subjects with the old 'assigned' field populated
    $checkQuery = "SELECT id, assigned FROM subjects WHERE assigned IS NOT NULL AND assigned != ''";
    $checkStmt = $pdo->prepare($checkQuery);
    $checkStmt->execute();
    $oldAssignments = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Found " . count($oldAssignments) . " subjects with old assignment method</strong></p>";
    
    if (count($oldAssignments) > 0) {
        echo "<h3>Migrating assignments...</h3>";
        
        $migrated = 0;
        $errors = 0;
        
        foreach ($oldAssignments as $assignment) {
            $subjectId = $assignment['id'];
            $teacherId = $assignment['assigned'];
            
            try {
                // Check if this assignment already exists in the new table
                $existsQuery = "SELECT COUNT(*) as count FROM assigned_subjects WHERE subject_id = :subject_id AND teacher_id = :teacher_id";
                $existsStmt = $pdo->prepare($existsQuery);
                $existsStmt->bindParam(':subject_id', $subjectId, PDO::PARAM_INT);
                $existsStmt->bindParam(':teacher_id', $teacherId, PDO::PARAM_INT);
                $existsStmt->execute();
                $exists = $existsStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($exists['count'] == 0) {
                    // Insert into new table
                    $insertQuery = "INSERT INTO assigned_subjects (subject_id, teacher_id, modified_by) VALUES (:subject_id, :teacher_id, 1)";
                    $insertStmt = $pdo->prepare($insertQuery);
                    $insertStmt->bindParam(':subject_id', $subjectId, PDO::PARAM_INT);
                    $insertStmt->bindParam(':teacher_id', $teacherId, PDO::PARAM_INT);
                    $insertStmt->execute();
                    
                    echo "<p>✅ Migrated subject ID $subjectId to teacher ID $teacherId</p>";
                    $migrated++;
                } else {
                    echo "<p>⚠️ Assignment already exists for subject ID $subjectId and teacher ID $teacherId</p>";
                }
                
                // Clear the old assignment field
                $clearQuery = "UPDATE subjects SET assigned = NULL WHERE id = :subject_id";
                $clearStmt = $pdo->prepare($clearQuery);
                $clearStmt->bindParam(':subject_id', $subjectId, PDO::PARAM_INT);
                $clearStmt->execute();
                
            } catch (PDOException $e) {
                echo "<p>❌ Error migrating subject ID $subjectId: " . $e->getMessage() . "</p>";
                $errors++;
            }
        }
        
        echo "<h3>Migration Summary</h3>";
        echo "<p><strong>Successfully migrated:</strong> $migrated assignments</p>";
        echo "<p><strong>Errors:</strong> $errors</p>";
        
    } else {
        echo "<p>No old assignments found to migrate.</p>";
    }
    
    // Show current state of assigned_subjects table
    echo "<h3>Current Assigned Subjects</h3>";
    $currentQuery = "
        SELECT 
            asub.id,
            s.subject,
            c.class,
            CONCAT(st.first_name, ' ', st.last_name) as teacher_name,
            asub.created_at
        FROM assigned_subjects asub
        INNER JOIN subjects s ON asub.subject_id = s.id
        INNER JOIN classes c ON s.class_id = c.id
        LEFT JOIN staffs st ON asub.teacher_id = st.id
        ORDER BY c.class, s.subject
    ";
    
    $currentStmt = $pdo->prepare($currentQuery);
    $currentStmt->execute();
    $currentAssignments = $currentStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($currentAssignments) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Subject</th><th>Class</th><th>Teacher</th><th>Assigned Date</th></tr>";
        
        foreach ($currentAssignments as $current) {
            echo "<tr>";
            echo "<td>" . $current['id'] . "</td>";
            echo "<td>" . htmlspecialchars($current['subject']) . "</td>";
            echo "<td>" . htmlspecialchars($current['class']) . "</td>";
            echo "<td>" . htmlspecialchars($current['teacher_name'] ?? 'Unknown') . "</td>";
            echo "<td>" . $current['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No current assignments found.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
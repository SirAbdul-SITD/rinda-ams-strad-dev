<?php
require_once('../settings.php');

// Debug script to check courses table structure
echo "<h2>Courses Table Structure Debug</h2>";

try {
    // Get courses data with the same query as in courses.php
    $stmt = $pdo->prepare("
        SELECT c.*, ct.name as curriculum_type
        FROM courses c
        LEFT JOIN curriculum_types ct ON c.curriculum_type_id = ct.id
        INNER JOIN assigned_classes ac ON c.class_level = (
          SELECT class FROM classes WHERE id = ac.class_id
        )
        WHERE ac.teacher_id = :user_id
          AND (c.staff_id = :user_id OR c.created_by = :user_id)
          AND EXISTS (
            SELECT 1 FROM subjects s
            INNER JOIN assigned_subjects asub ON s.id = asub.subject_id
            WHERE s.subject = c.subject AND (asub.teacher_id = :user_id OR asub.staff_id = :user_id)
          )
        ORDER BY c.created_at DESC
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Total courses found:</strong> " . count($courses) . "</p>";
    
    if (!empty($courses)) {
        echo "<h3>Course Data Structure:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Index</th><th>Course ID</th><th>Course Name</th><th>Subject</th><th>Class Level</th><th>Status</th><th>All Fields</th></tr>";
        
        foreach ($courses as $index => $course) {
            echo "<tr>";
            echo "<td>" . $index . "</td>";
            echo "<td>" . ($course['course_id'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($course['course_name'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($course['subject'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($course['class_level'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($course['status'] ?? 'NULL') . "</td>";
            echo "<td><pre>" . print_r($course, true) . "</pre></td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Test HTML generation for each row
        echo "<h3>Generated HTML Test:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<thead><tr><th>Thumbnail</th><th>Lesson Name</th><th>Subject</th><th>Class Level</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>";
        echo "<tbody>";
        
        foreach ($courses as $course) {
            // Ensure all required fields have default values
            $course_id = $course['course_id'] ?? 0;
            $course_name = $course['course_name'] ?? 'Untitled Course';
            $course_code = $course['course_code'] ?? '';
            $subject = $course['subject'] ?? 'General';
            $class_level = $course['class_level'] ?? 'N/A';
            $description = $course['description'] ?? 'No description';
            $status = $course['status'] ?? 'active';
            $level = $course['level'] ?? '';
            $curriculum_type_id = $course['curriculum_type_id'] ?? '';
            $thumbnail = !empty($course['thumbnail']) ? '../../' . $course['thumbnail'] : '../assets/images/default-course.jpg';
            
            // Truncate description if too long
            $short_description = strlen($description) > 50 ? substr($description, 0, 50) . '...' : $description;
            
            echo '<tr>';
            echo '<td><img src="' . htmlspecialchars($thumbnail) . '" alt="Course thumbnail" style="max-width: 80px; height: 60px; object-fit: cover; border-radius: 5px;" onerror="this.src=\'../assets/images/default-course.jpg\'"></td>';
            echo '<td>' . htmlspecialchars($course_name) . '</td>';
            echo '<td>' . htmlspecialchars($subject) . '</td>';
            echo '<td>' . htmlspecialchars($class_level) . '</td>';
            echo '<td title="' . htmlspecialchars($description) . '">' . htmlspecialchars($short_description) . '</td>';
            echo '<td><span class="badge badge-' . ($status === 'active' ? 'success' : ($status === 'inactive' ? 'secondary' : 'warning')) . '">' . ucfirst($status) . '</span></td>';
            echo '<td class="action-buttons">';
            echo '<a href="course-details.php?id=' . $course_id . '" class="btn btn-sm btn-info" title="View Details"><i class="fe fe-eye"></i></a> ';
            echo '<button type="button" class="btn btn-sm btn-primary edit-course" title="Edit Course"';
            echo ' data-id="' . $course_id . '"';
            echo ' data-name="' . htmlspecialchars($course_name) . '"';
            echo ' data-code="' . htmlspecialchars($course_code) . '"';
            echo ' data-subject="' . htmlspecialchars($subject) . '"';
            echo ' data-level="' . htmlspecialchars($level) . '"';
            echo ' data-class="' . htmlspecialchars($class_level) . '"';
            echo ' data-description="' . htmlspecialchars($description) . '"';
            echo ' data-status="' . htmlspecialchars($status) . '"';
            echo ' data-thumbnail="' . htmlspecialchars($course['thumbnail'] ?? '') . '"';
            echo ' data-curriculum-type="' . htmlspecialchars($curriculum_type_id) . '">';
            echo '<i class="fe fe-edit"></i></button>';
            echo '</td>';
            echo '</tr>';
        }
        echo "</tbody></table>";
    }
    
} catch (PDOException $e) {
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
}

// Also check the database structure
echo "<h3>Database Table Structure:</h3>";
try {
    $stmt = $pdo->query("DESCRIBE courses");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (PDOException $e) {
    echo "<p><strong>Database Error:</strong> " . $e->getMessage() . "</p>";
}
?>
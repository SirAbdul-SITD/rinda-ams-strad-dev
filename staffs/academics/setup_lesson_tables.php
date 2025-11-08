<?php
require_once '../db.php';

echo "<h2>Setting up Lesson Management Tables</h2>";

try {
    // Create lesson_materials table (for direct course materials)
    $sql = "CREATE TABLE IF NOT EXISTS lesson_materials (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        type ENUM('video', 'audio', 'document', 'image', 'presentation', 'link') NOT NULL,
        file_path VARCHAR(500) NULL,
        external_url VARCHAR(500) NULL,
        description TEXT NULL,
        duration INT NULL COMMENT 'Duration in minutes',
        `order` INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_course_id (course_id),
        INDEX idx_order (`order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "✓ lesson_materials table created/verified<br>";

    // Create lesson_assessments table
    $sql = "CREATE TABLE IF NOT EXISTS lesson_assessments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT NULL,
        type ENUM('quiz', 'assignment', 'test', 'project') NOT NULL,
        total_marks INT NOT NULL,
        duration INT NULL COMMENT 'Duration in minutes',
        status ENUM('draft', 'active', 'inactive') DEFAULT 'draft',
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_course_id (course_id),
        INDEX idx_status (status),
        INDEX idx_created_by (created_by)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "✓ lesson_assessments table created/verified<br>";

    // Create assessment_questions table
    $sql = "CREATE TABLE IF NOT EXISTS assessment_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        assessment_id INT NOT NULL,
        question_text TEXT NOT NULL,
        question_type ENUM('multiple_choice', 'true_false', 'short_answer', 'essay') NOT NULL,
        options JSON NULL COMMENT 'For multiple choice questions',
        correct_answer TEXT NULL,
        marks INT NOT NULL DEFAULT 1,
        `order` INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_assessment_id (assessment_id),
        INDEX idx_order (`order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "✓ assessment_questions table created/verified<br>";

    // Create student_assessment_submissions table
    $sql = "CREATE TABLE IF NOT EXISTS student_assessment_submissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        assessment_id INT NOT NULL,
        student_id INT NOT NULL,
        answers JSON NOT NULL COMMENT 'Student answers',
        score DECIMAL(5,2) NULL,
        total_marks INT NOT NULL,
        status ENUM('in_progress', 'submitted', 'graded') DEFAULT 'in_progress',
        started_at TIMESTAMP NULL,
        submitted_at TIMESTAMP NULL,
        graded_at TIMESTAMP NULL,
        graded_by INT NULL,
        feedback TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_student_assessment (assessment_id, student_id),
        INDEX idx_assessment_id (assessment_id),
        INDEX idx_student_id (student_id),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "✓ student_assessment_submissions table created/verified<br>";

    // Check if course_topics table exists (it should from the existing code)
    $stmt = $pdo->query("SHOW TABLES LIKE 'course_topics'");
    if ($stmt->rowCount() == 0) {
        $sql = "CREATE TABLE IF NOT EXISTS course_topics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            `order` INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_course_id (course_id),
            INDEX idx_order (`order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $pdo->exec($sql);
        echo "✓ course_topics table created<br>";
    } else {
        echo "✓ course_topics table already exists<br>";
    }

    // Check if course_materials table exists (it should from the existing code)
    $stmt = $pdo->query("SHOW TABLES LIKE 'course_materials'");
    if ($stmt->rowCount() == 0) {
        $sql = "CREATE TABLE IF NOT EXISTS course_materials (
            id INT AUTO_INCREMENT PRIMARY KEY,
            topic_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            type ENUM('video', 'audio', 'document', 'image', 'presentation', 'link') NOT NULL,
            file_path VARCHAR(500) NULL,
            external_url VARCHAR(500) NULL,
            description TEXT NULL,
            duration INT NULL COMMENT 'Duration in minutes',
            `order` INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_topic_id (topic_id),
            INDEX idx_order (`order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $pdo->exec($sql);
        echo "✓ course_materials table created<br>";
    } else {
        echo "✓ course_materials table already exists<br>";
    }

    echo "<br><h3>✅ All tables set up successfully!</h3>";
    echo "<p><a href='courses.php'>← Back to Courses</a></p>";

} catch (PDOException $e) {
    echo "❌ Error setting up tables: " . $e->getMessage() . "<br>";
}
?>
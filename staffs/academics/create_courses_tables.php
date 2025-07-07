<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Creating Courses Database Tables</h2>";

// Database configuration - using the same as staffs settings
$servername = "localhost";
$username = "root";
$password = "";
$database = "rinda_ams";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Database connection successful!<br><br>";
    
    // Check for existing required tables
    $required_tables = ['classes', 'assigned_classes'];
    foreach ($required_tables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$database' AND table_name = '$table'");
            if ($stmt->fetchColumn() > 0) {
                echo "✓ $table table already exists!<br>";
            } else {
                echo "⚠ Warning: $table table not found. This table is required for the courses functionality to work properly.<br>";
            }
        } catch (PDOException $e) {
            echo "⚠ Warning: Could not check for $table table: " . $e->getMessage() . "<br>";
        }
    }
    echo "<br>";
    
    // Create classes table if it doesn't exist
    $classes_sql = "CREATE TABLE IF NOT EXISTS classes (
        id INT PRIMARY KEY AUTO_INCREMENT,
        class VARCHAR(100) NOT NULL UNIQUE,
        section_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($classes_sql);
    echo "✓ classes table created successfully!<br>";
    
    // Create assigned_classes table if it doesn't exist
    $assigned_classes_sql = "CREATE TABLE IF NOT EXISTS assigned_classes (
        id INT PRIMARY KEY AUTO_INCREMENT,
        teacher_id INT NOT NULL,
        class_id INT NOT NULL,
        pos VARCHAR(50) DEFAULT 'Class Teacher',
        modified_by INT,
        create_datetime TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
    )";
    
    $pdo->exec($assigned_classes_sql);
    echo "✓ assigned_classes table created successfully!<br>";
    
    // Insert some sample classes if none exist
    $stmt = $pdo->query("SELECT COUNT(*) FROM classes");
    $class_count = $stmt->fetchColumn();
    
    if ($class_count == 0) {
        $sample_classes = [
            'JSS 1', 'JSS 2', 'JSS 3',
            'SSS 1', 'SSS 2', 'SSS 3'
        ];
        
        foreach ($sample_classes as $class) {
            $insert_sql = "INSERT INTO classes (class) VALUES (?)";
            $stmt = $pdo->prepare($insert_sql);
            $stmt->execute([$class]);
        }
        echo "✓ Sample classes inserted!<br>";
    } else {
        echo "✓ classes table already has data!<br>";
    }
    
    // Create curriculum_types table
    $curriculum_types_sql = "CREATE TABLE IF NOT EXISTS curriculum_types (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL UNIQUE,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($curriculum_types_sql);
    echo "✓ curriculum_types table created successfully!<br>";
    
    // Check if curriculum_types has data
    $stmt = $pdo->query("SELECT COUNT(*) FROM curriculum_types");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        // Insert default curriculum types
        $default_types = [
            'Nigerian Curriculum',
            'British Curriculum',
            'American Curriculum',
            'International Baccalaureate',
            'Other'
        ];
        
        foreach ($default_types as $type) {
            $insert_sql = "INSERT INTO curriculum_types (name) VALUES (?)";
            $stmt = $pdo->prepare($insert_sql);
            $stmt->execute([$type]);
        }
        echo "✓ Default curriculum types inserted!<br>";
    } else {
        echo "✓ curriculum_types table already has data!<br>";
    }
    
    // Create courses table
    $courses_sql = "CREATE TABLE IF NOT EXISTS courses (
        course_id INT PRIMARY KEY AUTO_INCREMENT,
        course_name VARCHAR(255) NOT NULL,
        course_code VARCHAR(50) NOT NULL UNIQUE,
        curriculum_type_id INT NOT NULL,
        level VARCHAR(100) NOT NULL,
        description TEXT,
        subject VARCHAR(100) NOT NULL,
        class_level VARCHAR(100) NOT NULL,
        thumbnail VARCHAR(500),
        folder_id INT,
        status ENUM('active', 'inactive', 'draft') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (curriculum_type_id) REFERENCES curriculum_types(id) ON DELETE RESTRICT
    )";
    
    $pdo->exec($courses_sql);
    echo "✓ courses table created successfully!<br>";
    
    // Create course_topics table
    $course_topics_sql = "CREATE TABLE IF NOT EXISTS course_topics (
        id INT PRIMARY KEY AUTO_INCREMENT,
        course_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        `order` INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE
    )";
    
    $pdo->exec($course_topics_sql);
    echo "✓ course_topics table created successfully!<br>";
    
    // Create course_materials table
    $course_materials_sql = "CREATE TABLE IF NOT EXISTS course_materials (
        id INT PRIMARY KEY AUTO_INCREMENT,
        topic_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        type ENUM('video', 'pdf', 'audio', 'document', 'link') NOT NULL,
        file_path VARCHAR(500),
        external_url VARCHAR(500),
        description TEXT,
        duration INT,
        `order` INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (topic_id) REFERENCES course_topics(id) ON DELETE CASCADE
    )";
    
    $pdo->exec($course_materials_sql);
    echo "✓ course_materials table created successfully!<br>";
    
    // Create student_courses table
    $student_courses_sql = "CREATE TABLE IF NOT EXISTS student_courses (
        id INT PRIMARY KEY AUTO_INCREMENT,
        student_id INT NOT NULL,
        course_id INT NOT NULL,
        enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('enrolled', 'completed', 'dropped') DEFAULT 'enrolled',
        progress_percentage DECIMAL(5,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
        UNIQUE KEY unique_student_course (student_id, course_id)
    )";
    
    $pdo->exec($student_courses_sql);
    echo "✓ student_courses table created successfully!<br>";
    
    // Create indexes for better performance
    $indexes = [
        "CREATE INDEX IF NOT EXISTS idx_courses_class_level ON courses(class_level)",
        "CREATE INDEX IF NOT EXISTS idx_courses_curriculum_type ON courses(curriculum_type_id)",
        "CREATE INDEX IF NOT EXISTS idx_course_topics_course_id ON course_topics(course_id)",
        "CREATE INDEX IF NOT EXISTS idx_course_materials_topic_id ON course_materials(topic_id)",
        "CREATE INDEX IF NOT EXISTS idx_student_courses_student_id ON student_courses(student_id)",
        "CREATE INDEX IF NOT EXISTS idx_student_courses_course_id ON student_courses(course_id)"
    ];
    
    foreach ($indexes as $index_sql) {
        try {
            $pdo->exec($index_sql);
        } catch (PDOException $e) {
            // Index might already exist, continue
        }
    }
    echo "✓ Database indexes created successfully!<br>";
    
    // Check for staff class assignments
    echo "<br><h3>Staff Class Assignments Check</h3>";
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM assigned_classes");
        $assignment_count = $stmt->fetchColumn();
        
        if ($assignment_count > 0) {
            echo "✓ Found $assignment_count class assignments in the system.<br>";
            
            // Show some sample assignments
            $stmt = $pdo->query("
                SELECT ac.teacher_id, CONCAT(s.first_name, ' ', s.last_name) as teacher_name, c.class
                FROM assigned_classes ac
                INNER JOIN staffs s ON ac.teacher_id = s.id
                INNER JOIN classes c ON ac.class_id = c.id
                LIMIT 5
            ");
            $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($assignments)) {
                echo "Sample assignments:<br>";
                echo "<ul>";
                foreach ($assignments as $assignment) {
                    echo "<li>Teacher: " . htmlspecialchars($assignment['teacher_name']) . " → Class: " . htmlspecialchars($assignment['class']) . "</li>";
                }
                echo "</ul>";
            }
        } else {
            echo "⚠ Warning: No class assignments found. Staff users need to be assigned to classes to access courses.<br>";
            echo "Please assign staff to classes through the admin panel.<br>";
        }
    } catch (PDOException $e) {
        echo "⚠ Warning: Could not check class assignments: " . $e->getMessage() . "<br>";
    }
    
    echo "<br><strong>Courses database setup completed successfully!</strong><br>";
    echo "You can now access the courses functionality at: <a href='courses.php'>http://localhost/strad/staffs/academics/courses.php</a><br>";
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
    echo "Error Code: " . $e->getCode() . "<br>";
}
?> 
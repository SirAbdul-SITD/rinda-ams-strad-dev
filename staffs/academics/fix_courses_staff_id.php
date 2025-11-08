<?php
// Fix courses table to include staff_id column for proper filtering
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Fixing Courses Table - Adding staff_id Column</h2>";

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$database = "rinda_ams";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Database connection successful!<br><br>";
    
    // Check if staff_id column exists in courses table
    $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'staff_id'");
    $staff_id_exists = $stmt->fetch();
    
    if (!$staff_id_exists) {
        echo "Adding staff_id column to courses table...<br>";
        $pdo->exec("ALTER TABLE courses ADD COLUMN staff_id INT NULL AFTER folder_id");
        echo "✓ staff_id column added successfully!<br>";
        
        // Add index for better performance
        $pdo->exec("CREATE INDEX idx_courses_staff_id ON courses(staff_id)");
        echo "✓ Index on staff_id created successfully!<br>";
    } else {
        echo "✓ staff_id column already exists in courses table!<br>";
    }
    
    // Check if created_by column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'created_by'");
    $created_by_exists = $stmt->fetch();
    
    if (!$created_by_exists) {
        echo "Adding created_by column to courses table...<br>";
        $pdo->exec("ALTER TABLE courses ADD COLUMN created_by INT NULL AFTER staff_id");
        echo "✓ created_by column added successfully!<br>";
        
        // Add index for better performance
        $pdo->exec("CREATE INDEX idx_courses_created_by ON courses(created_by)");
        echo "✓ Index on created_by created successfully!<br>";
    } else {
        echo "✓ created_by column already exists in courses table!<br>";
    }
    
    // Check if subject column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'subject'");
    $subject_exists = $stmt->fetch();
    
    if (!$subject_exists) {
        echo "Adding subject column to courses table...<br>";
        $pdo->exec("ALTER TABLE courses ADD COLUMN subject VARCHAR(100) NOT NULL DEFAULT 'General' AFTER description");
        echo "✓ subject column added successfully!<br>";
        
        // Add index for better performance
        $pdo->exec("CREATE INDEX idx_courses_subject ON courses(subject)");
        echo "✓ Index on subject created successfully!<br>";
    } else {
        echo "✓ subject column already exists in courses table!<br>";
    }
    
    // Check if class_level column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'class_level'");
    $class_level_exists = $stmt->fetch();
    
    if (!$class_level_exists) {
        echo "Adding class_level column to courses table...<br>";
        $pdo->exec("ALTER TABLE courses ADD COLUMN class_level VARCHAR(100) NOT NULL DEFAULT 'General' AFTER subject");
        echo "✓ class_level column added successfully!<br>";
        
        // Add index for better performance
        $pdo->exec("CREATE INDEX idx_courses_class_level ON courses(class_level)");
        echo "✓ Index on class_level created successfully!<br>";
    } else {
        echo "✓ class_level column already exists in courses table!<br>";
    }
    
    // Check if status column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM courses LIKE 'status'");
    $status_exists = $stmt->fetch();
    
    if (!$status_exists) {
        echo "Adding status column to courses table...<br>";
        $pdo->exec("ALTER TABLE courses ADD COLUMN status ENUM('active', 'inactive', 'draft') DEFAULT 'active' AFTER class_level");
        echo "✓ status column added successfully!<br>";
        
        // Add index for better performance
        $pdo->exec("CREATE INDEX idx_courses_status ON courses(status)");
        echo "✓ Index on status created successfully!<br>";
    } else {
        echo "✓ status column already exists in courses table!<br>";
    }
    
    // Show current table structure
    echo "<br><h3>Current courses table structure:</h3>";
    $stmt = $pdo->query("DESCRIBE courses");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Extra']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><strong>✓ Courses table structure has been updated successfully!</strong><br>";
    echo "Now courses will be properly filtered by staff_id and created_by columns.<br>";
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
    echo "Error Code: " . $e->getCode() . "<br>";
}
?>
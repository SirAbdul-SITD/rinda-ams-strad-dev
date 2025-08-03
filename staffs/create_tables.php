<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Creating Missing Database Tables</h2>";

// Database configuration
$servername = "localhost";
$username = "riidalms_gha";
$password = "K_TcmAcE?%_EZwqtkY";
$database = "riidalms_gha";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Database connection successful!<br><br>";
    
    // Create general_settings table
    $sql = "CREATE TABLE IF NOT EXISTS general_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        curr_session VARCHAR(20) NOT NULL DEFAULT '2024/2025',
        term_id INT NOT NULL DEFAULT 1,
        curr_term VARCHAR(20) NOT NULL DEFAULT 'First Term',
        school_name VARCHAR(255) NOT NULL DEFAULT 'Rinda AMS',
        email VARCHAR(255) NOT NULL DEFAULT 'info@rindaams.com',
        address TEXT,
        days_opened INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql);
    echo "✓ general_settings table created successfully!<br>";
    
    // Check if table has data
    $stmt = $pdo->query("SELECT COUNT(*) FROM general_settings");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        // Insert default data
        $insert_sql = "INSERT INTO general_settings (curr_session, term_id, curr_term, school_name, email, address, days_opened) 
                       VALUES ('2024/2025', 1, 'First Term', 'Rinda AMS', 'info@rindaams.com', 'School Address', 0)";
        $pdo->exec($insert_sql);
        echo "✓ Default data inserted into general_settings!<br>";
    } else {
        echo "✓ general_settings table already has data!<br>";
    }
    
    // Create staffs table if it doesn't exist
    $staff_sql = "CREATE TABLE IF NOT EXISTS staffs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        gender ENUM('Male', 'Female') DEFAULT 'Male',
        type VARCHAR(50) DEFAULT 'Staff',
        status TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($staff_sql);
    echo "✓ staffs table created successfully!<br>";
    
    // Check if staffs table has data
    $stmt = $pdo->query("SELECT COUNT(*) FROM staffs");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        // Insert a test staff member
        $hashed_password = password_hash('test123', PASSWORD_DEFAULT);
        $insert_staff_sql = "INSERT INTO staffs (first_name, last_name, email, password, gender, type) 
                             VALUES ('Test', 'Staff', 'test@rindaams.com', :password, 'Male', 'Staff')";
        $stmt = $pdo->prepare($insert_staff_sql);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->execute();
        echo "✓ Test staff member created (email: test@rindaams.com, password: test123)!<br>";
    } else {
        echo "✓ staffs table already has data!<br>";
    }
    
    // Create students table if it doesn't exist
    $students_sql = "CREATE TABLE IF NOT EXISTS students (
        id INT PRIMARY KEY AUTO_INCREMENT,
        firstName VARCHAR(100) NOT NULL,
        lastName VARCHAR(100) NOT NULL,
        class_id INT,
        admission_no VARCHAR(50) UNIQUE,
        status TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($students_sql);
    echo "✓ students table created successfully!<br>";
    
    echo "<br><strong>Setup completed successfully!</strong><br>";
    echo "You can now try accessing: <a href='assessments/'>http://localhost/strad/staffs/assessments/</a><br>";
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
    echo "Error Code: " . $e->getCode() . "<br>";
}
?> 
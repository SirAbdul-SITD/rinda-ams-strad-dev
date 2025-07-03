<?php
require('../settings.php');

echo "<h2>Leave System Setup</h2>";

try {
    // Test database connection
    $test_sql = "SELECT 1 as test";
    $test_stmt = $pdo->prepare($test_sql);
    $test_stmt->execute();
    echo "<p style='color: green;'>✓ Database connection successful</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Check and create leave_categories table
echo "<h3>1. Leave Categories Table</h3>";
try {
    $sql = "SHOW TABLES LIKE 'leave_categories'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Table 'leave_categories' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Table 'leave_categories' does not exist</p>";
        echo "<p>Creating table...</p>";
        
        // Create the table
        $create_sql = "CREATE TABLE IF NOT EXISTS leave_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category VARCHAR(100) NOT NULL,
            days INT DEFAULT 1,
            modified_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        $pdo->exec($create_sql);
        echo "<p style='color: green;'>✓ Table created successfully</p>";
        
        // Insert default categories
        $default_categories = [
            ['Sick Leave', 3],
            ['Casual Leave', 2],
            ['Annual Leave', 14],
            ['Emergency Leave', 1]
        ];
        
        $insert_sql = "INSERT INTO leave_categories (category, days) VALUES (?, ?)";
        $insert_stmt = $pdo->prepare($insert_sql);
        
        foreach ($default_categories as $category) {
            $insert_stmt->execute($category);
        }
        echo "<p style='color: green;'>✓ Default categories inserted</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error with leave_categories table: " . $e->getMessage() . "</p>";
}

// Check and create leave_applications table
echo "<h3>2. Leave Applications Table</h3>";
try {
    $sql = "SHOW TABLES LIKE 'leave_applications'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Table 'leave_applications' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Table 'leave_applications' does not exist</p>";
        echo "<p>Creating table...</p>";
        
        // Create the table
        $create_sql = "CREATE TABLE IF NOT EXISTS leave_applications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            staff_id INT NOT NULL,
            category_id INT NOT NULL,
            start_date DATE NOT NULL,
            explanatory_note TEXT NOT NULL,
            status VARCHAR(20) DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES leave_categories(id)
        )";
        
        $pdo->exec($create_sql);
        echo "<p style='color: green;'>✓ Table created successfully</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error with leave_applications table: " . $e->getMessage() . "</p>";
}

// Test insert
echo "<h3>3. Test Insert</h3>";
try {
    // Get first category
    $cat_sql = "SELECT id FROM leave_categories LIMIT 1";
    $cat_stmt = $pdo->prepare($cat_sql);
    $cat_stmt->execute();
    $category = $cat_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($category) {
        $test_data = [
            'staff_id' => 1,
            'category_id' => $category['id'],
            'start_date' => '2024-07-20',
            'explanatory_note' => 'Test leave request'
        ];
        
        $sql = "INSERT INTO leave_applications (staff_id, category_id, start_date, explanatory_note) 
                VALUES (:staff_id, :category_id, :start_date, :explanatory_note)";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':staff_id', $test_data['staff_id']);
        $stmt->bindParam(':category_id', $test_data['category_id']);
        $stmt->bindParam(':start_date', $test_data['start_date']);
        $stmt->bindParam(':explanatory_note', $test_data['explanatory_note']);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✓ Test insert successful</p>";
            
            // Clean up
            $delete_sql = "DELETE FROM leave_applications WHERE explanatory_note = 'Test leave request'";
            $pdo->exec($delete_sql);
            echo "<p style='color: blue;'>✓ Test data cleaned up</p>";
        } else {
            echo "<p style='color: red;'>✗ Test insert failed</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ No categories found for test</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error during test insert: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><strong>Setup complete! The leave system should now work correctly.</strong></p>";
echo "<p><a href='request_leave.php'>Go to Leave Request Page</a></p>";
?> 
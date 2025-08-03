<?php
require('../settings.php');

echo "<h2>Adding Test Leave Applications</h2>";

try {
    // First ensure leave_categories table exists
    $check_categories = "SHOW TABLES LIKE 'leave_categories'";
    $check_stmt = $pdo->prepare($check_categories);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() == 0) {
        // Create leave_categories table
        $create_categories = "CREATE TABLE IF NOT EXISTS leave_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category VARCHAR(100) NOT NULL,
            days INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($create_categories);
        echo "<p style='color: green;'>✓ Created leave_categories table</p>";
        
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
        echo "<p style='color: green;'>✓ Added default categories</p>";
    }
    
    // Check if leave_applications table exists
    $check_applications = "SHOW TABLES LIKE 'leave_applications'";
    $check_app_stmt = $pdo->prepare($check_applications);
    $check_app_stmt->execute();
    
    if ($check_app_stmt->rowCount() == 0) {
        // Create leave_applications table
        $create_applications = "CREATE TABLE IF NOT EXISTS leave_applications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            staff_id INT NOT NULL,
            category_id INT NOT NULL,
            start_date DATE NOT NULL,
            explanatory_note TEXT NOT NULL,
            status VARCHAR(20) DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES leave_categories(id)
        )";
        $pdo->exec($create_applications);
        echo "<p style='color: green;'>✓ Created leave_applications table</p>";
    }
    
    // Get first category ID
    $cat_sql = "SELECT id FROM leave_categories LIMIT 1";
    $cat_stmt = $pdo->prepare($cat_sql);
    $cat_stmt->execute();
    $category = $cat_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($category) {
        // Add test leave applications for user ID 1
        $test_leaves = [
            [1, $category['id'], '2024-01-15', 'Medical appointment', 'approved'],
            [1, $category['id'], '2024-01-20', 'Family emergency', 'pending'],
            [1, $category['id'], '2024-01-25', 'Personal work', 'approved']
        ];
        
        $insert_sql = "INSERT INTO leave_applications (staff_id, category_id, start_date, explanatory_note, status) 
                       VALUES (?, ?, ?, ?, ?)";
        $insert_stmt = $pdo->prepare($insert_sql);
        
        foreach ($test_leaves as $leave) {
            $insert_stmt->execute($leave);
        }
        
        echo "<p style='color: green;'>✓ Added " . count($test_leaves) . " test leave applications</p>";
        
        // Show the added data
        $show_sql = "SELECT la.*, lc.category 
                     FROM leave_applications la 
                     INNER JOIN leave_categories lc ON la.category_id = lc.id 
                     WHERE la.staff_id = 1";
        $show_stmt = $pdo->prepare($show_sql);
        $show_stmt->execute();
        $leaves = $show_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Test Leave Applications:</h3>";
        echo "<pre>";
        print_r($leaves);
        echo "</pre>";
        
    } else {
        echo "<p style='color: red;'>✗ No categories found</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='index.php'>Go to Profile Dashboard</a></p>";
?> 
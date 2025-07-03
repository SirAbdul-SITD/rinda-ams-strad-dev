<?php
// Test database connection and staffs table
require_once __DIR__ . '/db.php';

echo "<h2>Database Connection Test</h2>";

try {
    echo "✓ Database connection successful!<br><br>";
    
    // Test if staffs table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'staffs'");
    $table_exists = $stmt->rowCount() > 0;
    
    if ($table_exists) {
        echo "✓ staffs table exists!<br><br>";
        
        // Count staff records
        $stmt = $pdo->query("SELECT COUNT(*) FROM staffs");
        $count = $stmt->fetchColumn();
        echo "✓ Number of staff records: " . $count . "<br><br>";
        
        // Show table structure
        echo "<h3>Staffs Table Structure:</h3>";
        $stmt = $pdo->query("DESCRIBE staffs");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>" . $column['Field'] . "</td>";
            echo "<td>" . $column['Type'] . "</td>";
            echo "<td>" . $column['Null'] . "</td>";
            echo "<td>" . $column['Key'] . "</td>";
            echo "<td>" . $column['Default'] . "</td>";
            echo "</tr>";
        }
        echo "</table><br><br>";
        
        // Show sample staff data
        if ($count > 0) {
            echo "<h3>Sample Staff Data:</h3>";
            $stmt = $pdo->query("SELECT id, first_name, last_name, email, type, status FROM staffs LIMIT 5");
            $staffs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>First Name</th><th>Last Name</th><th>Email</th><th>Type</th><th>Status</th></tr>";
            foreach ($staffs as $staff) {
                echo "<tr>";
                echo "<td>" . $staff['id'] . "</td>";
                echo "<td>" . $staff['first_name'] . "</td>";
                echo "<td>" . $staff['last_name'] . "</td>";
                echo "<td>" . $staff['email'] . "</td>";
                echo "<td>" . $staff['type'] . "</td>";
                echo "<td>" . $staff['status'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } else {
        echo "✗ staffs table does not exist!<br>";
        echo "You need to create the staffs table first.<br>";
    }
    
} catch (PDOException $e) {
    echo "✗ Database Error: " . $e->getMessage();
}
?> 
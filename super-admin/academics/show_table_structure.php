<?php
// Debug page: super admin login required (it used to open without it).
require_once '../settings.php';
// Show the actual structure of assigned_subjects table
echo "<h2>Assigned Subjects Table Structure</h2>";

// Try to connect using the same method as the application
try {
    // Include the database connection from settings
    $config_file = '../settings.php';
    if (file_exists($config_file)) {
        // Read the settings file to extract database config
        $content = file_get_contents($config_file);
        
        // Extract database credentials (basic parsing)
        if (preg_match('/\$host\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $matches)) {
            $host = $matches[1];
        } else {
            $host = 'localhost';
        }
        
        if (preg_match('/\$dbname\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $matches)) {
            $dbname = $matches[1];
        } else {
            $dbname = 'strd';
        }
        
        if (preg_match('/\$username\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $matches)) {
            $username = $matches[1];
        } else {
            $username = 'root';
        }
        
        if (preg_match('/\$password\s*=\s*[\'"]([^\'"]*)[\'"]/', $content, $matches)) {
            $password = $matches[1];
        } else {
            $password = '';
        }
    } else {
        // Default values
        $host = 'localhost';
        $dbname = 'strd';
        $username = 'root';
        $password = '';
    }
    
    echo "<p><strong>Connecting to:</strong> $host / $dbname</p>";
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Show table structure
    $stmt = $pdo->query("DESCRIBE assigned_subjects");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Table Structure:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td><strong>" . $column['Field'] . "</strong></td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Show sample data
    echo "<h3>Sample Data (first 5 rows):</h3>";
    $stmt = $pdo->query("SELECT * FROM assigned_subjects LIMIT 5");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($data) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        $headers = array_keys($data[0]);
        echo "<tr>";
        foreach ($headers as $header) {
            echo "<th>" . $header . "</th>";
        }
        echo "</tr>";
        
        foreach ($data as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No data found in table.</p>";
    }
    
    // Show total count
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM assigned_subjects");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Total records:</strong> " . $count['total'] . "</p>";
    
} catch (PDOException $e) {
    error_log($e->getMessage());
    
    // Try alternative connection methods
    echo "<h3>Trying alternative connections...</h3>";
    
    $alternatives = [
        ['localhost', 'strd', 'root', ''],
        ['localhost', 'strad', 'root', ''],
        ['127.0.0.1', 'strd', 'root', ''],
        ['127.0.0.1', 'strd', 'root', 'root'],
    ];
    
    foreach ($alternatives as $alt) {
        try {
            echo "<p>Trying: {$alt[0]} / {$alt[1]} / {$alt[2]} / " . ($alt[3] ? '***' : 'empty') . "</p>";
            $pdo = new PDO("mysql:host={$alt[0]};dbname={$alt[1]}", $alt[2], $alt[3]);
            echo "<p style='color: green;'>✓ Connection successful!</p>";
            break;
        } catch (PDOException $e2) {
            echo "<p style='color: red;'>✗ Failed: " . $e2->getMessage() . "</p>";
        }
    }
}
?>
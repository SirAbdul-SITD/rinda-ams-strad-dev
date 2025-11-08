<?php
// Simple database connection and check
$host = 'localhost';
$dbname = 'strad'; // Adjust if different
$username = 'root'; // Adjust if different  
$password = ''; // Adjust if different

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("DESCRIBE assigned_subjects");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "assigned_subjects table structure:\n";
    foreach ($columns as $column) {
        echo $column['Field'] . " - " . $column['Type'] . "\n";
    }
    
    // Also show sample data
    echo "\nSample data (first 3 rows):\n";
    $stmt = $pdo->query("SELECT * FROM assigned_subjects LIMIT 3");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($data) > 0) {
        $headers = array_keys($data[0]);
        echo implode(" | ", $headers) . "\n";
        echo str_repeat("-", 50) . "\n";
        
        foreach ($data as $row) {
            echo implode(" | ", $row) . "\n";
        }
    } else {
        echo "No data found\n";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
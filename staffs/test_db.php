<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";

// Database configuration
$servername = "localhost";
$username = "riidalms_gha";
$password = "K_TcmAcE?%_EZwqtkY";
$database = "riidalms_gha";

try {
    echo "Attempting to connect to database...<br>";
    $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Database connection successful!<br><br>";
    
    // Test if general_settings table exists
    echo "Checking if general_settings table exists...<br>";
    $stmt = $pdo->query("SHOW TABLES LIKE 'general_settings'");
    if ($stmt->rowCount() > 0) {
        echo "✓ general_settings table exists<br>";
        
        // Test query
        $query = "SELECT * FROM general_settings LIMIT 1";
        $stmt = $pdo->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo "✓ Query successful<br>";
            echo "Current session: " . $result['curr_session'] . "<br>";
        } else {
            echo "⚠ Table exists but no data found<br>";
        }
    } else {
        echo "✗ general_settings table does not exist<br>";
    }
    
} catch (PDOException $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "<br>";
    echo "Error Code: " . $e->getCode() . "<br>";
}
?> 
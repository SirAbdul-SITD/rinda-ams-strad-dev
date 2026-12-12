<?php
// One-off setup script: it changes the database structure, so it must not run
// from a browser visit. Run it from the command line if ever needed.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script is disabled.');
}
require '../settings.php';

try {
    // Create penalty_types table
    $sql = "CREATE TABLE IF NOT EXISTS penalty_types (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type_name VARCHAR(100) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql);
    echo "Penalty types table created successfully";
} catch(PDOException $e) {
    echo "Error creating table: " . $e->getMessage();
}
?> 
<?php
// One-off setup script: it changes the database structure, so it must not run
// from a browser visit. Run it from the command line if ever needed.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script is disabled.');
}
require '../settings.php';

try {
    // Read the SQL file
    $sql = file_get_contents('update_penalties_table.sql');
    
    // Split the SQL file into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    // Execute each statement
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    
    echo "Database structure updated successfully!";
} catch (PDOException $e) {
    echo "Error updating database structure: " . $e->getMessage();
}
?> 
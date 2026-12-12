<?php
// One-off setup script: it changes the database structure, so it must not run
// from a browser visit. Run it from the command line if ever needed.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script is disabled.');
}
require_once '../settings.php';

try {
    // Check if leave_categories table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS leave_categories (
        id INT(11) NOT NULL AUTO_INCREMENT,
        category VARCHAR(255) NOT NULL,
        days INT(11) NOT NULL DEFAULT 0,
        status INT(11) NOT NULL DEFAULT 1,
        modified_by INT(11) DEFAULT NULL,
        PRIMARY KEY (id)
    )");

    // Add a default leave category if it doesn't exist
    $stmt = $pdo->prepare("INSERT INTO leave_categories (category, days, modified_by)
                          SELECT 'Annual Leave', 21, 0 FROM DUAL
                          WHERE NOT EXISTS (SELECT 1 FROM leave_categories)");
    $stmt->execute();

    echo "Leave category created successfully!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 
<?php
// Simple structure check
require('super-admin/settings.php');

try {
    $stmt = $pdo->query("DESCRIBE assigned_subjects");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "assigned_subjects table columns:\n";
    foreach ($columns as $column) {
        echo "- " . $column['Field'] . " (" . $column['Type'] . ")\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
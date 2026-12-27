<?php
// Include database connection
require('../settings.php');

// The answer is data, not a page: declared as JSON so a browser never shows the names in it as HTML.
header('Content-Type: application/json; charset=utf-8');

// Query to select all departments
$query = "SELECT * FROM classes";
$stmt = $pdo->prepare($query);
$stmt->execute();
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Output departments as JSON
echo json_encode($departments);
?>

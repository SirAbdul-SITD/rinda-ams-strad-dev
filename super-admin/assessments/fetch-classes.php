<?php
// Include database connection
require('../settings.php');
header('Content-Type: application/json; charset=utf-8');

// Query to select all departments
$query = "SELECT * FROM classes";
$stmt = $pdo->prepare($query);
$stmt->execute();
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Output departments as JSON
echo json_encode($departments);
?>

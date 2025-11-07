<?php
// // Start or resume the session
// session_start();

// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// Database connection for login validation
// This file doesn't include session checks to avoid circular dependencies

// $servername = "localhost";
//  $username = "stradafr_rindaams";
//  $password = "e(K(ELs~5l7bRoHzCJ";
//  $database = "stradafr_rindaams";

$servername = "localhost";
$username = "root";
$password = "";
$database = "strad";

try {
  $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8", $username, $password);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please check your configuration.");
}

?>

<?php
// Start or resume the session
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// Load centralized config
require_once __DIR__ . '/../includes/config.php';

// Create database connection
$pdo = create_pdo();
require_once __DIR__ . '/../includes/school-info.php';
$SCH = school_info($pdo);

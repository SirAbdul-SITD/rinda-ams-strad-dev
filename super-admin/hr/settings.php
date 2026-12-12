<?php
// Start or resume the session
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../../includes/session.php';
    secure_session_start();
}

// Load centralized config
require_once __DIR__ . '/../../includes/config.php';

// Check if user ID and email session variables are not set
if (!isset($_SESSION['user_id']) || !isset($_SESSION['email'])) {
    header("Location: login.html");
    exit();
}

// Create database connection
$pdo = create_pdo();
require_once __DIR__ . '/../../includes/school-info.php';
$SCH = school_info($pdo);

$school_name = 'Rinda Academy';
$school_address = '9022 Suspendisse Rd. High Wycombe 9022 Suspendisse Rd. High Wycombe';
$school_email = 'gha@stradafrica.com.ng';
$_SESSION['user'] = '1';

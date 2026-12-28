<?php
// Public (no login) DB bootstrap for the student portal.
// Credentials come from the project .env via includes/config.php.
require_once __DIR__ . '/../includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pdo = create_pdo();
require_once __DIR__ . '/../includes/school-info.php';
$SCH = school_info($pdo);

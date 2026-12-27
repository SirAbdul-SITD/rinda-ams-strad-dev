<?php
// Tomprint API Configuration
// Device details and working hours are set in HR > HR Settings (hr_settings table).
require_once __DIR__ . '/../settings.php'; // sign-in check and $pdo, also when this file is opened directly
require_once __DIR__ . '/../../includes/hr.php';
hr_ensure($pdo);
$tomprintSettings = hr_settings($pdo);
define('TOMPRINT_API_URL', rtrim((string) $tomprintSettings['tomprint_url'], '/'));
define('TOMPRINT_API_KEY', (string) $tomprintSettings['tomprint_key']);
define('TOMPRINT_DEVICE_ID', (string) $tomprintSettings['tomprint_device']);
define('WORK_START_TIME', $tomprintSettings['work_start'] . ':00');
define('LATE_THRESHOLD', $tomprintSettings['late_after'] . ':00'); // late after this time

// Database table for storing Tomprint logs
define('TOMPRINT_LOGS_TABLE', 'tomprint_logs');

// Create Tomprint logs table if not exists
function createTomprintLogsTable($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS " . TOMPRINT_LOGS_TABLE . " (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NOT NULL,
        log_time DATETIME NOT NULL,
        log_type ENUM('check_in', 'check_out') NOT NULL,
        device_id VARCHAR(50) NOT NULL,
        status ENUM('success', 'failed') NOT NULL,
        raw_data TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (staff_id) REFERENCES staffs(id)
    )";
    
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        error_log("Error creating Tomprint logs table: " . $e->getMessage());
    }
} 
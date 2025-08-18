<?php
// Start or resume the session
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Check if user ID and email session variables are not set
if (!isset($_SESSION['user_id']) || !isset($_SESSION['email'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    // Redirect to login page
    header("Location: ../login.php");
    exit();
} elseif ($_SESSION['admin_rights'] != 1) {
    // Unset all of the session variables
    header("Location: ../access-denied.php");
    exit();
}

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$database = "strad";

// Initialize settings array
$settings = [
    'school_name' => 'School Management System',
    'email' => 'info@school.edu',
    'phone' => '',
    'address' => '',
    'days_opened' => 'Monday - Friday',
    'curr_session' => date('Y') . '/' . (date('Y') + 1),
    'curr_term' => '1st Term',
    'term_id' => 1
];

try {
    // Create PDO instance
    $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    // Check if settings table exists, create if not
    $pdo->exec("CREATE TABLE IF NOT EXISTS `general_settings` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `school_name` varchar(255) NOT NULL,
        `email` varchar(255) NOT NULL,
        `phone` varchar(50) DEFAULT NULL,
        `address` text,
        `days_opened` varchar(100) DEFAULT NULL,
        `curr_session` varchar(20) NOT NULL,
        `curr_term` varchar(20) NOT NULL,
        `term_id` int(1) NOT NULL DEFAULT '1',
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Check if we have any settings
    $stmt = $pdo->query("SELECT * FROM `general_settings` LIMIT 1");
    $existing_settings = $stmt->fetch();

    if (!$existing_settings) {
        // Insert default settings
        $stmt = $pdo->prepare("INSERT INTO `general_settings` 
            (school_name, email, phone, address, days_opened, curr_session, curr_term, term_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $settings['school_name'],
            $settings['email'],
            $settings['phone'],
            $settings['address'],
            $settings['days_opened'],
            $settings['curr_session'],
            $settings['curr_term'],
            $settings['term_id']
        ]);
    } else {
        // Use existing settings
        $settings = array_merge($settings, $existing_settings);
    }

    // Set global variables for backward compatibility
    $school_name = $settings['school_name'];
    $school_email = $settings['email'];
    $school_phone = $settings['phone'];
    $school_address = $settings['address'];
    $days_opened = $settings['days_opened'];
    $curr_session = $settings['curr_session'];
    $term_name = $settings['curr_term'];
    $term = $settings['term_id'];

} catch (PDOException $e) {
    // Log the error but don't expose it to users
    error_log("Database Error: " . $e->getMessage());
    // You might want to show a user-friendly message or redirect to an error page
}

// Set user session variables
$user_id = $_SESSION['user_id'] ?? null;
$full_name = isset($_SESSION['first_name'], $_SESSION['last_name']) ? 
    $_SESSION['first_name'] . ' ' . $_SESSION['last_name'] : '';
$account_type = $_SESSION['account_type'] ?? '';
$gender = $_SESSION['gender'] ?? '';

// API Key for external services
$api_key = 'uR7zBKWFD1nyU63AWTvry6wNBFkJfRkCfz8LnuBf';

// Function to get a setting value
function get_setting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['value'] : $default;
    } catch (PDOException $e) {
        error_log("Error getting setting '$key': " . $e->getMessage());
        return $default;
    }
}

// Function to update a setting
function update_setting($key, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) 
                              ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        return $stmt->execute([$key, $value]);
    } catch (PDOException $e) {
        error_log("Error updating setting '$key': " . $e->getMessage());
        return false;
    }
}

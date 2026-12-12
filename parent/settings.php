<?php
// Authenticated bootstrap for parent dashboard pages.
// Credentials come from the project .env via includes/config.php.
require_once __DIR__ . '/../includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// One CSRF token per session, used by every form and AJAX handler.
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Redirect to the parent login if not signed in
// Signed in to THIS portal (sessions are shared between portals on one domain).
if (!isset($_SESSION['user_id']) || !isset($_SESSION['email']) || ($_SESSION['portal'] ?? '') !== 'parent') {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: ../login.php");
    exit();
}

$pdo = create_pdo();
require_once __DIR__ . '/../includes/school-info.php';
require_once __DIR__ . '/../includes/parent-notify.php';
$SCH = school_info($pdo);

$session = $curr_session = '';
$term = 0;
$term_name = $school_name = $school_email = $school_address = '';
$days_opened = 0;

try {
    $session_row = $pdo->query("SELECT * FROM `general_settings` LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($session_row) {
        $session        = $session_row['curr_session'];
        $curr_session   = $session_row['curr_session'];
        $term           = $session_row['term_id'];
        $term_name      = $session_row['curr_term'];
        $school_name    = $session_row['school_name'];
        $school_email   = $session_row['email'];
        $school_address = $session_row['address'];
        $days_opened    = $session_row['days_opened'];
    }
} catch (PDOException $e) {
    error_log('parent settings load failed: ' . $e->getMessage());
}

$admin_id = 39904194;

$user_id      = $_SESSION['user_id'];
$user_email   = $_SESSION['email'];
$user_phone   = $_SESSION['phone'] ?? '';
$full_name    = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));
$account_type = $_SESSION['account_type'] ?? '';
$photo        = $_SESSION['photo'] ?? '';

$api_key = $_ENV_CONFIG['PARENT_API_KEY'] ?? '';

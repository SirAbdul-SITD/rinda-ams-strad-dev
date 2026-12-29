<?php
// Load centralized config
require_once __DIR__ . '/../includes/config.php';

// Start or resume the session
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// "Stay logged in": the session is gone but this browser may still be signed in.
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_resume('admin');

// One CSRF token per session, used by every form and AJAX handler.
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check if user ID and email session variables are not set
// Signed in to THIS portal (sessions are shared between portals on one domain).
if (!isset($_SESSION['user_id']) || !isset($_SESSION['email']) || ($_SESSION['portal'] ?? '') !== 'admin') {
	// Pages go to sign-in and return here afterwards (query string kept); AJAX calls get a JSON 401.
	require_once __DIR__ . '/../includes/session-check.php';
	account_signin_required(__DIR__);
} elseif (($_SESSION['admin_rights'] ?? 0) != 1) {
	header("Location: ../access-denied.php");
	exit();
}

// Must choose a new password first (temporary password or email used as password)
if (!empty($_SESSION['must_change_password'])) {
	require_once __DIR__ . '/../includes/account-security.php';
	header('Location: ' . acct_prefix_to(__DIR__) . 'change-password.php');
	exit();
}

// Create database connection
$pdo = create_pdo();

// Disabled, or admin access removed, since signing in? Sign out now, not at the next sign-in.
require_once __DIR__ . '/../includes/session-check.php';
account_session_enforce($pdo, 'admin', (int) $_SESSION['user_id'], __DIR__);
require_once __DIR__ . '/../includes/activity-log.php';
activity_log_watch_posts('admin', $pdo);
// Back and refresh work on pages opened by a form, without "Confirm Form Resubmission".
require_once __DIR__ . '/../includes/page-return.php';
page_return_begin();
require_once __DIR__ . '/../includes/school-info.php';
$SCH = school_info($pdo);

// General Settings
$curr_session = '';
$session = '';
$term = 0;
$term_name = '';
$school_name = '';
$school_email = '';
$school_address = '';
$days_opened = 0;

try {
	$stmt_session = $pdo->query("SELECT * FROM general_settings LIMIT 1");
	$session_row = $stmt_session->fetch();

	if ($session_row) {
		$session = (string) ($session_row['curr_session'] ?? '');
		$curr_session = (string) ($session_row['curr_session'] ?? '');
		$term = (int) ($session_row['term_id'] ?? 0);
		$term_name = (string) ($session_row['curr_term'] ?? '');
		$school_name = (string) ($session_row['school_name'] ?? '');
		$school_email = (string) ($session_row['email'] ?? '');
		$school_address = (string) ($session_row['address'] ?? '');
		$days_opened = (int) ($session_row['days_opened'] ?? 0);
	} else {
		error_log("No general settings found in database");
	}
} catch (PDOException $e) {
	error_log("Error fetching general settings: " . $e->getMessage());
}

// Sessions List
$sessions = [];
try {
	$stmt = $pdo->query("SELECT session FROM sessions ORDER BY session DESC");
	while ($row = $stmt->fetch()) {
		if (isset($row['session'])) {
			$sessions[] = (string) $row['session'];
		}
	}
} catch (PDOException $e) {
	error_log('Error loading sessions: ' . $e->getMessage());
}

// User Vars for UI
$user_id = $_SESSION['user_id'] ?? 0;
$full_name = (isset($_SESSION['first_name'], $_SESSION['last_name']))
	? trim((string) $_SESSION['first_name'] . ' ' . (string) $_SESSION['last_name'])
	: 'Admin';
$account_type = (string) ($_SESSION['account_type'] ?? 'Admin');
$gender = (string) ($_SESSION['gender'] ?? 'Male');

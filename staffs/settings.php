<?php
declare(strict_types=1);

// Load centralized config
require_once __DIR__ . '/../includes/config.php';

// Start or resume the session safely
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// "Stay logged in": the session is gone but this browser may still be signed in.
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_resume('staff');

// One CSRF token per session, used by every form and AJAX handler.
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ---------- Auth Guard ----------
$user_id = $_SESSION['user_id'] ?? null;
$email = $_SESSION['email'] ?? null;

// Signed in to THIS portal (sessions are shared between portals on one domain).
if (!$user_id || !$email || ($_SESSION['portal'] ?? '') !== 'staff') {
	// Pages go to sign-in and return here afterwards (query string kept); AJAX calls get a JSON 401.
	require_once __DIR__ . '/../includes/session-check.php';
	account_signin_required(__DIR__);
}

$admin_rights = $_SESSION['admin_rights'] ?? 0;
if ($admin_rights !== 3) {
	header("Location: ../access-denied.php");
	exit();
}

// Must choose a new password first (temporary password or email used as password)
if (!empty($_SESSION['must_change_password'])) {
	require_once __DIR__ . '/../includes/account-security.php';
	header('Location: ' . acct_prefix_to(__DIR__) . 'change-password.php');
	exit();
}

// ---------- DB Connection ----------
$pdo = create_pdo();

// Disabled since signing in (HR > Staff status)? Sign out now, not at the next sign-in.
require_once __DIR__ . '/../includes/session-check.php';
account_session_enforce($pdo, 'staff', (int) $user_id, __DIR__);
require_once __DIR__ . '/../includes/activity-log.php';
activity_log_watch_posts('staffs', $pdo);
// Back and refresh work on pages opened by a form, without "Confirm Form Resubmission".
require_once __DIR__ . '/../includes/page-return.php';
page_return_begin();
require_once __DIR__ . '/../includes/school-info.php';
$SCH = school_info($pdo);

// ---------- General Settings ----------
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

// ---------- Sessions List ----------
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

// ---------- User Vars for UI ----------
$full_name = (isset($_SESSION['first_name'], $_SESSION['last_name']))
	? trim((string) $_SESSION['first_name'] . ' ' . (string) $_SESSION['last_name'])
	: 'Staff';

$account_type = (string) ($_SESSION['account_type'] ?? 'Staff');
$gender = (string) ($_SESSION['gender'] ?? 'Male');

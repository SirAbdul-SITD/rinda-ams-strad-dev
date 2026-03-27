<?php
declare(strict_types=1);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
// Start or resume the session safely
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// ---------- Auth Guard ----------
$user_id = $_SESSION['user_id'] ?? null;
$email = $_SESSION['email'] ?? null;

if (!$user_id || !$email) {
	// store only safe path (avoid weird redirect payloads)
	$_SESSION['redirect_url'] = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
	header("Location: ../login.php");
	exit();
}

$admin_rights = $_SESSION['admin_rights'] ?? 0;
if ($admin_rights !== 1) {
	header("Location: ../access-denied.php");
	exit();
}

// ---------- DB Connection ----------
$servername = "localhost";
$username = "root";
$password = "";
$database = "rinda";

try {
	$pdo = new PDO(
		"mysql:host={$servername};dbname={$database};charset=utf8mb4",
		$username,
		$password,
		[
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES => false,
		]
	);
} catch (PDOException $e) {
	error_log("Database Connection Error: " . $e->getMessage());
	http_response_code(500);
	exit("Server error. Please try again later.");
}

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
	// Make deterministic (adjust id/column name if different)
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
	: 'Super Admin';

$account_type = (string) ($_SESSION['account_type'] ?? 'Super Admin');
$gender = (string) ($_SESSION['gender'] ?? 'Male');

if (!function_exists('e')) {
	function e(string $value): string
	{
		return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
	}
}
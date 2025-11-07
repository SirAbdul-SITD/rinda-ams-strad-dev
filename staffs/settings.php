<?php
// // Start or resume the session
session_start();

ini_set('display_errors', 0);

// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);



// Check if user ID and email session variables are not set
if (!isset($_SESSION['user_id']) || !isset($_SESSION['email'])) {
	if (php_sapi_name() !== 'cli') {
		$_SESSION['redirect_url'] = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/staffs/curriculum/';
	// Redirect to login page
	header("Location: login.php");
	exit();
	} else {
		die("Not authenticated (CLI mode)");
	}
}





// $servername = "localhost";
// $username = "riidalms_gha_dev";
// $password = "=%6[qU$}GTD03-I3{N";
// $database = "riidalms_gha_dev";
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

try {
	$query_session = "SELECT * FROM `general_settings`";
	$stmt_session = $pdo->query($query_session);
	$session_row = $stmt_session->fetch(PDO::FETCH_ASSOC);
	
	if ($session_row) {
		$session = $session_row['curr_session'];
		$curr_session = $session_row['curr_session'];
		$term = $session_row['term_id'];
		$term_name = $session_row['curr_term'];
		$school_name = $session_row['school_name'];
		$school_email = $session_row['email'];
		$school_address = $session_row['address'];
		$days_opened = $session_row['days_opened'];
	} else {
		// Set default values if no settings found
		$session = '2024/2025';
		$curr_session = '2024/2025';
		$term = 1;
		$term_name = 'First Term';
		$school_name = 'Rinda AMS';
		$school_email = 'info@rindaams.com';
		$school_address = 'School Address';
		$days_opened = 0;
	}
} catch (PDOException $e) {
	error_log("Error fetching general settings: " . $e->getMessage());
	// Set default values if query fails
	$session = '2024/2025';
	$curr_session = '2024/2025';
	$term = 1;
	$term_name = 'First Term';
	$school_name = 'Rinda AMS';
	$school_email = 'info@rindaams.com';
	$school_address = 'School Address';
	$days_opened = 0;
}


$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
$account_type = $_SESSION['account_type'];
$gender = $_SESSION['gender'];

$api_key = 'uR7zBKWFD1nyU63AWTvry6wNBFkJfRkCfz8LnuBf';

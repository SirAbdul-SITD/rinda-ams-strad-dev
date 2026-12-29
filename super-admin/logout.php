<?php
// Start the session
require_once __DIR__ . '/../includes/session.php';
secure_session_start();
require_once __DIR__ . '/../includes/push.php';

// Unset all of the session variables
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie.
// Note: This will destroy the session, and not just the session data!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session.
session_destroy();
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_forget(); // "Stay logged in" ends on this device
push_forget_this_phone(); // this phone stops getting their notices

// Redirect to login page
header("Location: login.php");
exit;
?>

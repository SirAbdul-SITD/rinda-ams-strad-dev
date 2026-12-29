<?php
// Start the session
require_once __DIR__ . '/../includes/session.php';
secure_session_start();

// Unset all of the session variables
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie.
// Note: This will destroy the session, and not just the session data!
if (ini_get("session.use_cookies")) {
  $params = session_get_cookie_params();
  setcookie(
    session_name(),
    '',
    time() - 42000,
    $params["path"],
    $params["domain"],
    $params["secure"],
    $params["httponly"]
  );
}

// Finally, destroy the session.
session_destroy();
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_forget();

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <link rel="icon" href="<?php require_once __DIR__ . '/../includes/school-logo.php'; echo school_logo_src('assets/images/logo.jpg'); ?>">
  <title>Access denied</title>
  <link rel="stylesheet" href="css/feather.css">
  <link rel="stylesheet" href="css/app-light.css">
  <script>try { document.documentElement.setAttribute('data-theme', localStorage.getItem('mode') === 'dark' ? 'dark' : 'light'); } catch (e) {}</script>
  <link rel="stylesheet" href="ui/rinda.css">
</head>

<body>
  <main class="empty" style="min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;max-width:30rem;margin:0 auto;padding:1.5rem">
    <span class="empty-ico"><i class="fe fe-lock" aria-hidden="true"></i></span>
    <h1 class="h3">This account can't use this portal</h1>
    <p>You have been signed out. If you think you should have access, please ask the school administrator. Teachers sign in on the staff portal, and admins on the admin portal.</p>
    <a href="login.php" class="btn btn-secondary">Back to sign in</a>
  </main>
</body>

</html>

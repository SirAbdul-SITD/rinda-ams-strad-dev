<?php
// Authenticated bootstrap for parent dashboard pages.
// Credentials come from the project .env via includes/config.php.
require_once __DIR__ . '/../includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// "Stay logged in": the session is gone but this browser may still be signed in.
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_resume('parent');

// One CSRF token per session, used by every form and AJAX handler.
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Redirect to the parent login if not signed in
// Signed in to THIS portal (sessions are shared between portals on one domain).
if (!isset($_SESSION['user_id']) || !isset($_SESSION['email']) || ($_SESSION['portal'] ?? '') !== 'parent') {
    // Pages go to sign-in and return here afterwards (query string kept); AJAX calls get a JSON 401.
    require_once __DIR__ . '/../includes/session-check.php';
    account_signin_required(__DIR__);
}

$pdo = create_pdo();
// Account disabled (or removed) since signing in? Sign out now, not at the next sign-in.
require_once __DIR__ . '/../includes/session-check.php';
account_session_enforce($pdo, 'parent', (int) $_SESSION['user_id'], __DIR__);
// Signed in with the phone number the school set as the first password (parent/validate_login.php):
// every page leads to "choose your own password" until that is done.
if (!empty($_SESSION['parent_must_change_password'])) {
    $toChangePassword = account_portal_prefix(__DIR__) . 'change-password.php';
    if (account_request_is_ajax()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Please choose your own password first.', 'redirect_url' => $toChangePassword]);
        exit;
    }
    header('Location: ' . $toChangePassword);
    exit;
}
// Back and refresh work on pages opened by a form, without "Confirm Form Resubmission".
require_once __DIR__ . '/../includes/page-return.php';
page_return_begin();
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
// The office or the parent may have changed these since signing in, also on another device (the link in the email that changes the address).
try {
    $me = $pdo->prepare('SELECT email, phoneNumber FROM parents WHERE id = ?');
    $me->execute([(int) $_SESSION['user_id']]);
    if ($me = $me->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['email'] = (string) $me['email'];
        $_SESSION['phone'] = (string) $me['phoneNumber'];
    }
} catch (PDOException $e) {
    error_log('parent settings contact: ' . $e->getMessage());
}
unset($me);
$user_email   = $_SESSION['email'];
$user_phone   = $_SESSION['phone'] ?? '';
$full_name    = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));
$account_type = $_SESSION['account_type'] ?? '';
$photo        = $_SESSION['photo'] ?? '';

$api_key = $_ENV_CONFIG['PARENT_API_KEY'] ?? '';

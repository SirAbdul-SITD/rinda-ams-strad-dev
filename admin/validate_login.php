<?php
declare(strict_types=1);

require('db.php');
require_once __DIR__ . '/../includes/activity-log.php';
activity_log_watch_login('admin');

// Security headers
header('Content-Type: application/json; charset=utf-8');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

function respond(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Invalid request.'], 405);
}

// Session hardening
$isHttps = secure_session_is_https();

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', $isHttps ? '1' : '0');
    session_start();
}

// The sign-in page sends its form token; a post from another website does not have it.
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

// Basic rate limiting (session-based)
if (!isset($_SESSION['admin_login_attempts'], $_SESSION['admin_login_time'])) {
    $_SESSION['admin_login_attempts'] = 0;
    $_SESSION['admin_login_time'] = time();
} elseif (time() - (int) $_SESSION['admin_login_time'] > 600) {
    $_SESSION['admin_login_attempts'] = 0;
    $_SESSION['admin_login_time'] = time();
}

if ((int) $_SESSION['admin_login_attempts'] >= 10) {
    respond(['success' => false, 'message' => 'Too many attempts. Please try again later.'], 429);
}

// Inputs
$email    = isset($_POST['email']) ? mb_strtolower(trim((string) $_POST['email'])) : '';
$password = isset($_POST['password']) ? (string) $_POST['password'] : '';
$rememberMe = (int) ($_POST['remember_me'] ?? 0) === 1;

if ($email === '' || $password === '') {
    $_SESSION['admin_login_attempts']++;
    respond(['success' => false, 'message' => 'Please provide both email and password.'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['admin_login_attempts']++;
    respond(['success' => false, 'message' => 'Incorrect email or password.'], 401);
}


// Server-side limit on wrong passwords (per account and per IP address), see includes/login-guard.php
require_once __DIR__ . '/../includes/login-guard.php';
$guardWait = login_guard_wait('staff', $email);
if ($guardWait > 0) {
    respond(['success' => false, 'message' => login_guard_message($guardWait)], 429);
}

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        respond(['success' => false, 'message' => 'Server configuration error.'], 500);
    }

    $stmt = $pdo->prepare("SELECT * FROM staffs WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Generic message to prevent account enumeration
    if (!$user || !isset($user['password']) || !password_verify($password, (string) $user['password'])) {
        login_guard_fail('staff', $email);
        $_SESSION['admin_login_attempts']++;
        respond(['success' => false, 'message' => 'Incorrect email or password.'], 401);
    }

    // Check admin rights BEFORE writing session
    if ((int) ($user['status'] ?? 0) !== 1) {
        $_SESSION['admin_login_attempts']++;
        respond(['success' => false, 'message' => 'Your account is disabled. Please contact the school administrator.'], 403);
    }
    $adminRights = (int) ($user['admin'] ?? 0);
    if ($adminRights !== 1) {
        $_SESSION['admin_login_attempts']++;
        respond(['success' => false, 'message' => 'Access Denied.', 'redirect_url' => 'access-denied.php'], 403);
    }

    // Successful login: regenerate session ID to prevent fixation
    session_regenerate_id(true);
    login_guard_clear('staff', $email);
    if (!demo_email($email)) app_remember_host(); // a real address of this school (used for password-reset links)

    // "Stay logged in": keep the session cookie for 7 days instead of until the browser closes.
    if ($rememberMe) {
        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + 60 * 60 * 24 * 7,
            'path' => $params['path'] ?? '/',
            'domain' => $params['domain'] ?? '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    // Reset throttle
    $_SESSION['admin_login_attempts'] = 0;
    $_SESSION['admin_login_time'] = time();

    // Store session
    $_SESSION['portal']       = 'admin'; // which portal this session is for
    $_SESSION['user_id']      = (int) $user['id'];
    // Lets a later password change sign this session out (includes/session-check.php).
    require_once __DIR__ . '/../includes/session-check.php';
    account_password_mark((string) ($user['password'] ?? ''));
    $_SESSION['email']        = (string) $user['email'];
    $_SESSION['first_name']   = (string) ($user['first_name'] ?? '');
    $_SESSION['last_name']    = (string) ($user['last_name'] ?? '');
    $_SESSION['account_type'] = (string) ($user['type'] ?? '');
    $_SESSION['gender']       = (string) ($user['gender'] ?? '');
    $_SESSION['admin_rights'] = $adminRights;
    // Temporary password, or still signing in with their email address: choose a new one first.
    require_once __DIR__ . '/../includes/account-security.php';
    if (staff_needs_new_password($user, $password)) {
        $_SESSION['must_change_password'] = 1;
    } else {
        unset($_SESSION['must_change_password']);
    }

    // Redirect
    if (isset($_SESSION['redirect_url']) && is_string($_SESSION['redirect_url'])) {
        $redirect_url = $_SESSION['redirect_url'];
        unset($_SESSION['redirect_url']);
        // Only a page of this portal (no other website, no header tricks)
        if (str_contains($redirect_url, '://') || str_starts_with($redirect_url, '//')
            || str_contains($redirect_url, '\\') || preg_match('/[\r\n]/', $redirect_url)
            || !account_return_is_here($redirect_url)) { // kept while at another portal's sign-in
            $redirect_url = 'academics/';
        }
    } else {
        $redirect_url = 'academics/';
    }

    if (!empty($_SESSION['must_change_password'])) {
        $_SESSION['after_password_change'] = $redirect_url;
        $redirect_url = 'change-password.php';
    }

    respond(['success' => true, 'message' => 'Login successful.', 'redirect_url' => $redirect_url], 200);

} catch (Throwable $e) {
    error_log('Admin login error: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'An error occurred. Please try again.'], 500);
}

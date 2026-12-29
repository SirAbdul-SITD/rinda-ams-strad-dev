<?php
declare(strict_types=1);

require('db.php');
require_once __DIR__ . '/../includes/activity-log.php';
activity_log_watch_login('super-admin');

// ---- Security headers ----
header('Content-Type: application/json; charset=utf-8');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// Helper for consistent responses
function respond(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond([
        'success' => false,
        'message' => 'Invalid request.'
    ], 405);
}

// ---- Session hardening ----
$isHttps = secure_session_is_https();

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', $isHttps ? '1' : '0'); // only secure on HTTPS

    session_start();
}

// ---- CSRF verification ----
$csrf = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrf) || $csrf === '' ||
    empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrf)
) {
    respond([
        'success' => false,
        'message' => 'Invalid session. Please refresh and try again.'
    ], 419);
}

// ---- Basic throttle (session-based) ----
if (!isset($_SESSION['login_attempts'], $_SESSION['login_attempts_time'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_attempts_time'] = time();
} else {
    if (time() - (int) $_SESSION['login_attempts_time'] > 600) { // 10 minutes
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_attempts_time'] = time();
    }
}

if ((int) $_SESSION['login_attempts'] >= 10) {
    respond([
        'success' => false,
        'message' => 'Too many attempts. Please try again later.'
    ], 429);
}

// ---- Inputs ----
$email = isset($_POST['email']) ? trim((string) $_POST['email']) : '';
$password = isset($_POST['password']) ? (string) $_POST['password'] : '';
$rememberMe = isset($_POST['remember_me']) ? (int) $_POST['remember_me'] : 0;

if ($email === '' || $password === '') {
    $_SESSION['login_attempts']++;
    respond([
        'success' => false,
        'message' => 'Please provide both email and password.'
    ], 400);
}

$emailNormalized = mb_strtolower($email);

if (!filter_var($emailNormalized, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['login_attempts']++;
    respond([
        'success' => false,
        'message' => 'Incorrect email or password.'
    ], 401);
}

// ---- Helper: allow only internal redirects ----
function sanitize_redirect_url(string $url, string $default = 'administration/'): string
{
    $url = trim($url);

    // Allow only relative paths (no scheme, no //, no backslashes)
    if ($url === '' || str_contains($url, '://') || str_starts_with($url, '//') || str_contains($url, '\\')) {
        return $default;
    }

    // Must start with a safe relative prefix (optional rule; adjust if needed)
    // If you want to allow any relative path, remove this if-block.
    // if (!str_starts_with($url, 'administration/') && !str_starts_with($url, 'academics/')) {
    //     return $default;
    // }

    // Prevent header injection
    $url = str_replace(["\r", "\n"], '', $url);

    return $url;
}


// Server-side limit on wrong passwords (per account and per IP address), see includes/login-guard.php
require_once __DIR__ . '/../includes/login-guard.php';
$guardWait = login_guard_wait('super-admin', $emailNormalized);
if ($guardWait > 0) {
    respond(['success' => false, 'message' => login_guard_message($guardWait)], 429);
}

try {
    // Match the actual super_admin schema (no `privilege` column)
    $query = "
        SELECT id, email, password, first_name, last_name, type, status
        FROM super_admin
        WHERE email = :email
        LIMIT 1
    ";

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        respond([
            'success' => false,
            'message' => 'Server configuration error.'
        ], 500);
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute([':email' => $emailNormalized]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Generic message to avoid account enumeration
    if (!$user || !isset($user['password']) || !password_verify($password, (string) $user['password'])) {
        login_guard_fail('super-admin', $emailNormalized);
        $_SESSION['login_attempts']++;
        respond([
            'success' => false,
            'message' => 'Incorrect email or password.'
        ], 401);
    }

    // Access check: account must be active
    $status = (int) ($user['status'] ?? 0);
    if ($status !== 1) {
        $_SESSION['login_attempts']++;
        respond([
            'success' => false,
            'message' => 'Your account is disabled. Please contact the main school account.'
        ], 403);
    }

    $adminRights = 1; // All active super_admin rows have full rights

    // Successful login: regenerate session ID
    session_regenerate_id(true);
    login_guard_clear('super-admin', $emailNormalized);
    if (!demo_email($emailNormalized)) app_remember_host(); // a real address of this school (used for password-reset links)

    // Optional: remember-me (simple approach)
    // NOTE: "Real" remember-me should be a persistent token stored hashed in DB.
    // This just extends session cookie lifetime if user checks remember me.
    if ($rememberMe === 1) {
        // Extend session cookie to 7 days (adjust)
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

    // Reset throttle on success
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_attempts_time'] = time();

    // Store session data
    $_SESSION['portal'] = 'super-admin'; // which portal this session is for
    $_SESSION['user_id'] = (int) $user['id'];
    // Lets a later password change sign this session out (includes/session-check.php).
    require_once __DIR__ . '/../includes/session-check.php';
    account_password_mark((string) ($user['password'] ?? ''));
    $_SESSION['email'] = (string) $user['email'];
    $_SESSION['first_name'] = (string) ($user['first_name'] ?? '');
    $_SESSION['last_name'] = (string) ($user['last_name'] ?? '');
    $_SESSION['account_type'] = (string) ($user['type'] ?? '');
    $_SESSION['gender'] = (string) ($user['gender'] ?? '');
    $_SESSION['admin_rights'] = $adminRights;

    // Redirect logic (sanitized)
    if (isset($_SESSION['redirect_url']) && is_string($_SESSION['redirect_url'])) {
        $redirect_url = sanitize_redirect_url($_SESSION['redirect_url'], 'administration/');
        unset($_SESSION['redirect_url']);
        if (!account_return_is_here($redirect_url)) { // kept while at another portal's sign-in
            $redirect_url = 'administration/';
        }
    } else {
        $redirect_url = 'administration/';
    }

    require_once __DIR__ . '/../includes/bursar.php';
    if (bursar_type((string) ($user['type'] ?? ''))) { // a page kept from someone else's sign-in may not be theirs
        $portalFolder = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
        $wanted = strncmp($redirect_url, $portalFolder, strlen($portalFolder)) === 0 ? substr($redirect_url, strlen($portalFolder)) : $redirect_url;
        $redirect_url = bursar_may($wanted) ? $redirect_url : 'administration/';
    }

    respond([
        'success' => true,
        'message' => 'Login successful.',
        'redirect_url' => $redirect_url
    ], 200);

} catch (Throwable $e) {
    error_log('super-admin/validate_login.php: ' . $e->getMessage());
    respond([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ], 500);
}

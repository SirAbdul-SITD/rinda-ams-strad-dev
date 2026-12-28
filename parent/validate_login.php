<?php
declare(strict_types=1);

require('db.php');
require_once __DIR__ . '/../includes/activity-log.php';
require_once __DIR__ . '/../includes/login-guard.php';
activity_log_watch_login('parent');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Invalid request.'], 405);
}

// The sign-in page sends its form token; a post from another website does not have it.
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    respond(['success' => false, 'message' => 'Please provide both email and password.'], 400);
}

$wait = login_guard_wait('parent', $email);
if ($wait > 0) {
    respond(['success' => false, 'message' => login_guard_message($wait)], 429);
}

try {
    $stmt = $pdo->prepare('SELECT * FROM parents WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, (string) ($user['password'] ?? ''))) {
        login_guard_fail('parent', $email);
        respond(['success' => false, 'message' => 'Incorrect email or password.'], 401);
    }

    // Disabled parent accounts may not sign in (same rule as the other portals; an empty status counts as active).
    if ((int) ($user['status'] ?? 1) !== 1) {
        respond(['success' => false, 'message' => 'Your account is disabled. Please contact the school.'], 403);
    }

    // New session id on sign-in, so an id planted before login is useless.
    session_regenerate_id(true);
    login_guard_clear('parent', $email);

    // "Stay logged in": keep the session cookie for 7 days instead of until the browser closes.
    if ((int) ($_POST['remember_me'] ?? 0) === 1) {
        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + 60 * 60 * 24 * 7,
            'path' => $params['path'] ?? '/',
            'domain' => $params['domain'] ?? '',
            'secure' => secure_session_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    $_SESSION['portal'] = 'parent'; // which portal this session is for
    $_SESSION['user_id'] = $user['id'];
    // Lets a later password change sign this session out (includes/session-check.php).
    require_once __DIR__ . '/../includes/session-check.php';
    account_password_mark((string) ($user['password'] ?? ''));
    $_SESSION['email'] = (string) $user['email'];
    $_SESSION['first_name'] = $user['firstName'];
    $_SESSION['last_name'] = $user['lastName'];
    $_SESSION['account_type'] = 'Parent';
    $_SESSION['photo'] = $user['photo'];
    $_SESSION['phone'] = $user['phoneNumber'] ?? '';
    $_SESSION['login_success'] = true;

    // Only a page of this portal (no other website) after signing in.
    $redirect = 'dashboard/';
    if (isset($_SESSION['redirect_url']) && is_string($_SESSION['redirect_url'])) {
        $r = str_replace(["\r", "\n"], '', trim($_SESSION['redirect_url']));
        if ($r !== '' && strpos($r, '://') === false && strpos($r, '//') !== 0 && strpos($r, '\\') === false
            && account_return_is_here($r)) { // not an address kept while at another portal's sign-in
            $redirect = $r;
        }
        unset($_SESSION['redirect_url']);
    }

    // Accounts the school makes for parents start with the phone number as the password.
    // Signing in with it works, but the parent chooses a private password before using the
    // portal: parent/settings.php sends every page to change-password.php until then.
    require_once __DIR__ . '/../includes/account-security.php';
    if (parent_needs_new_password($user, $password)) {
        $_SESSION['parent_must_change_password'] = 1;
        $_SESSION['parent_after_password_change'] = $redirect;
        $redirect = 'change-password.php';
    } else {
        unset($_SESSION['parent_must_change_password'], $_SESSION['parent_after_password_change']);
    }

    respond(['success' => true, 'message' => 'Login successful.', 'redirect_url' => $redirect]);
} catch (Throwable $e) {
    error_log('parent/validate_login.php: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'An error occurred. Please try again.'], 500);
}

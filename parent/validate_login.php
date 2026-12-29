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

// The shared sign-in form calls its first box "email"; parents may type their phone number there.
$name = is_string($_POST['email'] ?? null) ? mb_substr(mb_strtolower(trim($_POST['email'])), 0, 255) : '';
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

if ($name === '' || $password === '') {
    respond(['success' => false, 'message' => 'Please type your email or phone number, and your password.'], 400);
}

try {
    require_once __DIR__ . '/../includes/parent-signin.php';
    $found = parent_signin($pdo, $name, $password);
    if (!isset($found['user'])) {
        respond(['success' => false, 'message' => $found['message']], $found['status']);
    }
    $user = $found['user'];

    // New session id on sign-in, so an id planted before login is useless.
    session_regenerate_id(true);
    require_once __DIR__ . '/../includes/portal-session.php';
    require_once __DIR__ . '/../includes/stay-signed-in.php';
    portal_session_parent($user, $found['change']);
    $_SESSION['login_success'] = true;
    stay_start($pdo, (int) ($_POST['remember_me'] ?? 0) === 1, $found['change']); // "Stay logged in": 7 days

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

    // The phone number as the password, or a temporary one from a sign-in slip: the parent chooses a private
    // password before using the portal (parent/settings.php sends every page to change-password.php until then).
    if ($found['change'] > 0) {
        $_SESSION['parent_after_password_change'] = $redirect;
        $redirect = 'change-password.php';
    }

    respond(['success' => true, 'message' => 'Login successful.', 'redirect_url' => $redirect]);
} catch (Throwable $e) {
    error_log('parent/validate_login.php: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'An error occurred. Please try again.'], 500);
}

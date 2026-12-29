<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require_once __DIR__ . '/../includes/activity-log.php';
require_once __DIR__ . '/../includes/login-guard.php';
require_once __DIR__ . '/../includes/student-portal.php';
require_once __DIR__ . '/../includes/session-check.php';
activity_log_watch_login('student');

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Invalid request.'], 405);
}
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || !is_string($_SESSION['csrf_token'] ?? null) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}
$number = is_string($_POST['email'] ?? null) ? mb_substr(trim($_POST['email']), 0, 40) : ''; // the shared sign-in form calls its first box "email"
$pin = is_string($_POST['password'] ?? null) ? trim($_POST['password']) : '';
if ($number === '' || $pin === '') {
    respond(['success' => false, 'message' => 'Please enter your admission number and your PIN.'], 400);
}
$key = sp_admission_key($number);
if (($wait = login_guard_wait('student', $key)) > 0) {
    respond(['success' => false, 'message' => login_guard_message($wait, 'or ask your parent or teacher for a new PIN')], 429);
}

try {
    if (!sp_ready($pdo)) {
        respond(['success' => false, 'message' => 'The student portal is not open at the moment. Please ask your school.'], 403);
    }
    $row = strlen($pin) <= 20 ? sp_find($pdo, $number, $pin) : null;
    if (!$row) {
        login_guard_fail('student', $key);
        respond(['success' => false, 'message' => 'Incorrect admission number or PIN.'], 401);
    }
    if (($why = sp_refusal($pdo, $row)) !== '') {
        respond(['success' => false, 'message' => $why], 403);
    }
    login_guard_clear('student', $key);

    // Only a page of this portal after signing in.
    $redirect = 'dashboard/';
    $r = is_string($_SESSION['redirect_url'] ?? null) ? str_replace(["\r", "\n"], '', trim($_SESSION['redirect_url'])) : '';
    if ($r !== '' && strpos($r, '://') === false && strpos($r, '//') !== 0 && strpos($r, '\\') === false && account_return_is_here($r)) {
        $redirect = $r;
    }

    // A new session with nothing left from whoever used this browser before (school computers are shared).
    session_regenerate_id(true);
    $_SESSION = ['csrf_token' => bin2hex(random_bytes(32))];
    require_once __DIR__ . '/../includes/portal-session.php';
    require_once __DIR__ . '/../includes/stay-signed-in.php';
    $stay = (int) ($_POST['remember_me'] ?? 0) === 1;
    portal_session_student($row, $stay, date('Y-m-d H:i:s'), (string) $row['last_login']);
    stay_start($pdo, $stay); // "Stay logged in": 7 days
    $pdo->prepare('UPDATE student_accounts SET last_login = ? WHERE student_id = ?')->execute([$_SESSION['student_login'], (int) $row['id']]);

    if (!empty($row['must_change'])) {
        $_SESSION['student_after_pin'] = $redirect;
        $redirect = 'change-pin.php';
    }
    respond(['success' => true, 'message' => 'Welcome!', 'redirect_url' => $redirect]);
} catch (Throwable $e) {
    error_log('student/validate_login.php: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'An error occurred. Please try again.'], 500);
}

<?php
// Parent portal > Create an account (from register.php). Public: anyone can
// create a parent account, which on its own shows no children until the
// school links them. Replies in JSON.
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
secure_session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function reg_reply(bool $ok, string $message, ?int $step = null, int $status = 200): void
{
    http_response_code($status);
    echo json_encode(['success' => $ok, 'message' => $message] + ($step !== null ? ['step' => $step] : []));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reg_reply(false, 'Nothing was sent.', null, 405);
}
$token = (string) ($_POST['csrf_token'] ?? '');
if ($token === '' || empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
    reg_reply(false, 'Your session expired. Reload the page and try again.', null, 419);
}
// A small guard against scripted sign-ups from one browser.
$_SESSION['reg_tries'] = array_values(array_filter((array) ($_SESSION['reg_tries'] ?? []), fn($t) => $t > time() - 3600));
if (count($_SESSION['reg_tries']) >= 10) {
    reg_reply(false, 'Too many attempts. Please wait a while and try again.', null, 429);
}
$_SESSION['reg_tries'][] = time();

$in = static fn(string $k, int $max) => mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max);
$v = [
    'role' => $in('role', 20),
    'firstName' => $in('firstName', 100),
    'lastName' => $in('lastName', 100),
    'number' => $in('number', 30),
    'email' => mb_strtolower($in('email', 255)),
    'address' => $in('address', 500),
    'state' => $in('state', 100),
    'state_of_origin' => $in('state_of_origin', 100),
    'occupation' => $in('occupation', 255),
    'office_address' => $in('office_address', 500),
    'ps' => $in('ps', 500),
];
$password = (string) ($_POST['password'] ?? '');

// field => [label, step on the form]
$required = [
    'role' => ['whether you are the father, mother or guardian', 0], 'firstName' => ['first name', 0], 'lastName' => ['last name', 0],
    'number' => ['phone number', 0], 'email' => ['email address', 0], 'address' => ['home address', 1], 'state' => ['state you live in', 1],
    'state_of_origin' => ['state of origin', 1], 'occupation' => ['occupation', 1], 'office_address' => ['office address', 1],
];
foreach ($required as $k => [$label, $step]) {
    if ($v[$k] === '') {
        reg_reply(false, 'Please fill in: ' . $label . '.', $step, 422);
    }
}
if (!in_array($v['role'], ['Father', 'Mother', 'Guardian'], true)) {
    reg_reply(false, 'Choose whether you are the father, mother or guardian.', 0, 422);
}
if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
    reg_reply(false, 'Please enter a valid email address.', 0, 422);
}
if (strlen(preg_replace('/\D/', '', $v['number'])) < 7) {
    reg_reply(false, 'Please enter a valid phone number.', 0, 422);
}
if (strlen($password) < 8 || strlen($password) > 128) {
    reg_reply(false, 'Your password needs at least 8 characters.', 2, 422);
}
if ($password !== (string) ($_POST['confirm_password'] ?? '')) {
    reg_reply(false, 'The two passwords are not the same.', 2, 422);
}

try {
    $pdo = create_pdo();
    $st = $pdo->prepare('SELECT COUNT(*) FROM parents WHERE LOWER(email) = ?');
    $st->execute([$v['email']]);
    if ((int) $st->fetchColumn() > 0) {
        reg_reply(false, 'There is already an account with this email. Please sign in, or use "Forgot password?" on the sign-in page.', 0, 409);
    }
    $pdo->prepare('INSERT INTO parents (firstName, lastName, email, phoneNumber, address, state, state_of_origin, occupation, role, office_address, ps, password)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$v['firstName'], $v['lastName'], $v['email'], $v['number'], $v['address'], $v['state'], $v['state_of_origin'],
            $v['occupation'], $v['role'], $v['office_address'], $v['ps'] !== '' ? $v['ps'] : null, password_hash($password, PASSWORD_DEFAULT)]);
    reg_reply(true, 'Your account is ready. Taking you to sign in…');
} catch (Throwable $e) {
    error_log('parent register: ' . $e->getMessage());
    reg_reply(false, 'We could not create your account right now. Please try again.', null, 500);
}

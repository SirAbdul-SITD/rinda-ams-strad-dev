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

if (demo_site()) create_pdo(); // no new accounts on the public demo website

const REG_IP_MAX = 60;      // accounts made (or "already registered" answers) per internet connection ...
const REG_IP_WINDOW = 3600; // ... in this many seconds

/**
 * Count kept on the server per internet connection, in the same private folder as the sign-in
 * guard. The count in the session (below) belongs to the visitor, so a script that starts a new
 * session for every request never reached it. $add = false only asks. True = over the limit.
 * If the folder cannot be written the count is skipped (people can still register).
 */
function reg_ip_over_limit(bool $add): bool
{
    $key = 'i' . hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    return (bool) app_private_update('register-guard.json', static function (array $d) use ($key, $add) {
        $now = time();
        foreach ($d as $k => $e) { // forget old entries
            if (($e['start'] ?? 0) < $now - REG_IP_WINDOW) {
                unset($d[$k]);
            }
        }
        $e = $d[$key] ?? ['n' => 0, 'start' => $now];
        $over = $e['n'] >= REG_IP_MAX;
        if ($add && !$over) {
            $e['n']++;
            $d[$key] = $e;
        }
        return [$d, $over];
    });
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
// The same guard for scripts that start a new session every time (see reg_ip_over_limit).
require_once __DIR__ . '/../includes/login-guard.php';
if (reg_ip_over_limit(false)) {
    reg_reply(false, 'Too many new accounts from this internet connection in the last hour. Please try again later, or ask the school office to add you.', null, 429);
}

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
// The child, when the parent typed one (includes/parent-requests.php). An older page sends nothing.
require_once __DIR__ . '/../includes/parent-requests.php';
$child = null;
if ($in('child_name', 200) !== '' || $in('admission_no', 200) !== '') {
    [$child, $wrong] = parent_request_input($in('child_name', 200), $in('admission_no', 200), $v['role']);
    if ($wrong !== '') {
        reg_reply(false, $wrong, 2, 422);
    }
}
// The same rule as "Forgot password?" and "Change password".
require_once __DIR__ . '/../includes/account-security.php';
$weak = strlen($password) > 128 ? 'That password is too long.' : acct_password_problem($password, (string) ($_POST['confirm_password'] ?? ''), $v['email']);
if ($weak !== null) {
    reg_reply(false, $weak, array_key_exists('child_name', $_POST) ? 3 : 2, 422);
}

try {
    $pdo = create_pdo();
    if (!parent_contact_lock($pdo)) { // one at a time, so that two never get the same email address; free again when this page ends
        reg_reply(false, 'The school is saving another account at this moment. Please press the button again.', null, 503);
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM parents WHERE LOWER(email) = ?');
    $st->execute([$v['email']]);
    if ((int) $st->fetchColumn() > 0) {
        reg_ip_over_limit(true);
        reg_reply(false, 'There is already an account with this email. Please sign in, or use "Forgot password?" on the sign-in page.', 0, 409);
    }
    if (parent_email_given_up($pdo, $v['email'])) { // it opened applications of another parent: the office decides
        reg_ip_over_limit(true);
        reg_reply(false, 'This email address was used by another parent account before. Please use another one, or ask the school office to open your account.', 0, 409);
    }
    $pdo->prepare('INSERT INTO parents (firstName, lastName, email, phoneNumber, address, state, state_of_origin, occupation, role, office_address, ps, password)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$v['firstName'], $v['lastName'], $v['email'], $v['number'], $v['address'], $v['state'], $v['state_of_origin'],
            $v['occupation'], $v['role'], $v['office_address'], $v['ps'] !== '' ? $v['ps'] : null, password_hash($password, PASSWORD_DEFAULT)]);
    $parentId = (int) $pdo->lastInsertId();
    parent_contact_lock($pdo, false);
    reg_ip_over_limit(true);
    if ($child && parent_requests_on($pdo) && parent_request_make($pdo, $parentId, $v['firstName'] . ' ' . $v['lastName'], $child)[0]) {
        reg_reply(true, 'Your account is ready. The school checks your child and links them. Taking you to sign in…'); // the office heard of the request
    }
    try {
        // Useless until the school links a child, so the office hears of it: one line, however many sign up.
        require_once __DIR__ . '/../includes/notices.php';
        $n = (int) $pdo->query('SELECT COUNT(*) FROM parents p WHERE COALESCE(p.status, 1) = 1 AND NOT EXISTS (SELECT 1 FROM parent_student ps WHERE ps.parent_id = p.id AND ps.status = 1)')->fetchColumn();
        $say = [$v['firstName'] . ' ' . $v['lastName'] . ' signed up and needs a child linked.' . ($n > 1 ? ' ' . $n . ' parent accounts have no child yet.' : ''), 'A parent signed up and needs a child linked.'];
        notice_owners($pdo, 'parent_new', 'New parent account', $say, 'academics/parents.php', 'new');
        notice($pdo, 'parent_new', 'staff', notice_admins($pdo), 'New parent account', $say, ['admin' => 'academics/parents.php'], 'new');
    } catch (Throwable $e) {
        error_log('parent register notice: ' . $e->getMessage());
    }
    reg_reply(true, 'Your account is ready. Taking you to sign in…');
} catch (Throwable $e) {
    error_log('parent register: ' . $e->getMessage());
    reg_reply(false, 'We could not create your account right now. Please try again.', null, 500);
}

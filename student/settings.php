<?php
// Authenticated bootstrap for the student portal. Every page and script under student/ that needs a sign-in loads this first.
// $user_id is the student's own id: pages must use it (never an id from the address or a form) for everything they show or save.
require_once __DIR__ . '/../includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// "Stay logged in": the session is gone but this browser may still be signed in.
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_resume('student');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Signed in to THIS portal (sessions are shared between portals on one domain).
if (!isset($_SESSION['user_id']) || ($_SESSION['portal'] ?? '') !== 'student') {
    require_once __DIR__ . '/../includes/session-check.php';
    account_signin_required(__DIR__);
}

$pdo = create_pdo();
require_once __DIR__ . '/../includes/student-portal.php';
require_once __DIR__ . '/../includes/session-check.php';
// The portal or the class switched off, the student left, or the PIN replaced since signing in: out at the next page.
account_session_enforce($pdo, 'student', (int) $_SESSION['user_id'], __DIR__);
sp_idle_check($pdo, __DIR__, defined('STUDENT_ASKS_IDLE'));

$user_id = (int) $_SESSION['user_id'];
$student = sp_student($pdo, $user_id);
if (!$student) { // the check above lets a request through when the database is not answering
    http_response_code(503);
    exit('Please try again in a moment.');
}
// The school's PIN works once: the student chooses their own before anything else.
if (!empty($student['must_change'])) {
    $toChangePin = account_portal_prefix(__DIR__) . 'change-pin.php';
    if (account_request_is_ajax()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Please choose your own PIN first.', 'redirect_url' => $toChangePin]);
        exit;
    }
    header('Location: ' . $toChangePin);
    exit;
}
require_once __DIR__ . '/../includes/page-return.php';
page_return_begin();
require_once __DIR__ . '/../includes/school-info.php';
$SCH = school_info($pdo);

$session = $curr_session = '';
$term = $days_opened = 0;
$term_name = $school_name = '';
try {
    if ($row = $pdo->query('SELECT curr_session, term_id, curr_term, school_name, days_opened FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC)) {
        $session = $curr_session = (string) $row['curr_session'];
        $term = (int) $row['term_id'];
        $term_name = (string) $row['curr_term'];
        $school_name = (string) $row['school_name'];
        $days_opened = (int) $row['days_opened'];
    }
} catch (PDOException $e) {
    error_log('student settings load failed: ' . $e->getMessage());
}
unset($row);
$full_name = trim($student['firstName'] . ' ' . $student['lastName']);
$account_type = (string) $student['class'];

/** Sends the student home when the school has switched this part of the portal off. */
function student_need(string $feature): void
{
    if (!sp_feature($GLOBALS['pdo'], $feature)) {
        if (account_request_is_ajax()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'This is not open at the moment.']);
            exit;
        }
        header('Location: ' . account_portal_prefix(__DIR__) . 'dashboard/index.php');
        exit;
    }
}

/** A short notice for the next page: student_flash('Handed in.') then, on the next page, echo student_flash(). */
function student_flash(?string $text = null, string $kind = 'success'): string
{
    if ($text !== null) {
        $_SESSION['student_flash'] = [$text, $kind];
        return '';
    }
    $f = $_SESSION['student_flash'] ?? null;
    unset($_SESSION['student_flash']);
    return is_array($f) ? '<div class="alert alert-' . sp_h($f[1]) . '" role="status">' . sp_h($f[0]) . '</div>' : '';
}

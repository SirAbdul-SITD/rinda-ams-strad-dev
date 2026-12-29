<?php
// Change PIN. The PIN the school hands out works once: the student chooses their own here before anything else
// (student/settings.php sends them here), so this page does its own sign-in check.
require_once __DIR__ . '/../includes/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/session-check.php';
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_resume('student');
if (!isset($_SESSION['user_id']) || ($_SESSION['portal'] ?? '') !== 'student') {
    account_signin_required(__DIR__);
}
$pdo = create_pdo();
require_once __DIR__ . '/../includes/student-portal.php';
require_once __DIR__ . '/../includes/account-security.php';
require_once __DIR__ . '/../includes/demo.php';
account_session_enforce($pdo, 'student', (int) $_SESSION['user_id'], __DIR__);
sp_idle_check($pdo, __DIR__);
$id = (int) $_SESSION['user_id'];
$me = sp_student($pdo, $id);
if (!$me) {
    header('Location: logout.php');
    exit;
}
$school = get_school_name();
$forced = !empty($me['must_change']);
$msg = '';
$dob = $forced ? sp_dob($me) : []; // first sign-in: a found or swapped slip alone is not enough. Not asked when the school has no date.
$part = static fn(string $k): int => is_string($_POST[$k] ?? null) ? (int) $_POST[$k] : 0;
$typed = sprintf('%04d-%02d-%02d', $part('dob_year'), $part('dob_month'), $part('dob_day'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = is_string($_POST['password'] ?? null) ? trim($_POST['password']) : '';
    $old = is_string($_POST['current'] ?? null) ? trim($_POST['current']) : '';
    require_once __DIR__ . '/../includes/login-guard.php';
    if (!acct_csrf_ok()) {
        $problem = 'Your session expired. Please try again.';
    } elseif (demo_site() && demo_on()) {
        $problem = 'The PIN of the demo student cannot be changed.';
    } elseif (($wait = login_guard_wait('student', 'pin of ' . $id)) > 0) {
        $problem = login_guard_message($wait, 'or ask your parent or teacher for a new PIN');
    } elseif (!$forced && !password_verify($old, (string) $me['pin_hash'])) {
        login_guard_fail('student', 'pin of ' . $id); // someone at an open computer cannot try PINs without limit
        $problem = 'Your current PIN is not correct.';
    } elseif ($dob && !in_array($typed, $dob, true)) {
        login_guard_fail('student', 'pin of ' . $id);
        $problem = 'That is not the date of birth the school has for ' . $me['firstName'] . '. If this is not your name, give the slip back to your teacher. If it is, ask the school office to check the date.';
    } elseif (password_verify($new, (string) $me['pin_hash'])) {
        $problem = 'Choose a PIN different from the one you have now.';
    } elseif ($new !== trim((string) ($_POST['confirm'] ?? ''))) {
        $problem = 'The two PINs are not the same.';
    } else {
        $problem = sp_pin_problem($new, $me);
    }
    if ($problem === null) {
        $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 9]);
        $pdo->prepare('UPDATE student_accounts SET pin_hash = ?, must_change = 0, set_by = ?, set_at = ? WHERE student_id = ?')->execute([$hash, 'Student', date('Y-m-d H:i:s'), $id]);
        account_password_mark($hash); // other devices are signed out, this one stays
        stay_password_changed($pdo, 'student', $id, $hash);
        session_regenerate_id(true);
        $to = is_string($_SESSION['student_after_pin'] ?? null) ? $_SESSION['student_after_pin'] : 'dashboard/';
        unset($_SESSION['student_after_pin']);
        acct_page($school, 'Student portal', 'PIN changed', '<h2>Your PIN is set</h2><div class="msg ok">Use it the next time you sign in, and do not share it, not even with a friend.</div>'
            . '<div class="links"><a href="' . sp_h($to) . '">Continue</a></div>');
        exit;
    }
    $msg = '<div class="msg bad">' . sp_h($problem) . '</div>';
}
$box = static fn(string $id, string $label, string $auto) => '<label for="' . $id . '">' . $label . '</label><input type="password" id="' . $id . '" name="' . $id
    . '" inputmode="numeric" pattern="\d{6}" maxlength="6" minlength="6" required autocomplete="' . $auto . '">';
$birthday = '';
if ($dob) {
    $pick = static function (string $name, string $label, array $options) use ($part): string {
        $html = '<select name="' . $name . '" aria-label="' . $label . '" required><option value="">' . $label . '</option>';
        foreach ($options as $v => $text) {
            $html .= '<option value="' . $v . '"' . ($part($name) === $v ? ' selected' : '') . '>' . $text . '</option>';
        }
        return $html . '</select>';
    };
    $months = $years = [];
    for ($i = 1; $i <= 12; $i++) {
        $months[$i] = date('F', mktime(0, 0, 0, $i, 1));
    }
    for ($i = (int) date('Y') - 3; $i >= (int) date('Y') - 40; $i--) {
        $years[$i] = $i;
    }
    $birthday = '<style>.dob{display:grid;grid-template-columns:1fr 1.6fr 1.2fr;gap:8px}.dob select{width:100%;min-width:0;height:52px;padding:0 8px;border:2px solid var(--line);border-radius:14px;font:inherit;color:var(--ink);background:#fafbfc}</style>'
        . '<label>Your date of birth</label><div class="dob">' . $pick('dob_day', 'Day', array_combine(range(1, 31), range(1, 31))) . $pick('dob_month', 'Month', $months) . $pick('dob_year', 'Year', $years) . '</div>';
}
acct_page($school, 'Student portal', 'Choose your PIN', '<h2>' . ($forced ? 'Welcome, ' . sp_h($me['firstName']) . '! Choose your own PIN' : 'Change your PIN') . '</h2>'
    . '<p class="muted">Six figures that you can remember and nobody can guess. Not your birthday, and not 123456.</p>' . $msg
    . '<form method="post"><input type="hidden" name="csrf_token" value="' . sp_h(acct_csrf()) . '">'
    . ($forced ? '' : $box('current', 'PIN you use now', 'current-password'))
    . $birthday . $box('password', 'New PIN', 'new-password') . $box('confirm', 'Type it again', 'new-password')
    . '<button type="submit" class="btn">Save my PIN</button></form>'
    . '<div class="links">' . ($forced ? '' : '<a href="dashboard/">Cancel</a> &middot; ') . '<a href="logout.php">Sign out</a></div>');

<?php
// Parent portal: the link in the email that confirms a new email address (My details). Nothing changes until the button is
// pressed, because some mail programs open every link by themselves. The rules are in includes/parent-details.php.
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
secure_session_start();
require_once __DIR__ . '/../includes/school-info.php';
require_once __DIR__ . '/../includes/parent-details.php';
require_once __DIR__ . '/../includes/activity-log.php';
$pdo = create_pdo();
$SCH = school_info($pdo);
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$token = is_string($_POST['token'] ?? $_GET['token'] ?? null) ? (string) ($_POST['token'] ?? $_GET['token']) : '';
$links = ($_SESSION['portal'] ?? '') === 'parent' && !empty($_SESSION['user_id']) ? '<div class="links"><a href="dashboard/my-details.php">My details</a></div>' : '<div class="links"><a href="login.php">Sign in</a></div>';
$show = static function (string $title, string $html) use ($SCH, $links): void {
    acct_page($SCH['name'], 'Parent portal', $title, '<h2>' . $title . '</h2>' . $html . $links);
    exit;
};
$c = parent_email_lookup($pdo, $token);
if (!$c || !parent_details_on($pdo)) {
    $show('This link does not work', '<p>Each link works once, for ' . PARENT_EMAIL_HOURS . ' hours, and only the newest one. If your address is not changed yet, ask for a new link under My details.</p>');
}
$wrong = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wrong = acct_csrf_ok() ? parent_email_confirm($pdo, $SCH, $token) : 'Your session expired. Please press the button again.';
    if ($wrong === '') {
        $show('Your email address is changed', '<div class="msg ok">Your account now uses ' . $e($c['new_email']) . '. Your password stays the same.</div>');
    }
}
$show('Use this email address?', '<p>The parent account of <b>' . $e($c['name']) . '</b> at ' . $e($SCH['name']) . ' will use <b>' . $e($c['new_email']) . '</b> to sign in and for emails from the school.</p>'
    . ($wrong !== '' ? '<div class="msg bad" role="alert">' . $e($wrong) . '</div>' : '')
    . '<form method="post"><input type="hidden" name="csrf_token" value="' . $e(acct_csrf()) . '"><input type="hidden" name="token" value="' . $e($token) . '"><button type="submit" class="btn">Yes, use this address</button></form>');

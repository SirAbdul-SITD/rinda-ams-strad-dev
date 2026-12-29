<?php
// Parent portal: change your password while signed in.
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
secure_session_start();
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_resume('parent');
require_once __DIR__ . '/../includes/school-info.php';
require_once __DIR__ . '/../includes/account-security.php';
if (empty($_SESSION['user_id']) || ($_SESSION['portal'] ?? '') !== 'parent') {
    $_SESSION['redirect_url'] = 'change-password.php';
    header('Location: login.php');
    exit;
}
$pdo = create_pdo();
$SCH = school_info($pdo);
require_once __DIR__ . '/../includes/session-check.php';
account_session_enforce($pdo, 'parent', (int) $_SESSION['user_id'], __DIR__);
// Signed in with the phone number the school set as the first password: the page explains why a
// new one is needed, and afterwards the parent continues to where they were going.
$forced = !empty($_SESSION['parent_must_change_password']);
$home = $forced ? (string) ($_SESSION['parent_after_password_change'] ?? '') : '';
if ($home === '' || $home === 'change-password.php' || str_contains($home, '://') || str_starts_with($home, '//') || str_contains($home, '\\') || preg_match('/[\r\n]/', $home)) {
    $home = 'dashboard/';
}
acct_parent_change_page($pdo, (int) $_SESSION['user_id'], $SCH, $home, $forced);

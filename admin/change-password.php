<?php
// Admin portal: change your password (required after a temporary password).
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
secure_session_start();
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_resume('admin');
require_once __DIR__ . '/../includes/school-info.php';
require_once __DIR__ . '/../includes/account-security.php';
$pdo = create_pdo();
$SCH = school_info($pdo);
if (empty($_SESSION['user_id']) || ($_SESSION['portal'] ?? '') !== 'admin' || (int) ($_SESSION['admin_rights'] ?? 0) !== 1) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/session-check.php';
account_session_enforce($pdo, 'admin', (int) $_SESSION['user_id'], __DIR__);
$home = (string) ($_SESSION['after_password_change'] ?? '');
if ($home === '' || str_contains($home, '://') || str_starts_with($home, '//') || str_contains($home, '\\') || preg_match('/[\r\n]/', $home)) {
    $home = 'academics/';
}
if (empty($_SESSION['must_change_password'])) {
    unset($_SESSION['after_password_change']);
}
acct_staff_change_page($pdo, (int) $_SESSION['user_id'], $SCH, 'Admin portal', $home);

<?php
// Parent portal: change your password while signed in.
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
secure_session_start();
require_once __DIR__ . '/../includes/school-info.php';
require_once __DIR__ . '/../includes/account-security.php';
if (empty($_SESSION['user_id']) || ($_SESSION['portal'] ?? '') !== 'parent') {
    $_SESSION['redirect_url'] = 'change-password.php';
    header('Location: login.php');
    exit;
}
$pdo = create_pdo();
$SCH = school_info($pdo);
acct_parent_change_page($pdo, (int) $_SESSION['user_id'], $SCH, 'dashboard/');

<?php
// Super admin portal: email a link to choose a new password.
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
secure_session_start();
require_once __DIR__ . '/../includes/school-info.php';
require_once __DIR__ . '/../includes/account-security.php';
$pdo = create_pdo();
$SCH = school_info($pdo);
acct_forgot_page($pdo, 'super-admin', $SCH, 'Super admin portal');

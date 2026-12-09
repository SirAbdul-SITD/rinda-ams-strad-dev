<?php
// HR: give a staff member a new temporary password (shown once, optionally emailed).
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../includes/account-security.php';

$staffId = (int) ($_POST['staff_id'] ?? 0);
$back = ($_POST['back'] ?? '') === 'permissions' ? '../settings/permissions.php' : 'staff.php?id=' . $staffId;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    header('Location: staffs.php');
    exit;
}
try {
    $f = staff_issue_and_flash($pdo, $SCH, $staffId, !empty($_POST['send_email']), true);
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Reset staff password', 'hr/staff-login.php',
        'Issued a temporary password for ' . $f['name'] . ($f['sent'] ? ' (emailed)' : ''));
} catch (Throwable $e) {
    error_log('staff-login: ' . $e->getMessage());
    $_SESSION['staff_login_error'] = 'Could not reset the password. Please try again.';
}
header('Location: ' . $back);
exit;

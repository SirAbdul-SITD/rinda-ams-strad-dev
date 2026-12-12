<?php
// HR: give a staff member a new temporary password (shown once, optionally emailed).
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/../../includes/account-security.php';

$staffId = (int) ($_POST['staff_id'] ?? 0);
$back = ($_POST['back'] ?? '') === 'permissions' ? '../settings/permissions.php' : 'staff.php?id=' . $staffId . '#sign-in';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: staffs.php');
    exit;
}
if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    $_SESSION['staff_login_error'] = 'Your session expired. Please reload the page and try again.';
    header('Location: ' . $back);
    exit;
}
try {
    $f = staff_issue_and_flash($pdo, $SCH, $staffId, !empty($_POST['send_email']), true);
} catch (Throwable $e) {
    error_log('staff-login: ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    // Super admins only: say what went wrong so it can be fixed.
    $reason = $e instanceof PDOException
        ? 'database error (' . $e->getMessage() . '). Has the latest database update (migrations_cleanup.sql) been run?'
        : $e->getMessage();
    $_SESSION['staff_login_error'] = 'Could not reset the password: ' . $reason . ' The old password still works.';
    header('Location: ' . $back);
    exit;
}
$back = ($_POST['back'] ?? '') === 'permissions'
    ? '../settings/permissions.php?login=' . $f['key']
    : 'staff.php?id=' . $staffId . '&login=' . $f['key'] . '#sign-in';
try {
    activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Reset staff password', 'hr/staff-login.php',
        'Issued a temporary password for ' . $f['name'] . ($f['sent'] ? ' (emailed)' : ''));
} catch (Throwable $e) {
    error_log('staff-login activity log: ' . $e->getMessage());
}
header('Location: ' . $back);
exit;

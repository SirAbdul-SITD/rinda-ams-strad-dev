<?php
// Portal home: go to the dashboard when signed in to this portal, otherwise to sign-in.
declare(strict_types=1);
require_once __DIR__ . '/../includes/session.php';
secure_session_start();
require_once __DIR__ . '/../includes/stay-signed-in.php';
stay_resume('super-admin');

if (empty($_SESSION['user_id']) || empty($_SESSION['email']) || ($_SESSION['portal'] ?? '') !== 'super-admin') {
    header('Location: login.php');
} elseif ((int) ($_SESSION['admin_rights'] ?? 0) !== 1) {
    header('Location: access-denied.php');
} else {
    header('Location: administration/');
}
exit();

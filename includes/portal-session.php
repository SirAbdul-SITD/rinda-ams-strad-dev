<?php
/**
 * What each portal keeps in the session about the signed-in person, in one place: used by the five
 * validate_login.php pages and when "Stay logged in" opens the portal again (includes/stay-signed-in.php).
 * $user is the account's row; $change: a password of their own must be chosen first.
 * The caller has started a new session id and checked that the person may use the portal.
 */
declare(strict_types=1);

require_once __DIR__ . '/session-check.php';

if (!function_exists('portal_session_parent')) {
    /** $change: 0 no, 1 signed in with the phone number the account started with, 2 with a temporary password from the school. */
    function portal_session_parent(array $user, int $change): void
    {
        $_SESSION['portal'] = 'parent'; // which portal this session is for
        $_SESSION['user_id'] = $user['id'];
        // Lets a later password change sign this session out (includes/session-check.php).
        account_password_mark((string) ($user['password'] ?? ''));
        $_SESSION['email'] = (string) $user['email']; // empty for a parent who signs in with the phone number
        $_SESSION['first_name'] = $user['firstName'];
        $_SESSION['last_name'] = $user['lastName'];
        $_SESSION['account_type'] = 'Parent';
        $_SESSION['photo'] = $user['photo'];
        $_SESSION['phone'] = $user['phoneNumber'] ?? '';
        // parent/settings.php sends every page to change-password.php until a private password is chosen.
        if ($change > 0) {
            $_SESSION['parent_must_change_password'] = $change;
        } else {
            unset($_SESSION['parent_must_change_password'], $_SESSION['parent_after_password_change']);
        }
    }

    /** The staff and the admin portal use the same accounts. $rights: 3 for staff (staffs.privilege), 1 for admin (staffs.admin). */
    function portal_session_staffs_row(array $user, string $portal, int $rights, bool $change): void
    {
        $_SESSION['portal'] = $portal;
        $_SESSION['user_id'] = (int) $user['id'];
        account_password_mark((string) ($user['password'] ?? ''));
        $_SESSION['email'] = (string) $user['email'];
        $_SESSION['first_name'] = (string) ($user['first_name'] ?? '');
        $_SESSION['last_name'] = (string) ($user['last_name'] ?? '');
        $_SESSION['account_type'] = (string) ($user['type'] ?? '');
        $_SESSION['gender'] = (string) ($user['gender'] ?? '');
        $_SESSION['admin_rights'] = $rights;
        // Temporary password, or still signing in with their email address: choose a new one first.
        if ($change) {
            $_SESSION['must_change_password'] = 1;
        } else {
            unset($_SESSION['must_change_password']);
        }
    }

    function portal_session_staff(array $user, bool $change): void
    {
        portal_session_staffs_row($user, 'staff', (int) ($user['privilege'] ?? 0), $change);
    }

    function portal_session_admin(array $user, bool $change): void
    {
        portal_session_staffs_row($user, 'admin', (int) ($user['admin'] ?? 0), $change);
    }

    function portal_session_super_admin(array $user): void
    {
        $_SESSION['portal'] = 'super-admin';
        $_SESSION['user_id'] = (int) $user['id'];
        account_password_mark((string) ($user['password'] ?? ''));
        $_SESSION['email'] = (string) $user['email'];
        $_SESSION['first_name'] = (string) ($user['first_name'] ?? '');
        $_SESSION['last_name'] = (string) ($user['last_name'] ?? '');
        $_SESSION['account_type'] = (string) ($user['type'] ?? '');
        $_SESSION['gender'] = (string) ($user['gender'] ?? '');
        $_SESSION['admin_rights'] = 1; // every active super_admin row has full rights
    }

    /** $row: sp_find() or sp_student(). $since: when this sign-in was made; $before: the one before it (shown on the home page). */
    function portal_session_student(array $row, bool $stay, string $since, string $before): void
    {
        if ($stay) {
            $_SESSION['student_stay'] = 1; // their own phone: not signed out when idle
        }
        $_SESSION['portal'] = 'student';
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['email'] = ''; // the other portals and the demo limits look at this
        $_SESSION['first_name'] = (string) $row['firstName'];
        $_SESSION['last_name'] = (string) $row['lastName'];
        account_password_mark((string) $row['pin_hash']);
        $_SESSION['student_login'] = $since;
        $_SESSION['student_login_before'] = $before;
    }
}

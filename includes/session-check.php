<?php
/**
 * Re-checks a signed-in account on every page, so that disabling a staff member
 * (HR > Staff > Edit > Employment Status) or removing their admin access takes
 * effect straight away, not only at their next sign-in.
 *
 * Used by staffs/settings.php, admin/settings.php, super-admin/settings.php and
 * the change-password pages.
 */
declare(strict_types=1);

if (!function_exists('account_session_problem')) {
    /**
     * Why this account may no longer use the portal, or '' if it still may.
     * $portal is the session's portal marker: 'staff', 'admin' or 'super-admin'.
     * A database error lets the request through (the page's own queries will fail anyway).
     */
    function account_session_problem(PDO $pdo, string $portal, int $id): string
    {
        $disabled = $portal === 'super-admin'
            ? 'Your account is disabled. Please contact the main school account.'
            : 'Your account is disabled. Please contact the school administrator.';
        try {
            if ($portal === 'super-admin') {
                $st = $pdo->prepare('SELECT status FROM super_admin WHERE id = ? LIMIT 1');
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                return ($row && (int) $row['status'] === 1) ? '' : $disabled;
            }
            $st = $pdo->prepare('SELECT * FROM staffs WHERE id = ? LIMIT 1');
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row || (int) ($row['status'] ?? 0) !== 1) {
                return $disabled;
            }
            // Same rules as each portal's validate_login.php.
            if ($portal === 'admin' && (int) ($row['admin'] ?? 0) !== 1) {
                return 'Your access to the admin portal has been removed.';
            }
            if ($portal === 'staff' && (int) ($row['privilege'] ?? 0) !== 3) {
                return 'Your access to the staff portal has been removed.';
            }
            return '';
        } catch (Throwable $e) {
            error_log('account_session_problem: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Signs the person out of this browser and sends them to the portal's sign-in page
     * with $message shown there. AJAX calls get a JSON reply instead of a redirect.
     */
    function account_session_end(string $loginUrl, string $message): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        }
        session_destroy();

        // A fresh session just to carry the message to the sign-in page.
        session_start();
        session_regenerate_id(true);
        $_SESSION['login_notice'] = $message;

        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || (str_contains($accept, 'application/json') && !str_contains($accept, 'text/html'));
        if ($isAjax) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $message, 'redirect_url' => $loginUrl]);
            exit;
        }
        header('Location: ' . $loginUrl);
        exit;
    }

    /**
     * Runs the check for the signed-in person and ends the session if they no longer have access.
     * $portalDir is the portal's folder (e.g. __DIR__ of staffs/settings.php); the sign-in page is
     * its login.php, reached relative to the page being served.
     */
    function account_session_enforce(PDO $pdo, string $portal, int $id, string $portalDir): void
    {
        $problem = account_session_problem($pdo, $portal, $id);
        if ($problem === '') {
            return;
        }
        $file = str_replace('\\', '/', realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) ?: '');
        $dir = str_replace('\\', '/', realpath($portalDir) ?: $portalDir);
        $prefix = ($file !== '' && strpos($file, $dir . '/') === 0)
            ? str_repeat('../', substr_count(substr($file, strlen($dir) + 1), '/'))
            : '';
        account_session_end($prefix . 'login.php', $problem);
    }
}

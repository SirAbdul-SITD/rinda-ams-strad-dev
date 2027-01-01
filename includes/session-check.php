<?php
/**
 * Re-checks a signed-in account on every page, so that disabling a staff member
 * (HR > Staff > Edit > Employment Status) or removing their admin access takes
 * effect straight away, not only at their next sign-in. The same check signs a
 * session out once the account's password is changed somewhere else (another
 * device, a reset link, or the school setting a new one).
 *
 * Used by staffs/settings.php, admin/settings.php, super-admin/settings.php,
 * parent/settings.php and the change-password pages.
 *
 * Also holds what those four guards do with a request that is not signed in
 * (account_signin_required): pages go to the sign-in page, AJAX calls get JSON.
 */
declare(strict_types=1);

if (!function_exists('account_session_problem')) {
    /**
     * Why this account may no longer use the portal, or '' if it still may.
     * $portal is the session's portal marker: 'staff', 'admin', 'super-admin', 'parent' or 'student'.
     * A database error lets the request through (the page's own queries will fail anyway).
     */
    function account_session_problem(PDO $pdo, string $portal, int $id): string
    {
        $disabled = $portal === 'super-admin'
            ? 'Your account is disabled. Please contact the main school account.'
            : 'Your account is disabled. Please contact the school administrator.';
        if (function_exists('demo_email') && demo_email((string) ($_SESSION['email'] ?? '')) && !demo_on()) {
            return 'The demo is switched off at the moment.';
        }
        try {
            if ($portal === 'super-admin') {
                $st = $pdo->prepare('SELECT status, password FROM super_admin WHERE id = ? LIMIT 1');
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                return ($row && (int) $row['status'] === 1) ? account_password_changed($portal, $id, $row) : $disabled;
            }
            if ($portal === 'parent') {
                // Same rule as parent/validate_login.php and the reset link: an empty status counts as active.
                $st = $pdo->prepare('SELECT status, password FROM parents WHERE id = ? LIMIT 1');
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                return ($row && (int) ($row['status'] ?? 1) === 1) ? account_password_changed($portal, $id, $row)
                    : 'Your account is disabled. Please contact the school.';
            }
            if ($portal === 'student') {
                require_once __DIR__ . '/student-portal.php';
                $row = sp_ready($pdo) ? sp_student($pdo, $id) : null;
                if (!$row) {
                    return 'The student portal is not open for this account.';
                }
                return sp_refusal($pdo, $row) ?: account_password_changed($portal, $id, ['password' => $row['pin_hash']]);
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
            return account_password_changed($portal, $id, $row);
        } catch (Throwable $e) {
            error_log('account_session_problem: ' . $e->getMessage());
            return '';
        }
    }

    /** Short fingerprint of a stored password hash (never the password itself). */
    function account_password_sig(string $hash): string
    {
        return substr(hash('sha256', $hash), 0, 32);
    }

    /**
     * Call at sign-in, and when the signed-in person changes their own password, with the
     * password hash as stored: remembers which password this session signed in with.
     */
    function account_password_mark(string $hash): void
    {
        $_SESSION['pw_sig'] = account_password_sig($hash);
    }

    /**
     * The notice when the account's password is no longer the one this session signed in
     * with, else ''. $row is the account's row. Sessions from before this check existed
     * carry no mark and are left alone until their next sign-in.
     */
    function account_password_changed(string $portal, int $id, array $row): string
    {
        $sig = $_SESSION['pw_sig'] ?? '';
        if (!is_string($sig) || $sig === '' || ($_SESSION['portal'] ?? '') !== $portal || (int) ($_SESSION['user_id'] ?? 0) !== $id) {
            return '';
        }
        return hash_equals($sig, account_password_sig((string) ($row['password'] ?? '')))
            ? '' : 'Your password was changed. Please sign in again.';
    }

    /**
     * True for a request made by a page's script (jQuery AJAX, fetch), which needs a JSON
     * answer; false for a page the browser is opening.
     */
    function account_request_is_ajax(): bool
    {
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            // A page being opened always asks for text/html. This goes before the mark below, because in the
            // installed app every page is fetched by the service worker and carries that mark too.
            || (!str_contains($accept, 'text/html')
                && (str_contains($accept, 'application/json')
                    || strtolower((string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '')) === 'empty'));
    }

    /**
     * "../" steps from the page being served up to the portal's folder ($portalDir, e.g. __DIR__
     * of staffs/settings.php). $fallback is used when the page is not inside that folder.
     */
    function account_portal_prefix(string $portalDir, string $fallback = ''): string
    {
        $file = str_replace('\\', '/', realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) ?: '');
        $dir = str_replace('\\', '/', realpath($portalDir) ?: $portalDir);
        return ($file !== '' && strpos($file, $dir . '/') === 0)
            ? str_repeat('../', substr_count(substr($file, strlen($dir) + 1), '/'))
            : $fallback;
    }

    /**
     * For a request that is not signed in to this portal (called by the four settings.php guards).
     * A page's AJAX call gets a JSON 401, because its script cannot use the sign-in page's HTML.
     * A page request goes to the sign-in page, and the address (with its query string) is kept so
     * the person returns to it after signing in. Only a path on this site is ever kept.
     */
    function account_signin_required(string $portalDir): void
    {
        if (defined('EARLY_PAGE')) {
            early_page_no(); // the next real tap does this
        }
        $loginUrl = account_portal_prefix($portalDir, '../') . 'login.php';
        if (account_request_is_ajax()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            // "error" repeats the message: it is the key the drag-and-drop upload boxes show.
            echo json_encode(['success' => false, 'message' => 'You are signed out. Please sign in again.',
                'error' => 'You are signed out. Please sign in again.', 'redirect_url' => $loginUrl]);
            exit;
        }
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if (preg_match('#^/(?![/\\\\])[^\x00-\x20\x7f\\\\]*$#', $uri)) {
            $_SESSION['redirect_url'] = $uri;
        }
        header('Location: ' . $loginUrl);
        exit;
    }

    /**
     * True when $url, a return address kept by account_signin_required, is a page of the portal
     * whose sign-in handler is running (validate_login.php sits in the portal's folder). The
     * address is one value per browser, so it may have been kept at another portal's door:
     * going there after signing in here would only show that portal's sign-in page.
     * Relative addresses belong to this portal.
     */
    function account_return_is_here(string $url): bool
    {
        if ($url === '' || $url[0] !== '/') {
            return true;
        }
        $here = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
        return strncmp($url, $here, strlen($here)) === 0;
    }

    /**
     * Signs the person out of this browser and sends them to the portal's sign-in page
     * with $message shown there. AJAX calls get a JSON reply instead of a redirect.
     */
    function account_session_end(string $loginUrl, string $message, bool $back = false): void
    {
        if (defined('EARLY_PAGE')) {
            early_page_no(); // the next real tap does this
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        }
        session_destroy();
        require_once __DIR__ . '/stay-signed-in.php';
        stay_forget(); // "Stay logged in" ends with it
        require_once __DIR__ . '/push.php';
        push_forget_this_phone(); // this phone stops getting their notices

        // A fresh session just to carry the message to the sign-in page.
        session_start();
        session_regenerate_id(true);
        $_SESSION['login_notice'] = $message;
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if ($back && !account_request_is_ajax() && preg_match('#^/(?![/\\\\])[^\x00-\x20\x7f\\\\]*$#', $uri)) {
            $_SESSION['redirect_url'] = $uri; // back to this page after signing in, where a message they were writing is still kept
        }

        if (account_request_is_ajax()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $message, 'error' => $message, 'redirect_url' => $loginUrl]);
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
        // "Stay logged in" lasts 7 days from signing in, also when the session itself lives longer. A test is not interrupted.
        if ($problem === '' && isset($_SESSION['stay_until']) && $_SESSION['stay_until'] <= time() && !($portal === 'student' && sp_in_test($pdo, $id))) {
            $problem = 'You were signed in for 7 days. Please sign in again.';
        }
        if ($problem === '') {
            return;
        }
        account_session_end(account_portal_prefix($portalDir) . 'login.php', $problem, $portal !== 'student'); // students share computers: the next one starts at the front page
    }
}

<?php
/**
 * Activity log: who did what, and when, across the portals.
 *
 * - Every form submission (POST) in the super-admin, admin and staff portals is
 *   recorded automatically: page, the action and the fields sent. Passwords,
 *   tokens and similar fields are never stored.
 * - Sign-ins (and failed sign-ins) on every portal are recorded.
 * - Downloads such as exports and database backups are logged where they happen.
 *
 * Viewed under Settings > Activity Log (super-admin).
 */

if (!function_exists('activity_log')) {
    define('ACTIVITY_LOG_SKIP_PAGES', '/^(fetch|get|check|search|load|lookup|push|staff-lookup|mark-messages-read)[-_.]/i');
    define('ACTIVITY_LOG_SECRET_FIELDS', '/pass|pwd|token|csrf|otp|secret|pin$|^pin|card|cvv|auth|signature|key$/i');

    function activity_log_pdo(?PDO $pdo = null): ?PDO
    {
        static $own = null;
        if ($pdo) {
            return $pdo;
        }
        if ($own === null && function_exists('create_pdo')) {
            try {
                $own = create_pdo();
            } catch (Throwable $e) {
                return null;
            }
        }
        return $own;
    }

    function activity_log_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                portal VARCHAR(20) NOT NULL,
                user_id INT NULL,
                user_name VARCHAR(160) NULL,
                action VARCHAR(40) NOT NULL,
                page VARCHAR(255) NOT NULL DEFAULT '',
                summary VARCHAR(1000) NULL,
                status SMALLINT NULL,
                ip VARCHAR(45) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_created (created_at),
                KEY idx_user (portal, user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            // Keep a year of history.
            if (random_int(1, 200) === 1) {
                $pdo->exec('DELETE FROM activity_log WHERE created_at < NOW() - INTERVAL 365 DAY');
            }
        } catch (Throwable $e) {
            error_log('activity_log_ensure: ' . $e->getMessage());
        }
    }

    function activity_log(?PDO $pdo, string $portal, ?int $userId, ?string $userName, string $action, string $page = '', string $summary = '', ?int $status = null): void
    {
        $pdo = activity_log_pdo($pdo);
        if (!$pdo) {
            return;
        }
        activity_log_ensure($pdo);
        try {
            $pdo->prepare('INSERT INTO activity_log (portal, user_id, user_name, action, page, summary, status, ip) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    mb_substr($portal, 0, 20), $userId, $userName === null ? null : mb_substr($userName, 0, 160),
                    mb_substr($action, 0, 40), mb_substr($page, 0, 255), $summary === '' ? null : mb_substr($summary, 0, 1000),
                    $status, mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                ]);
        } catch (Throwable $e) {
            error_log('activity_log: ' . $e->getMessage());
        }
    }

    /** Page path inside the portal, e.g. "academics/timetable.php". */
    function activity_log_page(string $portal): string
    {
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $pos = strpos($path, '/' . $portal . '/');
        return $pos === false ? ltrim($path, '/') : substr($path, $pos + strlen($portal) + 2);
    }

    /** "action=save, class_id=3, name=Ada" with secrets removed and long values cut. */
    function activity_log_summarise(array $post, array $files = []): string
    {
        $parts = [];
        if (isset($post['action']) && is_scalar($post['action'])) {
            $parts[] = 'action=' . mb_substr((string) $post['action'], 0, 40);
        }
        foreach ($post as $k => $v) {
            $k = (string) $k;
            if ($k === 'action' || preg_match(ACTIVITY_LOG_SECRET_FIELDS, $k)) {
                continue;
            }
            if (is_array($v)) {
                $parts[] = $k . '[' . count($v) . ']';
                continue;
            }
            $v = trim(preg_replace('/\s+/', ' ', (string) $v));
            if ($v === '') {
                continue;
            }
            $parts[] = $k . '=' . (mb_strlen($v) > 60 ? mb_substr($v, 0, 57) . '...' : $v);
        }
        foreach ($files as $k => $f) {
            if (is_array($f) && isset($f['name']) && is_string($f['name']) && $f['name'] !== '') {
                $parts[] = $k . ' file=' . mb_substr($f['name'], 0, 60);
            }
        }
        return mb_substr(implode(', ', $parts), 0, 1000);
    }

    /** Call once from a portal bootstrap: logs this request at the end if it was a form submission. */
    function activity_log_watch_posts(string $portal, PDO $pdo): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return;
        }
        $page = activity_log_page($portal);
        if (preg_match(ACTIVITY_LOG_SKIP_PAGES, basename($page))) {
            return;
        }
        $post = $_POST;
        $files = $_FILES;
        register_shutdown_function(static function () use ($portal, $pdo, $page, $post, $files): void {
            $uid = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
            $name = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));
            $summary = activity_log_summarise($post, $files);
            if ($summary === '' && !$files) {
                return; // empty POSTs from widgets
            }
            $status = http_response_code();
            activity_log($pdo, $portal, $uid, $name !== '' ? $name : null, 'Form submitted', $page, $summary, is_int($status) ? $status : null);
        });
    }

    /** Call at the top of a validate_login.php: logs the sign-in, or the failed attempt with the email tried. */
    function activity_log_watch_login(string $portal): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return;
        }
        $before = $_SESSION['user_id'] ?? null;
        $sidBefore = session_id();
        $emailTried = mb_substr(trim((string) ($_POST['email'] ?? $_POST['username'] ?? '')), 0, 160);
        register_shutdown_function(static function () use ($portal, $before, $sidBefore, $emailTried): void {
            $after = $_SESSION['user_id'] ?? null;
            $ok = $after !== null && ($before === null || $after !== $before || session_id() !== $sidBefore);
            if ($ok) {
                $name = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));
                activity_log(null, $portal, (int) $after, $name !== '' ? $name : ($_SESSION['email'] ?? null), 'Signed in', 'login', '');
            } elseif ($emailTried !== '') {
                // Keep only real attempts: a wrong password or a disabled account (401 / 403) for a
                // proper email address. Those are limited by includes/login-guard.php. Requests refused
                // before the password is looked at (no form token, locked out, nothing typed) are not
                // kept: anyone could send them without limit and fill the log.
                $code = http_response_code();
                if (!in_array($code, [401, 403], true) || !filter_var($emailTried, FILTER_VALIDATE_EMAIL)) {
                    return;
                }
                activity_log(null, $portal, null, null, 'Sign-in failed', 'login', 'email=' . $emailTried, $code);
            }
        });
    }
}

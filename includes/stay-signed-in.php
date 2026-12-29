<?php
/**
 * "Stay logged in" for 7 days, in all five portals.
 *
 * The server forgets a session after a while (often 24 minutes without a page). Ticking the box also gives
 * the browser a second cookie: a number that finds the row in account_stays, and a long random secret of
 * which only the fingerprint (SHA-256) is stored. When a page or a script of the portal is asked for without
 * a session, stay_resume() checks that cookie and makes the session again, as signing in does.
 *
 * - The cookie counts only for the portal it was made in. A browser holds one sign-in at a time, so signing
 *   in again, anywhere on the same address, ends the one before.
 * - It ends 7 days after signing in, at sign-out, when the password or PIN is another one, and when the
 *   account may no longer use the portal.
 * - The secret stays the same for the 7 days: several tabs opened at once can all use it. The form token is
 *   made from it, so a form that was open when the session went away can still be sent.
 * - Without the table (it cannot be made) the box does what it did before: only the session cookie is kept longer.
 */
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('stay_resume')) {
    define('STAY_SECONDS', 7 * 86400);

    /** The same table is in new database/migrations_cleanup.sql. account_type: parent, staff, admin, super-admin, student. */
    function stay_ensure(PDO $pdo): void
    {
        table_make($pdo, "CREATE TABLE IF NOT EXISTS account_stays (
            selector CHAR(24) NOT NULL PRIMARY KEY,
            validator_hash CHAR(64) NOT NULL,
            account_type VARCHAR(20) NOT NULL,
            account_id INT NOT NULL,
            pw_sig CHAR(32) NOT NULL,
            must_change TINYINT NOT NULL DEFAULT 0,
            expires_at INT NOT NULL,
            created_at INT NOT NULL,
            last_used_at INT NOT NULL,
            KEY idx_account (account_type, account_id),
            KEY idx_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /** One cookie for each school (two schools can share an address). */
    function stay_cookie(): string
    {
        return 'rinda_stay_' . substr(sha1(__DIR__), 0, 6);
    }

    function stay_cookie_set(string $value, int $expires): void
    {
        if ($value === '') {
            unset($_COOKIE[stay_cookie()]);
        } else {
            $_COOKIE[stay_cookie()] = $value;
        }
        if (!headers_sent()) {
            $p = session_get_cookie_params();
            setcookie(stay_cookie(), $value, ['expires' => $value === '' ? 1 : $expires, 'path' => $p['path'] ?: '/', 'domain' => $p['domain'] ?? '',
                'secure' => secure_session_is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        }
    }

    /** [selector, secret] of this browser's cookie, or null. */
    function stay_cookie_get(): ?array
    {
        $v = $_COOKIE[stay_cookie()] ?? '';
        return is_string($v) && preg_match('/^([0-9a-f]{24})\.([0-9a-f]{64})$/D', $v, $m) ? [$m[1], $m[2]] : null;
    }

    /** The form token of this stay: the same before and after the session is made again. */
    function stay_csrf(string $secret): string
    {
        return hash_hmac('sha256', 'form token', $secret);
    }

    /**
     * Call right after a successful sign-in, when the session is filled. Ends the stay this browser had, and
     * with $on (the box was ticked) starts a new one. $change: a password must be chosen first (portal_session_parent).
     */
    function stay_start(PDO $pdo, bool $on, int $change = 0): void
    {
        unset($_SESSION['stay_until']);
        stay_forget($pdo);
        if (!$on) {
            return;
        }
        // What the box did before this table was there, and still does without it.
        $p = session_get_cookie_params();
        setcookie(session_name(), session_id(), ['expires' => time() + STAY_SECONDS, 'path' => $p['path'] ?: '/', 'domain' => $p['domain'] ?? '',
            'secure' => secure_session_is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        try {
            stay_ensure($pdo);
            $now = time();
            $pdo->prepare('DELETE FROM account_stays WHERE expires_at < ?')->execute([$now]);
            $selector = bin2hex(random_bytes(12));
            $secret = bin2hex(random_bytes(32));
            $pdo->prepare('INSERT INTO account_stays (selector, validator_hash, account_type, account_id, pw_sig, must_change, expires_at, created_at, last_used_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$selector, hash('sha256', $secret), (string) $_SESSION['portal'], (int) $_SESSION['user_id'], (string) $_SESSION['pw_sig'], $change, $now + STAY_SECONDS, $now, $now]);
            stay_cookie_set($selector . '.' . $secret, $now + STAY_SECONDS);
            $_SESSION['stay_until'] = $now + STAY_SECONDS;
            $_SESSION['csrf_token'] = stay_csrf($secret);
        } catch (Throwable $e) {
            error_log('stay_start: ' . $e->getMessage());
        }
    }

    /** This browser is signed out: its cookie and its row go. Never stops the page. $pdo: when the page has one. */
    function stay_forget(?PDO $pdo = null): void
    {
        if (!isset($_COOKIE[stay_cookie()])) {
            return;
        }
        $c = stay_cookie_get();
        stay_cookie_set('', 0);
        if (!$c) {
            return;
        }
        try {
            if (!$pdo) {
                require_once __DIR__ . '/config.php';
                $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_DATABASE . ';charset=utf8mb4', DB_USERNAME, DB_PASSWORD,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 3]);
            }
            $pdo->prepare('DELETE FROM account_stays WHERE selector = ? AND validator_hash = ?')->execute([$c[0], hash('sha256', $c[1])]);
        } catch (Throwable $e) {
            error_log('stay_forget: ' . $e->getMessage());
        }
    }

    /**
     * The person chose a new password or PIN on this device: this stay goes on with it (as the session does),
     * those on other devices end. $type: parent, staff (also for the admin portal), super-admin or student.
     */
    function stay_password_changed(PDO $pdo, string $type, int $id, string $hash): void
    {
        try {
            $mine = stay_cookie_get()[0] ?? '';
            $types = $type === 'staff' ? ['staff', 'admin'] : [$type, $type];
            $pdo->prepare('DELETE FROM account_stays WHERE account_type IN (?, ?) AND account_id = ? AND selector <> ?')->execute([...$types, $id, $mine]);
            $pdo->prepare('UPDATE account_stays SET pw_sig = ?, must_change = 0 WHERE selector = ? AND account_type IN (?, ?) AND account_id = ?')
                ->execute([account_password_sig($hash), $mine, ...$types, $id]);
        } catch (Throwable $e) {
            // no table: nobody has a stay
        }
    }

    /**
     * Every guarded page calls this before it looks whether someone is signed in ($portal as in $_SESSION['portal']).
     * Without a session, and with a good cookie of this portal, the session is made again and the page goes on: true.
     */
    function stay_resume(string $portal): bool
    {
        if (!empty($_SESSION['user_id']) || !($c = stay_cookie_get()) || session_status() !== PHP_SESSION_ACTIVE || headers_sent()) {
            return false;
        }
        require_once __DIR__ . '/config.php';
        $pdo = create_pdo();
        try {
            $st = $pdo->prepare('SELECT * FROM account_stays WHERE selector = ?');
            $st->execute([$c[0]]);
            $stay = $st->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return false; // no table, or no answer from the database: the cookie is kept for the next try
        }
        if (!$stay || !hash_equals((string) $stay['validator_hash'], hash('sha256', $c[1])) || (int) $stay['expires_at'] <= time()) {
            stay_forget($pdo);
            return false;
        }
        if ($stay['account_type'] !== $portal) {
            return false; // signed in to another portal
        }
        require_once __DIR__ . '/portal-session.php';
        $id = (int) $stay['account_id'];
        $left = $_SESSION; // what the sign-in page may have kept
        try {
            $problem = '';
            if ($portal === 'student') {
                require_once __DIR__ . '/student-portal.php';
                $row = sp_ready($pdo) ? sp_student($pdo, $id) : null;
                $hash = (string) ($row['pin_hash'] ?? '');
            } else {
                $table = ['parent' => 'parents', 'staff' => 'staffs', 'admin' => 'staffs', 'super-admin' => 'super_admin'][$portal];
                $st = $pdo->prepare("SELECT * FROM $table WHERE id = ?");
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                $hash = (string) ($row['password'] ?? '');
            }
            if ($row && !hash_equals((string) $stay['pw_sig'], account_password_sig($hash))) {
                $problem = 'Your ' . ($portal === 'student' ? 'PIN' : 'password') . ' was changed. Please sign in again.';
            } else {
                session_regenerate_id(true);
                $_SESSION = ['csrf_token' => stay_csrf($c[1]), 'stay_until' => (int) $stay['expires_at']];
                if ($row) {
                    $change = (int) $stay['must_change'];
                    if ($portal === 'parent') {
                        portal_session_parent($row, $change);
                    } elseif ($portal === 'staff') {
                        portal_session_staff($row, $change > 0 || !empty($row['must_change_password']));
                    } elseif ($portal === 'admin') {
                        portal_session_admin($row, $change > 0 || !empty($row['must_change_password']));
                    } elseif ($portal === 'super-admin') {
                        portal_session_super_admin($row);
                    } else {
                        // The sign-in of that day: a newer one on another phone still shows on the home page.
                        portal_session_student($row, true, date('Y-m-d H:i:s', (int) $stay['created_at']), '');
                    }
                }
                $problem = account_session_problem($pdo, $portal, $id); // disabled, rights taken away, portal closed
            }
            if ($problem !== '') {
                $_SESSION = ['login_notice' => $problem] + array_intersect_key($left, ['csrf_token' => 1]);
                stay_forget($pdo);
                return false;
            }
            $pdo->prepare('UPDATE account_stays SET last_used_at = ? WHERE selector = ?')->execute([time(), $c[0]]);
        } catch (Throwable $e) {
            error_log('stay_resume: ' . $e->getMessage());
            $_SESSION = $left;
            return false;
        }
        if (function_exists('demo_guard')) {
            demo_guard(); // what a demo visitor may not do, now that it is known who this is
        }
        return true;
    }

    /** The sign-in page (a bookmark, the app's start): someone who chose to stay logged in goes straight to $home. */
    function stay_go_in(string $portal, string $home): void
    {
        if (!empty($_SESSION['login_notice']) || !isset($_COOKIE[stay_cookie()])) {
            return;
        }
        $live = ($_SESSION['portal'] ?? '') === $portal && !empty($_SESSION['user_id']) && ($_SESSION['stay_until'] ?? 0) > time();
        if ($live || stay_resume($portal)) {
            header('Cache-Control: no-store');
            header('Location: ' . $home);
            exit;
        }
    }
}

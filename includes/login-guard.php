<?php
/**
 * Sign-in protection shared by every portal.
 *
 * 1. Failed sign-ins are counted on the server (per account and per IP
 *    address), so clearing cookies does not give a fresh set of guesses.
 *    8 wrong passwords for one account, or too many from one address, within
 *    15 minutes locks further tries for 15 minutes.
 *    The address count is kept per portal, so mistakes on one sign-in page
 *    never lock the others. A whole school can share one address (school
 *    Wi-Fi, a phone network), so the staff, parent and student sign-in pages allow 200
 *    wrong passwords per address: 100 staff who each mistype once in the same
 *    quarter of an hour are not locked out. Everything else allows 40.
 *
 * 2. Known web addresses: password-reset emails only link to an address the
 *    school really uses (Settings addresses, APP_HOSTS in .env, or an address
 *    staff have signed in through). A forged "Host" header therefore cannot
 *    make the email point to someone else's website.
 *
 * Both are kept in small JSON files in uploads/.private (web access denied),
 * or the system temp folder when that cannot be written. No database changes.
 */

if (!function_exists('app_private_dir')) {
    define('LOGIN_GUARD_WINDOW', 900);      // seconds counted
    define('LOGIN_GUARD_ACCOUNT_MAX', 8);   // wrong passwords per account per window
    define('LOGIN_GUARD_IP_MAX', 40);       // wrong passwords per IP address per window, per portal
    define('LOGIN_GUARD_IP_MAX_SHARED', 200); // the same for the staff and parent sign-in pages and the application look-ups (a school behind one address)

    /** A folder for small private files, not reachable from the web. */
    function app_private_dir(): string
    {
        static $dir = null;
        if ($dir !== null) {
            return $dir;
        }
        $want = dirname(__DIR__) . '/uploads/.private';
        if (!is_dir($want)) {
            @mkdir($want, 0750, true);
        }
        if (is_dir($want) && is_writable($want)) {
            if (!is_file($want . '/.htaccess')) {
                @file_put_contents($want . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
            }
            if (!is_file($want . '/index.html')) {
                @file_put_contents($want . '/index.html', '');
            }
            return $dir = $want;
        }
        $tmp = rtrim(sys_get_temp_dir(), '/\\') . '/rinda-' . substr(hash('sha256', dirname(__DIR__)), 0, 12);
        if (!is_dir($tmp)) {
            @mkdir($tmp, 0700, true);
        }
        return $dir = $tmp;
    }

    /** Reads a JSON file, lets $fn change the data, writes it back (locked). Returns $fn's result. */
    function app_private_update(string $name, callable $fn)
    {
        $path = app_private_dir() . '/' . $name;
        $fh = @fopen($path, 'c+');
        if (!$fh) {
            return $fn([])[1] ?? null;
        }
        try {
            flock($fh, LOCK_EX);
            $raw = stream_get_contents($fh);
            $data = json_decode($raw !== false && $raw !== '' ? $raw : '[]', true);
            [$data, $result] = $fn(is_array($data) ? $data : []);
            if ($data !== null) {
                ftruncate($fh, 0);
                rewind($fh);
                fwrite($fh, json_encode($data));
                fflush($fh);
            }
            return $result;
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    // ---------- Failed sign-ins ----------

    function login_guard_keys(string $portal, string $email): array
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return [
            // A demo login is counted per visitor, so nobody can lock it for everyone else.
            'a' . hash('sha256', $portal . '|' . mb_strtolower(trim($email)) . ((function_exists('demo_email') && demo_email($email)) || ($portal === 'student' && function_exists('demo_on') && demo_on()) ? '|' . $ip : '')),
            // Per portal: wrong passwords on one sign-in page do not lock the other portals for this address.
            'i' . hash('sha256', $portal . '|' . $ip),
        ];
    }

    /** Wrong tries allowed from one address per window on this sign-in or look-up page. */
    function login_guard_ip_max(string $portal): int
    {
        return in_array($portal, ['staff', 'parent', 'student', 'application', 'parent-application'], true) ? LOGIN_GUARD_IP_MAX_SHARED : LOGIN_GUARD_IP_MAX;
    }

    /** Seconds until this account / address may try again (0 = may try now). */
    function login_guard_wait(string $portal, string $email): int
    {
        [$ka, $ki] = login_guard_keys($portal, $email);
        // One try at a time for each account, until this page ends: many tries sent together would all pass before the first wrong one is counted.
        static $turn = null;
        if ($turn === null && ($turn = @fopen(app_private_dir() . '/turn-' . substr($ka, 1, 2) . '.lock', 'c'))) {
            flock($turn, LOCK_EX);
        }
        return (int) app_private_update('login-guard.json', static function (array $d) use ($ka, $ki) {
            $now = time();
            $wait = 0;
            foreach ([$ka, $ki] as $k) {
                if (!empty($d[$k]['until']) && $d[$k]['until'] > $now) {
                    $wait = max($wait, $d[$k]['until'] - $now);
                }
            }
            return [null, $wait];
        });
    }

    /** Counts a wrong password. */
    function login_guard_fail(string $portal, string $email): void
    {
        [$ka, $ki] = login_guard_keys($portal, $email);
        $ipMax = login_guard_ip_max($portal);
        app_private_update('login-guard.json', static function (array $d) use ($ka, $ki, $ipMax) {
            $now = time();
            foreach ($d as $k => $v) { // forget old entries
                if (($v['start'] ?? 0) < $now - LOGIN_GUARD_WINDOW && ($v['until'] ?? 0) < $now) {
                    unset($d[$k]);
                }
            }
            foreach ([$ka => LOGIN_GUARD_ACCOUNT_MAX, $ki => $ipMax] as $k => $max) {
                $e = $d[$k] ?? ['n' => 0, 'start' => $now, 'until' => 0];
                if ($e['start'] < $now - LOGIN_GUARD_WINDOW) {
                    $e = ['n' => 0, 'start' => $now, 'until' => 0];
                }
                $e['n']++;
                if ($e['n'] >= $max) {
                    $e['until'] = $now + LOGIN_GUARD_WINDOW;
                    $e['n'] = 0;
                    $e['start'] = $now;
                }
                $d[$k] = $e;
            }
            return [$d, null];
        });
    }

    /** Clears the account's count after a successful sign-in. */
    function login_guard_clear(string $portal, string $email): void
    {
        [$ka] = login_guard_keys($portal, $email);
        app_private_update('login-guard.json', static function (array $d) use ($ka) {
            if (!isset($d[$ka])) {
                return [null, null];
            }
            unset($d[$ka]);
            return [$d, null];
        });
    }

    /** "Too many attempts" message with the wait in minutes. */
    function login_guard_message(int $wait, string $else = 'or use "Forgot password?"'): string
    {
        $m = max(1, (int) ceil($wait / 60));
        return 'Too many wrong attempts. Please wait ' . $m . ' minute' . ($m === 1 ? '' : 's')
            . ' and try again, ' . $else . '.';
    }

    // ---------- Known web addresses ----------

    /** Host name of a URL or Host header: lower case, no port, no leading "www.". */
    function app_host_name(string $hostOrUrl): string
    {
        $h = strtolower(trim($hostOrUrl));
        if (strpos($h, '://') !== false) {
            $h = (string) parse_url($h, PHP_URL_HOST);
        }
        $h = preg_replace('/:\d+$/', '', $h);
        $h = trim((string) $h, '[]');
        return preg_replace('/^www\./', '', $h);
    }

    function app_request_host(): string
    {
        return app_host_name((string) ($_SERVER['HTTP_HOST'] ?? ''));
    }

    /** Remembers the address a staff member / admin just signed in through. */
    function app_remember_host(): void
    {
        $h = app_request_host();
        if ($h === '' || !preg_match('/^[a-z0-9.\-:]+$/', $h)) {
            return;
        }
        app_private_update('known-hosts.json', static function (array $d) use ($h) {
            if (in_array($h, $d, true)) {
                return [null, null];
            }
            $d[] = $h;
            return [array_slice($d, -30), null];
        });
    }

    /** True when the current request's address is one the school uses. */
    function app_request_host_trusted(array $school): bool
    {
        $h = app_request_host();
        if ($h === '') {
            return false;
        }
        if (in_array($h, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }
        $known = [];
        foreach (['site_url', 'parent_portal_url', 'application_portal_url'] as $k) {
            if (!empty($school[$k])) {
                $known[] = app_host_name((string) $school[$k]);
            }
        }
        $env = (string) ($GLOBALS['_ENV_CONFIG']['APP_HOSTS'] ?? '');
        foreach (preg_split('/[\s,;]+/', $env) as $x) {
            if ($x !== '') {
                $known[] = app_host_name($x);
            }
        }
        if (in_array($h, $known, true)) {
            return true;
        }
        $seen = app_private_update('known-hosts.json', static fn(array $d) => [null, $d]);
        return is_array($seen) && in_array($h, $seen, true);
    }
}

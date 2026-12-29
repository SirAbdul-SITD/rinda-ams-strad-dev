<?php
/**
 * Phone notifications (Web Push) for the installed app and for browsers.
 *
 *   push_note($pdo, 'parent', [12, 15], 'New message', 'Mid-term break', 'dashboard/messages.php');
 *   push_note($pdo, 'staff', [7], 'New message', '...', ['staffs' => 'academics/messages.php', 'admin' => 'profile/messages.php']);
 *
 * Notices are sent after the page has been answered, and a failure is only logged, so nobody
 * waits for them. A notice can be read on a locked phone: never put amounts, marks or names of
 * children in it. Each phone is a row in push_subscriptions (added by Settings > Database
 * update; until then nothing is sent). The school's signing key is made once, in app_settings.
 */

if (!function_exists('push_note')) {
    /** The phone's own key is broken: only then is the phone forgotten. */
    class PushBadPhone extends RuntimeException
    {
    }

    /** Which accounts a portal's phones belong to. */
    function push_people(string $portal): string
    {
        return ['parent' => 'parent', 'student' => 'student', 'staffs' => 'staff', 'admin' => 'staff', 'super-admin' => 'owner'][$portal] ?? '';
    }

    function push_ready(PDO $pdo): bool
    {
        if (demo_quiet()) {
            return false; // shared account: visitors' phones are not signed up for its notices
        }
        static $ok = null;
        if ($ok === null) {
            $ok = false;
            if (function_exists('openssl_pkey_derive') && function_exists('curl_multi_init')) {
                try {
                    $pdo->query('SELECT 1 FROM push_subscriptions LIMIT 1');
                    $pdo->query('SELECT 1 FROM app_settings LIMIT 1');
                    $ok = true;
                } catch (Throwable $e) {
                    // the database update has not been run yet
                }
            }
        }
        return $ok;
    }

    function push_b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    function push_unb64(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/'), false);
    }

    /** The 65-byte public point of a P-256 key. */
    function push_point($key): string
    {
        $ec = openssl_pkey_get_details($key)['ec'];
        return "\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
    }

    function push_new_key(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if (!$key || !openssl_pkey_export($key, $pem)) {
            throw new RuntimeException('no P-256 key: ' . openssl_error_string());
        }
        return [$key, $pem];
    }

    /** The school's signing key (PEM), made the first time it is needed. */
    function push_school_key(PDO $pdo): string
    {
        $get = static fn() => (string) $pdo->query("SELECT value FROM app_settings WHERE name = 'push_key'")->fetchColumn();
        $pem = $get();
        if ($pem === '') {
            $pdo->prepare("INSERT IGNORE INTO app_settings (name, value) VALUES ('push_key', ?)")->execute([push_new_key()[1]]);
            $pem = $get(); // the one that was saved, when two people did this at once
        }
        return $pem;
    }

    /** Only the browsers' own notification services: the server must never be sent to another address. */
    function push_endpoint_ok(string $url): bool
    {
        $u = parse_url($url);
        return strlen($url) <= 1000 && ($u['scheme'] ?? '') === 'https' && !isset($u['user']) && !isset($u['pass']) && in_array($u['port'] ?? 443, [443], true)
            && (bool) preg_match('/^(fcm\.googleapis\.com|updates\.push\.services\.mozilla\.com|([a-z0-9-]+\.)*push\.apple\.com|([a-z0-9-]+\.)*notify\.windows\.com)$/i', (string) ($u['host'] ?? ''));
    }

    /** Encrypts a notice for one phone (RFC 8291, aes128gcm). */
    function push_encrypt(string $text, string $phoneKey, string $auth): string
    {
        [$mine] = push_new_key();
        $peer = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $phoneKey), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $shared = openssl_pkey_derive($peer, $mine, 32);
        if ($shared === false) {
            throw new PushBadPhone('bad phone key');
        }
        $shared = str_pad($shared, 32, "\0", STR_PAD_LEFT);
        $pub = push_point($mine);
        $mac = static fn(string $key, string $data): string => hash_hmac('sha256', $data, $key, true);
        $ikm = $mac($mac($auth, $shared), "WebPush: info\0" . $phoneKey . $pub . "\x01");
        $salt = random_bytes(16);
        $prk = $mac($salt, $ikm);
        $cek = substr($mac($prk, "Content-Encoding: aes128gcm\0\x01"), 0, 16);
        $nonce = substr($mac($prk, "Content-Encoding: nonce\0\x01"), 0, 12);
        $box = openssl_encrypt($text . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
        return $salt . pack('N', 4096) . chr(65) . $pub . $box . $tag;
    }

    /** The Authorization header for one notification service. */
    function push_authorization(string $pem, string $endpoint, string $contact): string
    {
        static $made = [];
        $aud = 'https://' . strtolower((string) parse_url($endpoint, PHP_URL_HOST));
        if (!isset($made[$aud])) {
            $body = push_b64('{"typ":"JWT","alg":"ES256"}') . '.' . push_b64((string) json_encode(['aud' => $aud, 'exp' => time() + 43200, 'sub' => $contact], JSON_UNESCAPED_SLASHES));
            openssl_sign($body, $der, $pem, OPENSSL_ALGO_SHA256);
            // DER (two whole numbers) to the 64 plain bytes the header wants
            $at = 4;
            $r = substr($der, $at, ord($der[3]));
            $s = substr($der, $at + strlen($r) + 2, ord($der[$at + strlen($r) + 1]));
            $fix = static fn(string $n): string => str_pad(ltrim($n, "\0"), 32, "\0", STR_PAD_LEFT);
            $made[$aud] = 'vapid t=' . $body . '.' . push_b64($fix($r) . $fix($s)) . ', k=' . push_b64(push_point(openssl_pkey_get_private($pem)));
        }
        return $made[$aud];
    }

    /** Queue a notice for these people; it goes out once the page is finished. $url: a page of the portal, or one for each portal. $kind: a line of includes/notice-kinds.php, which the school can switch off. */
    function push_note(PDO $pdo, string $who, array $ids, string $title, string $body, $url = './', string $tag = '', string $kind = ''): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($kind !== '') {
            require_once __DIR__ . '/notices.php';
        }
        if ($who === 'owner') { // a bursar only hears of money
            require_once __DIR__ . '/bursar.php';
            $ids = bursar_notice_ids($pdo, $ids, $url);
        }
        if (!$ids || demo_quiet() || ($kind !== '' && !notice_on($pdo, $kind, 'phone'))) {
            return;
        }
        $cut = static fn(string $s, int $n): string => mb_strimwidth(trim((string) preg_replace('/\s+/u', ' ', $s)), 0, $n, '…', 'UTF-8');
        $first = !isset($GLOBALS['rinda_push_queue']);
        $GLOBALS['rinda_push_queue'][] = ['who' => $who, 'ids' => $ids, 'title' => $cut($title, 80), 'body' => $cut($body, 140), 'url' => $url, 'tag' => $tag];
        if ($first) {
            register_shutdown_function(static function () use ($pdo): void {
                try {
                    if ($pdo->inTransaction() || !push_ready($pdo)) {
                        return; // an unfinished save: what it announced was not kept
                    }
                    push_send_queue($pdo);
                } catch (Throwable $e) {
                    error_log('push: ' . $e->getMessage());
                }
            });
        }
    }

    /** Something new is in these teachers' and admins' inbox. Say what it is: the title and text are shown on a locked phone. */
    function push_staff_inbox(PDO $pdo, array $staffIds, string $kind = 'staff_message', string $title = 'New message', string $body = 'There is something new in your inbox.'): void
    {
        push_note($pdo, 'staff', $staffIds, $title, $body, ['staffs' => 'academics/messages.php', 'admin' => 'profile/messages.php'], '', $kind);
    }

    /** Tell every super admin, on the phone only (the bell shows what is waiting). */
    function push_owners(PDO $pdo, string $title, string $body, string $url, string $kind = ''): void
    {
        try {
            push_note($pdo, 'owner', $pdo->query('SELECT id FROM super_admin WHERE status = 1')->fetchAll(PDO::FETCH_COLUMN), $title, $body, $url, '', $kind);
        } catch (Throwable $e) {
            error_log('push_owners: ' . $e->getMessage());
        }
    }

    function push_send_queue(PDO $pdo): void
    {
        $queue = $GLOBALS['rinda_push_queue'] ?? [];
        unset($GLOBALS['rinda_push_queue']); // a notice added later in this request registers its own sending
        if (demo_quiet()) {
            return; // a demo visitor's actions never reach anyone's phone
        }
        $from = ['parent' => 'parents', 'staff' => 'staffs', 'owner' => 'super_admin',
            'student' => "(SELECT s.id, s.status, x.pin_hash AS password FROM students s JOIN student_accounts x ON x.student_id = s.id AND x.blocked = 0)"];
        $jobs = [];
        $gone = [];
        foreach ($queue as $n) {
            if (!isset($from[$n['who']])) {
                continue;
            }
            foreach (array_chunk($n['ids'], 500) as $ids) {
                // Disabled accounts get nothing (a parent without a status counts as active, as at sign-in).
                $active = $n['who'] === 'parent' ? 'COALESCE(a.status, 1) = 1' : 'a.status = 1';
                $st = $pdo->prepare("SELECT ps.*, a.password AS now_pw FROM push_subscriptions ps INNER JOIN {$from[$n['who']]} a ON a.id = ps.user_id AND $active
                    WHERE ps.who = ? AND ps.user_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')');
                $st->execute(array_merge([$n['who']], $ids));
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    if ($row['pw'] !== '' && !hash_equals($row['pw'], push_pw((string) $row['now_pw']))) {
                        $gone[] = (int) $row['id']; // the password was changed since: that phone has to sign in again
                        continue;
                    }
                    $url = is_array($n['url']) ? ($n['url'][$row['portal']] ?? './') : $n['url'];
                    $jobs[] = [$row, (string) json_encode(['title' => $n['title'], 'body' => $n['body'], 'url' => $url, 'tag' => $n['tag']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)];
                }
            }
        }
        if (!$jobs) {
            push_drop($pdo, $gone);
            return;
        }
        // Let the browser go first where the server can do that.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        }
        // Where the server cannot answer first (Apache's own PHP), nobody is kept waiting for long.
        $first = PHP_SAPI === 'cli' || function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request');
        $wait = $first ? 60 : 5;
        @set_time_limit(90);
        ignore_user_abort(true);
        $pem = push_school_key($pdo);
        $contact = (string) ($GLOBALS['SCH']['site_url'] ?? '');
        $contact = strpos($contact, 'https://') === 0 ? $contact : 'https://rinda.invalid';
        $until = microtime(true) + $wait;
        $told = 0;
        foreach (array_chunk($jobs, 50) as $batch) {
            $left = $until - microtime(true);
            if ($left < 0.5) {
                error_log("push: stopped after $wait seconds, " . (count($jobs) - $told) . ' of ' . count($jobs) . ' notices were not sent');
                break;
            }
            $told += count($batch);
            $answers = 0;
            $multi = curl_multi_init();
            $open = [];
            foreach ($batch as [$row, $text]) {
                if (!push_endpoint_ok($row['endpoint'])) {
                    continue;
                }
                try {
                    $box = push_encrypt($text, push_unb64($row['p256dh']), push_unb64($row['auth']));
                } catch (PushBadPhone $e) {
                    $gone[] = (int) $row['id'];
                    continue;
                }
                $c = curl_init($row['endpoint']);
                curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $box, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT_MS => (int) (1000 * min($first ? 10 : 3, $left)), CURLOPT_CONNECTTIMEOUT_MS => (int) (1000 * min($first ? 5 : 2, $left)),
                    CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: 172800', 'Urgency: normal', 'Authorization: ' . push_authorization($pem, $row['endpoint'], $contact)]]);
                curl_multi_add_handle($multi, $c);
                $open[] = [$c, (int) $row['id']];
            }
            do {
                $s = curl_multi_exec($multi, $busy);
                if ($busy) {
                    curl_multi_select($multi, 1.0);
                }
            } while ($busy && $s === CURLM_OK);
            foreach ($open as [$c, $id]) {
                $code = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
                $answers += $code > 0 ? 1 : 0;
                if ($code === 404 || $code === 410) {
                    $gone[] = $id; // the app was removed from that phone
                } elseif ($code < 200 || $code > 299) {
                    error_log("push: phone $id answered $code");
                }
                curl_multi_remove_handle($multi, $c);
            }
            curl_multi_close($multi);
            if ($open && !$answers) {
                error_log('push: no notification service could be reached, gave up'); // e.g. the host blocks outgoing connections
                break;
            }
        }
        push_drop($pdo, $gone);
    }

    function push_drop(PDO $pdo, array $rowIds): void
    {
        foreach (array_chunk(array_map('intval', $rowIds), 200) as $ids) {
            $pdo->exec('DELETE FROM push_subscriptions WHERE id IN (' . implode(',', $ids) . ')');
        }
    }

    /** Fingerprint of a stored password hash, the same one the session keeps (account_password_sig). */
    function push_pw(string $hash): string
    {
        return substr(hash('sha256', $hash), 0, 32);
    }

    /** The cookie that remembers this phone, one for each portal (and each school on the same address). */
    function push_cookie(string $portal): string
    {
        return 'rinda_push_' . substr(sha1(__DIR__), 0, 6) . '_' . $portal;
    }

    function push_cookie_set(string $portal, string $hash): void
    {
        if (!headers_sent()) {
            setcookie(push_cookie($portal), $hash, ['expires' => $hash === '' ? 1 : time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => secure_session_is_https()]);
        }
    }

    /** The phone this portal's cookie names, or ''. */
    function push_cookie_get(string $portal): string
    {
        $hash = $_COOKIE[push_cookie($portal)] ?? '';
        return is_string($hash) && preg_match('/^[0-9a-f]{64}$/', $hash) ? $hash : '';
    }

    /** Someone is signed in: if this phone still belongs to another person, it stops getting that person's notices. Once for each sign-in. */
    function push_check_owner(PDO $pdo, string $portal, int $userId): void
    {
        $hash = push_cookie_get($portal);
        if ($hash === '' || ($_SESSION['push_checked'] ?? '') === "$portal-$userId") {
            return;
        }
        try {
            $st = $pdo->prepare('DELETE FROM push_subscriptions WHERE endpoint_hash = ? AND NOT (who = ? AND user_id = ?)');
            $st->execute([$hash, push_people($portal), $userId]);
            if ($st->rowCount()) {
                push_cookie_set($portal, '');
            }
            $_SESSION['push_checked'] = "$portal-$userId";
        } catch (Throwable $e) {
            error_log('push_check_owner: ' . $e->getMessage());
        }
    }

    /** <portal>/push.php: what=key | on | off. */
    function push_reply(PDO $pdo, string $portal, int $userId): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $say = static function (array $a, int $code = 200): void {
            http_response_code($code);
            echo json_encode($a, JSON_UNESCAPED_SLASHES);
            exit;
        };
        if (!push_ready($pdo)) {
            $say(['success' => false, 'message' => 'Phone notifications are not ready on this school\'s site yet.']);
        }
        $what = (string) ($_POST['what'] ?? '');
        try {
            if ($what === 'key') {
                $say(['success' => true, 'key' => push_b64(push_point(openssl_pkey_get_private(push_school_key($pdo))))]);
            }
            $url = is_string($_POST['endpoint'] ?? null) ? $_POST['endpoint'] : '';
            if (!push_endpoint_ok($url)) {
                $say(['success' => false, 'message' => 'This browser is not supported.'], 422);
            }
            $hash = hash('sha256', $url);
            if ($what === 'off') {
                // Whoever holds the phone may silence it, also when it still belongs to an earlier account.
                $pdo->prepare('DELETE FROM push_subscriptions WHERE endpoint_hash = ?')->execute([$hash]);
                push_cookie_set($portal, '');
                $say(['success' => true]);
            }
            $key = is_string($_POST['p256dh'] ?? null) ? $_POST['p256dh'] : '';
            $auth = is_string($_POST['auth'] ?? null) ? $_POST['auth'] : '';
            if ($what !== 'on' || strlen(push_unb64($key)) !== 65 || strlen(push_unb64($auth)) !== 16 || $userId <= 0) {
                $say(['success' => false, 'message' => 'Notifications could not be turned on.'], 422);
            }
            $pdo->prepare('INSERT INTO push_subscriptions (endpoint_hash, endpoint, p256dh, auth, who, user_id, portal, pw) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE p256dh = VALUES(p256dh), auth = VALUES(auth), who = VALUES(who), user_id = VALUES(user_id), portal = VALUES(portal), pw = VALUES(pw)')
                ->execute([$hash, $url, $key, $auth, push_people($portal), $userId, $portal, is_string($_SESSION['pw_sig'] ?? null) ? $_SESSION['pw_sig'] : '']);
            // A person's ten newest phones and browsers are kept.
            $st = $pdo->prepare('SELECT id FROM push_subscriptions WHERE who = ? AND user_id = ? ORDER BY updated_at DESC, id DESC LIMIT 100 OFFSET 10');
            $st->execute([push_people($portal), $userId]);
            if ($old = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN))) {
                $pdo->exec('DELETE FROM push_subscriptions WHERE id IN (' . implode(',', $old) . ')');
            }
            // Lets "Log out" stop the notices on this phone.
            push_cookie_set($portal, $hash);
            $say(['success' => true]);
        } catch (Throwable $e) {
            error_log('push_reply: ' . $e->getMessage());
            $say(['success' => false, 'message' => 'Notifications could not be changed. Please try again.'], 500);
        }
    }

    /**
     * Called when a session ends (log out, password changed elsewhere, account disabled), after it was
     * closed: this phone stops getting notices from every portal, because one session serves them all.
     * It never stops the sign-out: without a database the phone is forgotten at the next one.
     */
    function push_forget_this_phone(): void
    {
        $mine = array_filter(['super-admin' => push_cookie_get('super-admin'), 'admin' => push_cookie_get('admin'), 'staffs' => push_cookie_get('staffs'), 'parent' => push_cookie_get('parent'), 'student' => push_cookie_get('student')]);
        if (!$mine) {
            return;
        }
        try {
            require_once __DIR__ . '/config.php';
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_DATABASE . ';charset=utf8mb4', DB_USERNAME, DB_PASSWORD,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
            $pdo->prepare('DELETE FROM push_subscriptions WHERE endpoint_hash IN (' . implode(',', array_fill(0, count($mine), '?')) . ')')->execute(array_values($mine));
            foreach ($mine as $portal => $hash) {
                push_cookie_set($portal, '');
            }
        } catch (Throwable $e) {
            error_log('push_forget: ' . $e->getMessage());
        }
    }
}

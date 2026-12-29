<?php
/**
 * How a parent signs in: with the email address or the phone number (in any spelling), and which password they
 * have. Many parents have no email address: the school gives them a sign-in slip with a temporary password
 * (includes/parent-slips-ui.php).
 *
 * A password is one of three kinds:
 *   start  still the phone number, as every account the school makes begins. Anyone may know that number, so it
 *          opens the account only together with the email address, never with the phone number.
 *   temp   made on a sign-in slip: works with both, and the parent then chooses their own
 *   own    chosen by the parent: never replaced without someone asking for just that
 *
 * parent_temp_passwords remembers the fingerprint of the temporary password only. As soon as the password is
 * another one, the row says nothing any more. Without the table nobody has a temporary password.
 */
declare(strict_types=1);

require_once __DIR__ . '/phone.php';
require_once __DIR__ . '/session-check.php';
require_once __DIR__ . '/account-security.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('parent_signin')) {
    /** Of a password nobody knows. */
    define('PARENT_NO_HASH', '$2y$10$nYD1m1wuTUFj1JGOthy6F.tnp4F2Du8pxkLZWDOOFazsddRnBHpvi');

    /** The same table is in new database/migrations_cleanup.sql. kind: temp, or start (the phone number was changed later). */
    function parent_temp_ensure(PDO $pdo): void
    {
        table_make($pdo, "CREATE TABLE IF NOT EXISTS parent_temp_passwords (
            parent_id INT NOT NULL PRIMARY KEY,
            pw_sig CHAR(32) NOT NULL,
            kind VARCHAR(10) NOT NULL DEFAULT 'temp',
            made_by VARCHAR(150) NULL DEFAULT NULL,
            made_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /** [parent id => row] of these parents, only where the password is still the one that was written down here. $rows: parents with id and password. */
    function parent_temp_rows(PDO $pdo, array $rows): array
    {
        $sig = [];
        foreach ($rows as $p) {
            $sig[(int) $p['id']] = account_password_sig((string) ($p['password'] ?? ''));
        }
        $out = [];
        try {
            foreach (array_chunk(array_keys($sig), 500) as $ids) {
                $st = $pdo->prepare('SELECT * FROM parent_temp_passwords WHERE parent_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
                $st->execute($ids);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    if (hash_equals($sig[(int) $r['parent_id']], (string) $r['pw_sig'])) {
                        $out[(int) $r['parent_id']] = $r;
                    }
                }
            }
        } catch (Throwable $e) {
            // no table yet
        }
        return $out;
    }

    /** 'start', 'temp' or 'own' for this parent (a row with id, phoneNumber and password). Checking a password takes the server a moment. */
    function parent_password_kind(array $p, ?array $temp): string
    {
        if ($temp) {
            return $temp['kind'] === 'start' ? 'start' : 'temp';
        }
        $hash = (string) ($p['password'] ?? '');
        if ($hash === '') {
            return 'start';
        }
        $phone = trim((string) ($p['phoneNumber'] ?? ''));
        $tries = array_filter(array_unique([$phone, phone_tidy($phone)[0]]), static fn($t) => $t !== '');
        foreach ($tries as $t) {
            if (password_verify($t, $hash)) {
                return 'start';
            }
        }
        return 'own';
    }

    /** What wrong tries are counted under: one for each account, whichever name was typed. */
    function parent_guard_key(array $p): string
    {
        $email = mb_strtolower(trim((string) ($p['email'] ?? '')));
        return $email !== '' ? $email : 'parent #' . (int) $p['id'];
    }

    /**
     * Who is signing in? $name: an email address or a phone number. Answers ['user' => row, 'change' => 0|1|2]
     * (1: the password is the phone number, 2: a temporary one), or ['message' => why not, 'status' => http status].
     */
    function parent_signin(PDO $pdo, string $name, string $password): array
    {
        $wrong = ['message' => 'Incorrect email, phone number or password.', 'status' => 401];
        $byPhone = !str_contains($name, '@');
        if ($byPhone) {
            $rows = [];
            $ids = array_column(phone_parents($pdo, $name), 'id');
            if ($ids) {
                $st = $pdo->prepare('SELECT * FROM parents WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id');
                $st->execute($ids);
                $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            }
        } else {
            $st = $pdo->prepare('SELECT * FROM parents WHERE email = ? LIMIT 1');
            $st->execute([$name]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        }
        // An unknown name is counted and locked in the same way as a real one.
        $keys = $rows ? array_values(array_unique(array_map('parent_guard_key', $rows))) : [$byPhone ? 'phone ' . (phone_key($name) ?: $name) : $name];
        $wait = max(array_map(static fn($k) => login_guard_wait('parent', $k), $keys));
        if ($wait > 0) {
            return ['message' => login_guard_message($wait), 'status' => 429];
        }
        $fits = [];
        foreach ($rows as $p) {
            if (password_verify($password, (string) ($p['password'] ?? '')) && !($byPhone && parent_password_is_a_number($p, $password))) {
                $fits[] = $p;
            }
        }
        if (!$rows) {
            password_verify($password, PARENT_NO_HASH); // an unknown name takes as long as a known one
        }
        if (!$fits) {
            foreach ($keys as $k) {
                login_guard_fail('parent', $k);
            }
            return $wrong;
        }
        // Disabled accounts may not sign in (an empty status counts as active).
        $open = array_values(array_filter($fits, static fn($p) => (int) ($p['status'] ?? 1) === 1));
        if (!$open) {
            return ['message' => 'Your account is disabled. Please contact the school.', 'status' => 403];
        }
        if (count($open) > 1) {
            return ['message' => 'More than one parent account has this phone number. Sign in with your email address, or ask the school office for a sign-in slip.', 'status' => 409];
        }
        $user = $open[0];
        login_guard_clear('parent', parent_guard_key($user));
        $temp = parent_temp_rows($pdo, [$user])[(int) $user['id']] ?? null;
        $change = ($temp['kind'] ?? '') === 'temp' ? 2 : ($temp || parent_needs_new_password($user, $password) ? 1 : 0);
        return ['user' => $user, 'change' => $change];
    }

    /** With the phone number as the name, a phone number is no secret: theirs, or the one they had before it was changed. */
    function parent_password_is_a_number(array $user, string $password): bool
    {
        return parent_needs_new_password($user, $password)
            || (phone_tidy($password)[1] === '' && preg_match('/^[789]\d{9}$/D', phone_key($password)) === 1);
    }

    /**
     * Gives a parent a new temporary password and answers with it. With $ownToo = false a parent who has
     * already chosen their own keeps it: null (also when they did so a second ago). Null too when the parent is gone.
     * $sig: its fingerprint.
     * $seen: when the page with the button was opened. A temporary password someone made after that stays (it may be printed
     * already): null, and $taken says who made it.
     */
    function parent_issue_temp(PDO $pdo, int $id, string $by, bool $ownToo, ?string &$sig = null, int $seen = PHP_INT_MAX, ?string &$taken = null): ?string
    {
        $taken = null;
        acct_ensure($pdo); // tables first: making one ends a transaction
        parent_temp_ensure($pdo);
        $plain = acct_temp_password();
        $hash = password_hash($plain, PASSWORD_DEFAULT);
        $sig = account_password_sig($hash);
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT id, email, phoneNumber, password FROM parents WHERE id = ? AND COALESCE(status, 1) = 1 FOR UPDATE');
            $st->execute([$id]);
            $p = $st->fetch(PDO::FETCH_ASSOC);
            $temp = $p ? (parent_temp_rows($pdo, [$p])[$id] ?? null) : null;
            if ($temp && $temp['kind'] === 'temp' && strtotime((string) $temp['made_at']) > $seen) {
                $taken = (string) $temp['made_by'];
            }
            if (!$p || $taken !== null || (!$ownToo && parent_password_kind($p, $temp) === 'own')) {
                $pdo->rollBack();
                return null;
            }
            $pdo->prepare('UPDATE parents SET password = ? WHERE id = ?')->execute([$hash, $id]);
            $pdo->prepare("INSERT INTO parent_temp_passwords (parent_id, pw_sig, kind, made_by, made_at) VALUES (?, ?, 'temp', ?, ?)
                ON DUPLICATE KEY UPDATE pw_sig = VALUES(pw_sig), kind = VALUES(kind), made_by = VALUES(made_by), made_at = VALUES(made_at)")
                ->execute([$id, $sig, mb_substr($by, 0, 150), date('Y-m-d H:i:s')]);
            $pdo->prepare("UPDATE account_password_resets SET used_at = NOW() WHERE account_type = 'parent' AND account_id = ? AND used_at IS NULL")->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        acct_unlock($pdo, 'parent', $id);
        return $plain;
    }

    /** Edit Parent changed the phone number: a password that is still the old number stays "never chosen". Never stops the page. */
    function parent_phone_changed(PDO $pdo, array $old, string $newPhone): void
    {
        try {
            $id = (int) $old['id'];
            $st = $pdo->prepare('SELECT id, phoneNumber, password FROM parents WHERE id = ?');
            $st->execute([$id]);
            $p = $st->fetch(PDO::FETCH_ASSOC);
            if (!$p || phone_key((string) $old['phoneNumber']) === phone_key($newPhone) || parent_temp_rows($pdo, [$p])
                || parent_password_kind(['phoneNumber' => $old['phoneNumber'], 'password' => $p['password']], null) !== 'start') {
                return;
            }
            parent_temp_ensure($pdo);
            $pdo->prepare("INSERT INTO parent_temp_passwords (parent_id, pw_sig, kind, made_at) VALUES (?, ?, 'start', ?)
                ON DUPLICATE KEY UPDATE pw_sig = VALUES(pw_sig), kind = VALUES(kind), made_by = NULL, made_at = VALUES(made_at)")
                ->execute([$id, account_password_sig((string) $p['password']), date('Y-m-d H:i:s')]);
        } catch (Throwable $e) {
            error_log('parent_phone_changed: ' . $e->getMessage());
        }
    }
}

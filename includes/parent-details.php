<?php
/**
 * Parent portal > My details: a parent corrects their own phone numbers, address and job, and changes or adds their
 * email address. Page: parent/dashboard/my-details.php. Link in the email: parent/confirm-email.php.
 *
 * - The phone number is a sign-in name, so it follows the rules of parent-signin.php: no other parent may have it, the
 *   present password is asked, and a password that is still the old number stays marked as "never chosen".
 * - The email address is a sign-in name too and opens applications made with it (parent/includes/own-application.php).
 *   It changes only after a link sent to the new address was opened, so nobody can take an address that is not theirs.
 *
 * Two small tables of its own: parent_details (the second phone number, which the parents table does not have) and
 * parent_email_changes. Without them there is simply no second number and no change waiting.
 * The office sees every change in the activity log.
 */
declare(strict_types=1);

require_once __DIR__ . '/parent-children.php';
require_once __DIR__ . '/parent-signin.php';
require_once __DIR__ . '/activity-log.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('parent_details_save')) {
    define('PARENT_EMAIL_HOURS', 24);   // how long the link works
    define('PARENT_EMAIL_PER_DAY', 5);  // links sent for one account in a day

    /** The same tables are in new database/migrations_cleanup.sql. Never call this inside a transaction. */
    function parent_details_ensure(PDO $pdo): void
    {
        table_make($pdo, "CREATE TABLE IF NOT EXISTS parent_details (
            parent_id INT NOT NULL PRIMARY KEY,
            phone2 VARCHAR(30) NOT NULL DEFAULT '',
            updated_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        table_make($pdo, "CREATE TABLE IF NOT EXISTS parent_email_changes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            parent_id INT NOT NULL,
            old_email VARCHAR(255) NOT NULL DEFAULT '',
            new_email VARCHAR(255) NOT NULL,
            token_hash CHAR(64) NOT NULL,
            state VARCHAR(10) NOT NULL DEFAULT 'waiting',
            created_at DATETIME NOT NULL,
            expires_at DATETIME NOT NULL,
            UNIQUE KEY uq_token (token_hash),
            KEY idx_parent (parent_id, state),
            KEY idx_old (old_email(100))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    /** A switch in app_settings about what parents may do themselves: on until the school switches it off. */
    function parent_switch(PDO $pdo, string $name): bool
    {
        try {
            $st = $pdo->prepare('SELECT value FROM app_settings WHERE name = ?');
            $st->execute([$name]);
            return $st->fetchColumn() !== '0';
        } catch (Throwable $e) {
            return true; // no settings saved yet
        }
    }

    function parent_details_on(PDO $pdo): bool
    {
        return parent_switch($pdo, 'parent_own_details');
    }

    /** The second phone number of a parent, or ''. */
    function parent_phone2(PDO $pdo, int $parentId): string
    {
        try {
            $st = $pdo->prepare('SELECT phone2 FROM parent_details WHERE parent_id = ?');
            $st->execute([$parentId]);
            return (string) $st->fetchColumn();
        } catch (Throwable $e) {
            return ''; // no table yet
        }
    }

    /** column => [name on the page, longest text]. phone2 is kept in parent_details, the others in parents. */
    function parent_details_fields(): array
    {
        return ['phoneNumber' => ['Phone number', 60], 'phone2' => ['Second phone number', 60], 'address' => ['Home address', 500], 'state' => ['State', 100],
            'city' => ['City', 100], 'occupation' => ['Job', 255], 'office_address' => ['Office address', 500]];
    }

    /** Typed text without stray signs, and every line end the same (a form sends them in its own way). */
    function parent_details_text($v): string
    {
        $v = str_replace(["\r\n", "\r"], "\n", mb_scrub((string) $v, 'UTF-8'));
        return trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $v));
    }

    /** What is saved now: the fields above and email. */
    function parent_details_now(PDO $pdo, int $parentId): array
    {
        $st = $pdo->prepare('SELECT * FROM parents WHERE id = ?');
        $st->execute([$parentId]);
        $p = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $out = ['email' => trim((string) ($p['email'] ?? ''))];
        foreach (array_keys(parent_details_fields()) as $k) {
            $out[$k] = $k === 'phone2' ? parent_phone2($pdo, $parentId) : parent_details_text($p[$k] ?? '');
        }
        return $out;
    }

    /** What is wrong with the typed present password, or ''. Wrong tries are counted, so it cannot be guessed from an open portal. */
    function parent_details_password(array $parent, string $password): string
    {
        $key = 'parent #' . (int) $parent['id'];
        if (($wait = login_guard_wait('parent-details', $key)) > 0) {
            return login_guard_message($wait, 'or sign out and use "Forgot password?"');
        }
        if (!password_verify($password, (string) ($parent['password'] ?? ''))) {
            login_guard_fail('parent-details', $key);
            return 'The password is not correct. Nothing was changed.';
        }
        login_guard_clear('parent-details', $key);
        return '';
    }

    /**
     * Saves what the parent changed. $in: the typed values, $was: what the page showed when it was opened. Only a value that
     * differs from what was shown is saved, and never over something the office or another tab changed in the meantime.
     * Answers ['ok' => bool, 'message' => string, 'field' => where to look, 'changed' => [labels]].
     */
    function parent_details_save(PDO $pdo, int $parentId, string $name, array $in, array $was, string $password): array
    {
        $no = static fn(string $message, string $field = ''): array => ['ok' => false, 'message' => $message, 'field' => $field, 'changed' => []];
        $fields = parent_details_fields();
        $new = [];
        foreach ($fields as $k => [$label, $max]) {
            $v = parent_details_text($in[$k] ?? '');
            if ($v === parent_details_text($was[$k] ?? '')) {
                continue;
            }
            if (mb_strlen($v) > $max) {
                return $no("$label is too long: at most $max letters.", $k);
            }
            if ($k === 'phoneNumber' || $k === 'phone2') {
                [$v, $wrong] = phone_tidy($v);
                if ($wrong !== '') {
                    return $no($wrong, $k);
                }
            }
            $new[$k] = $v;
        }
        if (!$new) {
            return ['ok' => true, 'message' => 'Nothing was changed.', 'field' => '', 'changed' => []];
        }
        try {
            parent_details_ensure($pdo); // tables first: making one ends a transaction
        } catch (PDOException $e) {
            error_log('parent details: ' . $e->getMessage());
            return $no('This cannot be saved at the moment. Please tell the school office: the school\'s database needs its update.');
        }
        if (!parent_contact_lock($pdo)) {
            return $no('The school is saving another account at this moment. Please press Save again.');
        }
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT * FROM parents WHERE id = ? FOR UPDATE');
            $st->execute([$parentId]);
            $old = $st->fetch(PDO::FETCH_ASSOC);
            $st = $pdo->prepare('SELECT phone2 FROM parent_details WHERE parent_id = ? FOR UPDATE');
            $st->execute([$parentId]);
            $now = ['phone2' => (string) $st->fetchColumn()] + array_map('parent_details_text', $old ?: []);
            $stop = null;
            foreach ($new as $k => $v) {
                if ($now[$k] === $v) {
                    unset($new[$k]); // saved already, e.g. the button was pressed twice
                } elseif ($now[$k] !== parent_details_text($was[$k] ?? '')) {
                    $stop = $stop ?? $no($fields[$k][0] . ' was changed somewhere else since you opened this page. It is now: ' . ($now[$k] !== '' ? $now[$k] : 'empty') . '. Check it and save again.', $k);
                }
            }
            $phone = array_key_exists('phoneNumber', $new) ? $new['phoneNumber'] : null;
            if (!$stop && $phone !== null) {
                if ($phone === '' && $now['email'] === '') {
                    $stop = $no('You sign in with your phone number, so it cannot be empty. Add an email address first.', 'phoneNumber');
                } elseif ($password === '') {
                    $stop = $no('To change your phone number, type your present password too.', 'password');
                } elseif (($wrong = parent_details_password($old, $password)) !== '') {
                    $stop = $no($wrong, 'password');
                } elseif (array_filter(phone_parents($pdo, $phone), static fn($p) => (int) $p['id'] !== $parentId)) { // only after the password: the answer says who has an account
                    $stop = $no('This phone number cannot be used for your account. If it is yours, ask the school office to change it.', 'phoneNumber');
                } elseif (parent_password_is_a_number(['phoneNumber' => $phone], $password)) {
                    $stop = $no('Your password is a phone number, and anyone may know that. Choose another password first (Change password), and then change your phone number.', 'phoneNumber');
                }
            }
            if ($stop) {
                $pdo->rollBack();
                parent_contact_lock($pdo, false);
                return $stop;
            }
            $cols = array_diff_key($new, ['phone2' => 1]);
            if ($cols) {
                $pdo->prepare('UPDATE parents SET ' . implode(', ', array_map(static fn($k) => "`$k` = ?", array_keys($cols))) . ' WHERE id = ?')
                    ->execute(array_merge(array_map(static fn($v) => $v !== '' ? $v : null, array_values($cols)), [$parentId]));
            }
            if (isset($new['phone2'])) {
                $pdo->prepare('INSERT INTO parent_details (parent_id, phone2, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE phone2 = VALUES(phone2), updated_at = VALUES(updated_at)')
                    ->execute([$parentId, $new['phone2'], date('Y-m-d H:i:s')]);
            }
            $pdo->commit();
            parent_contact_lock($pdo, false);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            parent_contact_lock($pdo, false);
            error_log('parent details: ' . $e->getMessage());
            return $no('Your details were not saved. Please try again.');
        }
        if (!$new) {
            return ['ok' => true, 'message' => 'Your details are saved.', 'field' => '', 'changed' => []];
        }
        if ($phone !== null) {
            parent_phone_changed($pdo, $old, $phone);
            if (($_SESSION['portal'] ?? '') === 'parent' && (int) ($_SESSION['user_id'] ?? 0) === $parentId) {
                $_SESSION['phone'] = $phone;
            }
        }
        $say = [];
        foreach ($new as $k => $v) {
            $say[] = $fields[$k][0] . ': ' . ($now[$k] !== '' ? $now[$k] : 'empty') . ' to ' . ($v !== '' ? $v : 'empty');
        }
        activity_log($pdo, 'parent', $parentId, $name, 'Parent changed own details', 'dashboard/my-details.php', implode('; ', $say));
        return ['ok' => true, 'message' => 'Your details are saved.' . ($phone ? " You can now sign in with $phone." : ''), 'field' => '', 'changed' => array_keys($new)];
    }

    // ---------- Email address ----------

    /** The change this parent asked for that still waits for the link, or null: id, new_email, created_at, expires_at. */
    function parent_email_waiting(PDO $pdo, int $parentId): ?array
    {
        try {
            $st = $pdo->prepare("SELECT id, new_email, created_at, expires_at FROM parent_email_changes WHERE parent_id = ? AND state = 'waiting' AND expires_at > ? ORDER BY id DESC LIMIT 1");
            $st->execute([$parentId, date('Y-m-d H:i:s')]);
            return $st->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null; // no table yet
        }
    }

    /** Was this address given up by a parent who changed it here (another one than $except)? Then no other account can simply take it. */
    function parent_email_given_up(PDO $pdo, string $email, int $except = 0): bool
    {
        try {
            $st = $pdo->prepare("SELECT 1 FROM parent_email_changes WHERE LOWER(old_email) = LOWER(?) AND state = 'done' AND parent_id <> ? LIMIT 1");
            $st->execute([trim($email), $except]);
            return (bool) $st->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }

    /** The secret in the link: a random part, and a part that fits only the present password. After a new password the link does not work any more. */
    function parent_email_token(string $random, string $passwordHash): string
    {
        return $random . substr(hash('sha256', $random . '|' . $passwordHash), 0, 24);
    }

    /** Sends the link to the new address. Nothing about the account changes yet. Answers as parent_details_save(). */
    function parent_email_ask(PDO $pdo, array $school, int $parentId, string $name, string $email, string $password): array
    {
        $say = static fn(bool $ok, string $message, string $field = 'email'): array => ['ok' => $ok, 'message' => $message, 'field' => $field, 'changed' => []];
        $email = mb_strtolower(trim($email));
        if ($email === '' || strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $say(false, 'Please type the whole email address. It looks like name@example.com.');
        }
        $st = $pdo->prepare('SELECT * FROM parents WHERE id = ? AND COALESCE(status, 1) = 1');
        $st->execute([$parentId]);
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!$p) {
            return $say(false, 'Your account was not found. Please sign in again.');
        }
        $old = trim((string) $p['email']);
        if (mb_strtolower($old) === $email) {
            return $say(false, 'This is already your email address.');
        }
        if ($password === '') {
            return $say(false, 'Please type your present password too.', 'email_password');
        }
        if (($wrong = parent_details_password($p, $password)) !== '') {
            return $say(false, $wrong, 'email_password');
        }
        if (parent_by_email($pdo, $email, $parentId) || parent_email_given_up($pdo, $email, $parentId)) {
            return $say(false, 'This email address cannot be used for your account. If it is yours, ask the school office to change it.');
        }
        // Only link to an address the school really uses (as in acct_forgot_page).
        if (!app_request_host_trusted($school)) {
            error_log('parent email change: link not sent, unknown web address "' . app_request_host() . '"');
            return $say(false, 'The email could not be sent. Please ask the school office to change your email address.');
        }
        try {
            parent_details_ensure($pdo);
        } catch (PDOException $e) {
            error_log('parent email change: ' . $e->getMessage());
            return $say(false, 'This cannot be saved at the moment. Please tell the school office: the school\'s database needs its update.');
        }
        $token = parent_email_token(bin2hex(random_bytes(20)), (string) $p['password']);
        $now = date('Y-m-d H:i:s');
        try {
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM parents WHERE id = ? FOR UPDATE')->execute([$parentId]); // two tabs: one after the other
            $st = $pdo->prepare('SELECT COUNT(*) FROM parent_email_changes WHERE parent_id = ? AND created_at > ?');
            $st->execute([$parentId, date('Y-m-d H:i:s', time() - 86400)]);
            if ((int) $st->fetchColumn() >= PARENT_EMAIL_PER_DAY) {
                $pdo->rollBack();
                return $say(false, 'You asked for too many links today. Please try again tomorrow, or ask the school office.');
            }
            $pdo->prepare("UPDATE parent_email_changes SET state = 'replaced' WHERE parent_id = ? AND state = 'waiting'")->execute([$parentId]);
            $pdo->prepare("INSERT INTO parent_email_changes (parent_id, old_email, new_email, token_hash, state, created_at, expires_at) VALUES (?, ?, ?, ?, 'waiting', ?, ?)")
                ->execute([$parentId, $old, $email, hash('sha256', $token), $now, date('Y-m-d H:i:s', time() + PARENT_EMAIL_HOURS * 3600)]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('parent email change: ' . $e->getMessage());
            return $say(false, 'The email could not be sent. Please try again.');
        }
        $sent = acct_mail($school, $email, $school['name'] . ': confirm your email address', [
            'title' => 'Confirm your email address',
            'preheader' => 'Press the button to use this address for your parent account.',
            'greeting' => 'Dear ' . (trim((string) $p['firstName']) ?: 'parent') . ',',
            'text' => 'You asked to use this email address for your parent account at ' . $school['name'] . ".\n\nPress the button to confirm it. The link works for " . PARENT_EMAIL_HOURS . ' hours.',
            'button' => ['label' => 'Confirm this address', 'url' => acct_app_url('parent') . 'confirm-email.php?token=' . $token],
            'note' => 'If you did not ask for this, you can ignore this email. Nothing has changed.',
        ]);
        if (!$sent) {
            $pdo->prepare("UPDATE parent_email_changes SET state = 'unsent' WHERE id = ? AND state = 'waiting'")->execute([$id]);
            return $say(false, 'The email could not be sent. Please check the address and try again, or ask the school office.');
        }
        return $say(true, 'The email is on its way. Your address changes only when you press the button in it. Look in your spam folder too.');
    }

    /** The parent takes back a change that still waits: the link stops working. */
    function parent_email_stop(PDO $pdo, int $parentId): void
    {
        try {
            $pdo->prepare("UPDATE parent_email_changes SET state = 'stopped' WHERE parent_id = ? AND state = 'waiting'")->execute([$parentId]);
        } catch (Throwable $e) {
            // no table yet: nothing waits
        }
    }

    /** The change a link stands for, with the parent's name, or null when it is wrong, used or too old. */
    function parent_email_lookup(PDO $pdo, string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }
        try {
            $st = $pdo->prepare("SELECT c.*, TRIM(CONCAT(p.firstName, ' ', COALESCE(p.lastName, ''))) AS name, p.password FROM parent_email_changes c INNER JOIN parents p ON p.id = c.parent_id AND COALESCE(p.status, 1) = 1
                WHERE c.token_hash = ? AND c.state = 'waiting' AND c.expires_at > ?");
            $st->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
            $c = $st->fetch(PDO::FETCH_ASSOC);
            return $c && hash_equals(parent_email_token(substr($token, 0, 40), (string) $c['password']), $token) ? array_diff_key($c, ['password' => 1]) : null;
        } catch (Throwable $e) {
            return null; // no table: no link was ever sent
        }
    }

    /** The button on the page of the link was pressed: the address is changed. '' or what is wrong. */
    function parent_email_confirm(PDO $pdo, array $school, string $token): string
    {
        $gone = 'This link does not work any more. Ask for a new one under My details.';
        $c = parent_email_lookup($pdo, $token);
        if (!$c) {
            return $gone;
        }
        acct_ensure($pdo);
        require_once __DIR__ . '/admin-permissions.php';
        admin_perm_ensure($pdo); // the applications below are remembered there
        require_once dirname(__DIR__) . '/parent/includes/own-application.php';
        if (!parent_contact_lock($pdo)) {
            return 'One moment, please. Press the button again.';
        }
        $id = (int) $c['parent_id'];
        $wrong = '';
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT * FROM parents WHERE id = ? AND COALESCE(status, 1) = 1 FOR UPDATE');
            $st->execute([$id]);
            $p = $st->fetch(PDO::FETCH_ASSOC);
            $st = $pdo->prepare('SELECT state FROM parent_email_changes WHERE id = ? FOR UPDATE');
            $st->execute([(int) $c['id']]);
            if (!$p || $st->fetchColumn() !== 'waiting' || !hash_equals(parent_email_token(substr($token, 0, 40), (string) $p['password']), $token) || strcasecmp(trim((string) $p['email']), (string) $c['old_email']) !== 0) {
                $wrong = $gone; // pressed twice, or the address or the password was changed in the meantime
            } elseif (parent_by_email($pdo, (string) $c['new_email'], $id) || parent_email_given_up($pdo, (string) $c['new_email'], $id)) {
                $wrong = 'This email address cannot be used for your account. Please ask the school office.';
            }
            if ($wrong === '') {
                // Applications made with the old address stay theirs: they are remembered for the account.
                if ((string) $c['old_email'] !== '') {
                    $st = $pdo->prepare('SELECT * FROM applications WHERE email = ?');
                    $st->execute([(string) $c['old_email']]);
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $a) {
                        if (parent_app_can_open($pdo, $id, $a)) {
                            parent_app_remember($pdo, $id, (string) $a['ref']);
                        }
                    }
                }
                $pdo->prepare('UPDATE parents SET email = ? WHERE id = ?')->execute([(string) $c['new_email'], $id]);
                $pdo->prepare("UPDATE parent_email_changes SET state = 'done' WHERE id = ?")->execute([(int) $c['id']]);
                // A "Forgot password?" link that went to the old address stops working.
                $pdo->prepare("UPDATE account_password_resets SET used_at = NOW() WHERE account_type = 'parent' AND account_id = ? AND used_at IS NULL")->execute([$id]);
                $pdo->commit();
            } else {
                $pdo->rollBack();
            }
            parent_contact_lock($pdo, false);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            parent_contact_lock($pdo, false);
            error_log('parent email confirm: ' . $e->getMessage());
            return 'Your email address was not changed. Please press the button again.';
        }
        if ($wrong !== '') {
            return $wrong;
        }
        if (($_SESSION['portal'] ?? '') === 'parent' && (int) ($_SESSION['user_id'] ?? 0) === $id) {
            $_SESSION['email'] = (string) $c['new_email'];
        }
        activity_log($pdo, 'parent', $id, (string) $c['name'], 'Parent changed own email address', 'confirm-email.php', 'Email address: ' . ($c['old_email'] !== '' ? $c['old_email'] : 'empty') . ' to ' . $c['new_email']);
        if ((string) $c['old_email'] !== '') {
            acct_mail($school, (string) $c['old_email'], $school['name'] . ': your email address was changed', [
                'title' => 'Your email address was changed',
                'preheader' => 'Your parent account now uses another email address.',
                'greeting' => 'Dear ' . ($c['name'] ?: 'parent') . ',',
                'text' => 'Your parent account at ' . $school['name'] . ' now uses another email address. Emails from the school go there from now on.',
                'note' => 'If this was not you, please tell the school office at once.',
            ]);
        }
        return '';
    }
}

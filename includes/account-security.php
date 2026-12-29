<?php
/**
 * Passwords for every portal: temporary staff passwords, "forgot password"
 * links and the pages that go with them.
 *
 * Accounts live in three tables:
 *   staff        staffs       (staff portal and admin portal)
 *   parent       parents      (parent portal)
 *   super-admin  super_admin  (super-admin portal)
 *
 * Reset links carry a random token; only its SHA-256 hash is stored
 * (account_password_resets), it expires after an hour and works once.
 * Staff given a temporary password (or still using their email address as
 * their password) must choose a new one at their next sign-in.
 */

require_once __DIR__ . '/school-logo.php';
require_once __DIR__ . '/login-guard.php';
require_once __DIR__ . '/table-make.php';

if (!function_exists('acct_ensure')) {
    define('ACCT_TABLES', ['staff' => 'staffs', 'parent' => 'parents', 'super-admin' => 'super_admin']);
    define('ACCT_RESET_MINUTES', 60);

    /** Adds what this needs (also done by the migration). */
    function acct_ensure(PDO $pdo): void
    {
        static $done = false;
        if ($done || (($_SESSION['acct_schema_v'] ?? 0) === 1)) {
            return;
        }
        table_make($pdo, "CREATE TABLE IF NOT EXISTS account_password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            account_type VARCHAR(20) NOT NULL,
            account_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_token (token_hash),
            KEY idx_account (account_type, account_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $st = $pdo->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'staffs' AND COLUMN_NAME = 'must_change_password'");
        if (!$st->fetchColumn()) {
            $pdo->exec('ALTER TABLE staffs ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0');
        }
        $done = true;
        $_SESSION['acct_schema_v'] = 1;
    }

    /** Why a new password is not acceptable, or null if it is fine. */
    function acct_password_problem(string $pw, string $confirm, string $email = ''): ?string
    {
        if (strlen($pw) < 8) {
            return 'The password must be at least 8 characters.';
        }
        if (strlen($pw) > 200) {
            return 'The password is too long.';
        }
        if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
            return 'The password must contain at least one letter and one number.';
        }
        if ($email !== '' && strcasecmp($pw, $email) === 0) {
            return 'Do not use your email address as your password.';
        }
        if ($pw !== $confirm) {
            return 'The two passwords do not match.';
        }
        return null;
    }

    /** A temporary password that is easy to read out or type, e.g. "Kp7m-4Rx9". */
    function acct_temp_password(): string
    {
        $letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';
        $all = $letters . $digits;
        do {
            $s = '';
            for ($i = 0; $i < 8; $i++) {
                $s .= $all[random_int(0, strlen($all) - 1)];
            }
        } while (!preg_match('/[A-Za-z]/', $s) || !preg_match('/\d/', $s));
        return substr($s, 0, 4) . '-' . substr($s, 4);
    }

    /** Gives a staff member a new temporary password (they must change it at sign-in). Returns it. */
    function staff_issue_password(PDO $pdo, int $staffId): string
    {
        acct_ensure($pdo);
        $plain = acct_temp_password();
        $own = !$pdo->inTransaction(); // all or nothing: the old password stays if this fails
        if ($own) {
            $pdo->beginTransaction();
        }
        try {
            $pdo->prepare('UPDATE staffs SET password = ?, must_change_password = 1 WHERE id = ?')
                ->execute([password_hash($plain, PASSWORD_DEFAULT), $staffId]);
            $pdo->prepare("UPDATE account_password_resets SET used_at = NOW() WHERE account_type = 'staff' AND account_id = ? AND used_at IS NULL")
                ->execute([$staffId]);
            if ($own) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($own && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        acct_unlock($pdo, 'staff', $staffId);
        return $plain;
    }

    /** True when a signed-in staff member must pick a new password first. */
    function staff_needs_new_password(array $user, string $typedPassword): bool
    {
        return !empty($user['must_change_password'])
            || strcasecmp($typedPassword, (string) ($user['email'] ?? '')) === 0;
    }

    /**
     * True when a parent signed in with their own phone number as the password. Accounts the
     * school makes for parents start that way (email + phone number is all it takes to get in),
     * so the parent is asked to choose a private password before using the portal.
     * Spaces, "+", brackets and dashes do not count, and +234 803... is the same as 0803...
     */
    function parent_needs_new_password(array $user, string $typedPassword): bool
    {
        $phone = trim((string) ($user['phoneNumber'] ?? ''));
        $typed = trim($typedPassword);
        if ($phone === '' || $typed === '') {
            return false;
        }
        if (strcasecmp($typed, $phone) === 0) {
            return true;
        }
        if (preg_match('/[^\d\s+().\-]/', $typed)) {
            return false; // has letters or other signs: a password the parent made up
        }
        $t = preg_replace('/\D+/', '', $typed);
        $p = preg_replace('/\D+/', '', $phone);
        if ($t === '' || $p === '') {
            return false;
        }
        return $t === $p || (strlen($t) >= 10 && strlen($p) >= 10 && substr($t, -10) === substr($p, -10));
    }

    /** Sets a new password for an account and ends any pending reset links. */
    /** A new password works at once, also after too many wrong tries. */
    function acct_unlock(PDO $pdo, string $type, int $id): void
    {
        try {
            require_once __DIR__ . '/login-guard.php';
            $st = $pdo->prepare('SELECT email FROM ' . ACCT_TABLES[$type] . ' WHERE id = ?');
            $st->execute([$id]);
            $email = mb_strtolower(trim((string) $st->fetchColumn()));
            login_guard_clear($type, $email !== '' ? $email : "$type #$id"); // as in parent_guard_key()
            if ($type === 'parent') {
                login_guard_clear('parent-details', "parent #$id"); // wrong tries in My details and Change password
                try { // a link to change the email address does not outlive the password it was asked with (parent_email_token)
                    $pdo->prepare("UPDATE parent_email_changes SET state = 'stopped' WHERE parent_id = ? AND state = 'waiting'")->execute([$id]);
                } catch (PDOException $e) {
                    // no table yet: nothing waits
                }
            }
        } catch (Throwable $e) {
            error_log('Sign-in lock: ' . $e->getMessage());
        }
    }

    function acct_set_password(PDO $pdo, string $type, int $id, string $pw): void
    {
        acct_ensure($pdo);
        $table = ACCT_TABLES[$type];
        $extra = $type === 'staff' ? ', must_change_password = 0' : '';
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE $table SET password = ?$extra WHERE id = ?")->execute([$hash, $id]);
        $pdo->prepare('UPDATE account_password_resets SET used_at = NOW() WHERE account_type = ? AND account_id = ? AND used_at IS NULL')
            ->execute([$type, $id]);
        acct_unlock($pdo, $type, $id);
        // Every other device signed in to this account is signed out at its next page
        // (includes/session-check.php). The one that made the change stays signed in.
        $portal = (string) ($_SESSION['portal'] ?? '');
        if ((int) ($_SESSION['user_id'] ?? 0) === $id && (ACCT_TABLES[$portal === 'admin' ? 'staff' : $portal] ?? '') === $table) {
            require_once __DIR__ . '/session-check.php';
            account_password_mark($hash);
            require_once __DIR__ . '/stay-signed-in.php';
            stay_password_changed($pdo, $type, $id, $hash); // the same for "Stay logged in"
        }
    }

    /**
     * URL of a folder of this app (e.g. "staffs/"), worked out from the
     * current request so it is right on any domain or sub-folder.
     */
    function acct_app_url(string $folder): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $origin = ($https ? 'https' : 'http') . '://' . $host;
        $root = str_replace('\\', '/', dirname(__DIR__));
        $file = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $name = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $folder = trim($folder, '/');
        if ($file !== '' && strpos($file, $root . '/') === 0) {
            $rel = substr($file, strlen($root));          // "/super-admin/hr/save-staff.php"
            if ($rel !== '' && substr($name, -strlen($rel)) === $rel) {
                $base = substr($name, 0, -strlen($rel));  // "" or "/strad"
                return $origin . $base . '/' . ($folder === '' ? '' : $folder . '/');
            }
            // This portal has its own domain (e.g. parent.school.com): its folder is the web root.
            $top = explode('/', ltrim($rel, '/'))[0];
            if ($top === $folder) {
                return $origin . '/';
            }
        }
        return $origin . '/' . ($folder === '' ? '' : $folder . '/');
    }

    /** URL of the page next to the current one (same folder). */
    function acct_here_url(string $page): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
        return ($https ? 'https' : 'http') . '://' . $host . $dir . '/' . $page;
    }

    /** $body: plain text, or email parts (see includes/email-layout.php) for the school's email design. */
    function acct_mail(array $school, string $to, string $subject, string|array $body): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || empty($school['mail_from'])) {
            return false;
        }
        $headers = 'From: ' . $school['mail_from'] . "\r\n";
        if (is_array($body)) {
            require_once __DIR__ . '/email-layout.php';
            [$mh, $body] = email_build($body);
            $headers .= $mh;
        } else {
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        }
        try {
            return (bool) app_mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        } catch (Throwable $e) {
            error_log('mail failed: ' . $e->getMessage());
            return false;
        }
    }

    /** Emails a staff member how to sign in. */
    function staff_send_login_email(array $school, array $staff, string $plain, bool $isReset): bool
    {
        $name = trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? '')) ?: 'there';
        // Someone who only has the admin portal must be sent there.
        $adminOnly = (int) ($staff['admin'] ?? 0) === 1 && (int) ($staff['privilege'] ?? 3) !== 3;
        $portal = $adminOnly ? 'admin portal' : 'staff portal';
        $parts = [
            'title' => $isReset ? "Your $portal password was reset" : "Welcome to the $portal",
            'preheader' => $isReset ? 'Here is your new temporary password.' : 'Your sign-in details for the ' . $school['name'] . " $portal.",
            'greeting' => 'Dear ' . $name . ',',
            'text' => $isReset
                ? 'Your password for the ' . $school['name'] . " $portal has been reset. Use the details below to sign in."
                : 'An account has been created for you on the ' . $school['name'] . " $portal. Use the details below to sign in.",
            'rows' => [['Email', (string) $staff['email']], ['Temporary password', $plain]],
            'button' => ['label' => "Sign in to the $portal", 'url' => acct_app_url($adminOnly ? 'admin' : 'staffs') . 'login.php'],
            'note' => "You will be asked to choose your own password when you sign in.\nIf you did not expect this email, please contact the school office.",
        ];
        return acct_mail($school, (string) $staff['email'], $school['name'] . ": your $portal sign-in", $parts);
    }

    /**
     * Issues a temporary password, optionally emails it, and keeps it in the
     * session so the next page can show it once. Returns the flash.
     */
    function staff_issue_and_flash(PDO $pdo, array $school, int $staffId, bool $email, bool $isReset): array
    {
        $st = $pdo->prepare('SELECT id, first_name, last_name, email, admin, privilege FROM staffs WHERE id = ?');
        $st->execute([$staffId]);
        $staff = $st->fetch(PDO::FETCH_ASSOC);
        if (!$staff) {
            throw new RuntimeException('Staff member not found.');
        }
        $plain = staff_issue_password($pdo, $staffId);
        $sent = null;
        if ($email) {
            try {
                $sent = staff_send_login_email($school, $staff, $plain, $isReset);
            } catch (Throwable $e) {
                error_log('staff login email: ' . $e->getMessage());
                $sent = false;
            }
        }
        return $_SESSION['staff_login_flash'] = [
            'id' => $staffId,
            'name' => trim($staff['first_name'] . ' ' . $staff['last_name']),
            'email' => (string) $staff['email'],
            'password' => $plain,
            'sent' => $sent,
            'reset' => $isReset,
            // Shown only on the page the browser is sent to next (?login=key), within 15 minutes.
            'key' => bin2hex(random_bytes(8)),
            'at' => time(),
        ];
    }

    /** Shows (once) the temporary password just issued, as a Bootstrap alert. */
    function staff_login_flash_html(int $staffId = 0): string
    {
        $f = $_SESSION['staff_login_flash'] ?? null;
        if (!$f) {
            return '';
        }
        if (time() - (int) ($f['at'] ?? 0) > 900) {
            unset($_SESSION['staff_login_flash']); // never shown in time: drop it
            return '';
        }
        if (($staffId && (int) $f['id'] !== $staffId) || !hash_equals((string) ($f['key'] ?? ''), (string) ($_GET['login'] ?? ''))) {
            return '';
        }
        unset($_SESSION['staff_login_flash']);
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $mail = $f['sent'] === true ? ' The sign-in details were also emailed to ' . $e($f['email']) . '.'
            : ($f['sent'] === false ? ' <strong>The email could not be sent</strong>, so please pass this on yourself.' : '');
        return '<div class="alert alert-success" role="alert">'
            . '<strong>' . ($f['reset'] ? 'New temporary password for ' : 'Staff portal sign-in for ') . $e($f['name']) . '</strong><br>'
            . 'Email: <code>' . $e($f['email']) . '</code> &nbsp; Temporary password: <code class="h6" style="user-select:all">' . $e($f['password']) . '</code>'
            . ' <button type="button" class="btn btn-sm btn-light ml-1" onclick="navigator.clipboard&&navigator.clipboard.writeText(' . $e(json_encode($f['password'])) . ');this.textContent=\'Copied\'">Copy</button><br>'
            . '<small>This is shown only once. ' . $e($f['name']) . ' will be asked to choose their own password at first sign-in.' . $mail . '</small></div>';
    }

    // ---------- Forgot password ----------

    /**
     * Emails a reset link if the address belongs to an active account. Says
     * nothing about whether it does (so the form cannot be used to find
     * out who has an account). At most 3 links per account per hour.
     */
    function acct_reset_request(PDO $pdo, string $type, string $email, array $school, string $resetPageUrl): void
    {
        acct_ensure($pdo);
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || demo_email($email)) {
            return; // demo logins are shared: their password is never reset by email
        }
        $table = ACCT_TABLES[$type];
        $st = $pdo->prepare("SELECT * FROM $table WHERE LOWER(email) = ? AND COALESCE(status, 1) = 1 LIMIT 1");
        $st->execute([$email]);
        $acct = $st->fetch(PDO::FETCH_ASSOC);
        if (!$acct) {
            return;
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM account_password_resets WHERE account_type = ? AND account_id = ? AND created_at > NOW() - INTERVAL 1 HOUR');
        $st->execute([$type, (int) $acct['id']]);
        if ((int) $st->fetchColumn() >= 3) {
            return;
        }
        $token = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO account_password_resets (account_type, account_id, token_hash, expires_at)
            VALUES (?, ?, ?, NOW() + INTERVAL ' . ACCT_RESET_MINUTES . ' MINUTE)')
            ->execute([$type, (int) $acct['id'], hash('sha256', $token)]);
        $first = trim((string) ($acct['first_name'] ?? $acct['firstName'] ?? ''));
        $body = [
            'title' => 'Reset your password',
            'preheader' => 'Use this link within the next hour to choose a new password.',
            'greeting' => 'Dear ' . ($first !== '' ? $first : 'user') . ',',
            'text' => 'Someone asked to reset the password for your ' . $school['name'] . " account.\n\nTo choose a new password, use the button below within the next hour.",
            'button' => ['label' => 'Choose a new password', 'url' => $resetPageUrl . '?token=' . $token],
            'note' => 'If you did not ask for this, you can ignore this email. Your password has not changed.',
        ];
        $GLOBALS['demo_real_send'] = ($acct['type'] ?? '') === 'super_admin'; // works on the demo website too
        try {
            acct_mail($school, (string) $acct['email'], $school['name'] . ': reset your password', $body);
        } finally {
            unset($GLOBALS['demo_real_send']);
        }
    }

    /** The account a reset token belongs to, or null if it is wrong, used or expired. */
    function acct_reset_lookup(PDO $pdo, string $type, string $token): ?array
    {
        acct_ensure($pdo);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $st = $pdo->prepare('SELECT * FROM account_password_resets WHERE token_hash = ? AND account_type = ? AND used_at IS NULL AND expires_at > NOW()');
        $st->execute([hash('sha256', $token), $type]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            return null;
        }
        $table = ACCT_TABLES[$type];
        $st = $pdo->prepare("SELECT * FROM $table WHERE id = ? AND COALESCE(status, 1) = 1");
        $st->execute([(int) $r['account_id']]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ---------- Pages ----------

    function acct_csrf(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function acct_csrf_ok(): bool
    {
        return hash_equals(acct_csrf(), (string) ($_POST['csrf_token'] ?? ''));
    }

    /**
     * A standalone page (forgot / reset / change password), drawn with the same
     * design as the portal's sign-in page (includes/login-page.php).
     */
    function acct_page(string $school, string $portal, string $title, string $bodyHtml): void
    {
        require_once __DIR__ . '/login-page.php';
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer'); // keeps a reset link's token out of other sites' logs
        $looks = [
            'Staff portal' => [['#0f766e', '#0ea5e9', '#6366f1'], 'Ready to', 'inspire today?'],
            'Admin portal' => [['#1e40af', '#0891b2', '#10b981'], 'Welcome back,', 'Admin'],
            'Super admin portal' => [['#3730a3', '#1A66E0', '#06b6d4'], 'Lead the', 'whole school'],
            'Student portal' => [['#1d4ed8', '#7c3aed', '#db2777'], 'Your school,', 'in your pocket'],
            'Parent portal' => [['#c2410c', '#ec4899', '#8b5cf6'], 'Follow the', 'learning journey'],
        ];
        [$palette, $pre, $headline] = $looks[$portal] ?? [['#1A66E0', '#06b6d4', '#6366f1'], 'Welcome to', $portal];
        // Back never asks to send the form again ("Confirm Form Resubmission").
        $sent = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? '<script>try{history.replaceState(history.state,"",location.href)}catch(e){}</script>' : '';
        $card = $sent . '<div class="card acct">'
            . '<span class="portal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . '<rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>' . $e($portal) . '</span>'
            . $bodyHtml
            . '<div class="foot">Powered by <b>STRAD Africa</b> &middot; &copy; ' . date('Y') . '</div>'
            . '</div>'
            . '<style>
                .acct h2 { margin: 14px 0 6px; font-size: 1.6rem; font-weight: 800; line-height: 1.2; }
                .acct p { margin: 0 0 16px; line-height: 1.5; color: #374151; }
                .acct p.muted { color: var(--muted); font-size: .95rem; }
                .acct label { display: block; margin: 14px 0 6px; font-size: .85rem; font-weight: 700; color: #374151; }
                .acct input[type=email], .acct input[type=password], .acct input[type=text] { width: 100%; height: 52px; padding: 0 16px; border: 2px solid var(--line);
                  border-radius: 14px; font: inherit; font-size: 1rem; color: var(--ink); background: #fafbfc; transition: border-color .2s, box-shadow .2s; }
                .acct input:focus { outline: none; border-color: var(--c2); background: #fff; box-shadow: 0 0 0 5px color-mix(in srgb, var(--c2) 16%, transparent); }
                .acct form .btn { margin-top: 22px; }
                .acct .msg { min-height: 0; margin: 0 0 14px; padding: 11px 14px; border-radius: 12px; text-align: left; font-size: .92rem; }
                .acct .msg.ok { background: #ecfdf5; color: #047857; } .acct .msg.bad { background: #fef2f2; color: #b91c1c; }
                .acct .msg.note { background: #e7f5ff; color: #015580; }
                .acct .links { margin-top: 18px; text-align: center; font-size: .92rem; color: var(--muted); }
                .acct .links a { display: inline-block; padding: 13px 6px; margin: 0 2px; color: var(--c1); font-weight: 700; text-decoration: none; } .acct .links a:hover { text-decoration: underline; }
              </style>';
        render_login_page([
            'school' => $school,
            'portal' => $portal,
            'title' => $title,
            'headline_pre' => $pre,
            'headline' => $headline,
            'palette' => $palette,
            'card' => $card,
            'logo' => $portal === 'Student portal' ? 'app.php?f=logo&v=' : null,
        ]);
    }

    /** "Forgot password?" page: asks for an email and sends a link. */
    function acct_forgot_page(PDO $pdo, string $type, array $school, string $portal, string $resetPage = 'reset-password.php'): void
    {
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $msg = '';
        $sent = false;
        $demo = demo_on(); // its people are made up: only the main account of the website gets a real email
        $typed = $_SERVER['REQUEST_METHOD'] === 'POST' && is_string($_POST['email'] ?? '') ? trim((string) ($_POST['email'] ?? '')) : '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!acct_csrf_ok()) {
                $msg = '<div class="msg bad">Your session expired. Please try again.</div>';
            } else {
                $wait = (int) ($_SESSION['acct_forgot_wait'] ?? 0);
                if ($typed === '') {
                    $msg = '<div class="msg bad" role="alert">Please type your email address.</div>';
                } elseif ($type === 'parent' && !str_contains($typed, '@') && preg_match('/\d{7}/', preg_replace('/\D+/', '', $typed))) {
                    $msg = '<div class="msg bad" role="alert">We can only send the link by email. If you sign in with your phone number, ask the school office for a new sign-in slip.</div>';
                } elseif (!filter_var($typed, FILTER_VALIDATE_EMAIL)) {
                    $msg = '<div class="msg bad" role="alert">That email address is not complete. It looks like name@example.com.</div>';
                } elseif ($wait > time()) {
                    $msg = '<div class="msg bad" role="alert">Please wait a few seconds, then press the button again.</div>';
                } else {
                    $_SESSION['acct_forgot_wait'] = time() + 20;
                    try {
                        // Only link to an address the school really uses, so a forged Host header
                        // cannot send the reset link (and its token) to someone else's site.
                        if (!app_request_host_trusted($school)) {
                            throw new RuntimeException('reset link not sent: unknown web address "' . app_request_host()
                                . '". Add it to APP_HOSTS in .env, or sign in to the staff/admin portal once at this address.');
                        }
                        acct_reset_request($pdo, $type, $typed, $school, acct_here_url($resetPage));
                    } catch (Throwable $ex) {
                        error_log('forgot-password: ' . $ex->getMessage());
                    }
                    // The same words whether or not an account exists, so nobody can find out who has one.
                    $sent = true;
                    $msg = '<div class="msg ok" role="status">If an account uses that email address, a link to reset the password is on its way. '
                        . 'It works for one hour. Check your spam folder if it does not arrive.</div>';
                    if ($demo && $type !== 'super-admin') {
                        $msg = '<div class="msg ok" role="status">In your own school, a link to reset the password would now be on its way to that email address. In the demo nothing is sent.</div>';
                    }
                }
            }
        }
        acct_page($school['name'], $portal, 'Forgot password', '<h2>Forgot your password?</h2>'
            . '<p class="muted">Enter the email address you sign in with and we will email you a link to choose a new password.</p>'
            . ($demo ? '<div class="msg note">This is the demo: no email or SMS really leaves' . ($type === 'super-admin' ? ' for the demo accounts' : '') . ', so no link will arrive. The sign-in page shows how to sign in to the demo.</div>' : '')
            . $msg
            . '<form method="post" novalidate><input type="hidden" name="csrf_token" value="' . $e(acct_csrf()) . '">'
            . '<label for="email">Email address</label><input type="email" id="email" name="email" value="' . ($sent ? '' : $e($typed)) . '" placeholder="you@example.com" required autocomplete="email" autofocus>'
            . '<button type="submit" class="btn">Send reset link</button></form>'
            . ($type === 'parent' ? '<p class="muted" style="margin:18px 0 0"><b>No email address?</b> Ask the school office for a new sign-in slip. It has a new password for you.</p>' : '')
            . '<div class="links"><a href="login.php">Back to sign in</a></div>');
    }

    /** Reset page opened from the emailed link. */
    function acct_reset_page(PDO $pdo, string $type, array $school, string $portal): void
    {
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
        $acct = acct_reset_lookup($pdo, $type, $token);
        if (!$acct) {
            acct_page($school['name'], $portal, 'Reset password', '<h2>This link has expired</h2>'
                . '<p>Reset links work once, for one hour. Please ask for a new one.</p>'
                . '<div class="links"><a href="forgot-password.php">Send a new link</a> &middot; <a href="login.php">Sign in</a></div>');
            return;
        }
        $msg = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $pw = (string) ($_POST['password'] ?? '');
            $problem = acct_csrf_ok() ? acct_password_problem($pw, (string) ($_POST['confirm'] ?? ''), (string) $acct['email'])
                : 'Your session expired. Please try again.';
            if ($problem === null) {
                acct_set_password($pdo, $type, (int) $acct['id'], $pw);
                acct_page($school['name'], $portal, 'Password changed', '<h2>Password changed</h2>'
                    . '<div class="msg ok">Your new password is set. You can sign in with it now.</div>'
                    . '<div class="links"><a href="login.php">Sign in</a></div>');
                return;
            }
            $msg = '<div class="msg bad">' . $e($problem) . '</div>';
        }
        acct_page($school['name'], $portal, 'Reset password', '<h2>Choose a new password</h2>'
            . '<p class="muted">For ' . $e($acct['email']) . '. Use at least 8 characters, with letters and numbers.</p>'
            . $msg . acct_password_form($token));
    }

    function acct_password_form(string $token = '', bool $withCurrent = false): string
    {
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        return '<form method="post" novalidate><input type="hidden" name="csrf_token" value="' . $e(acct_csrf()) . '">'
            . ($token !== '' ? '<input type="hidden" name="token" value="' . $e($token) . '">' : '')
            . ($withCurrent ? '<label for="current">Current password</label><input type="password" id="current" name="current" required autocomplete="current-password">' : '')
            . '<label for="password">New password</label><input type="password" id="password" name="password" minlength="8" required autocomplete="new-password"' . ($withCurrent ? '' : ' autofocus') . '>'
            . '<label for="confirm">Type it again</label><input type="password" id="confirm" name="confirm" minlength="8" required autocomplete="new-password">'
            . '<button type="submit" class="btn">Save new password</button></form>';
    }

    /**
     * Change password for a signed-in staff member (staff or admin portal).
     * $home is where to go afterwards. When the change is required, there is
     * no way past this page except signing out.
     */
    function acct_staff_change_page(PDO $pdo, int $staffId, array $school, string $portal, string $home): void
    {
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        acct_ensure($pdo);
        $st = $pdo->prepare('SELECT id, email, password, first_name, must_change_password FROM staffs WHERE id = ?');
        $st->execute([$staffId]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        if (!$u) {
            header('Location: logout.php');
            exit;
        }
        $forced = !empty($_SESSION['must_change_password']);
        $msg = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $pw = (string) ($_POST['password'] ?? '');
            $problem = null;
            if (!acct_csrf_ok()) {
                $problem = 'Your session expired. Please try again.';
            } elseif (!password_verify((string) ($_POST['current'] ?? ''), (string) $u['password'])) {
                $problem = 'Your current password is not correct.';
            } elseif (password_verify($pw, (string) $u['password'])) {
                $problem = 'Choose a password different from the current one.';
            } else {
                $problem = acct_password_problem($pw, (string) ($_POST['confirm'] ?? ''), (string) $u['email']);
            }
            if ($problem === null) {
                acct_set_password($pdo, 'staff', $staffId, $pw);
                unset($_SESSION['must_change_password']);
                session_regenerate_id(true);
                header('Location: ' . $home);
                exit;
            }
            $msg = '<div class="msg bad">' . $e($problem) . '</div>';
        }
        $intro = $forced
            ? '<h2>Choose your own password</h2><p class="muted">You signed in with a temporary password (or your email address). '
              . 'Please choose a private password before you continue.</p>'
            : '<h2>Change password</h2><p class="muted">Use at least 8 characters, with letters and numbers.</p>';
        acct_page($school['name'], $portal, 'Change password', $intro . $msg . acct_password_form('', true)
            . '<div class="links">' . ($forced ? '' : '<a href="' . $e($home) . '">Cancel</a> &middot; ') . '<a href="logout.php">Sign out</a></div>');
    }

    /**
     * Change password for a signed-in parent. $home is the dashboard link.
     * $forced: the parent signed in with the phone number the school set as the first password
     * (parent_needs_new_password) and has to choose a private one before using the portal.
     */
    function acct_parent_change_page(PDO $pdo, int $parentId, array $school, string $home, bool $forced = false): void
    {
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $st = $pdo->prepare('SELECT id, email, password FROM parents WHERE id = ?');
        $st->execute([$parentId]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        if (!$u) {
            header('Location: logout.php');
            exit;
        }
        $msg = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $pw = (string) ($_POST['password'] ?? '');
            $guard = 'parent #' . $parentId; // wrong tries are counted together with those in My details (parent_details_password)
            if (!acct_csrf_ok()) {
                $problem = 'Your session expired. Please try again.';
            } elseif (($wait = login_guard_wait('parent-details', $guard)) > 0) {
                $problem = login_guard_message($wait, 'or sign out and use "Forgot password?"');
            } elseif (!password_verify((string) ($_POST['current'] ?? ''), (string) $u['password'])) {
                login_guard_fail('parent-details', $guard);
                $problem = 'Your current password is not correct.';
            } elseif (password_verify($pw, (string) $u['password'])) {
                $problem = 'Choose a password different from the current one.';
            } else {
                $problem = acct_password_problem($pw, (string) ($_POST['confirm'] ?? ''), (string) $u['email']);
            }
            if ($problem === null) {
                acct_set_password($pdo, 'parent', $parentId, $pw); // also ends any reset links
                unset($_SESSION['parent_must_change_password'], $_SESSION['parent_after_password_change']);
                session_regenerate_id(true);
                acct_page($school['name'], 'Parent portal', 'Password changed', '<h2>Password changed</h2>'
                    . '<div class="msg ok">Your new password is set. Use it the next time you sign in.</div>'
                    . '<div class="links"><a href="' . $e($home) . '">' . ($forced ? 'Continue to the portal' : 'Back to the dashboard') . '</a></div>');
                return;
            }
            $msg = '<div class="msg bad">' . $e($problem) . '</div>';
        }
        if ($forced) {
            $slip = (int) ($_SESSION['parent_must_change_password'] ?? 1) === 2; // a temporary password from a sign-in slip
            acct_page($school['name'], 'Parent portal', 'Choose your own password', '<h2>Choose your own password</h2>'
                . '<p class="muted">Welcome! ' . ($slip ? 'You signed in with the temporary password from the school. ' : 'The school set up your account with your phone number as its password. ')
                . 'To keep your children&rsquo;s information private, please choose your own password before you continue.</p>'
                . '<p class="muted">Your current password is the ' . ($slip ? 'temporary one' : 'phone number') . ' you just signed in with. '
                . 'For the new one, use at least 8 characters, with letters and numbers.</p>'
                . $msg . acct_password_form('', true)
                . '<div class="links"><a href="logout.php">Sign out</a></div>');
            return;
        }
        acct_page($school['name'], 'Parent portal', 'Change password', '<h2>Change password</h2>'
            . '<p class="muted">Use at least 8 characters, with letters and numbers.</p>'
            . $msg . acct_password_form('', true)
            . '<div class="links"><a href="' . $e($home) . '">Cancel</a> &middot; <a href="logout.php">Sign out</a></div>');
    }

    /** "../" prefix from the running page up to a portal folder (for redirects from shared settings files). */
    function acct_prefix_to(string $portalDir): string
    {
        $file = str_replace('\\', '/', realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) ?: '');
        $dir = str_replace('\\', '/', realpath($portalDir) ?: $portalDir);
        if ($file === '' || strpos($file, $dir . '/') !== 0) {
            return '';
        }
        return str_repeat('../', substr_count(substr($file, strlen($dir) + 1), '/'));
    }
}

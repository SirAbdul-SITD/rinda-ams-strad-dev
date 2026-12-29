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

require_once __DIR__ . '/table-make.php';

if (!function_exists('activity_log')) {
    define('ACTIVITY_LOG_SKIP_PAGES', '/^(fetch|get|check|search|load|lookup|push|staff-lookup|mark-messages-read|draft)[-_.]|^(class-remarks|ratings|scheme|bulk-subjects|bulk-teachers|bulk-fees|copy-types|class-move|export|students-export)\.php$/i');
    define('ACTIVITY_LOG_SECRET_FIELDS', '/pass|pwd|token|csrf|otp|secret|pin$|^pin|card|cvv|auth|signature|key$|^meet_link$/i');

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
        if ($done || $pdo->inTransaction()) { // making a table would end the transaction and save it
            return;
        }
        $done = true;
        try {
            table_make($pdo, "CREATE TABLE IF NOT EXISTS activity_log (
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
        $portal = $portal === 'staff' ? 'staffs' : $portal; // the name of the portal, as every other line has it
        if (trim((string) $userName) === '' && $userId !== null && $userId === (int) ($_SESSION['user_id'] ?? 0)) {
            $userName = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '')) ?: null;
        }
        if ($portal === 'super-admin' && $userName !== null && demo_site() && demo_on() && !demo_email($_SESSION['email'] ?? null)) {
            $userName = 'Main Account'; // demo visitors can read this list
        }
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
            if (preg_match('/^(account|acct)_?(number|no)$/i', $k)) { // bank accounts: only the end of the number
                $v = preg_replace('/[\s-]+/', '', $v);
                $v = strlen($v) > 5 ? 'ending ' . substr($v, -4) : '**';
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

    /** Is this message of a page ['type' => 'danger', 'message' => ...] or [words, kind] an error? */
    function activity_log_refusal(array $v): bool
    {
        $words = array_filter([$v['type'] ?? null, $v['message'] ?? null, $v[0] ?? null, $v[1] ?? null], 'is_string');
        // A warning can also say that it was saved, with a remark: only its words tell.
        return array_intersect(['error', 'danger'], $words) || (in_array('warning', $words, true)
            && preg_match('/nothing was |cannot be deleted|not found|could not be found|no longer exists|has already been|there is nobody|is not (here|marked)|^tick /i', implode(' ', $words)));
    }

    /** Did the page answer the form in place (no redirect) with an error? Pages keep it in one of these variables. */
    function activity_log_refused_here(): bool
    {
        if (http_response_code() !== 200) {
            return false;
        }
        foreach (['error', 'error_msg', 'errors', 'bad', 'flash', 'result', 'message'] as $name) {
            $v = $GLOBALS[$name] ?? null;
            if (is_array($v) ? ($name === 'errors' ? $v !== [] : activity_log_refusal($v))
                : is_string($v) && $v !== '' && (in_array($name, ['error', 'error_msg', 'errors', 'bad'], true) || strpos($v, 'alert-danger') !== false)) {
                return true;
            }
        }
        return false;
    }

    /** The error messages waiting for the next page: key => text. */
    function activity_log_errors(): array
    {
        $out = [];
        foreach ($_SESSION ?? [] as $k => $v) {
            if (is_array($v) && preg_match('/flash$|^message$/', (string) $k) && activity_log_refusal($v)) {
                $out[$k] = md5((string) json_encode($v));
            }
        }
        return $out;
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
        // The start of the answer tells whether a form without a page change was saved ({"success":false,...}).
        // Pieces go out at once (size 1), so nothing on the page changes.
        $start = '';
        ob_start(static function (string $piece) use (&$start): string {
            if (strlen($start) < 400) {
                $start .= substr($piece, 0, 400);
            }
            return $piece;
        }, 1);
        $before = activity_log_errors();
        register_shutdown_function(static function () use ($portal, $pdo, $page, $post, $files, $before, &$start): void {
            try {
                if ($pdo->inTransaction()) { // the page stopped halfway (time limit, error): half of its work must not be saved with this line
                    $pdo->rollBack();
                }
            } catch (PDOException $e) { // the database is gone, and with it the open work
                error_log('activity_log: ' . $e->getMessage());
                return;
            }
            $uid = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
            $name = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));
            if (($post['result'] ?? '') === 'not saved') {
                unset($post['result']); // these words are only ours to write
            }
            $summary = activity_log_summarise($post, $files);
            if ($summary === '' && !$files) {
                return; // empty POSTs from widgets
            }
            $status = http_response_code();
            if (preg_match('/^\s*\{[^{}]*?"(?:success|status|ok)"\s*:\s*(?:false|"(?:error|danger|failed|fail)")|^\s*\{[^{}]*?"message"\s*:\s*"Nothing was changed/', $start) || array_diff_assoc(activity_log_errors(), $before) || activity_log_refused_here() || !empty($GLOBALS['activity_refused'])) {
                $summary = 'result=not saved, ' . $summary;
            }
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
                // proper email address or a parent's phone number. Those are limited by includes/login-guard.php. Requests refused
                // before the password is looked at (no form token, locked out, nothing typed) are not
                // kept: anyone could send them without limit and fill the log.
                $code = http_response_code();
                if (!in_array($code, [401, 403], true) || !(filter_var($emailTried, FILTER_VALIDATE_EMAIL) || ($portal === 'parent' && preg_match('/^\+?[\d\s().\/-]{7,30}$/D', $emailTried)))) {
                    return;
                }
                activity_log(null, $portal, null, null, 'Sign-in failed', 'login', (str_contains($emailTried, '@') ? 'email=' : 'phone=') . $emailTried, $code);
            }
        });
    }

    /**
     * One line of the log in plain words for the home page ("Entered marks"), or '' when it says
     * nothing worth showing there: a page that was only opened, or a form that was refused.
     */
    function activity_log_words(string $action, string $page, ?int $status = null): string
    {
        $named = ['Fee payment recorded' => 'Recorded a payment', 'Fee payment voided' => 'Cancelled a payment', 'Fee discount given' => 'Gave a discount',
            'Fee extra charge added' => 'Added an extra charge', 'Fee reminder sent' => 'Sent a fee reminder', 'Hostel invoices created' => 'Created hostel invoices',
            'Invoice cancelled' => 'Cancelled an invoice', 'Invoices cancelled' => 'Cancelled invoices', 'Invoice put back' => 'Put back a cancelled invoice', 'Students billed' => 'Billed students',
            'Invoices created' => 'Created invoices', 'Invoice status changed' => 'Changed an invoice', 'Mark removed' => 'Removed a mark',
            'Class remarks saved' => 'Wrote result remarks',
            'Behaviour and skills saved' => 'Rated behaviour and skills', 'Scheme of work saved' => 'Wrote in a scheme of work', 'Scheme of work copied' => 'Copied a scheme of work',
            'Service payment recorded' => 'Recorded a payment', 'Service payment cancelled' => 'Cancelled a payment',
            'Moved to another class' => 'Moved students to a class',
            'Academic year added' => 'Added an academic year', 'Students imported' => 'Imported students', 'Student import undone' => 'Undid a student import',
            'Parent changed own details' => 'Changed their own details', 'Parent changed own email address' => 'Changed their own email address', 'Parent asked to link a child' => 'Asked to link a child', 'Parent request accepted' => 'Accepted the request of a parent', 'Parent request declined' => 'Declined the request of a parent'];
        if (!in_array($action, ['Form submitted', 'create', 'update', 'delete'], true)) {
            return $named[$action] ?? $action;
        }
        $file = basename($page, '.php');
        // These open a page, or write their own line (fee-payment).
        $quiet = ['student', 'edit_student', 'manage_parents', 'add_student_parent', 'parent', 'parents', 'students', 'link-student', 'class_management', 'message-parent',
            'student-assessment', 'subject-assessment', 'past-student-assessment', 'past-subject-assessment', 'past-students', 'past-subjects', 'student-remark',
            'print', 'staff', 'edit_staff', 'update-invoice-status', 'invoice', 'fee-payment', 'family-payment', 'family-receipt', 'debtors', 'payment-slips', 'change_invoice_status', 'invoice-reminder', 'other-income-save', 'delete-expense', 'cancel-invoice', 'bill-students', 'parent-slips', 'steps',
             'service-payment',
             'club-fees',
             'parent-requests',
             'import-students', 'student-imports',
            'bulk-subjects', 'bulk-teachers', 'copy-types', 'bulk-fees',
             'application-interview', 'application-photo'];
        if ($action === 'Form submitted' && (in_array($file, $quiet, true) || ($status !== null && $status >= 400))) {
            return '';
        }
        $pages = ['save-marks' => 'Entered marks', 'save-student-marks' => 'Entered marks', 'admit' => 'Admitted a student', 'grant-admission' => 'Admitted a student',
            'update-student-info' => 'Updated a student', 'switch_student_status' => 'Turned a student on or off', 'delete-student' => 'Used Delete Students',
            'register_parent' => 'Added a parent', 'edit_parent' => 'Updated a parent', 'proccess_link' => 'Linked a parent to a student', 'unlink-student' => 'Unlinked a parent from a student',
            'change_application_status' => 'Changed an application', 'class_update' => 'Moved students to a class', 'promotion' => 'Used Promote Students',
            'mark_attendance' => 'Marked attendance', 'save-attendance' => 'Marked attendance', 'update-result-remarks' => 'Wrote result remarks', 'update-result-info' => 'Updated results',
            'release-results' => 'Changed result release', 'add-expense' => 'Added an expense', 'money-categories' => 'Changed the money categories', 'add-notice' => 'Posted a notice', 'send-message' => 'Sent a message', 'update_status' => 'Updated a shop order',
            'add_product' => 'Added a product', 'timetable' => 'Changed a timetable', 'calendar' => 'Changed the calendar', 'support-tickets' => 'Answered a help request'];
        if (isset($pages[$file])) {
            return $pages[$file];
        }
        $areas = ['academics' => 'Academics', 'administration' => 'Administration', 'assessments' => 'Assessments', 'lms' => 'E-learning', 'messages' => 'Messages',
            'hr' => 'HR', 'shop' => 'Shop', 'settings' => 'Settings', 'profile' => 'their account', 'Lesson notes' => 'Lesson notes', 'Assignments' => 'Assignments'];
        $area = $areas[explode('/', $page)[0]] ?? '';
        return 'Saved a change' . ($area !== '' ? ' in ' . $area : '');
    }

    /** The newest $max lines in plain words. The same person doing the same thing in a row is one line, with a count. */
    function activity_log_recent(array $rows, int $max): array
    {
        $out = [];
        foreach ($rows as $r) {
            $words = activity_log_words((string) $r['action'], (string) $r['page'], isset($r['status']) ? (int) $r['status'] : null);
            if ($words === '') {
                continue;
            }
            $last = array_key_last($out);
            if ($last !== null && $out[$last]['words'] === $words && $out[$last]['user_name'] === $r['user_name'] && $out[$last]['portal'] === $r['portal']) {
                $out[$last]['times']++;
                continue;
            }
            if (count($out) === $max) {
                break;
            }
            $out[] = $r + ['words' => $words, 'times' => 1];
        }
        return $out;
    }
}

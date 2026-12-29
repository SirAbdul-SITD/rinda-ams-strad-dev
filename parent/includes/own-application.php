<?php
// Which admission applications a signed-in parent may open in the portal.
//
// An application only records the email it was started with, and anyone can
// create a parent account with any email address (the address is not
// verified). A matching email alone therefore must not open an application:
// somebody could sign up with another family's address and read their child's
// form (health notes, home address, pick-up contacts) and its reference number.
//
// A parent may open an application started with their account's email when
//   1. it was made inside the parent portal (reference <letters>_<time>_P......), or
//   2. they typed its reference number on the Applications page (it was
//      emailed to the address the application was started with, so knowing it
//      shows the mailbox is theirs). This is remembered for the account, so
//      the number is asked for once, not at every sign-in, or
//   3. the school has linked a child to this account (the school vouches for it; a child linked only because this
//      account asked for it says nothing about the email address), or
//   4. it has an old-style reference (GHA_<time>) and this account already
//      existed when it was made.
//
// A parent without an email address applies in the portal too: the application then has an empty email and is
// remembered for the account that made it (as in 2). Nobody else can open it.

require_once __DIR__ . '/../../includes/school-refs.php';

if (!function_exists('parent_app_new_ref')) {
    /** Reference for an application made in the portal: not guessable, never shared by two families. */
    function parent_app_new_ref(PDO $pdo): string
    {
        return new_application_ref($pdo, true);
    }

    /**
     * A document was added to an application the school already has: tells the super admins, once a day for each application.
     * Not on the day it was handed in: documents are then part of applying, and that was told.
     */
    function application_document_notice(PDO $pdo, string $ref): void
    {
        require_once __DIR__ . '/../../includes/notices.php';
        try {
            $st = $pdo->prepare("SELECT a.status, (SELECT COUNT(*) FROM application_uploads u WHERE u.ref = a.ref AND u.create_datetime >= CURDATE()) AS today,
                a.modified_on >= CURDATE() AND a.status = 'Submitted' AS fresh FROM applications a WHERE a.ref = ? LIMIT 1");
            $st->execute([$ref]);
            $a = $st->fetch(PDO::FETCH_ASSOC);
            if ($a && !in_array($a['status'], ['Initiated', 'Admitted', 'Rejected'], true) && (int) $a['today'] === 1 && !$a['fresh']) {
                notice_owners($pdo, 'application_new', 'Admission application', 'A family added a document to their application.', 'academics/application-status.php?ref=' . rawurlencode($ref), $ref);
                if ($a['status'] !== 'Submitted') { // the waiting list has only those
                    notice_keep($pdo, 'owner', $pdo->query('SELECT id FROM super_admin WHERE status = 1')->fetchAll(PDO::FETCH_COLUMN),
                        'application_new', $ref, 'Admission application', 'A family added a document to their application.', 'academics/application-status.php?ref=' . rawurlencode($ref));
                }
            }
        } catch (Throwable $e) {
            error_log('application_document_notice: ' . $e->getMessage());
        }
    }

    /** There is an answer on an application. Only an account that may open it is told: the same email alone is not proof. True when one was. */
    function application_answer_notice(PDO $pdo, array $app, string $text): bool
    {
        require_once __DIR__ . '/../../includes/notices.php';
        try {
            $to = array_filter(array_column(parent_app_accounts($pdo, $app), 'id'), fn($id) => parent_app_can_open($pdo, (int) $id, $app));
            notice($pdo, 'application_answer', 'parent', $to, 'Your application', [$text, 'There is news about your application. Open the app to see it.'],
                'dashboard/application-status.php?ref=' . rawurlencode((string) $app['ref']), (string) $app['ref']);
            return (bool) $to;
        } catch (Throwable $e) {
            error_log('application_answer_notice: ' . $e->getMessage());
            return false;
        }
    }

    /** The parent accounts in use an application may belong to: those with its email address or, when nobody has it, the one that remembers it. Rows: id, role. */
    function parent_app_accounts(PDO $pdo, array $app): array
    {
        $email = trim((string) ($app['email'] ?? ''));
        if ($email !== '') {
            $st = $pdo->prepare('SELECT id, role FROM parents WHERE email = ? AND COALESCE(status, 1) = 1');
            $st->execute([$email]);
            if ($rows = $st->fetchAll(PDO::FETCH_ASSOC)) {
                return $rows;
            }
            // Nobody has this address now: the account that had it before (includes/parent-details.php) remembers the application.
        }
        try {
            $st = $pdo->prepare("SELECT name FROM app_settings WHERE name LIKE 'parent\\_app\\_%' AND value = ?");
            $st->execute([(string) ($app['ref'] ?? '')]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $name) {
                $id = (int) (explode('_', (string) $name)[2] ?? 0);
                if (hash_equals(parent_app_memory_key($id, (string) $app['ref']), (string) $name)) {
                    $st = $pdo->prepare('SELECT id, role FROM parents WHERE id = ? AND COALESCE(status, 1) = 1');
                    $st->execute([$id]);
                    if ($rows = $st->fetchAll(PDO::FETCH_ASSOC)) {
                        return $rows;
                    }
                }
            }
        } catch (PDOException $e) {
            // No app_settings table on this database.
        }
        return [];
    }

    /** True when the school has linked at least one child to this parent account. */
    function parent_app_school_linked(PDO $pdo, int $parentId): bool
    {
        static $memo = [];
        if (!isset($memo[$parentId])) {
            $sql = 'SELECT 1 FROM parent_student ps WHERE ps.parent_id = ? AND ps.status = 1';
            try {
                $st = $pdo->prepare($sql . " AND NOT EXISTS (SELECT 1 FROM parent_child_requests r WHERE r.parent_id = ps.parent_id AND r.student_id = ps.student_id AND r.status = 'accepted') LIMIT 1");
                $st->execute([$parentId]);
            } catch (PDOException $e) { // no parent has asked yet (includes/parent-requests.php)
                $st = $pdo->prepare($sql . ' LIMIT 1');
                $st->execute([$parentId]);
            }
            $memo[$parentId] = (bool) $st->fetchColumn();
        }
        return $memo[$parentId];
    }

    /**
     * When the parent account was created (unix time), or null when that is not known.
     * The parents table has three creation columns; two of them were added to
     * existing databases later, so on older accounts they hold the day the
     * column was added. The earliest one is the real creation time.
     */
    function parent_app_account_time(PDO $pdo, int $parentId): ?int
    {
        static $memo = [];
        if (!array_key_exists($parentId, $memo)) {
            $memo[$parentId] = null;
            foreach (['created_at', 'create_datetime', 'date_created'] as $col) {
                try {
                    $st = $pdo->prepare('SELECT UNIX_TIMESTAMP(`' . $col . '`) FROM parents WHERE id = ?');
                    $st->execute([$parentId]);
                    $t = $st->fetchColumn();
                    if ($t !== false && $t !== null && (int) $t > 0 && ($memo[$parentId] === null || (int) $t < $memo[$parentId])) {
                        $memo[$parentId] = (int) $t;
                    }
                } catch (PDOException $e) {
                    // This database does not have that column: use the others.
                }
            }
        }
        return $memo[$parentId];
    }

    /** Name of the app_settings row that remembers "this account entered the reference of this application". */
    function parent_app_memory_key(int $parentId, string $ref): string
    {
        return 'parent_app_' . $parentId . '_' . substr(hash('sha256', $ref), 0, 40);
    }

    /**
     * The references this account has entered before (rule 2), kept in the
     * app_settings table so that they survive signing out. No new table or
     * column: when the table is missing the answer is "none" and the reference
     * is simply asked for again in the next session.
     */
    function parent_app_remembered(PDO $pdo, int $parentId, ?string $addRef = null): array
    {
        static $memo = [];
        if (!isset($memo[$parentId])) {
            $memo[$parentId] = [];
            try {
                $st = $pdo->prepare('SELECT name, value FROM app_settings WHERE name LIKE ?');
                $st->execute(['parent_app_' . $parentId . '_%']);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $ref = (string) $row['value'];
                    // "_" also matches any character in LIKE: only exact rows count.
                    if ($ref !== '' && hash_equals(parent_app_memory_key($parentId, $ref), (string) $row['name'])) {
                        $memo[$parentId][$ref] = true;
                    }
                }
            } catch (PDOException $e) {
                // No app_settings table on this database.
            }
        }
        if ($addRef !== null && $addRef !== '') {
            $memo[$parentId][$addRef] = true;
        }
        return $memo[$parentId];
    }

    /** Remembers for the account that the parent entered this application's reference. */
    function parent_app_remember(PDO $pdo, int $parentId, string $ref): void
    {
        try {
            $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)')
                ->execute([parent_app_memory_key($parentId, $ref), $ref]);
        } catch (PDOException $e) {
            // Still listed for this session; the number is asked for again next time.
            error_log('parent application memory: ' . $e->getMessage());
        }
        parent_app_remembered($pdo, $parentId, $ref);
    }

    /**
     * May this parent open this application? $app is a row that was already
     * matched on the account's email (see the rules at the top of this file).
     */
    function parent_app_can_open(PDO $pdo, int $parentId, array $app): bool
    {
        $ref = (string) ($app['ref'] ?? '');
        if ($parentId <= 0 || $ref === '') {
            return false;
        }
        if (array_key_exists('email', $app) && trim((string) $app['email']) === '') {
            return isset(parent_app_remembered($pdo, $parentId)[$ref]); // no email to go by: only the account that made it
        }
        if (preg_match('/^[A-Z]{1,6}_\d+_P[0-9A-F]{6}$/D', $ref)) {
            return true;
        }
        if (!empty($_SESSION['parent_app_refs'][$ref])) {
            return true;
        }
        if (parent_app_school_linked($pdo, $parentId)) {
            return true;
        }
        if (isset(parent_app_remembered($pdo, $parentId)[$ref])) {
            return true;
        }
        if (preg_match('/^GHA_(\d{9,11})$/', $ref, $m)) {
            $born = parent_app_account_time($pdo, $parentId);
            return $born !== null && $born <= (int) $m[1];
        }
        return false;
    }

    /** The application with that reference, or null when this parent may not open it. */
    function parent_app_get(PDO $pdo, int $parentId, string $email, string $ref): ?array
    {
        if ($ref === '') {
            return null;
        }
        // Made with an address this account had before (includes/parent-details.php): it was remembered for the account.
        $mine = isset(parent_app_remembered($pdo, $parentId)[$ref]) ? 1 : 0;
        $st = $pdo->prepare("SELECT * FROM applications WHERE ref = ? AND (email = ? OR email = '' OR ? = 1) LIMIT 1");
        $st->execute([$ref, $email, $mine]);
        $app = $st->fetch(PDO::FETCH_ASSOC);
        return ($app && parent_app_can_open($pdo, $parentId, $app)) ? $app : null;
    }

    /**
     * "Find my application": the parent types a reference number. Returns
     * [ok, message]. Wrong guesses are counted on the server (login-guard.php,
     * when present) and in the session, so references cannot be tried in bulk.
     */
    function parent_app_claim(PDO $pdo, int $parentId, string $email, string $ref): array
    {
        $ref = mb_substr(trim($ref), 0, 60);
        if ($ref === '') {
            return [false, 'Please enter the reference number.'];
        }
        if ($email === '') {
            return [false, 'Your account has no email address, so we cannot find an application made on the admissions page. Please ask the school office to add your email address.'];
        }
        $guard = __DIR__ . '/../../includes/login-guard.php';
        if (is_file($guard)) {
            require_once $guard;
        }
        $useGuard = function_exists('login_guard_wait') && function_exists('login_guard_fail');
        $tooMany = 'Too many wrong reference numbers. Please wait 15 minutes and try again, or contact the school.';
        if ($useGuard && login_guard_wait('parent-application', $email) > 0) {
            return [false, $tooMany];
        }
        $_SESSION['parent_app_misses'] = array_values(array_filter((array) ($_SESSION['parent_app_misses'] ?? []), fn($t) => $t > time() - 900));
        if (count($_SESSION['parent_app_misses']) >= 8) {
            return [false, $tooMany];
        }
        $st = $pdo->prepare('SELECT ref FROM applications WHERE ref = ? AND email = ? LIMIT 1');
        $st->execute([$ref, $email]);
        $found = $st->fetchColumn();
        if ($found === false) {
            $_SESSION['parent_app_misses'][] = time();
            if ($useGuard) {
                login_guard_fail('parent-application', $email);
            }
            return [false, 'We could not find an application with that reference number for your email address (' . $email . '). Please check the number in the email you received when you applied. The application must have been started with this same email address.'];
        }
        $_SESSION['parent_app_refs'][(string) $found] = 1;
        parent_app_remember($pdo, $parentId, (string) $found);
        return [true, 'Application ' . (string) $found . ' is now listed below.'];
    }
}

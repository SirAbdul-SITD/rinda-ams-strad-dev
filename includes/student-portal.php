<?php
/**
 * The student portal: who may sign in, PINs, and what the school has switched on.
 *
 * It is off until the school turns it on in Settings > Student portal, class by class. Everything it
 * stores is in new tables (includes/student-tables.php), made when the school first turns it on or by
 * Settings > Database update. Marks, fees, students and all other records are only read.
 *
 * A student signs in with the admission number and a PIN of 6 figures. Only a fingerprint (hash) of the
 * PIN is kept, so nobody can look a PIN up: a forgotten one is replaced.
 *
 * Settings, in app_settings:  sp_on 1|0, sp_classes JSON list of class ids, sp_features JSON,
 *                             sp_hide_unpaid 1|0, sp_librarians JSON list of staff ids
 */
declare(strict_types=1);

require_once __DIR__ . '/table-make.php';

if (!function_exists('sp_ready')) {
    /** Counted up when includes/student-tables.php gets a new table. */
    define('SP_TABLES_VERSION', '1');
    /** Seconds without activity before a student is signed out. */
    define('SP_IDLE', 1200);

    /** Parts of the portal the school may switch off one by one: key => [name, what it does]. */
    define('SP_FEATURES', [
        'tests' => ['Online tests', 'Teachers set timed tests, students take them on a phone or in the computer room.'],
        'practice' => ['Exam practice', 'WAEC, NECO, JAMB and BECE style questions for JSS and SS classes.'],
        'messages' => ['Messages with teachers', 'Students write only to their own teachers. The school can read every message.'],
        'progress' => ['Progress and badges', 'Charts by subject, and badges for attendance and handing work in on time.'],
        'clubs' => ['Clubs', 'Students ask to join a club; the teacher in charge accepts them.'],
        'elections' => ['Prefect elections', 'Candidates, secret voting and results the school publishes.'],
        'library' => ['Library', 'Book list, borrowing and return dates.'],
    ]);

    function sp_h($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    /** All sp_ settings (and oc_ of online classes, cr_ of class pages), read once for each page. */
    function sp_settings(PDO $pdo, bool $again = false): array
    {
        static $s = null;
        if ($s === null || $again) {
            $s = [];
            try {
                foreach ($pdo->query("SELECT name, value FROM app_settings WHERE name LIKE 'sp\\_%' OR name LIKE 'oc\\_%' OR name LIKE 'cr\\_%'") as $r) {
                    $s[$r['name']] = (string) $r['value'];
                }
            } catch (Throwable $e) {
                // app_settings does not exist yet: the portal is off
            }
        }
        return $s;
    }

    function sp_save(PDO $pdo, string $name, string $value): void
    {
        table_make($pdo, "CREATE TABLE IF NOT EXISTS app_settings (
            name VARCHAR(64) NOT NULL PRIMARY KEY,
            value TEXT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)')->execute([$name, $value]);
        sp_settings($pdo, true);
    }

    /** Makes the portal's own tables where they are missing. Called when the school turns the portal on. */
    function sp_ensure(PDO $pdo): void
    {
        if ((sp_settings($pdo)['sp_tables'] ?? '') === SP_TABLES_VERSION) {
            return;
        }
        foreach (require __DIR__ . '/student-tables.php' as $sql) {
            table_make($pdo, $sql);
        }
        sp_save($pdo, 'sp_tables', SP_TABLES_VERSION);
    }

    /** Has the school turned the portal on? (Also false when its tables could not be made.) */
    function sp_ready(PDO $pdo): bool
    {
        if ((sp_settings($pdo)['sp_on'] ?? '') !== '1') {
            return false;
        }
        try {
            sp_ensure($pdo); // a new version may bring a new table
            return true;
        } catch (Throwable $e) {
            error_log('student portal tables: ' . $e->getMessage());
            return false;
        }
    }

    function sp_list(PDO $pdo, string $name): array
    {
        $v = json_decode(sp_settings($pdo)[$name] ?? '[]', true);
        return is_array($v) ? array_values(array_unique(array_filter(array_map('intval', $v)))) : [];
    }

    /** Ids of the classes whose students may sign in. */
    function sp_classes(PDO $pdo): array
    {
        return sp_ready($pdo) ? sp_list($pdo, 'sp_classes') : [];
    }

    /** Is this part of the portal switched on? Everything is, until the school switches it off. */
    function sp_feature(PDO $pdo, string $key): bool
    {
        if (!isset(SP_FEATURES[$key]) || !sp_ready($pdo)) {
            return false;
        }
        $v = json_decode(sp_settings($pdo)['sp_features'] ?? '', true);
        return !is_array($v) || !isset($v[$key]) || (bool) $v[$key];
    }

    /** How far up the school a class is, from its name: Primary 4 = 4, JSS 1 = 7, SS 3 = 12, younger = 0, unknown = null. */
    function sp_level(string $class): ?int
    {
        $c = strtoupper(trim(preg_replace('/\s+/', ' ', str_replace(['.', '-', '_'], ' ', $class))));
        $words = ['ONE' => 1, 'TWO' => 2, 'THREE' => 3, 'FOUR' => 4, 'FIVE' => 5, 'SIX' => 6];
        $c = preg_replace_callback('/\b(ONE|TWO|THREE|FOUR|FIVE|SIX)\b/', static fn($m) => (string) $words[$m[1]], $c);
        if (preg_match('/\b(KG|K G|NURSERY|NUR|KINDERGARTEN|CRECHE|PLAYGROUP|PLAY GROUP|TODDLERS?|RECEPTION|PRE ?SCHOOL|PRE ?NURSERY|DAY ?CARE)\b/', $c)) {
            return 0;
        }
        foreach (['JSS|JS|J S S|JUNIOR SECONDARY' => 6, 'SSS|SS|S S S|S S|SENIOR SECONDARY' => 9, 'PRIMARY|PRI|PRY|BASIC|GRADE|YEAR' => 0] as $names => $add) {
            if (preg_match('/\b(?:' . $names . ')\s*(\d{1,2})/', $c, $m)) {
                $n = (int) $m[1] + $add;
                return $n >= 1 && $n <= 12 ? $n : null;
            }
        }
        return null;
    }

    /** Active classes: [id => ['id', 'class', 'level', 'students', 'on']], in school order. */
    function sp_all_classes(PDO $pdo): array
    {
        $on = array_flip(sp_list($pdo, 'sp_classes'));
        $out = [];
        foreach ($pdo->query('SELECT c.id, TRIM(c.class) AS class, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.status = 1) AS students
                                FROM classes c WHERE c.status = 1 ORDER BY c.section_id, c.class') as $c) {
            $out[(int) $c['id']] = ['id' => (int) $c['id'], 'class' => $c['class'], 'level' => sp_level($c['class']), 'students' => (int) $c['students'], 'on' => isset($on[(int) $c['id']])];
        }
        uasort($out, static fn($a, $b) => [$a['level'] ?? 99, $a['class']] <=> [$b['level'] ?? 99, $b['class']]);
        return $out;
    }

    // ---------- PINs ----------

    /** A new PIN: 6 figures, never an easy one. */
    function sp_new_pin(): string
    {
        do {
            $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (sp_pin_problem($pin) !== null);
        return $pin;
    }

    /** Why this PIN may not be used, or null. $student: the row, so that a birthday or the admission number is refused. */
    function sp_pin_problem(string $pin, array $student = []): ?string
    {
        if (!preg_match('/^\d{6}$/', $pin)) {
            return 'Your PIN must be exactly 6 figures.';
        }
        if (count(array_unique(str_split($pin))) < 3 || strpos('01234567890', $pin) !== false || strpos('09876543210', $pin) !== false
            || substr($pin, 0, 3) === substr($pin, 3) || in_array($pin, ['112233', '223344', '102030', '121314'], true)) {
            return 'That PIN is too easy to guess. Please choose another one.';
        }
        foreach (sp_dob($student) as $d) {
            $dob = strtotime($d);
            if (in_array($pin, [date('dmy', $dob), date('mdy', $dob), date('ymd', $dob), date('dm', $dob) . '20', date('mY', $dob)], true)) {
                return 'Please do not use your date of birth.';
            }
        }
        $adm = preg_replace('/\D+/', '', (string) ($student['admission_no'] ?? ''));
        if (strlen($adm) >= 6 && strpos($adm, $pin) !== false) {
            return 'Please do not use your admission number.';
        }
        return null;
    }

    /**
     * The student's date of birth on record, as Y-m-d; none when it is missing or cannot be right. The column holds
     * whatever was typed: 05/06/2014 may mean June or May, so both are returned.
     */
    function sp_dob(array $student): array
    {
        $raw = trim((string) ($student['dob'] ?? ''));
        $try = [];
        if (preg_match('#^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})#', $raw, $m)) {
            $try[] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$#', $raw, $m)) {
            $try = [[(int) $m[3], (int) $m[2], (int) $m[1]], [(int) $m[3], (int) $m[1], (int) $m[2]]];
        } elseif (preg_match('/[a-z]{3}/i', $raw) && preg_match('/\d{4}/', $raw) && ($t = strtotime($raw))) {
            $try[] = [(int) date('Y', $t), (int) date('n', $t), (int) date('j', $t)];
        }
        $out = [];
        foreach ($try as [$y, $mo, $d]) {
            if (checkdate($mo, $d, $y) && $y <= (int) date('Y') - 3 && $y >= (int) date('Y') - 40) {
                $out[] = sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }
        return array_values(array_unique($out));
    }

    /** Is the student in the middle of a timed test or practice round? The time keeps running, so they must not be signed out. */
    function sp_in_test(PDO $pdo, int $studentId): bool
    {
        try {
            if (!empty($_SESSION['oc_page'])) { // opened Online classes in this sign-in: waiting for a class, or in the meeting
                require_once __DIR__ . '/online-classes.php';
                if (oc_soon($pdo, sp_student($pdo, $studentId) ?? [])) {
                    return true;
                }
            }
            $st = $pdo->prepare('SELECT (SELECT COUNT(*) FROM cbt_attempts WHERE student_id = ? AND submitted_at IS NULL AND ends_at > ?)
                + (SELECT COUNT(*) FROM practice_rounds WHERE student_id = ? AND finished_at IS NULL AND ends_at > ?)');
            $st->execute([$studentId, time() - 120, $studentId, time() - 120]);
            return (int) $st->fetchColumn() > 0;
        } catch (Throwable $e) {
            error_log('sp_in_test: ' . $e->getMessage());
            return true; // when in doubt, a test is not interrupted
        }
    }

    /**
     * Signs a student out after SP_IDLE seconds without activity (school computers are shared), unless they chose "Stay logged in"
     * on their own phone. $ask: the page itself says nobody has touched it for that long. Called on every student page.
     */
    function sp_idle_check(PDO $pdo, string $portalDir, bool $ask = false): void
    {
        $now = time();
        $seen = (int) ($_SESSION['student_seen'] ?? $now);
        if (empty($_SESSION['student_stay']) && ($ask || $now - $seen > SP_IDLE) && !sp_in_test($pdo, (int) $_SESSION['user_id'])) {
            require_once __DIR__ . '/session-check.php';
            account_session_end(account_portal_prefix($portalDir) . 'login.php', 'You were signed out because nobody used the page for ' . intdiv(SP_IDLE, 60) . ' minutes.');
            exit;
        }
        if (!defined('EARLY_PAGE')) { // a page loaded early cannot save this: it shows the real time, and the page then reports itself (page-bottom.php)
            $_SESSION['student_seen'] = $now;
        }
    }

    /** Gives students new PINs (they choose their own at the first sign-in). Returns [student id => PIN]; the only moment a PIN can be read. */
    function sp_issue_pins(PDO $pdo, array $studentIds, string $by): array
    {
        sp_ensure($pdo);
        $st = $pdo->prepare('INSERT INTO student_accounts (student_id, pin_hash, must_change, blocked, set_by, set_at) VALUES (?, ?, 1, 0, ?, ?)
            ON DUPLICATE KEY UPDATE pin_hash = VALUES(pin_hash), must_change = 1, set_by = VALUES(set_by), set_at = VALUES(set_at)');
        $out = [];
        // The demo's sign-in page shows the PIN of the demo student: it stays as it is.
        $shared = demo_on() ? (int) $pdo->query("SELECT student_id FROM student_accounts WHERE set_by = 'Demo login' LIMIT 1")->fetchColumn() : 0;
        $pdo->beginTransaction();
        try {
            foreach (array_unique(array_map('intval', $studentIds)) as $id) {
                if ($id === $shared) {
                    $out[$id] = DEMO_PIN;
                    continue;
                }
                $pin = sp_new_pin();
                // Cost 9: a class of 60 is done in a few seconds. Guessing is stopped by the sign-in limit, not by the cost.
                $st->execute([$id, password_hash($pin, PASSWORD_BCRYPT, ['cost' => 9]), mb_substr($by, 0, 150), date('Y-m-d H:i:s')]);
                $out[$id] = $pin;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        sp_unlock($pdo, array_keys($out));
        return $out;
    }

    /** A new PIN works at once: wrong tries with the old one no longer lock these students out. Nobody else's lock is touched. */
    function sp_unlock(PDO $pdo, array $studentIds): void
    {
        if (!$studentIds) {
            return;
        }
        try {
            require_once __DIR__ . '/login-guard.php';
            $st = $pdo->query('SELECT id, admission_no FROM students WHERE id IN (' . implode(',', array_map('intval', $studentIds)) . ')');
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $s) {
                login_guard_clear('student', sp_admission_key((string) $s['admission_no'])); // sign-in page
                login_guard_clear('student', 'pin of ' . (int) $s['id']); // "Change PIN"
            }
        } catch (Throwable $e) {
            error_log('sp_unlock: ' . $e->getMessage()); // the PINs are saved
        }
    }

    /** Admission numbers are typed in many ways: capitals and spaces do not count. */
    function sp_admission_key(string $no): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', $no));
    }

    /** Signs in: the student's row, or null. Two pupils with the same admission number are told apart by the PIN. */
    function sp_find(PDO $pdo, string $admissionNo, string $pin): ?array
    {
        $key = sp_admission_key($admissionNo);
        $found = [];
        if ($key !== '') {
            $st = $pdo->prepare("SELECT s.*, a.pin_hash, a.must_change, a.blocked, a.last_login FROM students s JOIN student_accounts a ON a.student_id = s.id
                                  WHERE UPPER(REPLACE(s.admission_no, ' ', '')) = ? LIMIT 5");
            $st->execute([$key]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                // MySQL also matches Ŕ with R; only the exact number counts, or each spelling would get its own wrong tries.
                if (sp_admission_key((string) $row['admission_no']) === $key && password_verify($pin, (string) $row['pin_hash'])) {
                    $found[] = $row;
                }
            }
        }
        if (!$found) {
            password_verify($pin, '$2y$09$Igrdq8WXdqbcdaBDnp8LBeY.HXrPP2q4THa8hSI2Z/sZhJd9p8FXu'); // the same time whether the number exists or not
        }
        return count($found) === 1 ? sp_demo_pin($found[0]) : null;
    }

    /** In the demo school nobody has to choose their own PIN first: PINs cannot be changed there. */
    function sp_demo_pin(array $row): array
    {
        return demo_on() ? ['must_change' => 0] + $row : $row;
    }

    /** Why this student may not use the portal now, or ''. $row: students joined with student_accounts. */
    function sp_refusal(PDO $pdo, array $row): string
    {
        if (!sp_ready($pdo)) {
            return 'The student portal is not open at the moment.';
        }
        if ((int) ($row['status'] ?? 0) !== 1 || !empty($row['blocked'])) {
            return 'This account is closed. Please ask the school office.';
        }
        if (!in_array((int) $row['class_id'], sp_classes($pdo), true)) {
            return 'The student portal is not open for your class yet.';
        }
        return '';
    }

    /** The signed-in student's row with class name, or null. Only what the portal shows is read: no address, health, fees or pick-up details. */
    function sp_student(PDO $pdo, int $id): ?array
    {
        $st = $pdo->prepare("SELECT s.id, s.admission_no, s.firstName, s.lastName, s.gender, s.dob, s.class_id, s.`2ndClass_id`, s.multiClass, s.status, s.photo, s.session, s.term,
                s.init_class_id, TRIM(c.class) AS class, c.section_id, a.pin_hash, a.must_change, a.blocked, a.last_login
            FROM students s JOIN student_accounts a ON a.student_id = s.id LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?");
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? sp_demo_pin($row) : null;
    }

    /** The student's photo as an address from the page being shown, or ''. */
    function sp_photo(array $student, string $toRoot = '../../'): string
    {
        $p = (string) ($student['photo'] ?? '');
        require_once __DIR__ . '/person-picture.php';
        return basename($p) === $p && preg_match('/\.(jpe?g|png|gif|webp)$/i', $p) && person_photo($p) !== ''
            ? (($_SESSION['portal'] ?? '') === 'student' ? substr($toRoot, 3) . 'photo.php?f=' : $toRoot . 'uploads/student-profiles/') . rawurlencode($p) : '';
    }

    // ---------- Who teaches whom ----------

    /** The student's teachers: [staff id => ['id', 'name', 'what' => 'Mathematics, class teacher']]. */
    function sp_teachers(PDO $pdo, array $student): array
    {
        $class = (int) $student['class_id'];
        $second = (int) ($student['2ndClass_id'] ?? 0);
        $out = [];
        $add = static function (array $rows) use (&$out): void {
            foreach ($rows as $r) {
                $id = (int) $r['id'];
                $out[$id] ??= ['id' => $id, 'name' => trim($r['name']), 'what' => []];
                $out[$id]['what'][$r['what']] = $r['what'];
            }
        };
        $st = $pdo->prepare("SELECT t.id, CONCAT(t.first_name, ' ', t.last_name) AS name, 'Class teacher' AS what FROM assigned_classes a JOIN staffs t ON t.id = a.teacher_id AND t.status = 1
                              WHERE a.class_id IN (?, ?) ORDER BY t.id");
        $st->execute([$class, $second ?: $class]);
        $add($st->fetchAll(PDO::FETCH_ASSOC));
        $st = $pdo->prepare("SELECT t.id, CONCAT(t.first_name, ' ', t.last_name) AS name, TRIM(s.subject) AS what FROM subjects s
                JOIN staffs t ON t.status = 1 AND (t.id = s.assigned OR EXISTS (SELECT 1 FROM assigned_subjects x WHERE x.subject_id = s.id AND x.teacher_id = t.id))
               WHERE s.status = 1 AND s.class_id IN (?, ?) ORDER BY s.subject");
        $st->execute([$class, $second ?: $class]);
        $add($st->fetchAll(PDO::FETCH_ASSOC));
        foreach ($out as &$t) {
            $t['what'] = implode(', ', $t['what']);
        }
        return $out;
    }

    /** Ids of the classes a teacher is class teacher of. */
    function sp_own_classes(PDO $pdo, int $staffId): array
    {
        $st = $pdo->prepare('SELECT DISTINCT a.class_id FROM assigned_classes a JOIN classes c ON c.id = a.class_id WHERE a.teacher_id = ? AND c.status = 1');
        $st->execute([$staffId]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Ids of the students of one class who can sign in (for notices), also those who have it as their second class. */
    function sp_class_students(PDO $pdo, int $classId): array
    {
        $open = sp_classes($pdo);
        if (!$open || $classId <= 0) {
            return [];
        }
        $st = $pdo->prepare('SELECT s.id FROM students s JOIN student_accounts a ON a.student_id = s.id AND a.blocked = 0
            WHERE s.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?) AND s.class_id IN (' . implode(',', $open) . ')');
        $st->execute([$classId, $classId]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * A notice in the bell and on the phones of a class ($to = its id) or of some students (list of ids).
     * $kind: a line of includes/notice-kinds.php. Never put marks or fees in it.
     */
    function sp_push(PDO $pdo, $to, string $title, $body, string $url, string $kind = '', string $ref = ''): void
    {
        try {
            $ids = is_array($to) ? array_filter(array_map('intval', $to)) : sp_class_students($pdo, (int) $to);
            if ($ids && is_array($to)) { // only those whose class still has the portal
                $open = sp_classes($pdo);
                $ids = $open ? $pdo->query('SELECT id FROM students WHERE id IN (' . implode(',', $ids) . ') AND class_id IN (' . implode(',', $open) . ')')->fetchAll(PDO::FETCH_COLUMN) : [];
            }
            if ($ids) {
                require_once __DIR__ . '/notices.php';
                notice($pdo, $kind, 'student', $ids, $title, $body, $url, $ref);
            }
        } catch (Throwable $e) {
            error_log('sp_push: ' . $e->getMessage()); // a notice never stops the page that sends it
        }
    }

    /** May this student see results of that term? False while the school hides results for unpaid fees (off unless the school turns it on). */
    function sp_results_allowed(PDO $pdo, int $studentId): bool
    {
        if ((sp_settings($pdo)['sp_hide_unpaid'] ?? '') !== '1') {
            return true;
        }
        $st = $pdo->prepare("SELECT amount, paid_amount, status FROM fees_invoices WHERE student_id = ? AND amount != 0");
        $st->execute([$studentId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { // the same rule as student_fees_summary()
            $paid = $r['paid_amount'] !== null ? (float) $r['paid_amount'] : ($r['status'] === 'Paid' ? (float) $r['amount'] : 0.0);
            if (!in_array($r['status'], ['Paid', 'Paid (Discounted)'], true) && (float) $r['amount'] - $paid > 0.005) {
                return false;
            }
        }
        return true;
    }
    // ---------- The school's side ----------

    /** Is this staff member one of the librarians the school chose? */
    function sp_is_librarian(PDO $pdo, int $staffId): bool
    {
        return in_array($staffId, sp_list($pdo, 'sp_librarians'), true);
    }

    /** While students do not use the clubs page, a teacher sees Clubs only when they are in charge of one. */
    function sp_staff_club_menu(PDO $pdo, int $staffId): array
    {
        try {
            $st = $pdo->prepare('SELECT 1 FROM clubs WHERE teacher_id = ? AND status = 1 LIMIT 1');
            $st->execute([$staffId]);
            return $st->fetchColumn() ? [['label' => 'Clubs', 'href' => 'academics/clubs.php', 'icon' => 'users']] : [];
        } catch (PDOException $e) {
            return []; // no clubs at this school
        }
    }

    /**
     * Menu items of the student portal for the school's own portals; none while it is off.
     * $portal: 'super-admin' | 'admin' | 'staffs'. $part: 'academics' | 'learning' | 'messages'.
     */
    function sp_school_menu($pdo, string $portal, string $part, int $userId = 0): array
    {
        if (!$pdo instanceof PDO) {
            return [];
        }
        if (!sp_ready($pdo)) {
            return $portal === 'staffs' && $part === 'academics' ? sp_staff_club_menu($pdo, $userId) : [];
        }
        $staff = $portal === 'staffs';
        $items = [];
        if ($part === 'learning' && sp_feature($pdo, 'tests')) {
            $items[] = ['label' => 'Online tests', 'href' => ['super-admin' => 'lms/tests.php', 'admin' => 'academics/tests.php', 'staffs' => 'assessments/tests.php'][$portal], 'icon' => 'edit-3'];
        }
        if ($part === 'learning') {
            require_once __DIR__ . '/entrance-practice.php';
            if ($staff ? ce_staff_classes($pdo, $userId) : ce_classes($pdo)) {
                $items[] = ['label' => 'Common Entrance practice', 'href' => ['super-admin' => 'lms/entrance.php', 'admin' => 'academics/entrance.php', 'staffs' => 'assessments/entrance.php'][$portal], 'icon' => 'target'];
            }
        }
        if ($part === 'learning' && sp_feature($pdo, 'practice')) {
            require_once __DIR__ . '/practice-view.php';
            if (pr_classes($pdo, $staff ? $userId : null)) {
                $items[] = ['label' => 'Exam practice', 'href' => ['super-admin' => 'lms/practice.php', 'admin' => 'academics/practice.php', 'staffs' => 'assessments/practice.php'][$portal], 'icon' => 'target'];
            }
        }
        if ($part === 'learning' && sp_feature($pdo, 'library') && (!$staff || sp_is_librarian($pdo, $userId))) {
            array_push($items, ['heading' => 'Library'], ['label' => 'Library', 'href' => $portal === 'super-admin' ? 'lms/library.php' : 'academics/library.php', 'icon' => 'book']);
        }
        if ($part === 'messages' && $staff && sp_feature($pdo, 'messages')) {
            $items[] = ['label' => 'Student messages', 'href' => 'academics/student-messages.php', 'icon' => 'message-circle', 'badge' => 'student_messages'];
        }
        if ($part === 'academics') {
            if (!$staff || array_intersect(sp_own_classes($pdo, $userId), sp_classes($pdo))) {
                $items[] = ['label' => 'Student PINs', 'href' => 'academics/student-pins.php', 'icon' => 'key'];
            }
            if (!$staff && sp_feature($pdo, 'messages')) {
                $items[] = ['label' => 'Student messages', 'href' => 'academics/student-messages.php', 'icon' => 'message-circle'];
            }
            if ($staff) { // the office has Clubs and groups in its own menu
                $items = array_merge($items, sp_feature($pdo, 'clubs') ? [['label' => 'Clubs', 'href' => 'academics/clubs.php', 'icon' => 'users']] : sp_staff_club_menu($pdo, $userId));
            }
            if (!$staff && sp_feature($pdo, 'elections')) {
                $items[] = ['label' => 'Elections', 'href' => 'academics/elections.php', 'icon' => 'check-circle'];
            }
            if ($items) {
                array_unshift($items, ['heading' => 'Student portal']);
            }
        }
        return $items;
    }
}

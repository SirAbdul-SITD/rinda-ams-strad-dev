<?php
/**
 * Remembers every import of students (Academics > Import Students), so that a wrong one can be undone
 * (super-admin/academics/student-imports.php), and keeps the rows with mistakes ready to download.
 *
 * Undoing deletes people, so it looks at everything first. A student is only removed when
 *   - it is still the very record the import made: the same moment of making and the same details, and
 *   - no table of this school has a row about them, apart from what the import made itself (the link to the parent),
 *     a student PIN that was never used and notices nobody has opened.
 * A parent is only removed when the import made the account, it was never used and no other child is linked to it.
 * The tables are read from the database, so a table that is added later counts too, without a change here.
 */
declare(strict_types=1);

require_once __DIR__ . '/session-check.php';

const SIMPORT_STUDENT_COLS = ['admission_no', 'firstName', 'lastName', 'gender', 'dob', 'init_class_id', 'class_id', 'address', 'phoneNumber', 'religion',
    'email', 'city', 'state', 'country', 'height', 'weight', 'bloodGroup', 'likes', 'dislikes', 'health_info', 'disorder', 'allergies', 'join_date', 'photo',
    'multiClass', '2ndSession', '2ndJoin_date', '2ndTerm', '2ndClass_id', 'otp', 'password', 'pickup_name1', 'pickup_name2', 'pickup_name3',
    'pickup_relationship1', 'pickup_relationship2', 'pickup_relationship3', 'pickup_number1', 'pickup_number2', 'pickup_number3'];
const SIMPORT_PARENT_COLS = ['role', 'firstName', 'lastName', 'email', 'phoneNumber', 'address', 'state', 'city', 'state_of_origin', 'occupation',
    'office_address', 'ps', 'photo'];

/** Table => what it holds, in words for people. A table that is not here is "other records". */
const SIMPORT_WORDS = [
    'assessment_marks' => 'marks', 'mark_absences' => 'ABS in a test or exam', 'result_info' => 'a result', 'result_ratings' => 'behaviour ratings',
    'student_assessment_submissions' => 'marks', 'attendance' => 'attendance', 'attendance_notes' => 'attendance',
    'fees_invoices' => 'invoices', 'invoices' => 'invoices', 'invoice' => 'invoices', 'fee_payments' => 'payments', 'fee_family_payments' => 'payments',
    'fee_family_payment_lines' => 'payments', 'fee_payment_slips' => 'payment slips', 'service_payments' => 'payments', 'orders' => 'shop orders',
    'parent_fee_notices' => 'fee notices', 'assignment_scores' => 'homework', 'assignment_submissions' => 'homework', 'cbt_attempts' => 'online tests',
    'practice_rounds' => 'exam practice', 'student_badges' => 'badges', 'student_messages' => 'messages with teachers', 'club_members' => 'a club',
    'election_candidates' => 'an election', 'election_voters' => 'an election', 'library_loans' => 'library books', 'student_promotion_log' => 'a promotion',
    'online_class_joins' => 'online classes', 'class_comments' => 'comments in class pages', 'class_visits' => 'class pages', 'class_questions' => 'questions to teachers', 'application_extra' => 'an application', 'parent_child_requests' => 'a request to link a child',
    'service_parent_signups' => 'school services', 'breakfast_members' => 'school services', 'lunch_members' => 'school services', 'hostel_members' => 'the hostel',
    'iep_members' => 'school services', 'islamiyyah_members' => 'Islamiyyah', 'shadow_members' => 'school services', 'shuttle_members' => 'the school bus',
    'student_courses' => 'a course', 'parent_messages' => 'messages from the school', 'message_inbound' => 'messages to the school',
    'message_deliveries' => 'messages from the school', 'messages' => 'messages', 'support_tickets' => 'questions to the school',
    'parent_details' => 'details they changed', 'parent_email_changes' => 'details they changed', 'parent_message_prefs' => 'message choices',
];

/** Are both tables there? */
function simport_ready(PDO $pdo): bool
{
    try {
        $pdo->query('SELECT 1 FROM student_imports LIMIT 1')->closeCursor();
        $pdo->query('SELECT 1 FROM student_import_rows LIMIT 1')->closeCursor();
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/** Makes the tables when they are not there yet; the same ones are in new database/migrations_cleanup.sql. False when that is not possible. */
function simport_ensure(PDO $pdo): bool
{
    if (simport_ready($pdo)) {
        return true;
    }
    if ($pdo->inTransaction()) {
        return false;
    }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS student_imports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            file_name VARCHAR(255) NOT NULL DEFAULT '',
            session VARCHAR(30) NOT NULL DEFAULT '',
            students INT NOT NULL DEFAULT 0,
            parents INT NOT NULL DEFAULT 0,
            made_by INT NULL,
            made_by_name VARCHAR(160) NOT NULL DEFAULT '',
            made_at DATETIME NOT NULL,
            undone_students INT NOT NULL DEFAULT 0,
            undone_parents INT NOT NULL DEFAULT 0,
            undone_by_name VARCHAR(160) NOT NULL DEFAULT '',
            undone_at DATETIME NULL,
            KEY idx_made (made_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS student_import_rows (
            import_id INT NOT NULL,
            kind VARCHAR(10) NOT NULL,
            person_id INT NOT NULL,
            name VARCHAR(310) NOT NULL DEFAULT '',
            info VARCHAR(60) NOT NULL DEFAULT '',
            made VARCHAR(30) NOT NULL DEFAULT '',
            details CHAR(40) NOT NULL DEFAULT '',
            pw_sig CHAR(32) NOT NULL DEFAULT '',
            removed_at DATETIME NULL,
            PRIMARY KEY (import_id, kind, person_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    } catch (PDOException $e) {
        error_log('student_imports: ' . $e->getMessage());
    }
    return simport_ready($pdo);
}

/** A short print of someone's details: another one means that they were changed. */
function simport_print(array $row, array $cols): string
{
    return sha1((string) json_encode(array_map(static fn($c) => isset($row[$c]) ? (string) $row[$c] : null, $cols), JSON_INVALID_UTF8_SUBSTITUTE));
}

/** When the record was made. After a restart some databases give the number of a deleted record to the next new one: this tells the two apart. */
function simport_made(array $row): string
{
    return (string) ($row['create_datetime'] ?? $row['created_at'] ?? '');
}

function simport_name(array $row): string
{
    return mb_substr(trim(trim((string) $row['firstName']) . ' ' . trim((string) ($row['lastName'] ?? ''))), 0, 310); // no more fits in student_import_rows
}

/** $run('?,?,?', $ids) for at most 500 numbers at a time; answers with all rows. */
function simport_chunks(array $ids, callable $run): array
{
    $out = [];
    foreach (array_chunk(array_values($ids), 500) as $some) {
        $out[] = $run(implode(',', array_fill(0, count($some), '?')), $some);
    }
    return $out ? array_merge(...$out) : [];
}

/** SELECT with IN (%s) for these numbers. $lock: other people wait with changes to these rows until this is finished. */
function simport_rows(PDO $pdo, string $sql, array $ids, array $more = [], string $lock = ''): array
{
    return simport_chunks($ids, static function (string $in, array $some) use ($pdo, $sql, $more, $lock): array {
        $st = $pdo->prepare(str_replace('%s', $in, $sql) . $lock);
        $st->execute(array_merge($some, $more));
        return $st->fetchAll(PDO::FETCH_ASSOC);
    });
}

/** Writes an import down. Call it inside the transaction of the import, after simport_ensure(). $links: numbers of the rows in parent_student. */
function simport_record(PDO $pdo, string $file, string $session, int $by, string $byName, array $students, array $parents, array $links): int
{
    $pdo->prepare('INSERT INTO student_imports (file_name, session, students, parents, made_by, made_by_name, made_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([mb_substr($file, 0, 255), mb_substr($session, 0, 30), count($students), count($parents), $by, mb_substr($byName, 0, 160), date('Y-m-d H:i:s')]);
    $id = (int) $pdo->lastInsertId();
    $ins = $pdo->prepare('INSERT INTO student_import_rows (import_id, kind, person_id, name, info, made, details, pw_sig) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach (simport_rows($pdo, 'SELECT * FROM students WHERE id IN (%s) ORDER BY id', $students) as $r) {
        $ins->execute([$id, 'student', $r['id'], simport_name($r), (string) $r['admission_no'], simport_made($r), simport_print($r, SIMPORT_STUDENT_COLS), '']);
    }
    foreach (simport_rows($pdo, 'SELECT * FROM parents WHERE id IN (%s) ORDER BY id', $parents) as $r) {
        $ins->execute([$id, 'parent', $r['id'], simport_name($r), '', simport_made($r), simport_print($r, SIMPORT_PARENT_COLS), account_password_sig((string) $r['password'])]);
    }
    foreach (simport_rows($pdo, 'SELECT parent_student_id AS id, parent_id, student_id FROM parent_student WHERE parent_student_id IN (%s) ORDER BY parent_student_id', $links) as $l) {
        $ins->execute([$id, 'link', $l['id'], '', $l['parent_id'] . '-' . $l['student_id'], '', '', '']);
    }
    return $id;
}

/** Tables of this school (not the ones the demo sets aside) and their columns that point to a student or a parent: [table => [column, ...]]. */
function simport_tables(PDO $pdo, string $who): array
{
    $names = $who === 'student' ? ['student_id', 'studentid', 'pupil_id', 'child_id'] : ['parent_id', 'parentid', 'guardian_id'];
    $st = $pdo->prepare("SELECT c.TABLE_NAME, c.COLUMN_NAME FROM information_schema.COLUMNS c
        INNER JOIN information_schema.TABLES t ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME AND t.TABLE_TYPE = 'BASE TABLE'
        WHERE c.TABLE_SCHEMA = DATABASE() AND LOWER(c.COLUMN_NAME) IN (" . implode(',', array_fill(0, count($names), '?')) . ')
        ORDER BY c.TABLE_NAME, c.COLUMN_NAME');
    $st->execute($names);
    $own = ['parent_student', 'student_accounts', 'parent_temp_passwords', 'folders']; // looked at one by one; a folder's parent is a folder
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_NUM) as [$t, $c]) {
        if (!in_array($t, $own, true) && !preg_match('/^(real|demo|used)__/', $t) && preg_match('/^\w+$/D', $t . $c)) {
            $out[$t][] = $c;
        }
    }
    if (!$out) {
        throw new RuntimeException('The list of tables could not be read.');
    }
    return $out;
}

function simport_has(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

/** Everything this school has about these people, in words: [id => [words => true]]. $who: student or parent. $since: when the import was made. */
function simport_found(PDO $pdo, string $who, array $ids, string $since, string $lock): array
{
    $found = [];
    $note = static function (array $rows, string $words) use (&$found): void {
        foreach ($rows as $r) {
            $found[(int) $r['id']][$words] = true;
        }
    };
    if (!$ids) {
        return [];
    }
    foreach (simport_tables($pdo, $who) as $table => $cols) {
        foreach ($cols as $c) {
            $note(simport_rows($pdo, "SELECT DISTINCT `$c` AS id FROM `$table` WHERE `$c` IN (%s)", $ids, [], $lock), SIMPORT_WORDS[$table] ?? 'other records');
        }
    }
    // Tables that keep several kinds of people, with the kind in another column.
    $login = 'a sign-in to the portal';
    foreach ([
        ['activity_log', 'user_id', "portal = ? AND action = 'Signed in'", $login],
        ['account_stays', 'account_id', 'account_type = ?', $login],
        ['push_subscriptions', 'user_id', 'who = ?', $login],
        ['account_password_resets', 'account_id', 'account_type = ?', $login],
        ['app_notices', 'user_id', 'who = ? AND read_at IS NOT NULL', $login],
        ['notice_reads', 'user_id', 'who = ?', $login],
        ['store_activity', 'user_id', 'user_type = ?', 'shop orders'],
        ['contacts', 'user_id', 'account_type = ?', 'contacts'],
        ['support_tickets', 'requester_id', 'requester_type = ?', 'questions to the school'],
    ] as [$table, $c, $where, $words]) {
        if (simport_has($pdo, $table)) {
            $note(simport_rows($pdo, "SELECT DISTINCT `$c` AS id FROM `$table` WHERE `$c` IN (%s) AND $where", $ids, [$who], $lock), $words);
        }
    }
    if (simport_has($pdo, 'message_deliveries') && simport_has($pdo, 'message_log')) {
        $note(simport_rows($pdo, "SELECT DISTINCT d.recipient_id AS id FROM message_deliveries d INNER JOIN message_log l ON l.id = d.log_id
            WHERE d.recipient_id IN (%s) AND l.audience NOT IN (" . ($who === 'student' ? "'staff', 'teachers', 'parents'" : "'staff', 'teachers', 'students'") . ')', $ids, [], $lock), 'messages from the school');
    }
    if (simport_has($pdo, 'message_schedule')) { // messages to chosen people that go out later, or to parents about chosen children
        $mine = array_flip($ids);
        foreach ($pdo->query('SELECT audience, payload FROM message_schedule WHERE payload IS NOT NULL' . $lock)->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $p = (array) json_decode((string) $m['payload'], true);
            $them = $m['audience'] === $who . 's' ? (array) ($p['ids'] ?? []) : [];
            if ($who === 'student' && $m['audience'] !== 'students') {
                foreach ((array) ($p['child_ids'] ?? []) as $some) {
                    $them = array_merge($them, array_values((array) $some));
                }
            }
            foreach ($them as $x) {
                if (is_scalar($x) && isset($mine[(int) $x])) {
                    $found[(int) $x]['messages from the school'] = true;
                }
            }
        }
    }
    if ($who === 'student') {
        if (simport_has($pdo, 'student_accounts')) {
            $note(simport_rows($pdo, 'SELECT student_id AS id FROM student_accounts WHERE student_id IN (%s) AND last_login IS NOT NULL', $ids, [], $lock), $login);
        }
        if (simport_has($pdo, 'parent_child_requests')) { // a parent who still waits for an answer gave the admission number, not the child
            require_once __DIR__ . '/student-portal.php';
            $asked = [];
            foreach ($pdo->query("SELECT admission_no FROM parent_child_requests WHERE status = 'waiting'" . $lock)->fetchAll(PDO::FETCH_COLUMN) as $no) {
                $asked[sp_admission_key((string) $no)] = true;
            }
            foreach ($asked ? simport_rows($pdo, 'SELECT id, admission_no FROM students WHERE id IN (%s)', $ids, [], $lock) : [] as $r) {
                if (isset($asked[sp_admission_key((string) $r['admission_no'])])) {
                    $found[(int) $r['id']]['a request to link a child'] = true;
                }
            }
        }
        if (simport_has($pdo, 'online_classes')) { // who was in the class when it began
            $mine = array_flip($ids);
            $st = $pdo->query('SELECT roster AS list FROM online_classes WHERE roster IS NOT NULL' . $lock);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $list) {
                foreach ((array) json_decode((string) $list, true) as $sid) {
                    if (is_scalar($sid) && isset($mine[(int) $sid])) {
                        $found[(int) $sid]['online classes'] = true;
                    }
                }
            }
        }
    } elseif (simport_has($pdo, 'messages')) { // the old live chat
        foreach (['sender_id', 'receiver_id'] as $c) {
            $note(simport_rows($pdo, "SELECT DISTINCT `$c` AS id FROM messages WHERE `$c` IN (%s) AND sent_at >= ?", $ids, [$since], $lock), 'messages');
        }
    }
    return $found;
}

function simport_get(PDO $pdo, int $id, bool $lock = false): ?array
{
    $st = $pdo->prepare('SELECT * FROM student_imports WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([$id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/**
 * What undoing this import would do now. Changes nothing.
 * ['students' => ['go' => [id => row], 'stay' => [id => row + why]], 'parents' => the same, 'links' => [numbers that go], 'gone' => how many
 *  students were deleted by hand, 'key' => stands for exactly these people]
 */
function simport_plan(PDO $pdo, array $import, bool $lock = false): array
{
    $write = $lock ? ' FOR UPDATE' : '';
    $read = $lock ? ' LOCK IN SHARE MODE' : ''; // known to MySQL 5.7 and MariaDB as well
    $st = $pdo->prepare('SELECT kind, person_id AS id, name, info, made, details, pw_sig FROM student_import_rows WHERE import_id = ? AND removed_at IS NULL ORDER BY person_id' . $write);
    $st->execute([(int) $import['id']]);
    $mine = ['student' => [], 'parent' => [], 'link' => []];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $mine[$r['kind']][(int) $r['id']] = $r;
    }
    $plan = ['students' => ['go' => [], 'stay' => []], 'parents' => ['go' => [], 'stay' => []], 'links' => [], 'gone' => 0];

    // Which of them are still the record that the import made?
    $now = [];
    foreach (['student' => 'students', 'parent' => 'parents'] as $kind => $table) {
        $now[$kind] = [];
        foreach (simport_rows($pdo, "SELECT * FROM $table WHERE id IN (%s) ORDER BY id", array_keys($mine[$kind]), [], $write) as $r) {
            if ($mine[$kind][(int) $r['id']]['made'] === simport_made($r)) {
                $now[$kind][(int) $r['id']] = $r;
            }
        }
    }
    $plan['gone'] = count($mine['student']) - count($now['student']);

    // Every link of these children and of these parents, also a switched off one.
    $links = [];
    foreach (['student' => 'student_id', 'parent' => 'parent_id'] as $kind => $c) {
        foreach (simport_rows($pdo, "SELECT parent_student_id AS id, parent_id, student_id FROM parent_student WHERE $c IN (%s)", array_keys($now[$kind]), [], $write) as $l) {
            $links[(int) $l['id']] = $l;
            if (!in_array($mine['link'][(int) $l['id']]['info'] ?? '', ['', $l['parent_id'] . '-' . $l['student_id']], true)) {
                unset($mine['link'][(int) $l['id']]); // the number of a deleted link, used again for another one
            }
        }
    }

    $why = simport_found($pdo, 'student', array_keys($now['student']), (string) $import['made_at'], $read);
    foreach ($links as $lid => $l) {
        if (!isset($mine['link'][$lid]) && isset($now['student'][(int) $l['student_id']])) {
            $why[(int) $l['student_id']]['a parent who was linked later'] = true;
        }
    }
    foreach ($now['student'] as $id => $r) {
        if (simport_print($r, SIMPORT_STUDENT_COLS) !== $mine['student'][$id]['details']) {
            $why[$id]['details that were changed after the import'] = true;
        }
        $row = ['id' => $id, 'name' => simport_name($r), 'info' => (string) $r['admission_no'], 'class_id' => (int) $r['class_id'], 'why' => array_keys($why[$id] ?? [])];
        $plan['students'][$row['why'] ? 'stay' : 'go'][$id] = $row;
    }

    $why = simport_found($pdo, 'parent', array_keys($now['parent']), (string) $import['made_at'], $read);
    $kept = [];
    foreach ($links as $lid => $l) {
        [$sid, $pid] = [(int) $l['student_id'], (int) $l['parent_id']];
        if (isset($plan['students']['go'][$sid])) {
            $plan['links'][] = $lid;
        } elseif (isset($now['parent'][$pid])) {
            if (isset($plan['students']['stay'][$sid])) {
                $kept[$pid][$sid] = $plan['students']['stay'][$sid]['name'];
            } else {
                $why[$pid]['another child'] = true;
            }
        }
    }
    foreach ($kept as $pid => $names) {
        $why[$pid][(count($names) === 1 ? 'a child who stays: ' : 'children who stay: ') . implode(' and ', $names)] = true;
    }
    $temp = [];
    if ($now['parent'] && simport_has($pdo, 'parent_temp_passwords')) { // from a sign-in slip
        $temp = array_column(simport_rows($pdo, 'SELECT parent_id, pw_sig FROM parent_temp_passwords WHERE parent_id IN (%s)', array_keys($now['parent']), [], $write), 'pw_sig', 'parent_id');
    }
    foreach ($now['parent'] as $id => $r) {
        if (!in_array(account_password_sig((string) $r['password']), [$mine['parent'][$id]['pw_sig'], (string) ($temp[$id] ?? '')], true)) {
            $why[$id]['a password they chose'] = true;
        }
        if (simport_print($r, SIMPORT_PARENT_COLS) !== $mine['parent'][$id]['details']) {
            $why[$id]['details that were changed after the import'] = true;
        }
        $row = ['id' => $id, 'name' => simport_name($r), 'info' => '', 'why' => array_keys($why[$id] ?? [])];
        $plan['parents'][$row['why'] ? 'stay' : 'go'][$id] = $row;
    }
    $plan['key'] = sha1((int) $import['id'] . '|' . implode(',', array_keys($plan['students']['go'])) . '|' . implode(',', array_keys($plan['parents']['go'])));
    return $plan;
}

/**
 * Removes the students and parents of simport_plan(), all together or not at all.
 * $key: the plan the person saw and agreed to. When it is another one by now, nothing is removed.
 * Answers ['state' => 'done', 'changed', 'nothing' or 'missing', 'plan' => ...]
 */
function simport_undo(PDO $pdo, int $id, string $key, string $by): array
{
    @set_time_limit(180);
    $pdo->beginTransaction();
    try {
        $import = simport_get($pdo, $id, true); // a second person waits here
        if (!$import) {
            $pdo->rollBack();
            return ['state' => 'missing'];
        }
        $plan = simport_plan($pdo, $import, true);
        $students = array_keys($plan['students']['go']);
        $parents = array_keys($plan['parents']['go']);
        if (!hash_equals($plan['key'], $key) || (!$students && !$parents)) {
            $pdo->rollBack();
            return ['state' => hash_equals($plan['key'], $key) ? 'nothing' : 'changed', 'plan' => $plan];
        }
        $delete = static function (string $sql, array $ids) use ($pdo): int {
            return array_sum(simport_chunks($ids, static function (string $in, array $some) use ($pdo, $sql): array {
                $st = $pdo->prepare(str_replace('%s', $in, $sql));
                $st->execute($some);
                return [$st->rowCount()];
            }));
        };
        $must = static function (int $done, int $want): void {
            if ($done !== $want) {
                throw new RuntimeException("removed $done instead of $want");
            }
        };
        $must($delete('DELETE FROM parent_student WHERE parent_student_id IN (%s)', $plan['links']), count($plan['links']));
        if (simport_has($pdo, 'student_accounts')) {
            $delete('DELETE FROM student_accounts WHERE last_login IS NULL AND student_id IN (%s)', $students);
        }
        if (simport_has($pdo, 'parent_temp_passwords')) {
            $delete('DELETE FROM parent_temp_passwords WHERE parent_id IN (%s)', $parents);
        }
        if (simport_has($pdo, 'app_notices')) {
            $delete("DELETE FROM app_notices WHERE who = 'student' AND read_at IS NULL AND user_id IN (%s)", $students);
            $delete("DELETE FROM app_notices WHERE who = 'parent' AND read_at IS NULL AND user_id IN (%s)", $parents);
        }
        $must($delete('DELETE FROM students WHERE id IN (%s)', $students), count($students));
        $must($delete('DELETE FROM parents WHERE id IN (%s)', $parents), count($parents));
        $now = date('Y-m-d H:i:s');
        foreach (['student' => $students, 'parent' => $parents, 'link' => $plan['links']] as $kind => $ids) {
            simport_chunks($ids, static function (string $in, array $some) use ($pdo, $kind, $id, $now): array {
                $pdo->prepare("UPDATE student_import_rows SET removed_at = ? WHERE import_id = ? AND kind = ? AND person_id IN ($in)")->execute(array_merge([$now, $id, $kind], $some));
                return [];
            });
        }
        $pdo->prepare('UPDATE student_imports SET undone_students = undone_students + ?, undone_parents = undone_parents + ?, undone_by_name = ?, undone_at = ? WHERE id = ?')
            ->execute([count($students), count($parents), mb_substr($by, 0, 160), $now, $id]);
        $pdo->commit();
        return ['state' => 'done', 'plan' => $plan];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** The rows of the last file that had mistakes, as typed, with what to correct in front. Upload the corrected file and Rinda reads it again. */
function simport_problems_download(array $problems, array $columns): void
{
    require_once __DIR__ . '/sheet-excel.php';
    $rows = [];
    foreach ($problems['rows'] as $p) {
        $row = [(int) $p['line'], implode('. ', array_map(static fn($e) => rtrim($e, '. '), $p['errors'])) . '.'];
        foreach (array_keys($columns) as $k) {
            $v = (string) ($p['typed'][$k] ?? '');
            $day = in_array($k, ['dob', 'join_date'], true) ? sheet_date($v) : null;
            $row[] = $day ? sheet_day($day) : $v;
        }
        $rows[] = $row;
    }
    sheet_excel('rows-to-correct-' . date('Y-m-d') . '.xlsx', array_merge(['Line in your file', 'What to correct'], array_column($columns, 0)), $rows);
}

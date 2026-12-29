<?php
// Settings > Database update: runs "new database/migrations_cleanup.sql" from
// inside the app, one statement at a time, and lists any statement the
// database refuses together with its error message. Safe to run again: it
// only adds what is missing and never deletes a row. As a safety net, any
// statement of that file that would remove rows or tables (DELETE / TRUNCATE /
// DROP TABLE ...) is left out and reported, whatever is ticked.
// The few clean-up steps that do delete rows live in a second file,
// "new database/optional_cleanup.sql". The page shows how many rows each of
// them would remove from this database, and runs them (after the update) only
// when the person ticks "Also run the optional clean-up".
declare(strict_types=1);

$pageTitle  = 'Database update';
$activePage = 'db-update';

require_once __DIR__ . '/../settings.php';
if (!$is_owner) { require __DIR__ . '/locked.php'; } // main super admin account only

$csrf = $_SESSION['csrf_token'];
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$file = dirname(__DIR__, 2) . '/new database/migrations_cleanup.sql';
$optFile = dirname(__DIR__, 2) . '/new database/optional_cleanup.sql';

/**
 * Split a .sql file into statements: honours DELIMITER lines (used for the
 * helper procedures), quotes, backticks and -- / # / block comments.
 * Returns [[line number, statement], ...].
 */
function dbu_split(string $sql): array
{
    $out = [];
    $delim = ';';
    $buf = '';
    $start = 0;
    $line = 1;
    $n = strlen($sql);
    $q = null;
    $atLineStart = true;
    for ($i = 0; $i < $n; $i++) {
        $c = $sql[$i];
        if ($q === null && $atLineStart && trim($buf) === '' && preg_match('/\G[ \t]*DELIMITER[ \t]+(\S+)[ \t]*\r?\n?/Ai', $sql, $m, 0, $i)) {
            $delim = $m[1];
            $i += strlen($m[0]) - 1;
            $line += substr_count($m[0], "\n");
            $buf = '';
            $atLineStart = true;
            continue;
        }
        $atLineStart = false;
        if ($q !== null) {
            $buf .= $c;
            if ($c === '\\' && $q !== '`' && $i + 1 < $n) {
                $buf .= $sql[++$i];
            } elseif ($c === $q) {
                $q = null;
            }
            if ($c === "\n") {
                $line++;
            }
            continue;
        }
        if ($c === "'" || $c === '"' || $c === '`') {
            $q = $c;
        } elseif (($c === '-' && substr($sql, $i, 3) === '-- ') || $c === '#' || ($c === '-' && substr($sql, $i, 3) === "--\n")) {
            $e = strpos($sql, "\n", $i);
            $i = $e === false ? $n : $e;
            $line++;
            $buf .= "\n";
            $atLineStart = true;
            continue;
        } elseif ($c === '/' && ($sql[$i + 1] ?? '') === '*') {
            $e = strpos($sql, '*/', $i + 2);
            $e = $e === false ? $n : $e + 2;
            $line += substr_count(substr($sql, $i, $e - $i), "\n");
            $i = $e - 1;
            continue;
        }
        if (trim($buf) === '' && !ctype_space($c)) {
            $start = $line;
        }
        if (substr_compare($sql, $delim, $i, strlen($delim)) === 0) {
            if (trim($buf) !== '') {
                $out[] = [$start, trim($buf)];
            }
            $buf = '';
            $i += strlen($delim) - 1;
            continue;
        }
        $buf .= $c;
        if ($c === "\n") {
            $line++;
            $atLineStart = true;
        }
    }
    if (trim($buf) !== '') {
        $out[] = [$start, trim($buf)];
    }
    return $out;
}

/**
 * The update file's helper procedures (rinda_add_column and friends), done in
 * PHP instead, so the update also works on hosts that don't allow stored
 * procedures. Returns false for any other statement.
 */
function dbu_helper(PDO $pdo, string $stmt): bool
{
    if (preg_match('/^(DROP|CREATE)\s+PROCEDURE\b/i', $stmt)) {
        return true; // not needed: the CALLs below are done here
    }
    if (!preg_match('/^CALL\s+(rinda_\w+)\s*\((.*)\)\s*$/is', $stmt, $m)) {
        return false;
    }
    preg_match_all("/'((?:[^'\\\\]|\\\\.|'')*)'|\"((?:[^\"\\\\]|\\\\.|\"\")*)\"/s", $m[2], $mm, PREG_SET_ORDER);
    $args = array_map(fn($x) => isset($x[2]) && $x[2] !== '' ? str_replace('""', '"', stripcslashes($x[2])) : str_replace("''", "'", stripcslashes($x[1])), $mm);
    $has = function (string $sql, array $p) use ($pdo): bool {
        $st = $pdo->prepare($sql);
        $st->execute($p);
        return (bool) $st->fetchColumn();
    };
    $tableOk = fn(string $t) => $has('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$t]);
    $colOk = fn(string $t, string $c) => $has('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$t, $c]);
    $q = fn(string $n) => '`' . str_replace('`', '``', $n) . '`';
    // Runs one step with an extra SQL mode, then puts the connection's own mode back.
    $withMode = function (string $extra, callable $step) use ($pdo): void {
        $old = (string) $pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn();
        $pdo->exec('SET SESSION sql_mode = ' . $pdo->quote(($old === '' ? '' : $old . ',') . $extra));
        try {
            $step();
        } finally {
            $pdo->exec('SET SESSION sql_mode = ' . $pdo->quote($old));
        }
    };
    switch (strtolower($m[1])) {
        case 'rinda_add_column':
            [$t, $c, $def] = $args + ['', '', ''];
            if ($tableOk($t) && !$colOk($t, $c)) {
                $pdo->exec('ALTER TABLE ' . $q($t) . ' ADD COLUMN ' . $q($c) . ' ' . $def);
            }
            return true;
        case 'rinda_modify_column':
            [$t, $c, $def] = $args + ['', '', ''];
            if ($colOk($t, $c)) {
                // Strict mode: an existing value that does not fit the new definition stops the step and the table
                // stays as it was (a server that is not in strict mode would otherwise cut or blank it quietly).
                $withMode('STRICT_ALL_TABLES', fn() => $pdo->exec('ALTER TABLE ' . $q($t) . ' MODIFY COLUMN ' . $q($c) . ' ' . $def));
            }
            return true;
        case 'rinda_auto_increment_id':
            $t = (string) ($args[0] ?? '');
            if ($has("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'id' AND EXTRA NOT LIKE '%auto_increment%'", [$t])) {
                if (!$has("SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_TYPE = 'PRIMARY KEY'", [$t])) {
                    $pdo->exec('ALTER TABLE ' . $q($t) . ' ADD PRIMARY KEY (`id`)');
                }
                // A row whose id is 0 keeps its id (the server would otherwise renumber it while adding the auto-numbering).
                $withMode('NO_AUTO_VALUE_ON_ZERO', fn() => $pdo->exec('ALTER TABLE ' . $q($t) . ' MODIFY COLUMN `id` INT(11) NOT NULL AUTO_INCREMENT'));
            }
            return true;
        case 'rinda_add_index':
            [$t, $i, $cols] = $args + ['', '', ''];
            if ($tableOk($t) && !$has('SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?', [$t, $i])) {
                $pdo->exec('ALTER TABLE ' . $q($t) . ' ADD INDEX ' . $q($i) . ' (' . $cols . ')');
            }
            return true;
        case 'rinda_run_if_table':
            if ($tableOk((string) ($args[0] ?? ''))) {
                $pdo->exec((string) ($args[1] ?? ''));
            }
            return true;
        case 'rinda_run_if_column':
            if ($colOk((string) ($args[0] ?? ''), (string) ($args[1] ?? ''))) {
                $pdo->exec((string) ($args[2] ?? ''));
            }
            return true;
        case 'rinda_upgrade_old_files':
            // Same steps as the procedure in migrations_cleanup.sql: first-version `files` table -> current layout.
            if ($colOk('files', 'extension') && !$colOk('files', 'file_name')) {
                $pdo->exec("ALTER TABLE files
                    MODIFY `extension` VARCHAR(10) NOT NULL DEFAULT '',
                    MODIFY `students` VARCHAR(22) NOT NULL DEFAULT '',
                    MODIFY `file` VARCHAR(225) NOT NULL DEFAULT '',
                    MODIFY `permission` VARCHAR(10) NOT NULL DEFAULT 'private',
                    MODIFY `type` VARCHAR(50) NOT NULL DEFAULT 'other',
                    MODIFY `class` VARCHAR(100) DEFAULT NULL,
                    MODIFY `subject` VARCHAR(255) DEFAULT NULL,
                    ADD COLUMN `file_name` VARCHAR(255) NOT NULL DEFAULT '',
                    ADD COLUMN `file_path` TEXT NULL,
                    ADD COLUMN `size` BIGINT NULL,
                    ADD COLUMN `uploaded_by` INT NULL,
                    ADD COLUMN `uploaded_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                    ADD COLUMN `audience` ENUM('management','teachers','parents') NULL DEFAULT NULL");
                $pdo->exec("UPDATE files SET file_name = title, file_path = IF(`file` <> '', `file`, title),
                    uploaded_at = COALESCE(`date`, uploaded_at), audience = IF(permission = '2', 'teachers', 'management'),
                    permission = IF(permission = '2', 'public', 'private')");
            }
            return true;
        case 'rinda_add_files_uq_legacy':
            if (!$has("SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'files' AND INDEX_NAME = 'uq_legacy'", [])) {
                $pdo->exec('ALTER TABLE files ADD UNIQUE KEY uq_legacy (legacy_src, legacy_id)');
            }
            return true;
    }
    return false;
}

/**
 * Does this statement remove rows, tables or columns (DELETE, TRUNCATE, DROP TABLE / VIEW /
 * DATABASE, ALTER TABLE ... DROP COLUMN, also when handed to rinda_run_if_table /
 * rinda_run_if_column)? The normal update never runs such a statement: it is left out and
 * reported. Row-deleting clean-up belongs in optional_cleanup.sql (run only when ticked).
 */
function dbu_removes_data(string $stmt): bool
{
    $kw = '(DELETE|TRUNCATE|DROP\s+(TABLE|VIEW|DATABASE|SCHEMA))\b';
    $stmt = (string) preg_replace('#^(\s*/\*.*?\*/)+#s', '', $stmt);
    return (bool) (preg_match('/^\s*' . $kw . '/i', $stmt)
        || preg_match('/^\s*ALTER\s+TABLE\b.*\bDROP\s+COLUMN\b/is', $stmt)
        || preg_match('/^\s*CALL\s+rinda_run_if_\w+\s*\(.*?,\s*[\'"]\s*' . $kw . '/is', $stmt));
}

/**
 * The steps of optional_cleanup.sql, read from its "-- STEP:", "-- TABLE:" and "-- COUNT:" lines:
 * [['what' => plain words, 'table' => table name, 'count' => query giving the rows the step removes], ...].
 */
function dbu_optional_steps(string $sql): array
{
    $steps = [];
    foreach (preg_split('/\R/', $sql) as $line) {
        if (!preg_match('/^--\s*(STEP|TABLE|COUNT):\s*(.+?)\s*$/', $line, $m)) {
            continue;
        }
        if ($m[1] === 'STEP') {
            $steps[] = ['what' => $m[2], 'table' => '', 'count' => ''];
        } elseif ($steps) {
            $i = count($steps) - 1;
            if ($m[1] === 'TABLE' && preg_match('/^\w+$/', $m[2])) {
                $steps[$i]['table'] = $m[2];
            } elseif ($m[1] === 'COUNT' && preg_match('/^SELECT\b[^;]*$/i', $m[2])) {
                $steps[$i]['count'] = $m[2];
            }
        }
    }
    return $steps;
}

/** How many rows each optional step would remove right now; null = could not be counted (e.g. no such table). */
function dbu_optional_counts(PDO $pdo, array $steps): array
{
    $out = [];
    foreach ($steps as $i => $s) {
        $out[$i] = null;
        if ($s['count'] !== '') {
            try {
                $out[$i] = (int) $pdo->query($s['count'])->fetchColumn();
            } catch (PDOException $e) {
                $out[$i] = null;
            }
        }
    }
    return $out;
}

/**
 * Runs a file's statements one by one. Returns ['ok' => how many ran, 'fails' => the ones the
 * database refused, 'held' => the statements that remove data, left out because $cleanup is false].
 * $cleanup is true only for optional_cleanup.sql, and only when the box on the page was ticked.
 */
function dbu_run(PDO $pdo, string $sql, bool $cleanup): array
{
    $ok = 0;
    $fails = [];
    $held = [];
    foreach (dbu_split($sql) as [$ln, $stmt]) {
        if (!$cleanup && dbu_removes_data($stmt)) {
            $held[] = ['line' => $ln, 'sql' => mb_substr($stmt, 0, 600)];
            continue;
        }
        try {
            if (dbu_helper($pdo, $stmt)) {
                $ok++;
                continue;
            }
            $q = $pdo->query($stmt);
            do {
                if ($q->columnCount() > 0) {
                    $q->fetchAll();
                }
            } while ($q->nextRowset());
            $q->closeCursor();
            $ok++;
        } catch (PDOException $e) {
            $info = $e->errorInfo;
            $fails[] = ['line' => $ln, 'sql' => mb_substr($stmt, 0, 600), 'code' => (string) ($info[1] ?? $e->getCode()), 'error' => (string) ($info[2] ?? $e->getMessage())];
        }
    }
    return ['ok' => $ok, 'fails' => $fails, 'held' => $held];
}

$result = $_SESSION['dbu_result'] ?? null;
unset($_SESSION['dbu_result']);

// Old E-learning tables that nothing reads any more (their files were copied into the
// library). Archiving renames them to archived_<name>; nothing is deleted, and Restore
// puts the names back.
const DBU_OLD_TABLES = [
    'lms_audio', 'lms_documents', 'videos', 'lms_notes', 'materials',
    'lms_video_stats', 'lms_audio_stats', 'video_stats', 'audio_stats',
    'curriculums', 'curriculums_classes', 'curriculum_types', 'curriculum', 'curriculum_plans', 'curriculum_contents',
    'courses', 'course_topics', 'course_materials', 'learning_materials', 'lesson_materials', 'lesson_assessments',
    'ai_chat_history',
];
$dbuTables = array_map('strtolower', $pdo->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN));
$dbuLive = array_values(array_filter(DBU_OLD_TABLES, fn($t) => in_array($t, $dbuTables, true) && !in_array('archived_' . $t, $dbuTables, true)));
$dbuArchived = array_values(array_filter(DBU_OLD_TABLES, fn($t) => in_array('archived_' . $t, $dbuTables, true) && !in_array($t, $dbuTables, true)));

// The old Live Chat's tables (messages, message_labels, message_attachments). Live Chat was replaced
// by Messages and Support Tickets, and no page reads them. Same choice as above: archive (rename,
// reversible), and only after that, if the school wants, delete the archived copies for good
// (typed confirmation). Nothing here runs by itself.
const DBU_CHAT_TABLES = ['message_attachments', 'message_labels', 'messages'];
$chatLive = array_values(array_filter(DBU_CHAT_TABLES, fn($t) => in_array($t, $dbuTables, true) && !in_array('archived_' . $t, $dbuTables, true)));
$chatArchived = array_values(array_filter(DBU_CHAT_TABLES, fn($t) => in_array('archived_' . $t, $dbuTables, true) && !in_array($t, $dbuTables, true)));
$chatRows = [];
foreach (array_merge($chatLive, array_map(fn($t) => 'archived_' . $t, $chatArchived)) as $t) {
    try {
        $chatRows[$t] = (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    } catch (PDOException $e) {
        $chatRows[$t] = null;
    }
}

// Optional lookup index on assessment_marks. Only added or removed when someone
// clicks the button below; the normal update adds three other ones, never this. An index is a
// lookup aid: no column, mark or row changes, and removing it puts the table back.
const DBU_MARKS_INDEX = 'idx_marks_lookup';
$marksIndex = null; // true = present, false = absent, null = could not check
try {
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
    $st->execute(['assessment_marks', DBU_MARKS_INDEX]);
    $marksIndex = (int) $st->fetchColumn() > 0;
    $marksRows = (int) $pdo->query('SELECT COUNT(*) FROM assessment_marks')->fetchColumn();
} catch (PDOException $e) {
    $marksIndex = null;
    $marksRows = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && demo_on()) {
    // It would update the demo school's tables, not the website's own ones set aside.
    demo_say(409, 'Turn the demo off first', 'The update is for your own data, which is set aside while the demo school is on.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['dbu_action'] ?? '', ['marks_index_add', 'marks_index_drop'], true)) {
    $add = $_POST['dbu_action'] === 'marks_index_add';
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['dbu_result'] = ['error' => 'Your session expired. Please try again.'];
    } elseif ($marksIndex === null) {
        $_SESSION['dbu_result'] = ['error' => 'Could not read the assessment_marks table, so nothing was changed.'];
    } elseif ($add === $marksIndex) {
        $_SESSION['dbu_result'] = ['notice' => $add ? 'The speed-up index is already there. Nothing was changed.' : 'The speed-up index is not there. Nothing was changed.'];
    } else {
        $t0 = microtime(true);
        $sql = $add
            ? 'ALTER TABLE `assessment_marks` ADD INDEX `' . DBU_MARKS_INDEX . '` (`session`, `term`, `student_id`, `subject_id`)'
            : 'ALTER TABLE `assessment_marks` DROP INDEX `' . DBU_MARKS_INDEX . '`';
        try {
            try {
                // Lets marks be entered while the index is built (MySQL 5.6+ / MariaDB 10.0+).
                $pdo->exec($sql . ', ALGORITHM=INPLACE, LOCK=NONE');
            } catch (PDOException $e) {
                $pdo->exec($sql);
            }
            $secs = round(microtime(true) - $t0, 1);
            $_SESSION['dbu_result'] = ['notice' => $add
                ? "Speed-up index added ($secs seconds). No marks were changed."
                : "Speed-up index removed ($secs seconds). No marks were changed."];
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'update', 'settings/db-update.php',
                ($add ? 'Added' : 'Removed') . ' the optional ' . DBU_MARKS_INDEX . ' index on assessment_marks');
        } catch (Throwable $e) {
            error_log('db-update marks index: ' . $e->getMessage());
            $_SESSION['dbu_result'] = ['error' => 'The database refused: ' . $e->getMessage() . ' Nothing was changed.'];
        }
    }
    header('Location: db-update.php#dbuIndex');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['dbu_action'] ?? '', ['chat_archive', 'chat_restore', 'chat_delete'], true)) {
    $act = $_POST['dbu_action'];
    $done = [];
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['dbu_result'] = ['error' => 'Your session expired. Please try again.'];
    } elseif ($act === 'chat_delete' && trim((string) ($_POST['confirm_text'] ?? '')) !== 'DELETE') {
        $_SESSION['dbu_result'] = ['error' => 'Nothing was deleted: type DELETE in capitals to confirm.'];
    } else {
        try {
            foreach ($act === 'chat_archive' ? $chatLive : $chatArchived as $t) {
                $pdo->exec(match ($act) {
                    'chat_archive' => "RENAME TABLE `$t` TO `archived_$t`",
                    'chat_restore' => "RENAME TABLE `archived_$t` TO `$t`",
                    'chat_delete' => "DROP TABLE `archived_$t`",
                });
                $done[] = $t;
            }
            $n = count($done) . ' old Live Chat table' . (count($done) === 1 ? '' : 's');
            $_SESSION['dbu_result'] = ['notice' => match ($act) {
                'chat_archive' => "Archived $n. Nothing was deleted; use Restore to bring them back.",
                'chat_restore' => "Restored $n.",
                'chat_delete' => "Deleted $n for good.",
            }];
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, $act === 'chat_delete' ? 'delete' : 'update', 'settings/db-update.php',
                ['chat_archive' => 'Archived', 'chat_restore' => 'Restored', 'chat_delete' => 'Permanently deleted archived'][$act] . ' old Live Chat tables: ' . implode(', ', $done));
        } catch (Throwable $e) {
            error_log('db-update chat tables: ' . $e->getMessage());
            $_SESSION['dbu_result'] = ['error' => 'Stopped after ' . count($done) . ' table(s): ' . $e->getMessage()];
        }
    }
    header('Location: db-update.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['dbu_action'] ?? '', ['archive', 'restore'], true)) {
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['dbu_result'] = ['error' => 'Your session expired. Please try again.'];
    } else {
        $archive = $_POST['dbu_action'] === 'archive';
        $done = [];
        try {
            if ($archive) {
                // Make sure every old file is in the library before its table is put away.
                require_once __DIR__ . '/../../includes/lms-materials.php';
                lms_ensure($pdo);
                lms_migrate_legacy($pdo);
            }
            foreach ($archive ? $dbuLive : $dbuArchived as $t) {
                $pdo->exec($archive ? "RENAME TABLE `$t` TO `archived_$t`" : "RENAME TABLE `archived_$t` TO `$t`");
                $done[] = $t;
            }
            $msg = $archive ? 'Archived ' . count($done) . ' old table' . (count($done) === 1 ? '' : 's') . '. Nothing was deleted; use Restore to bring them back.'
                            : 'Restored ' . count($done) . ' old table' . (count($done) === 1 ? '' : 's') . '.';
            $_SESSION['dbu_result'] = ['notice' => $msg];
            activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'update', 'settings/db-update.php',
                ($archive ? 'Archived' : 'Restored') . ' old E-learning tables: ' . implode(', ', $done));
        } catch (Throwable $e) {
            error_log('db-update archive: ' . $e->getMessage());
            $_SESSION['dbu_result'] = ['error' => 'Stopped after ' . count($done) . ' table(s): ' . $e->getMessage()];
        }
    }
    header('Location: db-update.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['dbu_result'] = ['error' => 'Your session expired. Please try again.'];
    } elseif (!is_readable($file)) {
        $_SESSION['dbu_result'] = ['error' => 'The update file "new database/migrations_cleanup.sql" is not on the server. Upload it with the rest of the code and try again.'];
    } else {
        @set_time_limit(600);
        $t0 = microtime(true);
        // Plain-text queries (not server-side prepares), which CREATE PROCEDURE needs;
        // every result set is read and dropped so the next statement can run.
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
        // The update itself never deletes: a statement of the update file that would remove rows
        // or tables is always left out (safety net) and reported.
        $run = dbu_run($pdo, (string) file_get_contents($file), false);
        // The row-deleting clean-up is a separate file. It runs after the update, and only when
        // the box was ticked (never by itself).
        $cleanup = ($_POST['run_cleanup'] ?? '') === '1' && is_readable($optFile);
        $removed = null;
        $removedNote = '';
        if ($cleanup) {
            $optSql = (string) file_get_contents($optFile);
            $steps = dbu_optional_steps($optSql);
            $before = dbu_optional_counts($pdo, $steps);
            $opt = dbu_run($pdo, $optSql, true);
            $after = dbu_optional_counts($pdo, $steps);
            $removed = [];
            foreach ($steps as $i => $s) {
                $n = $before[$i] === null || $after[$i] === null ? null : max(0, $before[$i] - $after[$i]);
                $removed[] = ['table' => $s['table'], 'rows' => $n];
                $removedNote .= ($removedNote === '' ? '' : ', ') . $s['table'] . ' ' . ($n === null ? '?' : $n);
            }
            $run['ok'] += $opt['ok'];
            foreach ($opt['fails'] as $f) {
                $run['fails'][] = $f + ['file' => 'optional_cleanup.sql'];
            }
        }
        $_SESSION['dbu_result'] = $run + ['secs' => round(microtime(true) - $t0, 1), 'removed' => $removed];
        activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'update', 'settings/db-update.php',
            "Ran database update: {$run['ok']} statements done, " . count($run['fails']) . ' refused'
            . ($cleanup ? ', optional clean-up run (rows deleted: ' . ($removedNote === '' ? 'none' : $removedNote) . ')' : '')
            . ($run['held'] ? ', ' . count($run['held']) . ' row-deleting steps of the update file left out' : ''));
    }
    header('Location: db-update.php');
    exit;
}

$version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
// The optional clean-up (second file): what each step would remove from this database right
// now. Shown before the tick box; nothing is run here.
$optSteps = is_readable($optFile) ? dbu_optional_steps((string) file_get_contents($optFile)) : [];
$optCounts = dbu_optional_counts($pdo, $optSteps);
$optTotal = (int) array_sum(array_map('intval', $optCounts));
$optUnknown = in_array(null, $optCounts, true);
// Rows in each of those tables today, and a caution when a step would take most of a table
// (steps that empty a whole table by design, such as the old reset links, say so themselves).
$optRows = [];
$optMost = [];
foreach ($optSteps as $i => $s) {
    $optRows[$i] = null;
    try {
        $optRows[$i] = $s['table'] !== '' ? (int) $pdo->query('SELECT COUNT(*) FROM `' . $s['table'] . '`')->fetchColumn() : null;
    } catch (PDOException $e) {
        $optRows[$i] = null;
    }
    $whole = (bool) preg_match('/^SELECT\s+COUNT\(\*\)\s+FROM\s+`?\w+`?$/i', $s['count']);
    if (!$whole && $optCounts[$i] !== null && $optRows[$i] !== null && $optCounts[$i] > 0 && $optCounts[$i] * 2 >= $optRows[$i]) {
        $optMost[] = $s['table'] . ' (' . number_format($optCounts[$i]) . ' of ' . number_format($optRows[$i]) . ' rows)';
    }
}

require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12 col-xl-10">
        <div class="phead"><div>
          <h1 class="page-title">Database update</h1>
          <p>After a new version of Rinda is put on your website, press the button below once, so that everything new has a place to be saved. It only adds what is missing; it never deletes or changes your school's records, marks or results, so it is safe to run more than once. Take a <a href="backup.php">backup</a> first.</p>
        </div></div>

        <?php if (!empty($result['error'])): ?>
          <div class="alert alert-danger"><?= $h($result['error']) ?></div>
        <?php elseif (!empty($result['notice'])): ?>
          <div class="alert alert-success"><?= $h($result['notice']) ?></div>
        <?php elseif ($result): ?>
          <?php if (!$result['fails']): ?>
            <div class="alert alert-success">Done. All <?= (int) $result['ok'] ?> steps ran without problems (<?= $h($result['secs']) ?> seconds).</div>
          <?php else: ?>
            <div class="alert alert-warning"><strong><?= count($result['fails']) ?> step<?= count($result['fails']) === 1 ? '' : 's' ?> refused by the database</strong>, <?= (int) $result['ok'] ?> done. The rest of the update still ran. Send the list below to your developer.</div>
            <div class="card shadow-sm mb-4" id="dbuFails"><div class="list-group list-group-flush">
              <?php foreach ($result['fails'] as $f): ?>
                <div class="list-group-item">
                  <div class="small"><strong><?= empty($f['file']) ? '' : $h($f['file']) . ', ' ?>Line <?= (int) $f['line'] ?></strong> &middot; error <?= $h($f['code']) ?>: <span class="text-danger"><?= $h($f['error']) ?></span></div>
                  <pre class="small bg-light p-2 mb-0 mt-1" style="white-space:pre-wrap;max-height:160px;overflow:auto"><?= $h($f['sql']) ?></pre>
                </div>
              <?php endforeach; ?>
            </div></div>
          <?php endif; ?>
          <?php if (!empty($result['held'])): ?>
            <div class="alert alert-info" id="dbuHeld"><?= count($result['held']) ?> step<?= count($result['held']) === 1 ? '' : 's' ?> of the update file would delete rows, tables or columns, so <?= count($result['held']) === 1 ? 'it was' : 'they were' ?> not run (line <?= $h(implode(', ', array_column($result['held'], 'line'))) ?>). Nothing was deleted. The update never deletes; tell your developer about this message.</div>
          <?php endif; ?>
          <?php if (is_array($result['removed'] ?? null)): ?>
            <div class="alert alert-warning" id="dbuRemoved"><strong>Optional clean-up done.</strong> Rows deleted:
              <?php foreach ($result['removed'] as $i => $r): ?><?= $i ? ', ' : ' ' ?><code><?= $h($r['table']) ?></code> <?= $r['rows'] === null ? 'could not be counted' : number_format((int) $r['rows']) ?><?php endforeach; ?>.</div>
          <?php endif; ?>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
          <div class="card-body">
            <p class="mb-1">Database: <strong><?= $h($version) ?></strong></p>
            <p class="mb-3 small">
              <?php if (!is_readable($file)): ?>
                <span class="fe fe-alert-triangle text-warning mr-1"></span>The update file <code>new database/migrations_cleanup.sql</code> is missing on this server.
              <?php else: ?>
                <span class="fe fe-check-circle text-success mr-1"></span>Update file found (<?= $h(date('j M Y', (int) filemtime($file))) ?>).
              <?php endif; ?>
            </p>
            <form method="post" id="dbuForm" onsubmit="var c = document.getElementById('dbuCleanup'); if (!confirm(c &amp;&amp; c.checked ? 'Run the database update AND the optional clean-up? The clean-up deletes <?= (int) $optTotal ?> row(s) for good. Take a backup first.' : 'Run the database update now? Take a backup first if you have not.')) return false; var b = this.querySelector('button'); b.disabled = true; b.textContent = 'Updating… this can take a minute';">
              <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
              <?php if ($optSteps): ?>
                <div class="border rounded p-3 mb-3" id="dbuOptional">
                  <p class="mb-1"><strong>Optional clean-up</strong> <span class="badge badge-warning">deletes rows</span></p>
                  <p class="small text-muted mb-2">The update itself deletes nothing. These extra steps are not needed for the system to work and never run unless you tick the box below. They delete rows for good. This is what they would remove from your database right now:</p>
                  <div class="table-responsive">
                    <table class="table table-sm small mb-2">
                      <thead><tr><th>What would be deleted</th><th>Table</th><th class="text-right">Rows deleted now</th></tr></thead>
                      <tbody>
                        <?php foreach ($optSteps as $i => $s): ?>
                          <tr>
                            <td><?= $h($s['what']) ?></td>
                            <td><code><?= $h($s['table']) ?></code></td>
                            <td class="text-right text-nowrap"><?= $optCounts[$i] === null ? 'could not count' : '<strong>' . number_format($optCounts[$i]) . '</strong>' . ($optRows[$i] === null ? '' : ' of ' . number_format($optRows[$i])) ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                  <?php if ($optMost): ?>
                    <div class="alert alert-danger small py-2" id="dbuMost"><strong>Careful:</strong> this would delete most of the rows in <?= $h(implode(', ', $optMost)) ?>. That is unusual. Ask your developer to check before you tick the box.</div>
                  <?php endif; ?>
                  <?php if ($optTotal === 0 && !$optUnknown): ?>
                    <p class="small mb-0"><span class="fe fe-check-circle text-success mr-1"></span>Nothing to clean up: these steps would not delete any row from your database.</p>
                  <?php else: ?>
                    <div class="custom-control custom-checkbox">
                      <input type="checkbox" class="custom-control-input" id="dbuCleanup" name="run_cleanup" value="1">
                      <label class="custom-control-label" for="dbuCleanup">Also run the optional clean-up: delete the <?= number_format($optTotal) ?> row<?= $optTotal === 1 ? '' : 's' ?> listed above (take a backup first)</label>
                    </div>
                    <p class="small text-muted mb-0 mt-1">Left unticked, no row is deleted.</p>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
              <button class="btn btn-primary"<?= is_readable($file) ? '' : ' disabled' ?>><span class="fe fe-database mr-1"></span>Run database update</button>
            </form>
          </div>
        </div>

        <div class="card shadow-sm mb-4" id="dbuIndex">
          <div class="card-header"><strong>Optional: speed up results and marks pages</strong></div>
          <div class="card-body">
            <p class="small text-muted">Adds one more lookup index to the marks table (<code>assessment_marks</code>) so result sheets, Process Results and marks pages find a class's marks faster as your records grow. It is like the index at the back of a book: <strong>no marks, columns or rows are changed</strong>, and Remove puts the table back exactly as it was. The normal database update already adds three smaller ones; this one is only added when you click the button. On a large table it can take a minute. Take a <a href="backup.php">backup</a> first.</p>
            <?php if ($marksIndex === null): ?>
              <p class="small mb-0"><span class="fe fe-alert-triangle text-warning mr-1"></span>Could not read the marks table on this database.</p>
            <?php elseif ($marksIndex): ?>
              <p class="small mb-2"><span class="fe fe-check-circle text-success mr-1"></span>Speed-up index is on (<?= number_format((int) $marksRows) ?> marks).</p>
              <form method="post" class="d-inline" onsubmit="if (!confirm('Remove the speed-up index? No marks are changed; pages may load more slowly.')) return false; this.querySelector('button').disabled = true;">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="dbu_action" value="marks_index_drop">
                <button class="btn btn-outline-secondary btn-sm"><span class="fe fe-x-circle mr-1"></span>Remove index</button>
              </form>
            <?php else: ?>
              <p class="small mb-2">Not added (<?= number_format((int) $marksRows) ?> marks).</p>
              <form method="post" class="d-inline" onsubmit="if (!confirm('Add the speed-up index to the marks table? No marks are changed and you can remove it later.')) return false; this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Adding… please wait';">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="dbu_action" value="marks_index_add">
                <button class="btn btn-outline-primary"><span class="fe fe-zap mr-1"></span>Add speed-up index</button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <div class="card shadow-sm mb-4" id="dbuOld">
          <div class="card-header"><strong>Old E-learning tables</strong></div>
          <div class="card-body">
            <p class="small text-muted">The previous E-learning pages kept materials, curriculum plans and courses in their own tables. Their files are now in the Materials library and nothing reads these tables. Archiving renames them (to <code>archived_…</code>) so they are out of the way; <strong>nothing is deleted</strong> and Restore puts them back. Take a <a href="backup.php">backup</a> first.</p>
            <?php if ($dbuLive): ?>
              <p class="small mb-2">Not archived yet: <?= $h(implode(', ', $dbuLive)) ?></p>
              <form method="post" class="d-inline" onsubmit="return confirm('Archive <?= count($dbuLive) ?> old table(s)? Nothing is deleted and you can restore them.')">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="dbu_action" value="archive">
                <button class="btn btn-outline-primary mb-1"><span class="fe fe-archive mr-1"></span>Archive old tables</button>
              </form>
            <?php else: ?>
              <p class="small mb-2"><span class="fe fe-check-circle text-success mr-1"></span>No old E-learning tables in use.</p>
            <?php endif; ?>
            <?php if ($dbuArchived): ?>
              <p class="small mb-2 mt-2">Archived: <?= $h(implode(', ', $dbuArchived)) ?></p>
              <form method="post" class="d-inline" onsubmit="return confirm('Restore the archived tables to their old names?')">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="dbu_action" value="restore">
                <button class="btn btn-outline-secondary btn-sm"><span class="fe fe-rotate-ccw mr-1"></span>Restore</button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <div class="card shadow-sm mb-4" id="dbuChat">
          <div class="card-header"><strong>Old Live Chat tables</strong></div>
          <div class="card-body">
            <p class="small text-muted">The old Live Chat kept its conversations in <code>messages</code>, <code>message_labels</code> and <code>message_attachments</code>. It was replaced by Messages and Support Tickets, and no page reads these tables now. You can leave them as they are. Archiving renames them (to <code>archived_…</code>); <strong>nothing is deleted</strong> and Restore puts them back. Only archived tables can be deleted, and only after you type DELETE. Take a <a href="backup.php">backup</a> first.</p>
            <?php if (!$chatLive && !$chatArchived): ?>
              <p class="small mb-0"><span class="fe fe-check-circle text-success mr-1"></span>No old Live Chat tables in this database.</p>
            <?php endif; ?>
            <?php if ($chatLive): ?>
              <ul class="small mb-2">
                <?php foreach ($chatLive as $t): ?><li><code><?= $h($t) ?></code>: <?= $chatRows[$t] === null ? 'could not count' : number_format($chatRows[$t]) . ' row' . ($chatRows[$t] === 1 ? '' : 's') ?></li><?php endforeach; ?>
              </ul>
              <form method="post" class="d-inline" onsubmit="return confirm('Archive the old Live Chat tables? Nothing is deleted and you can restore them.')">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="dbu_action" value="chat_archive">
                <button class="btn btn-outline-primary mb-1"><span class="fe fe-archive mr-1"></span>Archive Live Chat tables</button>
              </form>
            <?php endif; ?>
            <?php if ($chatArchived): ?>
              <p class="small mb-1 mt-2">Archived:</p>
              <ul class="small mb-2">
                <?php foreach ($chatArchived as $t): $a = 'archived_' . $t; ?><li><code><?= $h($a) ?></code>: <?= $chatRows[$a] === null ? 'could not count' : number_format($chatRows[$a]) . ' row' . ($chatRows[$a] === 1 ? '' : 's') ?></li><?php endforeach; ?>
              </ul>
              <form method="post" class="d-inline mr-2" onsubmit="return confirm('Restore the archived Live Chat tables to their old names?')">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="dbu_action" value="chat_restore">
                <button class="btn btn-outline-secondary btn-sm mb-2"><span class="fe fe-rotate-ccw mr-1"></span>Restore</button>
              </form>
              <form method="post" class="form-inline mt-2" onsubmit="return confirm('Delete the archived Live Chat tables for good? This cannot be undone without a backup.')">
                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>"><input type="hidden" name="dbu_action" value="chat_delete">
                <label class="small mr-2" for="chatConfirm">Type DELETE to remove them for good:</label>
                <input type="text" class="form-control form-control-sm mr-2" id="chatConfirm" name="confirm_text" autocomplete="off" style="width:120px" required>
                <button class="btn btn-outline-danger btn-sm"><span class="fe fe-trash-2 mr-1"></span>Delete permanently</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/foot.php';

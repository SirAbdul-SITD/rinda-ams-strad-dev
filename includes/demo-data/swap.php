<?php
/**
 * The demo school: puts a complete made-up school in front of this website's own data, and takes it away again.
 *
 * The own data is never copied, changed or deleted. Turning the demo on:
 *   1. builds every demo table beside the own ones, as demo__<name>, and fills it (parts/*.php);
 *   2. renames all tables in one statement: students -> real__students, demo__students -> students ...
 * Turning it off renames them back and removes the demo tables. A reset builds a fresh demo school and
 * swaps it with the used one. If building fails, nothing has been swapped.
 *
 * How the two are told apart, always read from the database itself (there is no separate note to go wrong):
 *   - own tables set aside are called real__<name>;
 *   - demo tables carry the comment 'rinda-demo'. Only tables with that comment are ever dropped.
 * demo_info exists only inside the demo school, so it appears and disappears with the swap: see demo_state().
 */
declare(strict_types=1);

const DEMO_MARK = 'rinda-demo';
const DEMO_NEW = 'demo__';  // demo tables being built, or used ones waiting to be dropped
const DEMO_USED = 'used__'; // demo tables on their way out during a reset
const DEMO_REAL = 'real__'; // the website's own tables while the demo is on

function demo_has_prefix(string $table, string $prefix): bool
{
    return strncmp($table, $prefix, strlen($prefix)) === 0;
}

/** What an administrator can act on ("nothing was changed" is always true when this is thrown by demo_turn_on). */
class DemoSwapError extends RuntimeException {}

/** All tables: [name => true when it is a demo table]. */
function demo_swap_tables(PDO $pdo): array
{
    $out = [];
    foreach ($pdo->query("SELECT TABLE_NAME, TABLE_COMMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as [$t, $c]) {
        $out[$t] = $c === DEMO_MARK;
    }
    return $out;
}

/** Is the demo school in place, going by the tables themselves? */
function demo_swap_is_on(array $tables): bool
{
    $aside = false;
    foreach ($tables as $t => $demo) {
        if ($demo && !demo_has_prefix($t, DEMO_NEW) && !demo_has_prefix($t, DEMO_USED)) {
            return true;
        }
        $aside = $aside || (!$demo && demo_has_prefix($t, DEMO_REAL));
    }
    return $aside && in_array(true, $tables, true); // a switch that stopped halfway
}

/** Renames in one statement. $pairs: [[from, to], ...]. */
function demo_swap_rename(PDO $pdo, array $pairs): void
{
    if ($pairs) {
        $pdo->exec('RENAME TABLE ' . implode(', ', array_map(static fn($p) => "`$p[0]` TO `$p[1]`", $pairs)));
    }
}

/** Drops leftover demo__ and used__ tables, and only those carrying the demo mark. */
function demo_swap_sweep(PDO $pdo): void
{
    foreach (demo_swap_tables($pdo) as $t => $demo) {
        if ($demo && (demo_has_prefix($t, DEMO_NEW) || demo_has_prefix($t, DEMO_USED))) {
            demo_swap_files($pdo, $t);
            $pdo->exec("DROP TABLE `$t`");
        }
    }
}

/**
 * Deletes the files visitors made through this demo table, just before it is dropped: homework typed in a portal.
 * Only names the app gives to such files, only from a table with the demo mark, and never one that another table still points to.
 */
function demo_swap_files(PDO $pdo, string $table): void
{
    [$name, $column, $like] = ['assignment_submissions' => ['assignment_submissions', 'file_path', '#^assignments/handed-in/hw_[0-9a-f]+\.[0-9]+\.\w{1,5}$#D'],
        'homework_photos' => ['homework_photos', 'file_path', '#^assignments/handed-in/hw_[0-9a-f]+\.[0-9]+\.\w{1,5}$#D'],
        'cbt_questions' => ['cbt_questions', 'image', '#^cbt/q_[0-9a-f]{32}\.(jpg|png)$#D']][substr($table, strlen(DEMO_NEW))] ?? ['', '', ''];
    if ($name === '') {
        return;
    }
    try {
        $files = preg_grep($like, $pdo->query("SELECT DISTINCT `$column` FROM `$table` WHERE `$column` IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN));
        foreach ($files ? array_diff_key(demo_swap_tables($pdo), [$table => 1]) : [] as $t => $demo) {
            if (in_array($t, [$name, DEMO_REAL . $name, DEMO_NEW . $name, DEMO_USED . $name], true)) {
                $files = array_diff($files, $pdo->query("SELECT `$column` FROM `$t` WHERE `$column` IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN));
            }
        }
        foreach ($files as $f) {
            @unlink(__DIR__ . '/../../super-admin/lms/uploads/' . $f);
        }
    } catch (PDOException $e) {
        error_log('demo files: ' . $e->getMessage()); // the files stay; the tables matter more
    }
}

/** Takes the copies of the sample files (60-learning.php) out of the uploads again. A copy that is not the same as the sample stays. */
function demo_samples_remove(): void
{
    $copies = __DIR__ . '/../../super-admin/lms/uploads/demo-files/';
    foreach (is_dir($copies) ? glob(__DIR__ . '/../../super-admin/lms/demo-files/demo-*') : [] as $f) {
        $copy = $copies . basename($f);
        if (is_file($copy) && md5_file($copy) === md5_file($f)) {
            @unlink($copy);
        }
    }
    @rmdir($copies); // only when it is empty
}

/** Holds everyone else off for a few seconds, so that no page is halfway through a save during the swap. */
function demo_swap_pause(PDO $pdo, int $seconds): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS demo_switch (id TINYINT NOT NULL PRIMARY KEY, busy_until INT NOT NULL DEFAULT 0) ENGINE=InnoDB');
    $pdo->prepare('REPLACE INTO demo_switch (id, busy_until) VALUES (1, ?)')->execute([$seconds ? time() + $seconds : 0]);
}

/**
 * Holds everyone off, gives pages still open a few seconds to finish, then ends the database connections of those
 * that have not: otherwise such a page would carry on in the other school's tables after the swap.
 * $own: these are the website's own pages, so do not cut off a message that is being sent.
 */
function demo_swap_clear(PDO $pdo, bool $own = false): void
{
    demo_swap_pause($pdo, 60);
    sleep(DEMO_PAUSE);
    $others = $pdo->query('SELECT ID FROM information_schema.PROCESSLIST WHERE DB = DATABASE() AND ID <> CONNECTION_ID()')->fetchAll(PDO::FETCH_COLUMN);
    if ($own && $others) {
        foreach (["message_schedule WHERE status = 'sending' AND updated_at", 'message_log WHERE created_at'] as $from) {
            try {
                $busy = $pdo->query("SELECT 1 FROM $from > NOW() - INTERVAL 30 MINUTE LIMIT 1")->fetchColumn();
            } catch (PDOException $e) {
                continue; // a website without these tables
            }
            if ($busy) {
                throw new DemoSwapError('A message may still be on its way to people, so nothing was changed. Try again in a few minutes.');
            }
        }
    }
    foreach ($others as $id) {
        try {
            $pdo->exec('KILL ' . (int) $id);
        } catch (PDOException $e) {
            // it has just finished by itself
        }
    }
}

/** Runs $work with the swap to itself. */
function demo_swap_locked(PDO $pdo, callable $work, int $wait = 5)
{
    @set_time_limit(300);
    ignore_user_abort(true); // closing the browser must not stop it halfway
    if ((int) $pdo->query("SELECT GET_LOCK(CONCAT('rinda_demo_', LEFT(MD5(DATABASE()), 12)), $wait)")->fetchColumn() !== 1) {
        throw new DemoSwapError('The demo is already being switched. Try again in a minute.');
    }
    try {
        $pdo->exec('SET SESSION lock_wait_timeout = 25');
        return $work();
    } finally {
        try {
            demo_swap_pause($pdo, 0);
        } catch (Throwable $e) {
            error_log('demo swap: ' . $e->getMessage()); // it runs out by itself
        }
        $pdo->query("SELECT RELEASE_LOCK(CONCAT('rinda_demo_', LEFT(MD5(DATABASE()), 12)))")->fetchColumn();
    }
}

/** Builds a fresh demo school as demo__ tables. $keep: super_admin rows that must still be able to sign in. */
function demo_swap_build(PDO $pdo, array $keep, string $siteUrl): array
{
    demo_swap_sweep($pdo);
    $names = [];
    $sql = (string) file_get_contents(__DIR__ . '/schema.sql');
    preg_match_all('/^CREATE TABLE `(\w+)` \(\n.*?\n\) ENGINE[^;]*;/ms', $sql, $m, PREG_SET_ORDER);
    if (count($m) < 100) {
        throw new DemoSwapError('The demo files are incomplete. Update the website again.');
    }
    foreach ($m as [$create, $name]) {
        $create = preg_replace('/^CREATE TABLE `\w+`/', 'CREATE TABLE `' . DEMO_NEW . $name . '`', rtrim($create, ';'));
        $pdo->exec($create . " COMMENT='" . DEMO_MARK . "'");
        $names[] = $name;
    }
    $pdo->exec('CREATE TABLE `' . DEMO_NEW . "demo_info` (id TINYINT NOT NULL PRIMARY KEY, made_at INT NOT NULL, tried_at INT NOT NULL DEFAULT 0, site_url VARCHAR(255) NOT NULL DEFAULT '') ENGINE=InnoDB COMMENT='" . DEMO_MARK . "'");
    $names[] = 'demo_info';
    $pdo->prepare('INSERT INTO `' . DEMO_NEW . 'demo_info` (id, made_at, site_url) VALUES (1, ?, ?)')->execute([time(), $siteUrl]);

    require_once __DIR__ . '/builder.php';
    $pdo->beginTransaction();
    try {
        (new DemoBuilder($pdo, $keep, $siteUrl))->build();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    return $names;
}

/**
 * The accounts kept besides the demo logins, as they are now: whoever turns the demo on must be able to turn it off.
 * Turning on ($byId): the main account and the one doing it. Later: everyone kept then.
 */
function demo_swap_owners(PDO $pdo, ?int $byId = null): array
{
    $rows = $pdo->query('SELECT * FROM super_admin WHERE status = 1')->fetchAll(PDO::FETCH_ASSOC);
    return array_values(array_filter($rows, static fn($r) => !demo_email($r['email'])
        && ($byId === null || (int) $r['id'] === $byId || $r['type'] === 'super_admin')));
}

/** Why this website's own tables cannot be set aside, if so: found before anything is built. */
function demo_swap_check(PDO $pdo, array $tables): void
{
    foreach ($tables as $t => $demo) {
        if (!$demo && demo_has_prefix($t, DEMO_REAL)) {
            throw new DemoSwapError("The table $t has a name the demo needs itself (starting with " . DEMO_REAL . '), so the demo was not turned on.');
        }
        if (!$demo && strlen(DEMO_REAL . $t) > 64) {
            throw new DemoSwapError("The table $t has too long a name to be set aside, so the demo was not turned on.");
        }
    }
    // Links between tables named after their table are renamed with it.
    foreach ($pdo->query("SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY'")->fetchAll(PDO::FETCH_NUM) as [$t, $c]) {
        if (demo_has_prefix($c, $t . '_ibfk_') && strlen(DEMO_REAL . $c) > 64) {
            throw new DemoSwapError("The table $t has too long a name to be set aside, so the demo was not turned on.");
        }
    }
}

/** Sets this website's own data aside and puts the demo school in its place. */
function demo_turn_on(PDO $pdo, int $ownerId, string $siteUrl): void
{
    demo_swap_locked($pdo, static function () use ($pdo, $ownerId, $siteUrl): void {
        $tables = demo_swap_tables($pdo);
        if (demo_swap_is_on($tables)) {
            throw new DemoSwapError('The demo is already on.');
        }
        demo_swap_check($pdo, $tables);
        $owners = demo_swap_owners($pdo, $ownerId);
        if (!$owners) {
            throw new DemoSwapError('Your account could not be found, so the demo was not turned on.');
        }
        try {
            demo_swap_build($pdo, $owners, $siteUrl);
            demo_swap_clear($pdo, true);
            $aside = $in = [];
            foreach (demo_swap_tables($pdo) as $t => $demo) {
                if ($demo) {
                    $in[] = [$t, substr($t, strlen(DEMO_NEW))];
                } elseif ($t !== 'demo_switch') {
                    $aside[] = [$t, DEMO_REAL . $t];
                }
            }
            demo_swap_rename($pdo, array_merge($aside, $in));
        } catch (Throwable $e) {
            demo_swap_undo($pdo);
            throw $e;
        }
        $GLOBALS['demo_on'] = true; // for the rest of this request
        demo_logo_swap(true);
    });
}

/** Puts back whatever a stopped or failed switch had already renamed (databases without all-or-nothing renames). */
function demo_swap_undo(PDO $pdo): void
{
    try {
        demo_swap_restore($pdo);
        demo_swap_sweep($pdo);
    } catch (Throwable $e) {
        error_log('demo swap undo: ' . $e->getMessage());
    }
}

/** From demo_attach(): a switch was cut off (server stopped) and the demo is not whole. Back to the own data. */
function demo_swap_recover(PDO $pdo): void
{
    demo_swap_locked($pdo, static function () use ($pdo): void {
        if (!isset(demo_swap_tables($pdo)['demo_info'])) {
            demo_swap_undo($pdo);
            demo_logo_swap(false);
        }
    }, 0);
}

/** Demo tables out of the way, own tables back. Safe from any half-way state: an own table is only ever renamed. */
function demo_swap_restore(PDO $pdo): void
{
    $tables = demo_swap_tables($pdo);
    $whole = !empty($tables['demo_info']); // then every own table is set aside, so any other table was made during the demo
    $keep = static fn(string $name) => [$name, 'aside_' . date('ymdHis') . '_' . (strlen($name) > 38 ? substr($name, 0, 29) . '_' . hash('crc32b', $name) : $name)];
    $out = $back = [];
    foreach ($tables as $t => $demo) {
        if (!$demo && demo_has_prefix($t, DEMO_REAL)) {
            $name = substr($t, strlen(DEMO_REAL));
            if (!$whole && isset($tables[$name]) && !$tables[$name]) {
                $out[] = $keep($name);
            }
            $back[] = [$t, $name];
        } elseif ($demo) {
            if (demo_has_prefix($t, DEMO_NEW) || demo_has_prefix($t, DEMO_USED)) {
                continue; // the sweep takes it
            }
            if (isset($tables[DEMO_NEW . $t])) {
                $pdo->exec('DROP TABLE `' . DEMO_NEW . $t . '`');
            }
            $out[] = [$t, DEMO_NEW . $t];
        } elseif ($whole && $t !== 'demo_switch') {
            $out[] = $keep($t); // kept, but not among the own tables
        }
    }
    demo_swap_rename($pdo, array_merge($out, $back));
}

/** Removes the demo school and brings this website's own data back. Returns how many own scheduled messages were missed. */
function demo_turn_off(PDO $pdo): int
{
    return demo_swap_locked($pdo, static function () use ($pdo): int {
        $tables = demo_swap_tables($pdo);
        if (!demo_swap_is_on($tables)) {
            throw new DemoSwapError('The demo is already off.');
        }
        demo_swap_clear($pdo);
        if (isset($tables[DEMO_REAL . 'super_admin'], $tables['super_admin'])) {
            // A new password chosen while the demo was on stays the password.
            foreach (demo_swap_owners($pdo) as $r) {
                $pdo->prepare('UPDATE `' . DEMO_REAL . 'super_admin` SET password = ? WHERE id = ? AND email = ? AND password <> ?')
                    ->execute([$r['password'], $r['id'], $r['email'], $r['password']]);
            }
        }
        demo_swap_restore($pdo);
        $GLOBALS['demo_on'] = false;
        // The own data is back. Nothing below may make that look like a failure.
        $missed = 0;
        foreach (['demo_logo_swap' => [false], 'demo_missed_messages' => [$pdo], 'demo_swap_sweep' => [$pdo], 'demo_samples_remove' => []] as $f => $args) {
            try {
                $r = $f(...$args);
                $missed = $f === 'demo_missed_messages' ? $r : $missed;
            } catch (Throwable $e) {
                error_log("demo off, $f: " . $e->getMessage());
            }
        }
        return $missed;
    });
}

/** Own messages that fell due while the demo was on are not sent late: one-time ones are marked, repeating ones wait for their next time. */
function demo_missed_messages(PDO $pdo): int
{
    try {
        $due = $pdo->query("SELECT * FROM message_schedule WHERE status = 'pending' AND run_at <= NOW()")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return 0; // a website without scheduled messages
    }
    if (!$due) {
        return 0;
    }
    require_once __DIR__ . '/../message-send.php';
    foreach ($due as $d) {
        $next = $d['run_at'];
        do {
            $next = msg_repeat_next((string) $next, $d['repeat_every'] ?? null, $d['repeat_until'] ?? null);
        } while ($next !== null && strtotime($next) <= time());
        if ($next !== null) {
            $pdo->prepare('UPDATE message_schedule SET run_at = ?, updated_at = NOW() WHERE id = ?')->execute([$next, $d['id']]);
        } else {
            $pdo->prepare("UPDATE message_schedule SET status = 'failed', result = 'Not sent: it was due while the demo school was on.', updated_at = NOW() WHERE id = ?")->execute([$d['id']]);
        }
    }
    return count($due);
}

/** Replaces the used demo school with a fresh one. $wait 0: give up quietly when someone else is doing it. */
function demo_reset(PDO $pdo, int $wait = 5): void
{
    demo_swap_locked($pdo, static function () use ($pdo): void {
        if (empty(demo_swap_tables($pdo)['demo_info'])) {
            throw new DemoSwapError('The demo is off.');
        }
        try {
            $names = demo_swap_build($pdo, demo_swap_owners($pdo), (string) $pdo->query('SELECT site_url FROM demo_info')->fetchColumn());
            demo_swap_clear($pdo);
            // used__ is only a stepping stone inside the one statement: students -> used__students, demo__students -> students, used__students -> demo__students
            $tables = demo_swap_tables($pdo);
            $a = $b = $c = [];
            foreach ($names as $n) {
                if (isset($tables[$n])) {
                    if (!$tables[$n]) {
                        // Made by a page while the demo is on (all own tables are set aside then), so it is the demo's.
                        $pdo->exec("ALTER TABLE `$n` COMMENT='" . DEMO_MARK . "'");
                    }
                    $a[] = [$n, DEMO_USED . $n];
                    $c[] = [DEMO_USED . $n, DEMO_NEW . $n];
                }
                $b[] = [DEMO_NEW . $n, $n];
            }
            demo_swap_rename($pdo, array_merge($a, $b, $c));
        } finally {
            demo_swap_sweep($pdo);
        }
    }, $wait);
}

/** Writes a file in one step, so that a half-written one is never left behind. */
function demo_file_put(string $from, string $to): bool
{
    $tmp = $to . '.tmp' . bin2hex(random_bytes(4));
    if (@copy($from, $tmp) && filesize($tmp) === filesize($from) && @rename($tmp, $to)) {
        return true;
    }
    @unlink($tmp);
    error_log("demo logo: could not write $to");
    return false;
}

/** The demo school's own crest while the demo is on; the school's logo is kept safe and put back after. */
function demo_logo_swap(bool $on): void
{
    require_once __DIR__ . '/../login-guard.php';
    require_once __DIR__ . '/../school-logo.php';
    $safe = app_private_dir() . '/own-logo';
    $crest = __DIR__ . '/files/crest.jpg';
    if (!is_file($crest) || !is_dir($safe) && (!$on || !@mkdir($safe, 0750, true))) {
        return;
    }
    // Which picture is a crest: this one, or the one in use when the demo was turned on (an update may bring a new one).
    $crests = array_filter([md5_file($crest), is_file("$safe/crest.txt") ? trim((string) file_get_contents("$safe/crest.txt")) : '']);
    if ($on) {
        file_put_contents("$safe/crest.txt", $crests[0]);
    }
    foreach (school_logo_files() as $i => $f) {
        $path = school_logo_root() . '/' . $f;
        $kept = "$safe/$i.jpg";
        if (!is_file($path)) {
            continue;
        }
        $isCrest = in_array(md5_file($path), $crests, true);
        if ($on && !$isCrest) {
            // Kept first; without a safe copy the logo stays as it is.
            if (demo_file_put($path, $kept)) {
                demo_file_put($crest, $path);
            }
        } elseif (!$on && $isCrest && is_file($kept) && demo_file_put($kept, $path)) {
            @unlink($kept);
        }
    }
    clearstatcache();
}

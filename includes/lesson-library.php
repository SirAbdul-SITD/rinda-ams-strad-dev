<?php
/**
 * Ready-made lesson notes.
 *
 * Files: includes/data/lesson-notes/<level>-<subject>.json, level p1 to p6, j1 to j3, s1 to s3, about 30 notes each:
 *   {level, subject, names: [what schools call the subject], notes: [{id, term, week, topic, subtopic, minutes, covers, objectives, ...}]}
 * A subject with a new curriculum may have a second file beside the first, <level>-<subject>-2025.json with "curriculum": "2025". Both stay;
 * Settings > Lesson notes says which one comes first (lib_new).
 * index.json has only what a list needs; includes/lesson-library-index.php makes it. A page reads the index and at most one file,
 * and the drawings of that one, <level>-<subject>.figures.json (lesson-library-figures.php).
 * A note may have "care", a sentence to read before the lesson (lesson-library-care.php).
 * A file or note that is not right is left out, so a mistake in one never stops the rest.
 *
 * Nothing here is a teacher's note until the teacher saves it: then it is an ordinary row of lesson_notes, by the same rules.
 *   lesson_library_choices  which notes fit a subject of the school, where the names do not tell (teacher_id 0 = for the whole school)
 *   lesson_note_origins     a lesson note that began as a ready-made one, with a mark of the ready-made text
 * Without these two tables all else works.
 */
require_once __DIR__ . '/lesson-library-on.php';
require_once __DIR__ . '/lesson-notes.php';
require_once __DIR__ . '/lesson-library-figures.php';
require_once __DIR__ . '/lesson-library-care.php';

if (!function_exists('lib_index')) {
    define('LIB_LEVELS', ['p1' => 'Primary 1', 'p2' => 'Primary 2', 'p3' => 'Primary 3', 'p4' => 'Primary 4', 'p5' => 'Primary 5', 'p6' => 'Primary 6',
        'j1' => 'JSS 1', 'j2' => 'JSS 2', 'j3' => 'JSS 3', 's1' => 'SS 1', 's2' => 'SS 2', 's3' => 'SS 3']);
    define('LIB_KEY', '(?:p[1-6]|[js][1-3])-[a-z0-9]+(?:-[a-z0-9]+)*');
    define('LIB_TERMS', [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term']);

    // ------------------------------------------------------------ the files

    /** [file key, term, week] of a note id like j1-maths-1-03, or null. */
    function lib_id_parts($id): ?array
    {
        return is_string($id) && strlen($id) <= 80 && preg_match('/^(' . LIB_KEY . ')-([1-3])-(\d{2})$/D', $id, $m) ? [$m[1], (int) $m[2], (int) $m[3]] : null;
    }

    /** The id as it was sent, when it looks like one; else ''. */
    function lib_id($id): string
    {
        return lib_id_parts($id) ? $id : '';
    }

    /** '2025' or '' (the older curriculum, or the only one there is). The name of the file counts too: an index may not say it. */
    function lib_curriculum(string $key, $said): string
    {
        return $said === '2025' || substr($key, -5) === '-2025' ? '2025' : '';
    }

    /**
     * One file, checked: ['key', 'level', 'subject', 'curriculum', 'names', 'notes' => [id => note], 'wrong' => [what was left out]], or null with the reason in $why.
     */
    function lib_file(string $key, ?string &$why = null): ?array
    {
        static $done = [];
        if (array_key_exists($key, $done)) {
            return $done[$key];
        }
        $done[$key] = null;
        $path = LIB_DIR . "/$key.json";
        if (!preg_match('/^' . LIB_KEY . '$/D', $key) || !is_file($path)) {
            $why = 'no such file';
            return null;
        }
        $d = json_decode((string) file_get_contents($path), true);
        $subject = is_array($d) && is_string($d['subject'] ?? null) ? trim($d['subject']) : '';
        $level = substr($key, 0, 2);
        if ($subject === '' || mb_strlen($subject) > 80 || !is_array($d['notes'] ?? null) || !is_string($d['level'] ?? null) || lib_level($d['level']) !== $level) {
            $why = is_array($d) ? 'level, subject or notes are missing or wrong' : 'this is not JSON';
            error_log("ready-made lesson notes: $key.json cannot be used ($why)");
            return null;
        }
        $names = array_values(array_unique(array_filter(array_map(static fn($n) => is_string($n) ? trim($n) : '', array_merge([$subject], is_array($d['names'] ?? null) ? $d['names'] : [])))));
        $notes = $wrong = [];
        foreach ($d['notes'] as $i => $n) {
            $id = is_array($n) ? lib_id($n['id'] ?? '') : '';
            $text = static fn(string $k): string => is_string($n[$k] ?? null) ? trim(str_replace(["\r\n", "\r"], "\n", $n[$k])) : '';
            [$file, $term, $week] = lib_id_parts($id) ?? ['', 0, 0];
            if ($file !== $key || isset($notes[$id]) || ($n['term'] ?? 0) !== $term || ($n['week'] ?? 0) !== $week || $week < 1 || $week > LN_WEEKS
                || $text('topic') === '' || mb_strlen($text('topic')) > 255 || mb_strlen($text('subtopic')) > 255 || $text('objectives') === '' || $text('presentation') === '') {
                $wrong[] = $id !== '' ? $id : 'note ' . ((int) $i + 1);
                continue;
            }
            $one = ['id' => $id, 'term' => $term, 'week' => $week, 'topic' => $text('topic'), 'subtopic' => $text('subtopic'),
                'duration' => is_int($n['minutes'] ?? null) && $n['minutes'] > 0 ? $n['minutes'] . ' minutes' : '',
                'covers' => array_values(array_filter(is_array($n['covers'] ?? null) ? $n['covers'] : [], 'is_string'))];
            foreach (array_keys(LN_SECTIONS) as $k) {
                $one[$k] = $text($k);
            }
            $bad = [];
            $one['figures'] = lib_figures_said($n['figures'] ?? [], $bad);
            foreach ($bad as $x) {
                $wrong[] = "$id $x";
            }
            $why = '';
            $one['care'] = lib_care_said($n, $why);
            if ($why !== '') {
                $wrong[] = "$id care ($why)";
            }
            $notes[$id] = $one;
        }
        if (!$notes) {
            $why = 'no note in it can be used';
            error_log("ready-made lesson notes: $key.json cannot be used ($why)");
            return null;
        }
        uasort($notes, static fn($a, $b) => [$a['term'], $a['week']] <=> [$b['term'], $b['week']]);
        return $done[$key] = ['key' => $key, 'level' => $level, 'subject' => $subject, 'curriculum' => lib_curriculum($key, $d['curriculum'] ?? ''), 'names' => $names, 'notes' => $notes, 'wrong' => $wrong];
    }

    /** What the index says: [file key => ['level', 'subject', 'curriculum', 'names', 'notes' => [id => [term, week, topic, subtopic, number of figures, has "care"]]]], by class and subject. */
    function lib_index(): array
    {
        static $out = null;
        if ($out !== null) {
            return $out;
        }
        $out = [];
        $path = LIB_DIR . '/index.json';
        $d = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
        if (!is_array($d)) {
            error_log('ready-made lesson notes: index.json cannot be read');
            return $out;
        }
        foreach (is_array($d['files'] ?? null) ? $d['files'] : [] as $key => $f) {
            if (!preg_match('/^' . LIB_KEY . '$/D', (string) $key) || !is_array($f) || !is_string($f['subject'] ?? null) || !is_array($f['names'] ?? null) || !is_array($f['notes'] ?? null)) {
                continue;
            }
            $care = array_flip(array_filter(is_array($f['care'] ?? null) ? $f['care'] : [], 'is_string'));
            $notes = [];
            foreach ($f['notes'] as $n) {
                if (is_array($n) && in_array(count($n), [5, 6], true) && array_filter($n, 'is_scalar') === $n && lib_id($n[0] ?? '') !== '') {
                    $notes[$n[0]] = [(int) $n[1], (int) $n[2], (string) $n[3], (string) $n[4], (int) ($n[5] ?? 0), isset($care[$n[0]])];
                }
            }
            if ($notes) {
                $out[$key] = ['level' => substr($key, 0, 2), 'subject' => $f['subject'], 'curriculum' => lib_curriculum($key, $f['curriculum'] ?? ''), 'names' => array_filter($f['names'], 'is_string'), 'notes' => $notes];
            }
        }
        $order = array_flip(array_keys(LIB_LEVELS));
        uasort($out, static fn($a, $b) => [$order[$a['level']], strtolower($a['subject'])] <=> [$order[$b['level']], strtolower($b['subject'])]);
        return $out;
    }

    /** The index as text, made from the files. $said: a line for everything that was left out. */
    function lib_index_make(array &$said): string
    {
        $lines = [];
        $files = glob(LIB_DIR . '/*.json') ?: [];
        sort($files);
        foreach ($files as $path) {
            $key = basename($path, '.json');
            if ($key === 'index') {
                continue;
            }
            if (substr($key, -8) === '.figures') { // drawings, not notes
                if (!is_file(LIB_DIR . '/' . substr($key, 0, -8) . '.json')) {
                    $said[] = "$key.json is left out: there are no notes for it";
                }
                continue;
            }
            $f = lib_file($key, $why);
            if (!$f) {
                $said[] = "$key.json is left out: " . ($why ?? 'the name of the file is not right');
                continue;
            }
            foreach ($f['wrong'] as $w) {
                $said[] = "$key.json: $w is left out";
            }
            $figs = lib_figures_count($f, $said);
            $notes = array_map(static fn($n) => [$n['id'], $n['term'], $n['week'], $n['topic'], $n['subtopic'], $figs[$n['id']]], array_values($f['notes']));
            $care = array_keys(array_filter($f['notes'], static fn($n) => $n['care'] !== '')); // beside the notes: an older version takes only notes of 5 or 6 parts
            $lines[] = json_encode($key) . ':' . json_encode(['subject' => $f['subject'], 'names' => $f['names'], 'notes' => $notes] + ($care ? ['care' => $care] : []) + ($f['curriculum'] !== '' ? ['curriculum' => $f['curriculum']] : []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return "{\"files\":{\n" . implode(",\n", $lines) . "\n}}\n";
    }

    /** One ready-made note in full, with 'file', 'level' and 'subject', or null. */
    function lib_note($id): ?array
    {
        $p = lib_id_parts($id);
        $f = $p ? lib_file($p[0]) : null;
        return isset($f['notes'][$id]) ? $f['notes'][$id] + ['file' => $p[0], 'level' => $f['level'], 'subject' => $f['subject']] : null;
    }

    /** What goes into the boxes of the lesson note form. */
    function lib_fields(array $note): array
    {
        return array_intersect_key($note, ['topic' => 1, 'subtopic' => 1, 'duration' => 1] + LN_SECTIONS);
    }

    /** The file with the same class and subject for the other curriculum, or ''. */
    function lib_other(string $key): string
    {
        $all = lib_index();
        $other = substr($key, -5) === '-2025' ? substr($key, 0, -5) : "$key-2025";
        return isset($all[$key], $all[$other]) && $all[$key]['curriculum'] !== $all[$other]['curriculum'] ? $other : '';
    }

    /** "2025 curriculum" or "Older curriculum" where there are both; else ''. */
    function lib_version(string $key): string
    {
        return lib_other($key) === '' ? '' : (lib_index()[$key]['curriculum'] !== '' ? '2025 curriculum' : 'Older curriculum');
    }

    /** "Mathematics, JSS 1", and where there are two versions "Mathematics, JSS 1 (2025 curriculum)" */
    function lib_label(string $key, bool $version = true): string
    {
        $f = lib_index()[$key] ?? null;
        $which = $version ? lib_version($key) : '';
        return $f ? $f['subject'] . ', ' . LIB_LEVELS[$f['level']] . ($which !== '' ? " ($which)" : '') : '';
    }

    // ------------------------------------------------------------ the school's own names

    /** The level (p1 to s3) of a class name, or ''. Only when the name leaves no doubt: "Primary 1 and 2" and "Class 4" do not. */
    function lib_level(string $class): string
    {
        $c = ' ' . strtoupper(trim(preg_replace('/[^\p{L}\p{N}&\/+,]+/u', ' ', $class) ?? '')) . ' ';
        if (preg_match('/(?<![\p{L}\p{N}])(?:PRE|PRE ?(?:P|PARATORY|SCHOOL|KG|NURSERY|BASIC|PRIMARY)|NURSERY|NUR|KG|K G|KINDERGARTEN|CRECHE|RECEPTION|TODDLERS?|PLAY\w*|DAY ?CARE|EARLY|EYFS|FOUNDATION)(?!\p{L})/u', $c)
            || preg_match('/(?<!\d)\d{1,2}\s*\p{L}?\s*\p{Pd}\s*\d{1,2}(?!\d)/u', $class)) { // "Primary 4A-5A"
            return '';
        }
        $words = ['ONE' => 1, 'TWO' => 2, 'THREE' => 3, 'FOUR' => 4, 'FIVE' => 5, 'SIX' => 6, 'SEVEN' => 7, 'EIGHT' => 8, 'NINE' => 9, 'TEN' => 10, 'ELEVEN' => 11, 'TWELVE' => 12,
            'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9];
        $sec = 'SEC(?:ONDARY)?(?: SCHOOL)?';
        $kinds = "(?<j>J ?S ?S?|JUNIOR (?:$sec|S ?S ?S?))|(?<s>S ?S ?S?|SENIOR (?:$sec|S ?S ?S?))|(?<p>PRIMARY(?: SCHOOL)?|PRI|PRY)|(?<b>BASIC|GRADE|YEAR)";
        $digit = '(?:1[0-2]|[1-9])(?!\d)';
        $word = '(?:ONE|TWO|THREE|FOUR|FIVE|SIX|SEVEN|EIGHT|NINE|TEN|ELEVEN|TWELVE)(?!\p{L})';
        if (preg_match("/(?:[&\/+,]| AND | TO ) ?(?:$digit|$word)/u", $c)) { // two classes in one: "Primary One and Two", "JSS 1A/2A"
            return '';
        }
        $found = [];
        preg_match_all("/(?<![\\p{L}\\p{N}])(?:$kinds) ?(?:(?<n>\\d{1,2})(?!\\d)|(?<w>" . implode('|', array_reverse(array_keys($words))) . ")(?!\\p{L}))(?<more> (?:\\d{1,2}(?!\\d)|$word))?/u", $c, $all, PREG_SET_ORDER);
        foreach ($all as $m) {
            if (($m['more'] ?? '') !== '') {
                return '';
            }
            $n = ($m['n'] ?? '') !== '' ? (int) $m['n'] : $words[$m['w']];
            if (($m['j'] ?? '') !== '') {
                $found[] = $n >= 1 && $n <= 3 ? "j$n" : '';
            } elseif (($m['s'] ?? '') !== '') {
                $found[] = $n >= 1 && $n <= 3 ? "s$n" : '';
            } elseif (($m['p'] ?? '') !== '') {
                $found[] = $n >= 1 && $n <= 6 ? "p$n" : '';
            } else { // counted through from Primary 1 to SS 3
                $found[] = $n >= 1 && $n <= 12 ? array_keys(LIB_LEVELS)[$n - 1] : '';
            }
        }
        $level = count(array_unique($found)) === 1 ? $found[0] : '';
        // "Upper Basic 1" and "Basic 1 (JSS)" are not Primary 1, and "Junior ... 1" never SS 1.
        $not = ['JUNIOR' => 'ps', 'SENIOR' => 'pj', 'UPPER' => 'ps', 'SECONDARY' => 'p', 'J ?S ?S?' => 'ps', '(?<!J )S ?S ?S?' => 'pj'];
        foreach ($not as $word => $wrong) {
            if ($level !== '' && preg_match("/(?<![\\p{L}\\p{N}])$word(?!\\p{L})/u", $c) && strpos($wrong, $level[0]) !== false) {
                return '';
            }
        }
        return $level;
    }

    /** A subject name to compare: small letters only; "&", "and", accents and a class written behind it do not count. */
    function lib_name(string $name): string
    {
        $s = preg_replace('/[\s(,-]*\b(?:J\.?S\.?S?\.?|S\.?S\.?S?\.?|PRIMARY|PRY|BASIC|GRADE|YEAR)\s*\d{1,2}\s*[A-Z]?\s*\)?\s*$/iu', '', trim($name)) ?? $name;
        $s = mb_strtolower($s === '' ? $name : $s);
        if (class_exists('Normalizer')) {
            $s = preg_replace('/\p{Mn}+/u', '', Normalizer::normalize($s, Normalizer::FORM_D) ?: $s) ?? $s;
        }
        $s = preg_replace('/\band\b/u', ' ', str_replace('&', ' and ', $s)) ?? $s;
        return preg_replace('/[^\p{L}\p{N}]+/u', '', $s) ?? '';
    }

    /** The file for a class and a subject, by their names, or '' when that is not certain. $new: the 2025 curriculum where there is one for it. */
    function lib_match(string $class, string $subject, bool $new = false): string
    {
        $level = lib_level($class);
        $want = lib_name($subject);
        if ($level === '' || $want === '') {
            return '';
        }
        static $by = null; // [level][name] => ['main' => files with this subject, 'also' => files that know it as another name], and 'main 2025', 'also 2025' for a 2025 file that has no older one
        if ($by === null) {
            $by = [];
            foreach (lib_index() as $key => $f) {
                if ($f['curriculum'] !== '' && lib_other($key) !== '') { // found through the older one, which has the same names
                    continue;
                }
                $alone = $f['curriculum'] !== '' ? ' 2025' : ''; // apart, so that it never hides an older file of the same name
                $main = lib_name($f['subject']);
                $by[$f['level']][$main]["main$alone"][] = $key;
                foreach (array_unique(array_map('lib_name', $f['names'])) as $name) {
                    if ($name !== $main) {
                        $by[$f['level']][$name]["also$alone"][] = $key;
                    }
                }
            }
        }
        $hits = [];
        foreach ($new ? ['main 2025', 'main', 'also 2025', 'also'] : ['main', 'also', 'main 2025', 'also 2025'] as $k) {
            if ($hits = $by[$level][$want][$k] ?? []) {
                break;
            }
        }
        $hit = count($hits) === 1 ? $hits[0] : '';
        return $new ? lib_other($hit) ?: $hit : $hit;
    }

    /** Which note covers an item of the national curriculum, the older one: [lib_name(item) => note id]. */
    function lib_covers(string $level, string $subject): array
    {
        $out = [];
        $f = lib_file(lib_match($level, $subject));
        foreach ($f && $f['curriculum'] === '' ? $f['notes'] : [] as $id => $n) {
            foreach ($n['covers'] as $c) {
                $out[lib_name($c)] ??= $id;
            }
        }
        unset($out['']);
        return $out;
    }

    // ------------------------------------------------------------ the two tables

    /** Makes them when $make (never inside a transaction). A school where that is not allowed goes on without. */
    function lib_ready(PDO $pdo, bool $make = false): bool
    {
        static $there = null;
        if ($there) {
            return true;
        }
        if ($make && !$pdo->inTransaction()) {
            try {
                table_make($pdo, 'CREATE TABLE IF NOT EXISTS lesson_library_choices (
                    teacher_id INT NOT NULL,
                    subject_id INT NOT NULL,
                    file VARCHAR(60) NOT NULL,
                    chosen_by INT NULL,
                    updated_at DATETIME NOT NULL,
                    PRIMARY KEY (teacher_id, subject_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
                table_make($pdo, 'CREATE TABLE IF NOT EXISTS lesson_note_origins (
                    note_id INT NOT NULL PRIMARY KEY,
                    library_id VARCHAR(80) NOT NULL,
                    text_mark CHAR(32) NOT NULL,
                    made_at DATETIME NOT NULL,
                    no_figures TINYINT NOT NULL DEFAULT 0
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
                return $there = true;
            } catch (Throwable $e) {
                error_log('ready-made lesson notes: ' . $e->getMessage());
            }
        }
        return $there = table_there($pdo, 'lesson_library_choices') && table_there($pdo, 'lesson_note_origins');
    }

    /** [subject id => file] chosen by hand: what the school chose, and before that what this teacher chose. */
    function lib_choices(PDO $pdo, int $teacherId): array
    {
        if (!lib_ready($pdo)) {
            return [];
        }
        $st = $pdo->prepare('SELECT subject_id, file FROM lesson_library_choices WHERE teacher_id IN (0, ?) ORDER BY teacher_id');
        $st->execute([$teacherId]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (isset(lib_index()[$r['file']])) { // the file may be gone in a later version
                $out[(int) $r['subject_id']] = $r['file'];
            }
        }
        return $out;
    }

    /** Remembers a choice; '' takes it back. $teacherId 0 = for the whole school. */
    function lib_choose(PDO $pdo, int $teacherId, int $subjectId, string $file, int $by): bool
    {
        if (!lib_ready($pdo, true)) {
            return false;
        }
        if ($file === '') {
            $pdo->prepare('DELETE FROM lesson_library_choices WHERE teacher_id = ? AND subject_id = ?')->execute([$teacherId, $subjectId]);
        } else {
            $pdo->prepare('INSERT INTO lesson_library_choices (teacher_id, subject_id, file, chosen_by, updated_at) VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE file = VALUES(file), chosen_by = VALUES(chosen_by), updated_at = VALUES(updated_at)')
                ->execute([$teacherId, $subjectId, $file, $by, date('Y-m-d H:i:s')]);
        }
        return true;
    }

    /** [subject id => file or ''] for rows of asg_subjects(). $teacherId 0: as the school has it. */
    function lib_files_for(PDO $pdo, array $subjects, int $teacherId): array
    {
        $chosen = lib_choices($pdo, $teacherId);
        $new = lib_setting($pdo, 'lib_new');
        $out = [];
        foreach ($subjects as $s) {
            $out[(int) $s['id']] = $chosen[(int) $s['id']] ?? lib_match((string) $s['class'], (string) $s['subject'], $new);
        }
        return $out;
    }

    /** The subjects a file is for, from lib_files_for(); when it is for none, those that have its other version. */
    function lib_fits(array $files, string $key): array
    {
        $other = lib_other($key);
        return array_keys($files, $key, true) ?: ($other !== '' ? array_keys($files, $other, true) : []);
    }

    /** A mark of what a note says. Spaces, the week and the minutes do not count. */
    function lib_mark(array $in): string
    {
        $out = [];
        foreach (['topic', 'subtopic', ...array_keys(LN_SECTIONS)] as $k) {
            $out[] = trim(preg_replace('/\s+/u', ' ', mb_scrub((string) ($in[$k] ?? ''), 'UTF-8')) ?? '');
        }
        return md5((string) json_encode($out, JSON_UNESCAPED_UNICODE));
    }

    /** This lesson note began as that ready-made one. */
    function lib_origin_set(PDO $pdo, int $noteId, string $id): void
    {
        if (($note = lib_note($id)) && lib_ready($pdo)) {
            $pdo->prepare('INSERT INTO lesson_note_origins (note_id, library_id, text_mark, made_at) VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE library_id = VALUES(library_id), text_mark = VALUES(text_mark)')
                ->execute([$noteId, $id, lib_mark($note), date('Y-m-d H:i:s')]);
        }
    }

    /** '' (written by the teacher), 'same' or 'changed'. $note: a row of lesson_notes. */
    function lib_origin(PDO $pdo, array $note): string
    {
        if (!lib_ready($pdo)) {
            return '';
        }
        $st = $pdo->prepare('SELECT text_mark FROM lesson_note_origins WHERE note_id = ?');
        $st->execute([(int) $note['id']]);
        $mark = $st->fetchColumn();
        return $mark === false ? '' : ($mark === lib_mark($note) ? 'same' : 'changed');
    }

    /** The ready-made note a lesson note began as, or ''. */
    function lib_origin_id(PDO $pdo, int $noteId): string
    {
        if (!lib_ready($pdo)) {
            return '';
        }
        $st = $pdo->prepare('SELECT library_id FROM lesson_note_origins WHERE note_id = ?');
        $st->execute([$noteId]);
        return lib_id($st->fetchColumn());
    }

    function lib_origin_gone(PDO $pdo, int $noteId): void
    {
        if (lib_ready($pdo)) {
            $pdo->prepare('DELETE FROM lesson_note_origins WHERE note_id = ?')->execute([$noteId]);
        }
    }

    /** Before a note is sent for approval: some schools want a ready-made note changed first. $in: what it says now; $id: the ready-made note it came from, when the form knows. */
    function lib_may_send(PDO $pdo, array $in, int $noteId, string $id = ''): void
    {
        if (lib_setting($pdo, 'lib_as_is')) {
            return;
        }
        $from = $id !== '' ? lib_note($id) : null;
        if (($from && lib_mark($in) === lib_mark($from)) || ($noteId && lib_origin($pdo, ['id' => $noteId] + $in) === 'same')) {
            throw new RuntimeException('Your school asks you to change a ready-made note before you send it. Edit it to fit your class, then submit it. Nothing was sent.');
        }
    }

    // ------------------------------------------------------------ using a note

    /** This teacher's notes of this session: [subject id][term][week] => [id, topic, status]. */
    function lib_have(PDO $pdo, int $teacherId): array
    {
        [$session] = asg_current_term($pdo);
        $st = $pdo->prepare("SELECT id, subject_id, term, week, topic, status FROM lesson_notes WHERE teacher_id = ? AND (session = ? OR session IS NULL OR session = '') ORDER BY id");
        $st->execute([$teacherId, $session]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['subject_id']][(int) $r['term']][(int) $r['week']] = ['id' => (int) $r['id'], 'topic' => (string) $r['topic'], 'status' => (string) $r['status']];
        }
        return $out;
    }

    /** One after another for each teacher: a second press waits until the first is done and then sees its note. */
    function lib_one_at_a_time(PDO $pdo, int $teacherId, callable $do)
    {
        $name = 'rinda-lib-' . substr(md5(__DIR__), 0, 12) . '-' . $teacherId;
        $st = $pdo->prepare('SELECT GET_LOCK(?, 15)');
        $st->execute([$name]);
        if ((int) $st->fetchColumn() !== 1) {
            throw new RuntimeException('Your first press is still being saved. Please wait a moment and look at your lesson notes.');
        }
        try {
            return $do();
        } finally {
            $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$name]);
        }
    }

    /** A key that is the same for the same press on the same page, so that it counts once (lnd_save). */
    function lib_press(string $key, ...$what): string
    {
        return md5($key . '|' . implode('|', $what));
    }

    /** Saves a ready-made note as this teacher's own, by the rules of every lesson note. Returns its id. */
    function lib_save(PDO $pdo, array $note, int $subjectId, int $term, int $week, int $teacherId, bool $send, string $press): int
    {
        try {
            return lnd_save($pdo, lib_fields($note) + ['subject_id' => $subjectId, 'term' => $term, 'week' => $week, 'draft_key' => $press, 'library_id' => $note['id']], $teacherId, 0, $send);
        } catch (LndClash $e) { // it keeps the text as something typed; here nobody typed anything
            lnd_drop($pdo, $e->key, $teacherId);
            throw new RuntimeException(preg_replace('/ (?:Nothing was replaced, and )?what you typed is kept.*$/i', '', $e->getMessage()));
        }
    }
}

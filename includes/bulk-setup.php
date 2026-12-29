<?php
/**
 * Setting up many classes at once: subjects, subject teachers, assessment types and General Fees.
 *
 * Every page works the same way: choose, look at what will happen (a plan, nothing is saved), save once.
 * The plan is worked out again while saving, in one transaction and one at a time (bulk_run), so a double
 * click or a second person never adds anything twice. What is there already is never changed, except a
 * subject's teacher that the person changed and saw on the preview.
 */
declare(strict_types=1);

require_once __DIR__ . '/class-list.php';
require_once __DIR__ . '/subject-teacher.php';

if (!function_exists('bulk_run')) {
    /** Most names, and most changes, in one go. */
    define('BULK_MAX_NAMES', 60);
    define('BULK_MAX_CHANGES', 3000);

    /** Subjects many Nigerian schools teach, to tick instead of typing. */
    define('BULK_COMMON', [
        'Nursery' => ['Letter Work', 'Number Work', 'Phonics', 'Rhymes and Songs', 'Handwriting', 'Health Habits', 'Social Habits', 'Basic Science', 'Creative Arts', 'Colouring', 'Story Time', 'Bible Knowledge', 'Qur\'anic Studies'],
        'Primary' => ['English Language', 'Mathematics', 'Basic Science', 'Basic Science and Technology', 'Social Studies', 'Civic Education', 'Security Education', 'Nigerian History', 'Christian Religious Studies',
            'Islamic Religious Studies', 'Cultural and Creative Arts', 'Physical and Health Education', 'Agricultural Science', 'Home Economics', 'Computer Studies', 'Verbal Reasoning', 'Quantitative Reasoning',
            'Handwriting', 'Phonics', 'French', 'Arabic', 'Hausa', 'Igbo', 'Yoruba'],
        'Junior secondary' => ['English Studies', 'Mathematics', 'Basic Science', 'Basic Technology', 'Computer Studies', 'Business Studies', 'Social Studies', 'Civic Education', 'Security Education', 'Nigerian History',
            'Christian Religious Studies', 'Islamic Religious Studies', 'Cultural and Creative Arts', 'Physical and Health Education', 'Agricultural Science', 'Home Economics', 'French', 'Arabic', 'Hausa', 'Igbo', 'Yoruba'],
        'Senior secondary' => ['English Language', 'Mathematics', 'Further Mathematics', 'Biology', 'Chemistry', 'Physics', 'Agricultural Science', 'Economics', 'Government', 'Literature in English', 'Geography', 'Nigerian History',
            'Civic Education', 'Christian Religious Studies', 'Islamic Religious Studies', 'Commerce', 'Financial Accounting', 'Marketing', 'Computer Studies', 'Data Processing', 'Technical Drawing', 'Food and Nutrition',
            'Home Management', 'Visual Arts', 'Music', 'Physical Education', 'French', 'Arabic', 'Hausa', 'Igbo', 'Yoruba'],
    ]);

    // ---------- Saving, the same for every page

    define('BULK_BUSY', 'Someone else is saving the same kind of change right now. Please try again in a minute.');

    function bulk_lock_name(PDO $pdo): string
    {
        return 'rinda_bulk_' . substr(md5((string) $pdo->query('SELECT DATABASE()')->fetchColumn()), 0, 16);
    }

    /**
     * Waits for its turn: one person at a time in this school. False when it took too long. The forms that add one
     * subject or one fee wait here too, so the same thing is never added twice; there it is let go when the page ends.
     */
    function bulk_turn(PDO $pdo): bool
    {
        $st = $pdo->prepare('SELECT GET_LOCK(?, 20)');
        $st->execute([bulk_lock_name($pdo)]);
        return (int) $st->fetchColumn() === 1;
    }

    /** Runs $work in one transaction, one person at a time in this school. Throws when nothing was saved. */
    function bulk_run(PDO $pdo, callable $work)
    {
        if (!bulk_turn($pdo)) {
            throw new RuntimeException(BULK_BUSY);
        }
        try {
            $pdo->beginTransaction();
            $out = $work();
            $pdo->commit();
            return $out;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } finally {
            $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([bulk_lock_name($pdo)]);
        }
    }

    /**
     * Saves one preview once. $key belongs to the preview: sent a second time (double click, Back), the answer of the
     * first time is given again. $save returns the sentence, or [sentence, 'warning'].
     */
    function bulk_once(string $key, callable $save): array
    {
        $done = is_array($_SESSION['bulk_done'] ?? null) ? $_SESSION['bulk_done'] : [];
        if ($key !== '' && isset($done[$key])) {
            return $done[$key];
        }
        try {
            $r = (array) $save();
            $answer = ['type' => $r[1] ?? 'success', 'message' => $r[0]];
        } catch (RuntimeException $e) {
            if ($e instanceof PDOException) {
                error_log('bulk: ' . $e->getMessage());
                return ['type' => 'danger', 'message' => 'Could not save. Nothing was changed. Please try again.', 'failed' => true];
            }
            return ['type' => 'danger', 'message' => $e->getMessage(), 'failed' => true];
        } catch (Throwable $e) {
            error_log('bulk: ' . $e->getMessage());
            return ['type' => 'danger', 'message' => 'Could not save. Nothing was changed. Please try again.', 'failed' => true];
        }
        if ($key !== '') {
            $done[$key] = $answer;
            $_SESSION['bulk_done'] = array_slice($done, -20, null, true);
        }
        return $answer;
    }

    // ---------- Words

    /** "1 subject", "1,250 subjects". */
    function bulk_n(int $n, string $one, string $many = ''): string
    {
        return number_format($n) . ' ' . ($n === 1 ? $one : ($many !== '' ? $many : $one . 's'));
    }

    /** "JSS 1, JSS 2 and 4 more". */
    function bulk_some(array $names, int $max = 3): string
    {
        $names = array_values($names);
        $n = count($names);
        if ($n > $max + 1) {
            return implode(', ', array_slice($names, 0, $max)) . ' and ' . ($n - $max) . ' more';
        }
        $last = array_pop($names);
        return $names ? implode(', ', $names) . ' and ' . $last : (string) $last;
    }

    /** One name for a subject however it is typed: "yorùbá " and "Yoruba" are the same, as they are to the database. */
    function bulk_name_key($name): string
    {
        $s = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $name)), 'UTF-8');
        $s = strtr($s, ['à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ẹ' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ị' => 'i', 'ñ' => 'n', 'ń' => 'n', 'ǹ' => 'n', 'ṅ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ọ' => 'o',
            'ṣ' => 's', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ụ' => 'u', 'ý' => 'y', 'ÿ' => 'y', '’' => "'", '‘' => "'"]);
        return (string) preg_replace('/\p{Mn}+/u', '', $s);
    }

    /**
     * The names, one on each line, each once: [names, what is wrong or '']. The page has already taken "Mathematics, English" apart;
     * a comma that is still here belongs to the name of a subject the school has ("Food, Clothing and Shelter").
     */
    function bulk_names($text): array
    {
        $out = [];
        $text = (string) $text;
        if (!mb_check_encoding($text, 'UTF-8')) {
            return [[], 'Those names could not be read. Please type them again.'];
        }
        foreach (preg_split('/[\r\n\t]+/u', mb_substr($text, 0, 20000)) ?: [] as $name) {
            $name = (string) preg_replace('/[\p{Cc}\p{Zl}\p{Zp}]+|\s+/u', ' ', $name);
            $name = trim((string) preg_replace('/^\s*(?:\d{1,2}[.)]\s*|[-*•–]\s*)(?=\p{L})/u', '', $name)); // "1. Mathematics", "- Mathematics"
            if ($name === '') {
                continue;
            }
            if (mb_strlen($name) > 100) {
                return [[], 'This name is too long: "' . mb_substr($name, 0, 40) . '…". Use up to 100 letters, and put each subject on its own line.'];
            }
            $out[bulk_name_key($name)] ??= $name;
        }
        if (count($out) > BULK_MAX_NAMES) {
            return [[], 'That is ' . count($out) . ' subjects. Add at most ' . BULK_MAX_NAMES . ' at a time.'];
        }
        return [array_values($out), ''];
    }

    /** The classes in use: [id => ['class', 'section', 'section_id']], in school order. */
    function bulk_classes(PDO $pdo): array
    {
        $out = [];
        foreach (class_list($pdo) as $c) {
            $out[(int) $c['id']] = ['class' => (string) $c['class'], 'section' => trim((string) $c['section']) ?: 'Other classes', 'section_id' => (int) $c['section_id']];
        }
        return $out;
    }

    /** The ids in $v that are in $allowed (its keys), in the order of $allowed. */
    function bulk_ids($v, array $allowed): array
    {
        $want = array_flip(array_map('intval', array_filter(is_array($v) ? $v : [], 'is_scalar')));
        return array_values(array_filter(array_keys($allowed), static fn($id) => isset($want[$id])));
    }

    /** "3,9,12" for a query; never empty. */
    function bulk_in(array $ids): string
    {
        return implode(',', array_map('intval', $ids)) ?: '0';
    }

    /** What was sent with the form, or null. Everything travels in one field, so no server limit on the number of fields matters. */
    function bulk_input(): ?array
    {
        $raw = $_POST['data'] ?? null;
        $v = is_string($raw) && strlen($raw) < 2000000 ? json_decode($raw, true, 8) : null;
        return is_array($v) ? $v : null;
    }

    function bulk_log(PDO $pdo, string $action, string $summary): void
    {
        $portal = basename(dirname((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''), 2));
        activity_log($pdo, $portal, (int) ($_SESSION['user_id'] ?? 0), trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '')) ?: null, $action, activity_log_page($portal), $summary);
    }

    /** Many rows with few questions to the database. $cols is written by us, never typed. */
    function bulk_insert(PDO $pdo, string $table, array $cols, array $rows): void
    {
        foreach (array_chunk($rows, 200) as $some) {
            $one = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
            $pdo->prepare("INSERT INTO $table (" . implode(', ', $cols) . ') VALUES ' . implode(',', array_fill(0, count($some), $one)))->execute(array_merge(...$some));
        }
    }

    // ---------- Subjects

    /** Active staff: [id => name]. Two people with one name also get their email. */
    function bulk_staff(PDO $pdo): array
    {
        $rows = $pdo->query("SELECT id, TRIM(CONCAT(TRIM(first_name), ' ', TRIM(last_name))) AS name, email FROM staffs WHERE status = 1 ORDER BY first_name, last_name, id")->fetchAll(PDO::FETCH_ASSOC);
        $same = array_count_values(array_map(static fn($r) => mb_strtolower((string) $r['name']), $rows));
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['id']] = $r['name'] . ($same[mb_strtolower((string) $r['name'])] > 1 && $r['email'] ? ' (' . $r['email'] . ')' : '');
        }
        return $out;
    }

    /** The teachers of these subjects, in either place they are kept (see subject-teacher.php): [subject id => [ids]]. Lowest id first. */
    function bulk_subject_teachers(PDO $pdo, array $subjectIds): array
    {
        $out = array_fill_keys(array_map('intval', $subjectIds), []);
        foreach (array_chunk($subjectIds, 1000) as $some) {
            $in = bulk_in($some);
            foreach ($pdo->query("SELECT id AS s, assigned AS t FROM subjects WHERE id IN ($in) UNION ALL SELECT subject_id, teacher_id FROM assigned_subjects WHERE subject_id IN ($in)")->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if ((int) $r['t'] > 0) {
                    $out[(int) $r['s']][] = (int) $r['t'];
                }
            }
        }
        foreach ($out as &$ids) {
            $ids = array_values(array_unique($ids));
            sort($ids);
        }
        return $out;
    }

    /** The subjects in use in a class, each name once: [['id', 'subject', 'teacher' => id or 0]]. For copying. */
    function bulk_class_subjects(PDO $pdo, int $classId): array
    {
        $st = $pdo->prepare('SELECT id, TRIM(subject) AS subject, assigned FROM subjects WHERE class_id + 0 = ? AND status = 1 ORDER BY id');
        $st->execute([$classId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $teachers = bulk_subject_teachers($pdo, array_column($rows, 'id'));
        $staff = bulk_staff($pdo);
        $out = [];
        foreach ($rows as $r) {
            $ids = $teachers[(int) $r['id']];
            if (in_array((int) $r['assigned'], $ids, true)) { // the main teacher first
                $ids = array_values(array_unique(array_merge([(int) $r['assigned']], $ids)));
            }
            $now = array_values(array_filter($ids, static fn($t) => isset($staff[$t]))); // not someone who left
            $out[bulk_name_key($r['subject'])] ??= ['id' => (int) $r['id'], 'subject' => (string) $r['subject'], 'teacher' => $now[0] ?? 0];
        }
        return array_values($out);
    }

    /**
     * What adding these subjects to these classes would do. $subjects: [['subject' => name, 'teacher' => id or 0]].
     * $skip: ["class id-number of the subject" => true], taken off by the person.
     * Returns ['cells' => [class id => [n => cell]], 'count' => [...], 'classes' => classes that change]. A cell:
     *   state new   it is added
     *         back  it was removed before and comes back with its marks ('id', 'marks')
     *         teach it is there without a teacher and gets one ('id')
     *         have  it is there: left as it is
     *   teacher     who gets it (0 = nobody), off => true when the person took it off
     *   keeps       of a subject that comes back: its teachers from before. Someone who left the school does not count as a teacher.
     */
    function bulk_subject_plan(PDO $pdo, array $subjects, array $classIds, array $skip = []): array
    {
        $have = $gone = [];
        foreach ($pdo->query('SELECT id, subject, class_id + 0 AS class_id, status FROM subjects WHERE class_id + 0 IN (' . bulk_in($classIds) . ') ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $key = (int) $r['class_id'] . '|' . bulk_name_key($r['subject']);
            if ($r['status'] !== null && (int) $r['status'] === 3) {
                $gone[$key][] = (int) $r['id'];
            } elseif (!isset($have[$key]) || (int) $r['status'] === 1) {
                $have[$key] ??= (int) $r['id'];
            }
        }
        $keys = array_map(static fn($s) => bulk_name_key($s['subject']), $subjects);
        // Of several removed ones the one with the most marks comes back, as when it is added alone (subject_bring_back).
        $marks = [];
        $ids = [];
        foreach ($classIds as $c) {
            foreach ($keys as $k) {
                $ids = array_merge($ids, isset($have["$c|$k"]) ? [] : ($gone["$c|$k"] ?? []));
            }
        }
        foreach (array_chunk($ids, 1000) as $some) {
            $marks += $pdo->query('SELECT subject_id, COUNT(*) FROM assessment_marks WHERE subject_id IN (' . bulk_in($some) . ') GROUP BY subject_id')->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        $give = (bool) array_filter(array_column($subjects, 'teacher'));
        $teachers = bulk_subject_teachers($pdo, array_merge($give ? array_values($have) : [], $ids));
        $active = bulk_staff($pdo);
        $teachers = array_map(static fn($t) => array_values(array_filter($t, static fn($id) => isset($active[$id]))), $teachers);

        $cells = [];
        $count = ['new' => 0, 'back' => 0, 'teach' => 0, 'have' => 0, 'taught' => 0];
        $changed = $newIn = [];
        foreach ($classIds as $c) {
            foreach ($subjects as $n => $s) {
                $k = "$c|{$keys[$n]}";
                $t = (int) ($s['teacher'] ?? 0);
                if (isset($have[$k])) {
                    $free = $t && !($teachers[$have[$k]] ?? []);
                    $cell = ['state' => $free ? 'teach' : 'have', 'id' => $have[$k], 'teacher' => $free ? $t : 0];
                } elseif (isset($gone[$k])) {
                    $best = 0;
                    foreach (array_reverse($gone[$k]) as $id) {
                        if (!$best || (int) ($marks[$id] ?? 0) > (int) ($marks[$best] ?? 0)) {
                            $best = $id;
                        }
                    }
                    $cell = ['state' => 'back', 'id' => $best, 'marks' => (int) ($marks[$best] ?? 0), 'keeps' => $teachers[$best] ?? [], 'teacher' => $t && !($teachers[$best] ?? []) ? $t : 0];
                } else {
                    $cell = ['state' => 'new', 'id' => 0, 'teacher' => $t];
                }
                if ($cell['state'] !== 'have' && isset($skip["$c-$n"])) {
                    $cell['off'] = true;
                } else {
                    $count[$cell['state']]++;
                    $count['taught'] += $cell['teacher'] ? 1 : 0;
                    if ($cell['state'] !== 'have') {
                        $changed[$c] = true;
                    }
                    if ($cell['state'] === 'new') {
                        $newIn[$c] = true;
                    }
                }
                $cells[$c][$n] = $cell;
            }
        }
        return ['cells' => $cells, 'count' => $count, 'classes' => array_keys($changed), 'new_in' => count($newIn)];
    }

    /** Adds them. Returns the sentence that says what was done. */
    function bulk_subjects_save(PDO $pdo, array $subjects, array $classIds, array $skip, int $by, string $from = ''): array
    {
        $classes = bulk_classes($pdo);
        [$plan, $told] = bulk_run($pdo, static function () use ($pdo, $subjects, $classIds, $skip, $by, $classes): array {
            $plan = bulk_subject_plan($pdo, $subjects, $classIds, $skip);
            $rows = $back = $told = [];
            foreach ($plan['cells'] as $c => $line) {
                foreach ($line as $n => $cell) {
                    if (!empty($cell['off']) || $cell['state'] === 'have') {
                        continue;
                    }
                    $t = $cell['teacher'];
                    if ($cell['state'] === 'new') {
                        $rows[] = [$subjects[$n]['subject'], (string) $c, $t ?: null, $by];
                    } else {
                        if ($cell['state'] === 'back') {
                            $back[] = $cell['id'];
                        }
                        if ($t) {
                            subject_teacher_write($pdo, $cell['id'], $t, $by);
                        }
                    }
                    if ($t) {
                        $told[] = ['id' => $cell['id'], 'what' => $subjects[$n]['subject'] . ' in ' . $classes[$c]['class'], 'old' => [], 'new' => $t];
                    }
                }
            }
            if (count($rows) + count($back) > BULK_MAX_CHANGES) {
                throw new RuntimeException('That is too much for one go. Please choose fewer classes or fewer subjects.');
            }
            bulk_insert($pdo, 'subjects', ['subject', 'class_id', 'assigned', 'modified_by'], $rows);
            if ($back) {
                $pdo->prepare('UPDATE subjects SET status = 1, modified_by = ? WHERE status = 3 AND id IN (' . bulk_in($back) . ')')->execute([$by]);
            }
            return [$plan, $told];
        });
        $n = $plan['count'];
        bulk_teachers_told($pdo, $told, $by);
        $changed = count($plan['classes']);
        $names = array_map(static fn($c) => $classes[$c]['class'], $plan['classes']);
        if (!$changed) {
            return [$n['have'] ? 'Nothing was added: ' . ($n['have'] === 1 ? 'the subject was' : 'all ' . bulk_n($n['have'], 'subject') . ' were') . ' there already.' : 'Nothing was added.', 'warning'];
        }
        $say = [];
        if ($n['new']) {
            $say[] = bulk_n($n['new'], 'subject') . ' added to ' . bulk_n($plan['new_in'], 'class', 'classes');
        }
        if ($n['back']) {
            $say[] = bulk_n($n['back'], 'subject') . ($n['new'] ? '' : ' in ' . bulk_n($changed, 'class', 'classes')) . ' that ' . ($n['back'] === 1 ? 'was' : 'were') . ' removed before ' . ($n['back'] === 1 ? 'is' : 'are') . ' back with ' . ($n['back'] === 1 ? 'its' : 'their') . ' marks';
        }
        if ($n['have'] + $n['teach']) {
            $say[] = bulk_n($n['have'] + $n['teach'], 'was', 'were') . ' there already';
        }
        $text = implode(', ', $say) . '.' . ($n['taught'] ? ' ' . bulk_n($n['taught'], 'subject') . ' got a teacher.' : '');
        bulk_log($pdo, $from !== '' ? 'Copied subjects to classes' : 'Added subjects to classes', $text . ' ' . ($from !== '' ? "From $from. " : '')
            . 'Subjects: ' . bulk_some(array_column($subjects, 'subject'), 12) . '. Classes: ' . bulk_some($names, 20) . '.');
        return [$text];
    }

    // ---------- Teachers of subjects

    /**
     * What these changes would do. $want: [[subject id, new teacher (0 = nobody), the teachers it had on the screen "3,8" or null], ...].
     * A line: 'state' give (had nobody), swap, off (nobody after it), same (nothing to do), late (changed by someone else since), gone.
     */
    function bulk_teacher_plan(PDO $pdo, array $want): array
    {
        $asked = [];
        foreach ($want as $w) {
            if (is_array($w) && isset($w[0]) && is_numeric($w[0]) && (int) $w[0] > 0) {
                $asked[(int) $w[0]] = [max(0, (int) ($w[1] ?? 0)), isset($w[2]) && is_string($w[2]) ? $w[2] : null];
            }
        }
        $asked = array_slice($asked, 0, BULK_MAX_CHANGES, true);
        $staff = bulk_staff($pdo);
        $now = bulk_subject_teachers($pdo, array_keys($asked));
        $left = $pdo->query("SELECT id, TRIM(CONCAT(TRIM(first_name), ' ', TRIM(last_name))) FROM staffs WHERE id IN (" . bulk_in(array_merge([], ...array_values($now))) . ')')->fetchAll(PDO::FETCH_KEY_PAIR);
        $out = [];
        foreach ($pdo->query('SELECT s.id, TRIM(s.subject) AS subject, s.class_id + 0 AS class_id, TRIM(c.class) AS class FROM subjects s INNER JOIN classes c ON c.id = s.class_id
            WHERE s.status = 1 AND c.status = 1 AND s.id IN (' . bulk_in(array_keys($asked)) . ') ORDER BY ' . class_order_sql() . ', s.subject')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $id = (int) $r['id'];
            [$new, $seen] = $asked[$id];
            $old = $now[$id];
            $state = $new && !isset($staff[$new]) ? 'gone' : ($seen !== null && $seen !== implode(',', $old) ? 'late'
                : ($old === ($new ? [$new] : []) ? 'same' : (!$old ? 'give' : ($new ? 'swap' : 'off'))));
            $out[] = ['id' => $id, 'subject' => (string) $r['subject'], 'class' => (string) $r['class'], 'class_id' => (int) $r['class_id'], 'old' => $old, 'new' => $new, 'state' => $state,
                'old_names' => implode(' and ', array_map(static fn($t) => $staff[$t] ?? ($left[$t] ?? 'someone who left'), $old)), 'new_name' => $staff[$new] ?? ''];
        }
        return $out;
    }

    /** $sure: the person ticked that present teachers lose their subject. */
    function bulk_teachers_save(PDO $pdo, array $want, int $by, bool $sure): array
    {
        $lines = bulk_run($pdo, static function () use ($pdo, $want, $by, $sure): array {
            $pdo->query('SELECT id FROM subjects WHERE id IN (' . bulk_in(array_map(static fn($w) => is_array($w) && is_scalar($w[0] ?? null) ? $w[0] : 0, $want)) . ') ORDER BY id FOR UPDATE')->fetchAll();
            $lines = bulk_teacher_plan($pdo, $want);
            if (!$sure && array_intersect(['swap', 'off'], array_column($lines, 'state'))) {
                throw new RuntimeException('Please tick that the present teachers lose these subjects. Nothing was saved.');
            }
            foreach ($lines as $l) {
                if (in_array($l['state'], ['give', 'swap', 'off'], true)) {
                    subject_teacher_write($pdo, $l['id'], $l['new'], $by);
                }
            }
            return $lines;
        });
        $n = array_count_values(array_column($lines, 'state')) + ['give' => 0, 'swap' => 0, 'off' => 0, 'late' => 0, 'gone' => 0];
        $done = array_values(array_filter($lines, static fn($l) => in_array($l['state'], ['give', 'swap', 'off'], true)));
        bulk_teachers_told($pdo, array_map(static fn($l) => ['id' => $l['id'], 'what' => $l['subject'] . ' in ' . $l['class'], 'old' => $l['old'], 'new' => $l['new']], $done), $by);
        $say = [];
        if ($n['give'] + $n['swap']) {
            $say[] = bulk_n($n['give'] + $n['swap'], 'subject has', 'subjects have') . ' a new teacher.';
        }
        if ($n['off']) {
            $say[] = bulk_n($n['off'], 'subject has', 'subjects have') . ' no teacher now.';
        }
        if ($n['late']) {
            $say[] = bulk_n($n['late'], 'was', 'were') . ' changed by someone else in the meantime and left as ' . ($n['late'] === 1 ? 'it is' : 'they are') . '. Please look again.';
        }
        if ($n['gone']) {
            $say[] = bulk_n($n['gone'], 'was', 'were') . ' left as before, because that teacher is no longer active.';
        }
        if ($done) {
            bulk_log($pdo, 'Changed subject teachers', implode(' ', $say) . ' ' . implode('; ', array_map(static fn($l) => $l['subject'] . ', ' . $l['class'] . ': ' . ($l['old_names'] ?: 'nobody') . ' to ' . ($l['new_name'] ?: 'nobody'), $done)));
        }
        return [$say ? implode(' ', $say) : 'Nothing was changed.', $done && !$n['late'] && !$n['gone'] ? 'success' : 'warning'];
    }

    /** Tells teachers what they got and lost: one line for each person, however many subjects. $list: [['id', 'what' => 'Mathematics in JSS 1', 'old' => [ids], 'new' => id]]. */
    function bulk_teachers_told(PDO $pdo, array $list, int $by): void
    {
        if (count($list) === 1 && $list[0]['id']) {
            subject_teacher_told($pdo, $list[0]['id'], $list[0]['old'], $list[0]['new'], $by);
            return;
        }
        try {
            require_once __DIR__ . '/notices.php';
            $me = duty_me($by);
            $got = $lost = [];
            foreach ($list as $l) {
                if ($l['new'] && $l['new'] !== $me && !in_array($l['new'], $l['old'], true)) {
                    $got[$l['new']][] = $l['what'];
                    if ($l['id']) {
                        notice_drop($pdo, 'duty', 'off' . $l['id'], 'staff', [$l['new']]); // given back
                    }
                }
                foreach (array_diff($l['old'], [$l['new'], $me]) as $t) {
                    $lost[$t][] = $l['what'];
                    // the line that said the opposite
                    $pdo->prepare("DELETE FROM app_notices WHERE who = 'staff' AND user_id = ? AND kind = 'duty' AND ref = 'subjects' AND read_at IS NULL AND LOCATE(?, body) = 1")->execute([$t, "You now teach {$l['what']}."]);
                }
            }
            $page = ['staffs' => 'academics/subjects.php', 'admin' => 'academics/subjects.php'];
            $all = $pdo->prepare('SELECT COUNT(*) FROM subjects s WHERE s.status = 1 AND (s.assigned = ? OR s.id IN (SELECT a.subject_id FROM assigned_subjects a WHERE a.teacher_id = ?))');
            foreach ($got as $t => $what) {
                $all->execute([$t, $t]);
                $n = (int) $all->fetchColumn();
                notice($pdo, 'duty', 'staff', [$t], count($what) === 1 ? 'New subject' : 'New subjects', 'You now teach ' . bulk_some($what) . '.' . ($n > 1 ? " You have $n subjects in all." : ''), $page, 'subjects');
            }
            foreach ($lost as $t => $what) {
                notice($pdo, 'duty', 'staff', [$t], 'Subject change', 'You no longer teach ' . bulk_some($what) . '.', $page, 'off');
            }
        } catch (Throwable $e) {
            error_log('bulk_teachers_told: ' . $e->getMessage());
        }
    }

    // ---------- Assessment types

    /** The assessment types of every class: [class id => [['name', 'marks', 'start', 'deadline'], ...]] in marking order, the exam last. */
    function bulk_types(PDO $pdo): array
    {
        $out = [];
        foreach ($pdo->query("SELECT class_id, TRIM(assessment_type) AS name, marks, start, deadline FROM assessment_types ORDER BY (TRIM(assessment_type) = 'Exams'), assessment_id")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['class_id']][] = $r;
        }
        return $out;
    }

    /** "C.A 1 (20), C.A 2 (20), Exams (60)". */
    function bulk_types_text(array $types): string
    {
        return implode(', ', array_map(static fn($t) => $t['name'] . ' (' . rtrim(rtrim(number_format((float) $t['marks'], 2, '.', ''), '0'), '.') . ')', $types));
    }

    /** Classes with marks, whatever they were for: [class id => true]. */
    function bulk_classes_with_marks(PDO $pdo, array $classIds): array
    {
        $in = bulk_in($classIds);
        return array_fill_keys(array_map('intval', $pdo->query("SELECT DISTINCT class_id FROM assessment_marks WHERE class_id IN ($in)
            UNION SELECT s.class_id + 0 FROM subjects s WHERE s.class_id + 0 IN ($in) AND EXISTS (SELECT 1 FROM assessment_marks m WHERE m.subject_id = s.id)")->fetchAll(PDO::FETCH_COLUMN)), true);
    }

    /** [class id => 'copy' | 'own' (has types) | 'marks' (no types, but marks)]. */
    function bulk_types_plan(PDO $pdo, array $classIds): array
    {
        $types = bulk_types($pdo);
        $empty = array_values(array_filter($classIds, static fn($c) => empty($types[$c])));
        $marks = bulk_classes_with_marks($pdo, $empty);
        $out = [];
        foreach ($classIds as $c) {
            $out[$c] = !empty($types[$c]) ? 'own' : (isset($marks[$c]) ? 'marks' : 'copy');
        }
        return $out;
    }

    function bulk_types_save(PDO $pdo, int $from, array $classIds, int $by): array
    {
        $classes = bulk_classes($pdo);
        [$to, $kept, $types] = bulk_run($pdo, static function () use ($pdo, $from, $classIds): array {
            // the source's rows are held, so they are copied as they are now
            $st = $pdo->prepare('SELECT TRIM(assessment_type) AS name, marks, start, deadline FROM assessment_types WHERE class_id = ? ORDER BY assessment_id FOR UPDATE');
            $st->execute([$from]);
            $types = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $t) { // the same name twice in the old class is copied once
                $types[bulk_name_key($t['name'])] ??= $t;
            }
            if (!$types) {
                throw new RuntimeException('That class has no assessment types to copy.');
            }
            $plan = bulk_types_plan($pdo, array_values(array_diff($classIds, [$from])));
            $rows = [];
            foreach (array_keys($plan, 'copy', true) as $c) {
                foreach ($types as $t) {
                    $rows[] = [$c, $t['name'], $t['marks'], $t['start'], $t['deadline']];
                }
            }
            bulk_insert($pdo, 'assessment_types', ['class_id', 'assessment_type', 'marks', 'start', 'deadline'], $rows);
            return [array_keys($plan, 'copy', true), count($plan) - count(array_keys($plan, 'copy', true)), $types];
        });
        if (!$to) {
            return ['Nothing was copied: ' . ($kept === 1 ? 'that class has its own already.' : 'those classes have their own already.'), 'warning'];
        }
        $text = bulk_n(count($types), 'assessment type') . ' copied from ' . $classes[$from]['class'] . ' to ' . bulk_n(count($to), 'class', 'classes') . '.'
            . ($kept ? ' ' . bulk_n($kept, 'class has', 'classes have') . ' ' . ($kept === 1 ? 'its' : 'their') . ' own and ' . ($kept === 1 ? 'was' : 'were') . ' left as before.' : '');
        bulk_log($pdo, 'Copied assessment types', $text . ' ' . bulk_types_text($types) . '. Classes: ' . bulk_some(array_map(static fn($c) => $classes[$c]['class'], $to), 20) . '.');
        // Each teacher hears of it once, with their own classes.
        try {
            require_once __DIR__ . '/notices.php';
            $in = bulk_in($to);
            $mine = [];
            foreach ($pdo->query("SELECT ac.teacher_id AS t, ac.class_id AS c FROM assigned_classes ac WHERE ac.class_id IN ($in)
                UNION SELECT s.assigned + 0, s.class_id + 0 FROM subjects s WHERE s.status = 1 AND s.assigned > 0 AND s.class_id + 0 IN ($in)
                UNION SELECT a.teacher_id, s.class_id + 0 FROM assigned_subjects a INNER JOIN subjects s ON s.id = a.subject_id AND s.status = 1 WHERE s.class_id + 0 IN ($in)")->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $mine[(int) $r['t']][(int) $r['c']] = $classes[(int) $r['c']]['class'];
            }
            $active = bulk_staff($pdo);
            $same = []; // teachers with the same classes: one notice
            foreach ($mine as $t => $list) {
                if (isset($active[$t]) && $t !== duty_me($by)) {
                    ksort($list);
                    $same[bulk_some($list)][] = $t;
                }
            }
            foreach ($same as $list => $ids) {
                notice($pdo, 'marks_week', 'staff', $ids, 'Assessments', "The assessments of $list were set up.", ['staffs' => 'assessments/subjects.php', 'admin' => 'assessments/subjects.php'], 'types');
            }
        } catch (Throwable $e) {
            error_log('bulk_types notice: ' . $e->getMessage());
        }
        return [$text];
    }

    // ---------- General Fees

    /** An amount as people type it: "₦25,000" => 25000.0. '' => 0. Null when it is not an amount. */
    function bulk_amount($v): ?float
    {
        $v = is_scalar($v) ? (string) preg_replace('/[\s,]+|₦|^N(?=\d)/u', '', (string) $v) : 'x';
        if ($v === '') {
            return 0.0;
        }
        return preg_match('/^\d{1,12}(\.\d{1,2})?$/', $v) ? (float) $v : null;
    }

    /** The General Fees of a class, each name once (Create Invoices also uses only the first). */
    function bulk_class_fees(PDO $pdo, int $classId): array
    {
        $st = $pdo->prepare('SELECT id, TRIM(type) AS type, first_term, second_term, third_term, annual FROM compulsory_fees WHERE class_id = ? ORDER BY id');
        $st->execute([$classId]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[fee_name_key($r['type'])] ??= $r;
        }
        return array_values($out);
    }

    /**
     * $want: [class id => [n => ['type', 'first_term', 'second_term', 'third_term', 'annual']]].
     * Returns ['cells' => the same with 'state' new | have ('has' = the fee as it is) | none (no amount) | bad ('why')],
     * 'count' => [...], 'ask' => [questions about very large amounts], 'classes' => classes that change]. $skip as for subjects.
     */
    function bulk_fee_plan(PDO $pdo, array $want, array $skip, bool $amountOk): array
    {
        $has = [];
        foreach ($pdo->query('SELECT * FROM compulsory_fees WHERE class_id IN (' . bulk_in(array_keys($want)) . ') ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $has[(int) $r['id']] = $r;
        }
        $count = ['new' => 0, 'have' => 0, 'none' => 0, 'bad' => 0];
        $ask = $changed = [];
        foreach ($want as $c => $line) {
            foreach ($line as $n => $f) {
                $terms = ['first_term' => $f['first_term'], 'second_term' => $f['second_term'], 'third_term' => $f['third_term']];
                $no = fee_setup_problem($pdo, $f['type'], (int) $c, $terms + ['annual' => $f['annual']], $amountOk);
                $state = 'new';
                if (isset($no['fee_id'])) {
                    $state = 'have';
                    $f['has'] = $has[$no['fee_id']] ?? null;
                } elseif (array_sum($terms) <= 0) {
                    $state = 'none';
                } elseif (isset($no['confirm'])) {
                    $f['large'] = $no['confirm'];
                } elseif ($no) {
                    $state = 'bad';
                    $f['why'] = $no['message'];
                }
                $f['state'] = $state;
                if ($state === 'new' && isset($skip["$c-$n"])) {
                    $f['off'] = true;
                } else {
                    $count[$state]++;
                    if ($state === 'new') {
                        $changed[$c] = true;
                        if (isset($f['large'])) {
                            $ask[$f['large']] = $f['large'];
                        }
                    }
                }
                $want[$c][$n] = $f;
            }
        }
        return ['cells' => $want, 'count' => $count, 'ask' => array_values($ask), 'classes' => array_keys($changed)];
    }

    function bulk_fees_save(PDO $pdo, array $want, array $skip, bool $amountOk, int $by, string $from = ''): array
    {
        $plan = bulk_run($pdo, static function () use ($pdo, $want, $skip, $amountOk, $by): array {
            $pdo->query('SELECT id FROM compulsory_fees WHERE class_id IN (' . bulk_in(array_keys($want)) . ') FOR UPDATE')->fetchAll();
            $plan = bulk_fee_plan($pdo, $want, $skip, $amountOk);
            if ($plan['ask'] || $plan['count']['bad']) {
                throw new RuntimeException('Please check the amounts first. Nothing was saved.');
            }
            $rows = [];
            foreach ($plan['cells'] as $c => $line) {
                foreach ($line as $f) {
                    if ($f['state'] === 'new' && empty($f['off'])) {
                        $rows[] = [$f['type'], $c, $f['first_term'], $f['second_term'], $f['third_term'], $f['annual'], $by];
                    }
                }
            }
            bulk_insert($pdo, 'compulsory_fees', ['type', 'class_id', 'first_term', 'second_term', 'third_term', 'annual', 'updated_by'], $rows);
            return $plan;
        });
        $n = $plan['count'];
        $there = $n['have'] ? bulk_n($n['have'], 'was', 'were') . ' there already and not changed' : '';
        if (!$n['new']) {
            return ['Nothing was added' . ($there !== '' ? ': ' . $there : '') . '.', 'warning'];
        }
        $names = $types = [];
        $classes = bulk_classes($pdo);
        foreach ($plan['cells'] as $c => $line) {
            foreach ($line as $f) {
                if ($f['state'] === 'new' && empty($f['off'])) {
                    $names[$c] = $classes[$c]['class'];
                    $types[$f['type']] = $f['type'];
                }
            }
        }
        $text = bulk_n($n['new'], 'fee') . ' added to ' . bulk_n(count($names), 'class', 'classes') . ($there !== '' ? ', ' . $there : '') . '.'
            . ($n['none'] ? ' ' . bulk_n($n['none'], 'class', 'classes') . ' had no amount and ' . ($n['none'] === 1 ? 'was' : 'were') . ' left out.' : '');
        $sums = [];
        foreach ($plan['cells'] as $c => $line) {
            foreach ($line as $f) {
                if ($f['state'] === 'new' && empty($f['off'])) {
                    $sums[] = $names[$c] . ' ' . $f['type'] . ' ' . implode('/', array_map(static fn($k) => number_format($f[$k], abs($f[$k] - round($f[$k])) > 0.004 ? 2 : 0), ['first_term', 'second_term', 'third_term', 'annual']));
                }
            }
        }
        bulk_log($pdo, $from !== '' ? 'Copied fees to classes' : 'Added a fee to classes', $text . ' ' . ($from !== '' ? "From $from. " : '') . implode('; ', $sums));
        return [$text];
    }
}

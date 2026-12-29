<?php
/**
 * Online tests: the engine, used by the student pages and by the school's page (includes/cbt-ui.php).
 * Every moment is in seconds, from time(). Nothing here needs a cron job: an attempt whose time is over is handed in and
 * marked the next time anybody looks (cbt_close_due), as if it had happened when the time ran out.
 *
 * FOR THE STUDENT PAGES. $student is the row of settings.php, never something from the request.
 *   cbt_for_student($pdo, $student)          ['open' => [], 'upcoming' => [], 'done' => []], each a test row (cbt_get) with
 *                                            'questions' and 'total' (how many, marks), 'attempt' (the latest one or null), 'attempts' (how many),
 *                                            'can' (may start or go on now), 'running' (is writing now) and 'missed' (closed, never taken).
 *                                            A practice test stays under 'open' while it is open, also after it was taken.
 *   cbt_test_for($pdo, $student, $id)        the test if it is for this student (not a draft; own class, or already taken), else null
 *   cbt_can_take($pdo, $student, $test)      '' = yes (start or go on), else the reason to show
 *   cbt_start($pdo, $student, $testId)       makes the attempt, or gives back the one that is running; throws CbtError(text for the student)
 *   cbt_resume($pdo, $student, $testId)      the running attempt or null
 *   cbt_attempt($pdo, $student, $id)         one attempt, only if it is this student's own, else null
 *   cbt_attempts($pdo, $student, $testId)    all own attempts, newest first
 *   cbt_paper($pdo, $attempt)                what the browser gets: 'attempt', 'title', 'instructions', 'ends_at', 'left' (seconds), 'questions':
 *                                              id, n, type, body, marks, image (true: test-image.php?id=<question id>), value (own answer so far),
 *                                              options for single and multi: [[key, text], ...] in the order to show. The key is made up for this
 *                                              attempt, so it says nothing about the right answer.
 *   cbt_save_answers($pdo, $attempt, [question id => answer])   returns ['saved' => n, 'refused' => [ids], 'left' => seconds]
 *                                            single: a key. multi: a list of keys. truefalse: 'true' or 'false'. blank, written: text. null or '' = no answer.
 *                                            Send only what changed. CbtError code 409: already handed in, 410: the time is over.
 *                                            Taken until 20 seconds after ends_at, so a slow connection does not cost the last answer.
 *   cbt_submit($pdo, $attempt, $answers = [])   saves the last answers, hands in and marks; safe to call twice. Returns the attempt.
 *   cbt_left_page($pdo, $attempt)            the student left the test page (count it once each time)
 *   cbt_result($pdo, $attempt)               ['score', 'max', 'percent', 'to_mark'] when the student may see it, else null
 *   cbt_review($pdo, $attempt)               the questions with own and right answers (see cbt_review_rows), or null while they may not be seen
 *   cbt_image_for_student($pdo, $student, $questionId)   in includes/cbt-image.php; student/dashboard/test-image.php uses it
 * ends_at can change while the student writes (the teacher adds minutes or closes the test): use 'left' of every save.
 *
 * STORED. cbt_attempts.layout is JSON: q = question ids in order, o = {question id: {key: number of the option}}, extra = seconds the teacher added.
 * cbt_questions.answer is JSON: single and multi a list of option numbers (from 0), truefalse true or false, blank the accepted answers, written a model answer.
 * cbt_answers.answer: single and multi "[0,2]", truefalse "true" or "false", blank and written the text; NULL = no answer.
 * Locks are always taken in the order test, attempt.
 */
declare(strict_types=1);

require_once __DIR__ . '/student-portal.php';
require_once __DIR__ . '/assignments.php';

/** A refusal whose text may be shown to the person. */
class CbtError extends RuntimeException
{
}

const CBT_GRACE = 20;
const CBT_TYPES = ['single' => 'One right answer', 'multi' => 'More than one right answer', 'truefalse' => 'True or false', 'blank' => 'Short answer', 'written' => 'Written answer'];
const CBT_MAX_QUESTIONS = 200;

/** Runs $f in a transaction, again when the database chose this one to give way to another. The first query of $f must take a lock. */
function cbt_tx(PDO $pdo, callable $f)
{
    for ($try = 1; ; $try++) {
        $pdo->beginTransaction();
        try {
            $out = $f();
            $pdo->commit();
            return $out;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($try < 4 && $e instanceof PDOException && in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205, 1020], true)) {
                usleep(50000 * $try);
                continue;
            }
            throw $e;
        }
    }
}

function cbt_rows(PDO $pdo, string $sql, array $args = []): array
{
    $st = $pdo->prepare($sql);
    $st->execute($args);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Tests ----------

function cbt_get(PDO $pdo, int $id): ?array
{
    return cbt_rows($pdo, "SELECT t.*, TRIM(s.subject) AS subject, TRIM(c.class) AS class, CONCAT(x.first_name, ' ', x.last_name) AS teacher FROM cbt_tests t
        LEFT JOIN subjects s ON s.id = t.subject_id LEFT JOIN classes c ON c.id = t.class_id LEFT JOIN staffs x ON x.id = t.teacher_id WHERE t.id = ?", [$id])[0] ?? null;
}

/** draft | upcoming | open | closed: the status together with the clock. */
function cbt_state(array $t): string
{
    if ($t['status'] !== 'open') {
        return $t['status'] === 'closed' ? 'closed' : 'draft';
    }
    if ($t['closes_at'] !== null && (int) $t['closes_at'] <= time()) {
        return 'closed';
    }
    return $t['opens_at'] !== null && (int) $t['opens_at'] > time() ? 'upcoming' : 'open';
}

/** "today, 9:00am", "Thu 26 Nov, 9:00am" */
function cbt_when($at): string
{
    $at = (int) $at;
    $day = date('Y-m-d', $at);
    return ($day === date('Y-m-d') ? 'today' : date(substr($day, 0, 4) === date('Y') ? 'D j M' : 'D j M Y', $at)) . date(', g:ia', $at);
}

/** 7.50 -> "7.5" */
function cbt_num($n): string
{
    return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
}

function cbt_marks_text($n): string
{
    return cbt_num($n) . ((float) $n === 1.0 ? ' mark' : ' marks');
}

/** Questions in order, options and answer decoded: [id => row]. Students only ever get approved ones. */
function cbt_questions(PDO $pdo, int $testId, bool $approvedOnly = true): array
{
    $out = [];
    foreach (cbt_rows($pdo, 'SELECT * FROM cbt_questions WHERE test_id = ?' . ($approvedOnly ? ' AND approved = 1' : '') . ' ORDER BY position, id', [$testId]) as $q) {
        $o = json_decode((string) $q['options'], true);
        $q['options'] = is_array($o) ? array_values($o) : [];
        $q['answer'] = json_decode((string) $q['answer'], true);
        $q['marks'] = (float) $q['marks'];
        $q['id'] = (int) $q['id'];
        $out[$q['id']] = $q;
    }
    return $out;
}

// ---------- What a student may do ----------

function cbt_student_classes(array $student): array
{
    return array_values(array_unique(array_filter([(int) $student['class_id'], (int) ($student['2ndClass_id'] ?? 0)])));
}

function cbt_attempts(PDO $pdo, array $student, int $testId): array
{
    return cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE test_id = ? AND student_id = ? ORDER BY number DESC', [$testId, (int) $student['id']]);
}

function cbt_attempt(PDO $pdo, array $student, int $id): ?array
{
    $sql = 'SELECT * FROM cbt_attempts WHERE id = ? AND student_id = ?';
    $a = cbt_rows($pdo, $sql, [$id, (int) $student['id']])[0] ?? null;
    if ($a && cbt_overdue($a)) {
        cbt_close_due($pdo, (int) $a['test_id'], (int) $student['id']);
        $a = cbt_rows($pdo, $sql, [$id, (int) $student['id']])[0] ?? null;
    }
    return $a;
}

function cbt_overdue(array $attempt): bool
{
    return $attempt['submitted_at'] === null && (int) $attempt['ends_at'] + CBT_GRACE < time();
}

function cbt_running(?array $attempt): bool
{
    return $attempt !== null && $attempt['submitted_at'] === null && !cbt_overdue($attempt);
}

/** Why this student may not write now, or ''. $last: the student's latest attempt or null. */
function cbt_refusal(array $test, array $student, ?array $last): string
{
    if (cbt_running($last)) {
        return '';
    }
    $state = cbt_state($test);
    if ($state === 'draft' || !in_array((int) $test['class_id'], cbt_student_classes($student), true)) {
        return 'This test was not found.';
    }
    if ($state === 'upcoming') {
        return 'This test opens ' . cbt_when($test['opens_at']) . '.';
    }
    if ($state === 'closed') {
        return 'This test is closed.';
    }
    return $test['kind'] !== 'practice' && $last && !(int) $last['again'] ? 'You have already taken this test.' : '';
}

function cbt_test_for(PDO $pdo, array $student, int $id): ?array
{
    $t = cbt_get($pdo, $id);
    return $t && $t['status'] !== 'draft' && (in_array((int) $t['class_id'], cbt_student_classes($student), true) || cbt_attempts($pdo, $student, $id)) ? $t : null;
}

function cbt_can_take(PDO $pdo, array $student, array $test): string
{
    cbt_close_due($pdo, (int) $test['id'], (int) $student['id']);
    return cbt_refusal($test, $student, cbt_attempts($pdo, $student, (int) $test['id'])[0] ?? null);
}

function cbt_for_student(PDO $pdo, array $student): array
{
    $me = (int) $student['id'];
    cbt_close_due($pdo, null, $me);
    $mine = [];
    foreach (cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE student_id = ? ORDER BY number DESC', [$me]) as $a) {
        $mine[(int) $a['test_id']][] = $a;
    }
    $classes = cbt_student_classes($student);
    [$session, $term] = asg_current_term($pdo);
    $in = implode(',', array_fill(0, count($classes), '?'));
    $rows = cbt_rows($pdo, "SELECT t.*, TRIM(s.subject) AS subject, TRIM(c.class) AS class, CONCAT(x.first_name, ' ', x.last_name) AS teacher,
            (SELECT COUNT(*) FROM cbt_questions q WHERE q.test_id = t.id AND q.approved = 1) AS questions, (SELECT COALESCE(SUM(q.marks), 0) FROM cbt_questions q WHERE q.test_id = t.id AND q.approved = 1) AS total
        FROM cbt_tests t LEFT JOIN subjects s ON s.id = t.subject_id LEFT JOIN classes c ON c.id = t.class_id LEFT JOIN staffs x ON x.id = t.teacher_id
        WHERE t.status IN ('open', 'closed') AND (t.class_id IN ($in) OR EXISTS (SELECT 1 FROM cbt_attempts a WHERE a.test_id = t.id AND a.student_id = ?))
        ORDER BY t.closes_at IS NULL, t.closes_at, t.id", array_merge($classes, [$me]));
    $out = ['open' => [], 'upcoming' => [], 'done' => []];
    foreach ($rows as $t) {
        $list = $mine[(int) $t['id']] ?? [];
        $last = $list[0] ?? null;
        $state = cbt_state($t);
        $t += ['attempt' => $last, 'attempts' => count($list), 'can' => cbt_refusal($t, $student, $last) === '', 'running' => cbt_running($last), 'missed' => !$last && $state === 'closed'];
        if ($t['can']) {
            $out['open'][] = $t;
        } elseif ($state === 'upcoming' && !$last) {
            $out['upcoming'][] = $t;
        } elseif ($last || ($t['missed'] && $t['kind'] === 'test' && $t['session'] === $session && (int) $t['term'] === $term)) {
            $out['done'][] = $t;
        }
    }
    usort($out['upcoming'], static fn($a, $b) => [(int) $a['opens_at'], (int) $a['id']] <=> [(int) $b['opens_at'], (int) $b['id']]);
    $at = static fn($t) => (int) ($t['attempt']['submitted_at'] ?? $t['closes_at'] ?? 0);
    usort($out['done'], static fn($a, $b) => [$at($b), (int) $b['id']] <=> [$at($a), (int) $a['id']]);
    return $out;
}

// ---------- Writing the test ----------

/**
 * Do the options of this question speak of one another ("Both A and B", "None of the above")? Then their order must stay.
 * Also true for harmless lines such as "Vitamins A and B": not mixing those costs nothing.
 */
function cbt_fixed_options(array $options): bool
{
    foreach ($options as $o) {
        if (preg_match('/\b(all|none|any|both|neither|either|two|three)\s+(of\s+)?(the\s+)?(above|below|these|those|them|options?|others?|answers?|foregoing)\b/iu', $o)
            || preg_match('/\b(above|preceding|previous)\b/iu', $o)
            || preg_match('/\b(all|none|both|neither)\b.*\b(correct|right|true|false|wrong|incorrect)\b/iu', $o)
            || preg_match('/(?<![\p{L}\d])\(?[A-H]\)?\s*(,|&|\/|and|or|nor)\s*\(?[A-H]\)?(?![\p{L}\d])/iu', $o)
            || preg_match('/^\W*(only\s+)?(options?\s+|answers?\s+)?\(?[A-H]\)?(\s+only)?\W*$/iu', $o) && preg_match('/\b(only|options?|answers?)\b/iu', $o)) {
            return true;
        }
    }
    return false;
}

/** The order of the questions and options for one attempt. */
function cbt_layout(array $test, array $questions): array
{
    $ids = array_keys($questions);
    if ((int) $test['shuffle_questions']) {
        shuffle($ids);
    }
    $o = [];
    foreach ($ids as $id) {
        $q = $questions[$id];
        if ($q['type'] !== 'single' && $q['type'] !== 'multi') {
            continue;
        }
        $order = array_keys($q['options']);
        if ((int) $test['shuffle_options'] && !cbt_fixed_options($q['options'])) {
            shuffle($order);
        }
        $keys = [];
        foreach ($order as $i) {
            do {
                $key = 'k' . bin2hex(random_bytes(3));
            } while (isset($keys[$key]));
            $keys[$key] = $i;
        }
        $o[$id] = $keys;
    }
    return ['q' => $ids, 'o' => (object) $o, 'extra' => 0];
}

function cbt_layout_of(array $attempt): array
{
    $l = json_decode((string) $attempt['layout'], true);
    return (is_array($l) ? $l : []) + ['q' => [], 'o' => [], 'extra' => 0];
}

function cbt_start(PDO $pdo, array $student, int $testId): array
{
    $me = (int) $student['id'];
    cbt_close_due($pdo, $testId, $me);
    return cbt_tx($pdo, static function () use ($pdo, $student, $testId, $me) {
        // The lock on the test makes a double tap wait: the second one finds the attempt of the first.
        $t = cbt_rows($pdo, 'SELECT * FROM cbt_tests WHERE id = ? FOR UPDATE', [$testId])[0] ?? null;
        if (!$t) {
            throw new CbtError('This test was not found.');
        }
        $last = cbt_attempts($pdo, $student, $testId)[0] ?? null;
        if (cbt_running($last)) {
            return $last;
        }
        if (($why = cbt_refusal($t, $student, $last)) !== '') {
            throw new CbtError($why);
        }
        $questions = cbt_questions($pdo, $testId);
        if (!$questions) {
            throw new CbtError('This test has no questions yet. Please tell your teacher.');
        }
        $now = time();
        $ends = $now + 60 * (int) $t['minutes'];
        $pdo->prepare('INSERT INTO cbt_attempts (test_id, student_id, number, started_at, ends_at, layout) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$testId, $me, (int) ($last['number'] ?? 0) + 1, $now, $t['closes_at'] !== null ? min($ends, (int) $t['closes_at']) : $ends, json_encode(cbt_layout($t, $questions))]);
        return cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE id = ?', [(int) $pdo->lastInsertId()])[0];
    });
}

function cbt_resume(PDO $pdo, array $student, int $testId): ?array
{
    cbt_close_due($pdo, $testId, (int) $student['id']);
    $last = cbt_attempts($pdo, $student, $testId)[0] ?? null;
    return cbt_running($last) ? $last : null;
}

/** The questions as the browser may have them. $answers: [question id => stored answer]. */
function cbt_paper_questions(array $questions, array $layout, array $answers = []): array
{
    $out = [];
    foreach ($layout['q'] as $id) {
        if (!($q = $questions[$id] ?? null)) {
            continue;
        }
        $keys = (array) (((array) $layout['o'])[$id] ?? []);
        $value = $answers[$id] ?? null;
        $row = ['id' => (int) $id, 'n' => count($out) + 1, 'type' => $q['type'], 'body' => $q['body'], 'marks' => $q['marks'], 'image' => (string) $q['image'] !== ''];
        if ($q['type'] === 'single' || $q['type'] === 'multi') {
            $row['options'] = [];
            foreach ($keys as $key => $i) {
                $row['options'][] = [(string) $key, $q['options'][$i] ?? ''];
            }
            $picked = $value !== null ? array_map('strval', array_keys(array_intersect($keys, (array) json_decode($value, true)))) : [];
            $value = $q['type'] === 'multi' ? $picked : ($picked[0] ?? null);
        }
        $out[] = $row + ['value' => $value];
    }
    return $out;
}

function cbt_paper(PDO $pdo, array $attempt): array
{
    $t = cbt_get($pdo, (int) $attempt['test_id']);
    return ['attempt' => (int) $attempt['id'], 'title' => $t['title'], 'instructions' => (string) $t['instructions'], 'ends_at' => (int) $attempt['ends_at'],
        'left' => max(0, (int) $attempt['ends_at'] - time()), 'questions' => cbt_paper_questions(cbt_questions($pdo, (int) $t['id']), cbt_layout_of($attempt), cbt_stored($pdo, (int) $attempt['id']))];
}

/** [question id => stored answer] */
function cbt_stored(PDO $pdo, int $attemptId): array
{
    return array_column(cbt_rows($pdo, 'SELECT question_id, answer FROM cbt_answers WHERE attempt_id = ?', [$attemptId]), 'answer', 'question_id');
}

/** Turns what the browser sent into what is stored: [is it valid, text or null]. */
function cbt_answer_in(array $q, array $keys, $value): array
{
    if ($value === null || $value === '' || $value === []) {
        return [true, null];
    }
    if ($q['type'] === 'multi') {
        if (!is_array($value) || count($value) > count($keys)) {
            return [false, null];
        }
        $picked = [];
        foreach ($value as $k) {
            if (!is_string($k) || !isset($keys[$k])) {
                return [false, null];
            }
            $picked[(int) $keys[$k]] = (int) $keys[$k];
        }
        sort($picked);
        return [true, json_encode($picked)];
    }
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return [false, null];
    }
    if ($q['type'] === 'single') {
        return isset($keys[$value]) ? [true, json_encode([(int) $keys[$value]])] : [false, null];
    }
    if ($q['type'] === 'truefalse') {
        return [$value === 'true' || $value === 'false', $value];
    }
    $text = cbt_clean($value);
    if (mb_strlen($text) > ($q['type'] === 'blank' ? 500 : 15000)) {
        return [false, null];
    }
    return [true, $text === '' ? null : $text];
}

/** The same text for the same words, whatever the browser does with line ends. */
function cbt_clean(string $s): string
{
    return trim((string) preg_replace('/[^\P{C}\n\t\x{200C}\x{200D}]/u', '', str_replace(["\r\n", "\r"], "\n", mb_scrub($s, 'UTF-8'))));
}

/** $page and $n: which open page sent this, and its how-manieth message. One that was overtaken on the way must not put an old answer back. */
function cbt_save_answers(PDO $pdo, array $attempt, array $answers, string $page = '', int $n = 0, array $ages = []): array
{
    $questions = cbt_questions($pdo, (int) $attempt['test_id']);
    return cbt_tx($pdo, static function () use ($pdo, $attempt, $answers, $questions, $page, $n, $ages) {
        $a = cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE id = ? FOR UPDATE', [(int) $attempt['id']])[0] ?? null;
        if (!$a || $a['submitted_at'] !== null) {
            throw new CbtError('This test has already been handed in.', 409);
        }
        $now = time();
        if ($now > (int) $a['ends_at'] + CBT_GRACE) {
            throw new CbtError('The time is over. What you had saved is handed in.', 410);
        }
        $layout = cbt_layout_of($a);
        if ($page !== '' && $answers) {
            $sent = (array) ($layout['sent'] ?? []);
            if ($n <= (int) ($sent[$page] ?? 0)) {
                return ['saved' => 0, 'refused' => [], 'left' => max(0, (int) $a['ends_at'] - $now)];
            }
            unset($sent[$page]);
            $keep = ['o' => (object) $layout['o'], 'sent' => array_slice($sent, -4, null, true) + [$page => $n]] + $layout;
            $pdo->prepare('UPDATE cbt_attempts SET layout = ? WHERE id = ?')->execute([json_encode($keep), (int) $a['id']]);
        }
        $have = cbt_stored($pdo, (int) $a['id']);
        // An answer that changes loses the mark and the comment it had: they belonged to the old one.
        $put = $pdo->prepare('INSERT INTO cbt_answers (attempt_id, question_id, answer, saved_at) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE answer = VALUES(answer), saved_at = VALUES(saved_at), marks = NULL, by_teacher = 0, comment = NULL');
        $times = array_column(cbt_rows($pdo, 'SELECT question_id, saved_at FROM cbt_answers WHERE attempt_id = ?', [(int) $a['id']]), 'saved_at', 'question_id');
        $saved = $older = 0;
        $refused = [];
        foreach ($answers as $id => $value) {
            [$ok, $text] = in_array($id, $layout['q'], true) && isset($questions[$id]) ? cbt_answer_in($questions[$id], (array) ($layout['o'][$id] ?? []), $value) : [false, null];
            if (!$ok) {
                $refused[] = $id;
                continue;
            }
            if (isset($times[$id]) && is_int($ages[$id] ?? null) && (int) $times[$id] > $now - $ages[$id] + 30) { // kept on a device without network, and answered again on another one since
                $older++;
                continue;
            }
            if (!array_key_exists($id, $have) ? $text !== null : $have[$id] !== $text) {
                $put->execute([(int) $a['id'], $id, $text, $now]);
            }
            $saved++;
        }
        return ['saved' => $saved, 'older' => $older, 'refused' => $refused, 'left' => max(0, (int) $a['ends_at'] - $now)];
    });
}

function cbt_submit(PDO $pdo, array $attempt, array $answers = []): array
{
    if ($answers) {
        try {
            cbt_save_answers($pdo, $attempt, $answers);
        } catch (CbtError $e) {
            // handed in or over: what was saved counts
        }
    }
    $a = cbt_hand_in($pdo, (int) $attempt['test_id'], (int) $attempt['id'], 'student');
    if ($attempt['submitted_at'] === null && (int) $a['to_mark'] > 0) {
        cbt_tell_teacher($pdo, (int) $attempt['test_id']);
    }
    return $a;
}

/** Hands in and marks one attempt. how: student | time | teacher. */
function cbt_hand_in(PDO $pdo, int $testId, int $attemptId, string $how): array
{
    return cbt_tx($pdo, static function () use ($pdo, $testId, $attemptId, $how) {
        // The test is locked first, so that a right answer being corrected at this moment is not missed.
        $t = cbt_rows($pdo, 'SELECT * FROM cbt_tests WHERE id = ? LOCK IN SHARE MODE', [$testId])[0] ?? ['status' => 'closed'];
        $a = cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE id = ? FOR UPDATE', [$attemptId])[0];
        if ($a['submitted_at'] !== null || ($how === 'time' && !cbt_overdue($a))) {
            return $a;
        }
        if ($how === 'time' || time() >= (int) $a['ends_at']) { // the student's page hands in by itself at the end
            $how = $t['status'] === 'closed' ? 'teacher' : 'time';
        }
        $a['submitted_at'] = min(time(), (int) $a['ends_at']);
        $pdo->prepare('UPDATE cbt_attempts SET submitted_at = ?, how = ? WHERE id = ?')->execute([$a['submitted_at'], $how, $attemptId]);
        cbt_grade($pdo, $a, cbt_questions($pdo, $testId));
        return cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE id = ?', [$attemptId])[0];
    });
}

/** Hands in every attempt whose time is over: of one test, one student, or all. */
function cbt_close_due(PDO $pdo, ?int $testId = null, ?int $studentId = null): void
{
    $tell = [];
    $w = 'submitted_at IS NULL AND ends_at < ?';
    $p = [time() - CBT_GRACE];
    foreach (['test_id' => $testId, 'student_id' => $studentId] as $col => $v) {
        if ($v !== null) {
            $w .= " AND $col = ?";
            $p[] = $v;
        }
    }
    foreach (cbt_rows($pdo, "SELECT id, test_id FROM cbt_attempts WHERE $w LIMIT 1000", $p) as $a) {
        if ((int) cbt_hand_in($pdo, (int) $a['test_id'], (int) $a['id'], 'time')['to_mark'] > 0) {
            $tell[(int) $a['test_id']] = true;
        }
    }
    foreach (array_keys($tell) as $id) {
        cbt_tell_teacher($pdo, $id);
    }
}

/** Answers wait to be marked: one line in the teacher's bell for each test, with how many. */
function cbt_tell_teacher(PDO $pdo, int $testId): void
{
    try {
        $t = cbt_rows($pdo, "SELECT t.title, t.teacher_id, TRIM(c.class) AS class,
                (SELECT COUNT(*) FROM cbt_attempts a WHERE a.test_id = t.id AND a.to_mark > 0 AND a.submitted_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM cbt_attempts b WHERE b.test_id = a.test_id AND b.student_id = a.student_id AND b.number > a.number)) AS to_mark
            FROM cbt_tests t JOIN staffs x ON x.id = t.teacher_id AND x.status = 1 LEFT JOIN classes c ON c.id = t.class_id WHERE t.id = ? AND t.kind = 'test'", [$testId])[0] ?? null;
        if ($t && (int) $t['to_mark']) {
            require_once __DIR__ . '/notices.php';
            $q = 'tests.php?id=' . $testId . '&tab=results';
            notice($pdo, 'test_done', 'staff', [(int) $t['teacher_id']], 'Online test to mark', $t['title'] . ', ' . $t['class'] . ': ' . (int) $t['to_mark'] . ((int) $t['to_mark'] === 1 ? ' student waits' : ' students wait') . ' for marks.',
                ['staffs' => 'assessments/' . $q, 'admin' => 'academics/' . $q], 't' . $testId);
        }
    } catch (Throwable $e) {
        error_log('cbt_tell_teacher: ' . $e->getMessage()); // a notice never stops the test
    }
}

function cbt_left_page(PDO $pdo, array $attempt, int $times = 1): void
{
    $pdo->prepare('UPDATE cbt_attempts SET left_page = LEAST(999, left_page + ?) WHERE id = ? AND submitted_at IS NULL')->execute([max(1, min(50, $times)), (int) $attempt['id']]);
}

// ---------- Marking ----------

/** A plain number, or null: 1,000.50   10 000   -3   1/2   3 1/2 */
function cbt_number(string $s): ?float
{
    $s = rtrim(trim(str_replace(["\u{2212}", "\u{2013}", "\u{2044}", "\u{a0}", '₦'], ['-', '-', '/', ' ', ''], $s)), ' .,;!?');
    if (preg_match('/^([+-]?)\s*(?:(\d{1,9})\s+)?(\d{1,9})\s*\/\s*(\d{1,9})$/', $s, $m)) {
        return (int) $m[4] === 0 ? null : ($m[1] === '-' ? -1 : 1) * ((int) $m[2] + (int) $m[3] / (int) $m[4]);
    }
    if (preg_match('/^([+-]?)\s*(\d{1,3}(?:,\d{3})+|\d{1,3}(?: \d{3})+|\d{1,15})?(\.\d{1,10})?$/', $s, $m) && ($m[2] ?? '') . ($m[3] ?? '') !== '') {
        return ($m[1] === '-' ? -1 : 1) * (float) (str_replace([',', ' '], '', $m[2] ?: '0') . ($m[3] ?? ''));
    }
    return null;
}

/** A short answer without what does not count: capitals, spaces and punctuation. Signs and spaces between figures do count: "3 1/2" is not "31/2". */
function cbt_norm(string $s): string
{
    if (class_exists('Normalizer')) { // the same Yoruba, Igbo or French letter can be typed in two ways
        $s = Normalizer::normalize($s, Normalizer::FORM_C) ?: $s;
    }
    $s = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', strtr($s, ["\u{2212}" => '-', "\u{2013}" => '-', '*' => '×', '₀' => '0', '₁' => '1', '₂' => '2', '₃' => '3', '₄' => '4', '₅' => '5', '₆' => '6', '₇' => '7', '₈' => '8', '₉' => '9']))));
    $t = (string) preg_replace('/^[\s"\'“”‘’(\[]+(?=\S)|(?<=\S)[\s.,;:!?"\'“”‘’)\]]+$/u', '', $s);
    $t = (string) preg_replace('/\s*([-+*\/=.,:×÷])\s*(?=\d)/u', '$1', $t); // "x - 1" is "x-1"
    $t = (string) preg_replace('/(?<=\p{L}\p{L})[-,.](?=\d)|(?<=\d),(?=\d{3}(?!\d))/u', '', $t); // "covid-19" is "covid 19"
    $t = (string) preg_replace('/(?<!\d)\s|\s(?!\d)/u', '', $t);
    $t = (string) preg_replace_callback('/(?<!\p{L})(\p{L}?)([-\/])(?=\p{L}(?!\p{L})|\()/u', static fn($m) => $m[1] . ['-' => "\u{2212}", '/' => "\u{2215}"][$m[2]], $t); // "-x", "a/b": algebra, not punctuation
    $t = (string) preg_replace('/(?<!\d)\p{P}(?!\d)/u', '', $t);
    return $t !== '' ? $t : $s;
}

function cbt_blank_right(array $accepted, string $given): bool
{
    $n = cbt_number($given);
    foreach ($accepted as $a) {
        $m = cbt_number((string) $a);
        if ($n !== null && $m !== null ? abs($n - $m) <= 1e-9 * max(1, abs($m)) : cbt_norm((string) $a) === cbt_norm($given)) {
            return true;
        }
    }
    return false;
}

/** Marks for one stored answer; null = the teacher has to read it. */
function cbt_mark(array $q, ?string $stored): ?float
{
    if ($stored === null || $stored === '') {
        return 0.0;
    }
    if ($q['type'] === 'written') {
        return null;
    }
    $right = false;
    if ($q['type'] === 'single') { // a corrected question may accept more than one option
        $right = in_array(((array) json_decode($stored, true))[0] ?? null, (array) $q['answer'], true);
    } elseif ($q['type'] === 'multi') {
        $want = (array) $q['answer'];
        sort($want);
        $right = $want && json_decode($stored, true) === $want;
    } elseif ($q['type'] === 'truefalse') {
        $right = $stored === ($q['answer'] ? 'true' : 'false');
    } elseif ($q['type'] === 'blank') {
        $right = cbt_blank_right((array) $q['answer'], $stored);
    }
    return $right ? $q['marks'] : 0.0;
}

/** Marks every answer of a locked attempt and adds them up. Marks the teacher gave stay (at most the question's marks). */
function cbt_grade(PDO $pdo, array $attempt, array $questions): void
{
    $answers = array_column(cbt_rows($pdo, 'SELECT * FROM cbt_answers WHERE attempt_id = ?', [(int) $attempt['id']]), null, 'question_id');
    $put = $pdo->prepare('UPDATE cbt_answers SET marks = ? WHERE attempt_id = ? AND question_id = ?');
    $score = $max = 0.0;
    $toMark = 0;
    foreach (cbt_layout_of($attempt)['q'] as $id) {
        if (!($q = $questions[$id] ?? null)) {
            continue;
        }
        $max += $q['marks'];
        if (!($a = $answers[$id] ?? null)) {
            continue;
        }
        if ((int) $a['by_teacher'] && $a['marks'] !== null) {
            $m = min($q['marks'], (float) $a['marks']); // what the teacher typed stays stored: the question's marks may go up again
        } else {
            $m = cbt_mark($q, $a['answer']);
            $put->execute([$m, (int) $attempt['id'], $id]);
        }
        $score += (float) $m;
        $toMark += $m === null ? 1 : 0;
    }
    $pdo->prepare('UPDATE cbt_attempts SET score = ?, max_score = ?, to_mark = ? WHERE id = ?')->execute([round($score, 2), round($max, 2), $toMark, (int) $attempt['id']]);
}

// ---------- What a student may see afterwards ----------

function cbt_result(PDO $pdo, array $attempt): ?array
{
    $t = cbt_get($pdo, (int) $attempt['test_id']);
    if (!$t || $attempt['submitted_at'] === null || ($t['kind'] !== 'practice' && $t['released_at'] === null)) {
        return null;
    }
    $max = (float) $attempt['max_score'];
    return ['score' => (float) $attempt['score'], 'max' => $max, 'percent' => $max > 0 ? (int) round(100 * (float) $attempt['score'] / $max) : 0, 'to_mark' => (int) $attempt['to_mark']];
}

function cbt_review(PDO $pdo, array $attempt): ?array
{
    $t = cbt_get($pdo, (int) $attempt['test_id']);
    return $t && $attempt['submitted_at'] !== null && ($t['kind'] === 'practice' || ($t['released_at'] !== null && (int) $t['show_answers'])) ? cbt_review_rows($pdo, $attempt) : null;
}

/**
 * One row for each question, in the student's order: id, n, type, body, image (bool), marks, got (null = not marked yet), by_teacher, comment, explanation,
 * options [['text', 'chosen', 'right'], ...] for single and multi, own (text or null), right (list of texts; for written a model answer, if any).
 * With the right answers: students get it only through cbt_review().
 */
function cbt_review_rows(PDO $pdo, array $attempt): array
{
    $questions = cbt_questions($pdo, (int) $attempt['test_id']);
    $answers = array_column(cbt_rows($pdo, 'SELECT * FROM cbt_answers WHERE attempt_id = ?', [(int) $attempt['id']]), null, 'question_id');
    $layout = cbt_layout_of($attempt);
    $out = [];
    foreach ($layout['q'] as $id) {
        if (!($q = $questions[$id] ?? null)) {
            continue;
        }
        $a = $answers[$id] ?? null;
        $own = $a['answer'] ?? null;
        $row = ['id' => $id, 'n' => count($out) + 1, 'type' => $q['type'], 'body' => $q['body'], 'image' => (string) $q['image'] !== '', 'marks' => $q['marks'],
            'got' => $a ? ($a['marks'] !== null ? min($q['marks'], (float) $a['marks']) : null) : 0.0, 'by_teacher' => (bool) ($a['by_teacher'] ?? 0), 'comment' => (string) ($a['comment'] ?? ''),
            'explanation' => (string) $q['explanation'], 'options' => [], 'own' => $own, 'right' => []];
        if ($q['type'] === 'single' || $q['type'] === 'multi') {
            $chosen = $own !== null ? (array) json_decode($own, true) : [];
            foreach ($layout['o'][$id] ?? [] as $i) {
                $row['options'][] = ['text' => $q['options'][$i] ?? '', 'chosen' => in_array($i, $chosen, true), 'right' => in_array($i, (array) $q['answer'], true)];
            }
            $texts = static fn(string $what) => array_column(array_filter($row['options'], static fn($o) => $o[$what]), 'text');
            $row['own'] = $own !== null ? implode('; ', $texts('chosen')) : null;
            $row['right'] = $texts('right');
        } elseif ($q['type'] === 'truefalse') {
            $row['own'] = $own !== null ? ucfirst($own) : null;
            $row['right'] = [$q['answer'] ? 'True' : 'False'];
        } else {
            $row['right'] = array_values(array_filter(array_map('strval', (array) $q['answer']), static fn($x) => $x !== ''));
        }
        $out[] = $row;
    }
    return $out;
}

// ---------- The school's side: lists ----------

/** Tests, newest first. Filters: teacher_id, class_id, subject (name), q. */
function cbt_list(PDO $pdo, array $f = []): array
{
    $w = ['1 = 1'];
    $p = [];
    foreach (['teacher_id' => 't.teacher_id', 'class_id' => 't.class_id', 'subject' => 'TRIM(s.subject)'] as $k => $col) {
        if (!empty($f[$k])) {
            $w[] = "$col = ?";
            $p[] = $f[$k];
        }
    }
    if (($f['q'] ?? '') !== '') {
        $w[] = 't.title LIKE ?';
        $p[] = '%' . addcslashes($f['q'], '%_\\') . '%';
    }
    return cbt_rows($pdo, "SELECT t.*, TRIM(s.subject) AS subject, TRIM(c.class) AS class, CONCAT(x.first_name, ' ', x.last_name) AS teacher,
            (SELECT COUNT(*) FROM cbt_questions q WHERE q.test_id = t.id AND q.approved = 1) AS questions, (SELECT COUNT(*) FROM cbt_questions q WHERE q.test_id = t.id AND q.approved = 0) AS drafts,
            (SELECT COUNT(DISTINCT a.student_id) FROM cbt_attempts a WHERE a.test_id = t.id) AS started, (SELECT COUNT(*) FROM cbt_attempts a WHERE a.test_id = t.id AND a.submitted_at IS NULL) AS writing,
            (SELECT COUNT(*) FROM cbt_attempts a WHERE a.test_id = t.id AND a.to_mark > 0 AND a.submitted_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM cbt_attempts b WHERE b.test_id = a.test_id AND b.student_id = a.student_id AND b.number > a.number)) AS to_mark
        FROM cbt_tests t LEFT JOIN subjects s ON s.id = t.subject_id LEFT JOIN classes c ON c.id = t.class_id LEFT JOIN staffs x ON x.id = t.teacher_id
        WHERE " . implode(' AND ', $w) . ' ORDER BY COALESCE(t.opens_at, UNIX_TIMESTAMP(t.created_at)) DESC, t.id DESC LIMIT 500', $p);
}

/** Every student of the class (and anyone else who took the test) with their latest attempt: id is null while not started. */
function cbt_sheet(PDO $pdo, array $test): array
{
    $t = (int) $test['id'];
    $c = (int) $test['class_id'];
    return cbt_rows($pdo, "SELECT s.id AS student_id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.admission_no, (s.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?)) AS in_class,
            a.id, a.number, a.started_at, a.ends_at, a.submitted_at, a.how, a.again, a.left_page, a.score, a.max_score, a.to_mark, a.checked_at, a.checked_by,
            (SELECT COUNT(*) FROM cbt_answers x WHERE x.attempt_id = a.id AND x.answer IS NOT NULL) AS answered
        FROM students s LEFT JOIN cbt_attempts a ON a.student_id = s.id AND a.test_id = ? AND a.number = (SELECT MAX(m.number) FROM cbt_attempts m WHERE m.test_id = ? AND m.student_id = s.id)
        WHERE (s.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?)) OR a.id IS NOT NULL ORDER BY s.firstName, s.lastName, s.id", [$c, $c, $t, $t, $c, $c]);
}

function cbt_started(PDO $pdo, int $testId): bool
{
    return (bool) cbt_rows($pdo, 'SELECT 1 FROM cbt_attempts WHERE test_id = ? LIMIT 1', [$testId]);
}

/** For each question: how many of those who handed in got it fully right, and the wrong option chosen most. */
function cbt_analysis(PDO $pdo, array $test): array
{
    $n = 0;
    $got = [];
    foreach (cbt_sheet($pdo, $test) as $s) {
        if ($s['id'] !== null && $s['submitted_at'] !== null) {
            $n++;
            foreach (cbt_rows($pdo, 'SELECT question_id, answer, marks FROM cbt_answers WHERE attempt_id = ?', [(int) $s['id']]) as $a) {
                $got[(int) $a['question_id']][] = $a;
            }
        }
    }
    $out = [];
    foreach (cbt_questions($pdo, (int) $test['id']) as $id => $q) {
        $right = $waiting = 0;
        $wrong = [];
        foreach ($got[$id] ?? [] as $a) {
            $right += $a['marks'] !== null && (float) $a['marks'] >= $q['marks'] ? 1 : 0;
            $waiting += $a['marks'] === null ? 1 : 0;
            if ($q['type'] === 'single' && $a['answer'] !== null && !in_array($i = (int) (json_decode($a['answer'], true)[0] ?? -1), (array) $q['answer'], true)) {
                $wrong[$i] = ($wrong[$i] ?? 0) + 1;
            }
        }
        arsort($wrong);
        $marked = $n - $waiting;
        $out[] = ['id' => $id, 'body' => $q['body'], 'type' => $q['type'], 'right' => $right, 'of' => $marked, 'percent' => $marked ? (int) round(100 * $right / $marked) : null,
            'wrong' => $wrong ? [$q['options'][array_key_first($wrong)] ?? '', reset($wrong)] : null];
    }
    return $out;
}

// ---------- The school's side: making a test ----------

/** Text from a form: cleaned, not empty when $need names it, not too long. */
function cbt_field($v, int $max, string $name, bool $need = false): string
{
    $s = cbt_clean(is_scalar($v) ? (string) $v : '');
    if ($need && $s === '') {
        throw new CbtError("Please fill in: $name.");
    }
    if (mb_strlen($s) > $max) {
        throw new CbtError(ucfirst($name) . " is too long ($max letters at most).");
    }
    return $s;
}

/** A date and time from a form ("2026-11-26T09:00"), in seconds; null when empty. */
function cbt_time($v, string $name): ?int
{
    $v = is_string($v) ? substr(trim($v), 0, 16) : '';
    if ($v === '') {
        return null;
    }
    $d = DateTime::createFromFormat('!Y-m-d\TH:i', $v);
    if (!$d || $d->format('Y-m-d\TH:i') !== $v) {
        throw new CbtError("Please check the date and time under \"$name\".");
    }
    return $d->getTimestamp();
}

/** Subjects this person may set a test for ($staffId null = the office): only classes that use the student portal. */
function cbt_subjects(PDO $pdo, ?int $staffId): array
{
    $on = sp_classes($pdo);
    return array_column(array_filter(asg_subjects($pdo, $staffId), static fn($s) => in_array((int) $s['class_id'], $on, true)), null, 'id');
}

/** Creates or changes a test. Returns [id, was the end moved for students who are writing]. */
function cbt_save_test(PDO $pdo, array $post, ?int $staffId, string $by, ?array $old = null): array
{
    $title = cbt_field($post['title'] ?? '', 200, 'the title', true);
    $text = cbt_field($post['instructions'] ?? '', 3000, 'the instructions');
    $minutes = (int) ($post['minutes'] ?? 0);
    if ($minutes < 1 || $minutes > 300) {
        throw new CbtError('The time must be between 1 and 300 minutes.');
    }
    $opens = cbt_time($post['opens_at'] ?? '', 'Opens');
    $closes = cbt_time($post['closes_at'] ?? '', 'Closes');
    if ($opens !== null && $closes !== null && $closes <= $opens) {
        throw new CbtError('The test must close after it opens.');
    }
    $subjectId = (int) ($post['subject_id'] ?? 0);
    $kind = ($post['kind'] ?? '') === 'practice' ? 'practice' : 'test';
    $same = $old && (int) $old['subject_id'] === $subjectId;
    $subject = cbt_subjects($pdo, $staffId)[$subjectId] ?? null;
    if (!$subject && !$same) {
        throw new CbtError($staffId === null ? 'Choose a subject.' : 'Choose one of your subjects.');
    }
    $classId = (int) ($subject['class_id'] ?? $old['class_id']);
    $ca = $kind === 'test' ? (int) ($post['ca_assessment_id'] ?? 0) : 0;
    if ($ca && !isset(asg_ca_columns($pdo, $classId)[$ca])) {
        throw new CbtError('That C.A. column does not belong to this class.');
    }
    $on = static fn(string $k): int => empty($post[$k]) ? 0 : 1;
    $now = date('Y-m-d H:i:s');
    $values = [$title, $kind, $classId, $subjectId, $text !== '' ? $text : null, $minutes, $opens, $closes, $on('shuffle_questions'), $on('shuffle_options'), $on('show_answers'), $ca ?: null, $now];
    if (!$old) {
        [$session, $term] = asg_current_term($pdo);
        $pdo->prepare('INSERT INTO cbt_tests (title, kind, class_id, subject_id, instructions, minutes, opens_at, closes_at, shuffle_questions, shuffle_options, show_answers, ca_assessment_id, updated_at,
                teacher_id, session, term, created_by, created_at) VALUES (' . implode(', ', array_fill(0, 18, '?')) . ')')
            ->execute(array_merge($values, [$staffId ?? asg_subject_teacher($pdo, $subjectId), $session ?: null, $term ?: null, mb_substr($by, 0, 150), $now]));
        return [(int) $pdo->lastInsertId(), false];
    }
    $id = (int) $old['id'];
    return cbt_tx($pdo, static function () use ($pdo, $id, $values, $classId, $subjectId, $kind, $minutes, $opens, $closes, $staffId) {
        $t = cbt_rows($pdo, 'SELECT * FROM cbt_tests WHERE id = ? FOR UPDATE', [$id])[0];
        if (((int) $t['class_id'] !== $classId || (int) $t['subject_id'] !== $subjectId || $t['kind'] !== $kind) && cbt_started($pdo, $id)) {
            throw new CbtError('Students have started this test, so its subject, class and kind cannot change. Copy it to make another one.');
        }
        if ($t['status'] === 'open' && $closes !== null && $closes <= time() && $closes !== ($t['closes_at'] !== null ? (int) $t['closes_at'] : null)) {
            throw new CbtError('That closing time is over already. To end the test now, use "Close the test".');
        }
        $pdo->prepare('UPDATE cbt_tests SET title = ?, kind = ?, class_id = ?, subject_id = ?, instructions = ?, minutes = ?, opens_at = ?, closes_at = ?, shuffle_questions = ?, shuffle_options = ?, show_answers = ?,
                ca_assessment_id = ?, updated_at = ?, teacher_id = ? WHERE id = ?')
            ->execute(array_merge($values, [$staffId === null && (int) $t['subject_id'] !== $subjectId ? asg_subject_teacher($pdo, $subjectId) : $t['teacher_id'], $id]));
        $moved = false;
        if ((int) $t['minutes'] !== $minutes || ($t['closes_at'] !== null ? (int) $t['closes_at'] : null) !== $closes) {
            $moved = cbt_retime($pdo, ['id' => $id, 'minutes' => $minutes, 'closes_at' => $closes]);
        }
        return [$id, $moved];
    });
}

/** After a change of the minutes or the closing time: those writing now get their new end, at most start + minutes (+ what the teacher added). */
function cbt_retime(PDO $pdo, array $test): bool
{
    $moved = false;
    foreach (cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE test_id = ? AND submitted_at IS NULL FOR UPDATE', [(int) $test['id']]) as $a) {
        if (cbt_overdue($a)) {
            continue;
        }
        $end = (int) $a['started_at'] + 60 * (int) $test['minutes'] + (int) cbt_layout_of($a)['extra'];
        $end = $test['closes_at'] !== null ? min($end, (int) $test['closes_at']) : $end;
        if ($end !== (int) $a['ends_at']) {
            $pdo->prepare('UPDATE cbt_attempts SET ends_at = ? WHERE id = ?')->execute([$end, (int) $a['id']]);
            $moved = true;
        }
    }
    return $moved;
}

/** draft -> open -> closed (and back). Returns the test as it is now. */
function cbt_set_status(PDO $pdo, int $testId, string $to): array
{
    cbt_tx($pdo, static function () use ($pdo, $testId, $to) {
        $t = cbt_rows($pdo, 'SELECT * FROM cbt_tests WHERE id = ? FOR UPDATE', [$testId])[0];
        $now = time();
        if ($to === 'open') {
            if (!cbt_questions($pdo, $testId)) {
                throw new CbtError('Add at least one question first. Drafts marked "Check this" count only after you approve them.');
            }
            if (!in_array((int) $t['class_id'], sp_classes($pdo), true)) {
                throw new CbtError('This class does not use the student portal, so its students could not see the test.');
            }
            if ($t['closes_at'] !== null && (int) $t['closes_at'] <= $now) {
                throw new CbtError('The closing time is over. Change it under Settings first.');
            }
            if ($t['released_at'] !== null) {
                throw new CbtError('The scores are with the students already. Hide them first.');
            }
            if ($t['status'] === 'draft') {
                [$session, $term] = asg_current_term($pdo);
                $pdo->prepare('UPDATE cbt_tests SET session = ?, term = ? WHERE id = ?')->execute([$session ?: null, $term ?: null, $testId]);
            }
        } elseif ($to === 'closed') {
            if ($t['status'] !== 'open') {
                throw new CbtError('This test is not open.');
            }
            // The browser of each student still has its few seconds to send the last answers.
            $pdo->prepare('UPDATE cbt_attempts SET ends_at = ? WHERE test_id = ? AND submitted_at IS NULL AND ends_at > ?')->execute([$now, $testId, $now]);
        } elseif ($to !== 'draft' || cbt_started($pdo, $testId)) {
            throw new CbtError('Students have started this test, so it cannot be a draft again.');
        }
        $pdo->prepare('UPDATE cbt_tests SET status = ?, updated_at = ? WHERE id = ?')->execute([$to, date('Y-m-d H:i:s'), $testId]);
    });
    return cbt_get($pdo, $testId);
}

/** A copy for another subject and class: a draft without dates, with all questions and pictures. Returns the new id. */
function cbt_copy(PDO $pdo, array $test, int $subjectId, ?int $staffId, string $by): int
{
    require_once __DIR__ . '/cbt-image.php';
    $questions = cbt_rows($pdo, 'SELECT * FROM cbt_questions WHERE test_id = ? ORDER BY position, id', [(int) $test['id']]);
    [$id] = cbt_save_test($pdo, ['subject_id' => $subjectId, 'opens_at' => '', 'closes_at' => '', 'ca_assessment_id' => 0] + $test, $staffId, $by);
    $put = $pdo->prepare('INSERT INTO cbt_questions (test_id, position, type, body, image, options, answer, explanation, marks, approved, source, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($questions as $i => $q) {
        $put->execute([$id, $i + 1, $q['type'], $q['body'], cbt_image_copy($q['image']), $q['options'], $q['answer'], $q['explanation'], $q['marks'], $q['approved'], $q['source'], date('Y-m-d H:i:s')]);
    }
    return $id;
}

function cbt_delete_test(PDO $pdo, int $testId): void
{
    require_once __DIR__ . '/cbt-image.php';
    $pictures = cbt_edit($pdo, $testId, static function () use ($pdo, $testId) {
        $pictures = array_column(cbt_rows($pdo, 'SELECT image FROM cbt_questions WHERE test_id = ? AND image IS NOT NULL', [$testId]), 'image');
        $pdo->prepare('DELETE FROM cbt_questions WHERE test_id = ?')->execute([$testId]);
        $pdo->prepare('DELETE FROM cbt_tests WHERE id = ?')->execute([$testId]);
        return $pictures;
    }, 'Students have taken this test, so it is kept with their answers.');
    array_map('cbt_image_delete', $pictures);
}

// ---------- The school's side: questions ----------

/** Changes the questions of a test nobody has started yet; a student who starts at the same moment waits or stops the change. */
function cbt_edit(PDO $pdo, int $testId, callable $f, string $refusal = 'Students have started this test, so its questions stay as they are. You can still correct the right answer and the marks.')
{
    return cbt_tx($pdo, static function () use ($pdo, $testId, $f, $refusal) {
        $t = cbt_rows($pdo, 'SELECT * FROM cbt_tests WHERE id = ? FOR UPDATE', [$testId])[0] ?? null;
        if (!$t) {
            throw new CbtError('This test was not found.');
        }
        if ($refusal !== '' && cbt_started($pdo, $testId)) {
            throw new CbtError($refusal);
        }
        return $f($t);
    });
}

/**
 * Checks a question from the form, a paste or the AI. $in: type, body, options (list of texts), answer (as stored, see the top), explanation, marks.
 * Returns the same, cleaned. $corrected: a single question may then accept several options.
 */
function cbt_check_question(array $in, bool $corrected = false): array
{
    $type = (string) ($in['type'] ?? '');
    if (!isset(CBT_TYPES[$type])) {
        throw new CbtError('Choose the kind of question.');
    }
    $q = ['type' => $type, 'body' => cbt_field($in['body'] ?? '', 5000, 'the question', true), 'options' => [], 'answer' => null, 'explanation' => cbt_field($in['explanation'] ?? '', 2000, 'the explanation')];
    $marks = str_replace(',', '.', trim((string) ($in['marks'] ?? '1')));
    if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $marks) || (float) $marks <= 0 || (float) $marks > 100) {
        throw new CbtError('The marks must be more than 0 and at most 100.');
    }
    $q['marks'] = (float) $marks;
    $answer = $in['answer'] ?? null;
    if ($type === 'single' || $type === 'multi') {
        $right = [];
        foreach (array_values((array) ($in['options'] ?? [])) as $i => $o) {
            $o = cbt_field($o, 500, 'an option');
            $isRight = in_array($i, (array) $answer, true);
            if ($o === '') {
                if ($isRight) {
                    throw new CbtError('The option marked as right is empty.');
                }
                continue;
            }
            if (in_array($o, $q['options'], true)) {
                throw new CbtError('Two options are the same: ' . mb_strimwidth($o, 0, 60, '...') . '.');
            }
            if ($isRight) {
                $right[] = count($q['options']);
            }
            $q['options'][] = $o;
        }
        if (count($q['options']) < 2 || count($q['options']) > 8) {
            throw new CbtError('Give between 2 and 8 options.');
        }
        if (!$right) {
            throw new CbtError('Mark which option is right.');
        }
        if ($type === 'single' && count($right) > 1 && !$corrected) {
            throw new CbtError('Only one option can be right. For more, choose "' . CBT_TYPES['multi'] . '".');
        }
        $q['answer'] = $right;
    } elseif ($type === 'truefalse') {
        if (!is_bool($answer)) {
            throw new CbtError('Choose true or false.');
        }
        $q['answer'] = $answer;
    } elseif ($type === 'blank') {
        $list = [];
        foreach ((array) $answer as $a) {
            $a = cbt_field($a, 200, 'an accepted answer');
            if ($a !== '' && !in_array($a, $list, true)) {
                $list[] = $a;
            }
        }
        if (!$list || count($list) > 20) {
            throw new CbtError($list ? 'Give at most 20 accepted answers.' : 'Write the right answer.');
        }
        $q['answer'] = $list;
    } else {
        $q['answer'] = cbt_field(is_array($answer) ? implode("\n", $answer) : $answer, 3000, 'the model answer');
    }
    return $q;
}

/** Adds a checked question at the end, or changes one. $more: approved, source, image (left as it is when missing). Call inside cbt_edit(). Returns its id. */
function cbt_put_question(PDO $pdo, int $testId, array $q, array $more = [], ?int $id = null): int
{
    $set = ['type' => $q['type'], 'body' => $q['body'], 'options' => $q['options'] ? json_encode($q['options'], JSON_UNESCAPED_UNICODE) : null, 'answer' => json_encode($q['answer'], JSON_UNESCAPED_UNICODE),
        'explanation' => $q['explanation'] !== '' ? $q['explanation'] : null, 'marks' => $q['marks']] + $more;
    if ($id) {
        $pdo->prepare('UPDATE cbt_questions SET ' . implode(' = ?, ', array_keys($set)) . ' = ? WHERE id = ? AND test_id = ?')->execute(array_merge(array_values($set), [$id, $testId]));
        return $id;
    }
    [$n, $last] = array_values(cbt_rows($pdo, 'SELECT COUNT(*) AS n, COALESCE(MAX(position), 0) AS p FROM cbt_questions WHERE test_id = ?', [$testId])[0]);
    if ((int) $n >= CBT_MAX_QUESTIONS) {
        throw new CbtError('A test can have at most ' . CBT_MAX_QUESTIONS . ' questions.');
    }
    $set += ['test_id' => $testId, 'position' => (int) $last + 1, 'created_at' => date('Y-m-d H:i:s')];
    $pdo->prepare('INSERT INTO cbt_questions (' . implode(', ', array_keys($set)) . ') VALUES (' . implode(', ', array_fill(0, count($set), '?')) . ')')->execute(array_values($set));
    return (int) $pdo->lastInsertId();
}

/** After students have started: only the right answer, the marks and the explanation, and everybody's work is marked again. Returns how many. */
function cbt_correct_question(PDO $pdo, int $testId, int $id, array $in): int
{
    return cbt_edit($pdo, $testId, static function () use ($pdo, $testId, $id, $in) {
        $old = cbt_questions($pdo, $testId)[$id] ?? null;
        if (!$old) {
            throw new CbtError('This question was not found.');
        }
        cbt_put_question($pdo, $testId, cbt_check_question(array_intersect_key($in, ['answer' => 1, 'marks' => 1, 'explanation' => 1]) + $old, true), [], $id);
        $questions = cbt_questions($pdo, $testId);
        $done = cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE test_id = ? AND submitted_at IS NOT NULL FOR UPDATE', [$testId]);
        foreach ($done as $a) {
            cbt_grade($pdo, $a, $questions);
        }
        return count(array_unique(array_column($done, 'student_id')));
    }, '');
}

function cbt_delete_question(PDO $pdo, int $testId, int $id): void
{
    require_once __DIR__ . '/cbt-image.php';
    // A draft of the AI nobody approved was never part of the test, so it can always go.
    $waiting = (bool) cbt_rows($pdo, 'SELECT 1 FROM cbt_questions WHERE id = ? AND test_id = ? AND approved = 0', [$id, $testId]);
    $go = static function (array $t) use ($pdo, $testId, $id) {
        $q = cbt_rows($pdo, 'SELECT * FROM cbt_questions WHERE id = ? AND test_id = ?', [$id, $testId])[0] ?? null;
        if (!$q) {
            throw new CbtError('This question was not found.');
        }
        if ($t['status'] === 'open' && (int) $q['approved'] && count(cbt_questions($pdo, $testId)) < 2) {
            throw new CbtError('The test is open, so it needs at least one question.');
        }
        $pdo->prepare('DELETE FROM cbt_questions WHERE id = ?')->execute([$id]);
        return $q['image'];
    };
    cbt_image_delete($waiting ? cbt_edit($pdo, $testId, $go, '') : cbt_edit($pdo, $testId, $go));
}

/** Moves a question one place up (-1) or down (1). */
function cbt_move_question(PDO $pdo, int $testId, int $id, int $by): void
{
    cbt_edit($pdo, $testId, static function () use ($pdo, $testId, $id, $by) {
        $ids = array_keys(cbt_questions($pdo, $testId, false));
        $i = array_search($id, $ids, true);
        $j = $i === false ? -1 : $i + ($by < 0 ? -1 : 1);
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }
        $put = $pdo->prepare('UPDATE cbt_questions SET position = ? WHERE id = ?');
        foreach ($ids as $n => $q) {
            $put->execute([$n + 1, $q]);
        }
    });
}

/** Approves drafts of the AI; $ids are those the teacher had on the screen. Returns how many. */
function cbt_approve(PDO $pdo, int $testId, array $ids): int
{
    return cbt_edit($pdo, $testId, static function () use ($pdo, $testId, $ids) {
        $n = 0;
        $put = $pdo->prepare('UPDATE cbt_questions SET approved = 1 WHERE id = ? AND test_id = ? AND approved = 0');
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $put->execute([$id, $testId]);
            $n += $put->rowCount();
        }
        return $n;
    });
}

// ---------- The school's side: during and after the test ----------

/** The student's latest attempt at this test, locked. Call inside cbt_edit(). */
function cbt_latest(PDO $pdo, int $testId, int $studentId): array
{
    $a = cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE test_id = ? AND student_id = ? ORDER BY number DESC LIMIT 1 FOR UPDATE', [$testId, $studentId])[0] ?? null;
    if (!$a) {
        throw new CbtError('This student has not started the test.');
    }
    return $a;
}

/**
 * More minutes: for one student (also after handing in: they go on with the same answers) or, with $studentId null, for everyone who is writing;
 * then the test also closes that much later. Returns how many students.
 */
function cbt_add_time(PDO $pdo, int $testId, ?int $studentId, int $minutes): int
{
    if ($minutes < 1 || $minutes > 120) {
        throw new CbtError('Give between 1 and 120 minutes.');
    }
    cbt_close_due($pdo, $testId);
    return cbt_edit($pdo, $testId, static function (array $t) use ($pdo, $testId, $studentId, $minutes) {
        if ($t['released_at'] !== null) {
            throw new CbtError('The scores are with the students already. Hide them first.');
        }
        $all = $studentId === null ? cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE test_id = ? AND submitted_at IS NULL FOR UPDATE', [$testId]) : [cbt_latest($pdo, $testId, $studentId)];
        if (!$all) {
            throw new CbtError('Nobody is writing at the moment.');
        }
        $put = $pdo->prepare('UPDATE cbt_attempts SET ends_at = ?, layout = ?, submitted_at = NULL, how = NULL, score = NULL, max_score = NULL, to_mark = 0, again = 0, checked_at = NULL, checked_by = NULL WHERE id = ?');
        foreach ($all as $a) {
            $end = ($a['submitted_at'] !== null ? time() : max(time(), (int) $a['ends_at'])) + 60 * $minutes;
            $layout = json_decode($a['layout'], true);
            $layout['o'] = (object) $layout['o'];
            // What was added is kept apart, so that a later change of the closing time does not take it away.
            $layout['extra'] = max((int) ($layout['extra'] ?? 0) + 60 * $minutes, $end - (int) $a['started_at'] - 60 * (int) $t['minutes']);
            $put->execute([$end, json_encode($layout), (int) $a['id']]);
        }
        if ($studentId === null && $t['closes_at'] !== null) {
            $pdo->prepare('UPDATE cbt_tests SET closes_at = closes_at + ? WHERE id = ?')->execute([60 * $minutes, $testId]);
        }
        return count($all);
    }, '');
}

/** Lets a student take the test once more from the beginning (or takes that back). The first attempt stays on record. Returns false when it was so already. */
function cbt_allow_again(PDO $pdo, int $testId, int $studentId, bool $on): bool
{
    cbt_close_due($pdo, $testId, $studentId);
    return cbt_edit($pdo, $testId, static function (array $t) use ($pdo, $testId, $studentId, $on) {
        if ($on && $t['released_at'] !== null) {
            throw new CbtError('The scores are with the students already. Hide them first.');
        }
        $a = cbt_latest($pdo, $testId, $studentId);
        if ($a['submitted_at'] === null) {
            throw new CbtError('This student is still writing.');
        }
        $pdo->prepare('UPDATE cbt_attempts SET again = ? WHERE id = ?')->execute([$on ? 1 : 0, (int) $a['id']]);
        return (bool) (int) $a['again'] !== $on;
    }, '');
}

/**
 * The teacher's marks for one attempt. $seen: submitted_at of the page the teacher read; refused when the student has written since.
 * $marks, $was, $comments: [question id => text as typed], $was is the mark the page showed. An empty mark gives the question back to automatic marking.
 */
function cbt_save_marks(PDO $pdo, int $testId, int $attemptId, int $seen, array $marks, array $was, array $comments, string $by): array
{
    return cbt_edit($pdo, $testId, static function () use ($pdo, $testId, $attemptId, $seen, $marks, $was, $comments, $by) {
        $a = cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE id = ? AND test_id = ? FOR UPDATE', [$attemptId, $testId])[0] ?? null;
        if (!$a) {
            throw new CbtError('This work was not found.');
        }
        if ($a['submitted_at'] === null || (int) $a['submitted_at'] !== $seen) {
            throw new CbtError('The student has written again since you opened this page, so nothing was saved. Please look at the answers again.');
        }
        $questions = cbt_questions($pdo, $testId);
        $have = array_column(cbt_rows($pdo, 'SELECT * FROM cbt_answers WHERE attempt_id = ?', [$attemptId]), null, 'question_id');
        $put = $pdo->prepare('INSERT INTO cbt_answers (attempt_id, question_id, marks, by_teacher, comment, saved_at) VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE marks = VALUES(marks), by_teacher = VALUES(by_teacher), comment = VALUES(comment)');
        foreach (cbt_layout_of($a)['q'] as $n => $id) {
            if (!($q = $questions[$id] ?? null) || !isset($marks[$id])) {
                continue;
            }
            $row = $have[$id] ?? ['marks' => null, 'by_teacher' => 0, 'comment' => null];
            $typed = str_replace(',', '.', trim((string) $marks[$id]));
            $m = $row['marks'];
            $byTeacher = (int) $row['by_teacher'];
            if ($typed !== trim((string) ($was[$id] ?? ''))) {
                if ($typed !== '' && (!preg_match('/^\d{0,3}(\.\d{1,2})?$/', $typed) || !is_numeric($typed) || (float) $typed > $q['marks'])) {
                    throw new CbtError('Question ' . ($n + 1) . ': the mark must be between 0 and ' . cbt_num($q['marks']) . '. Nothing was saved.');
                }
                [$m, $byTeacher] = $typed === '' ? [null, 0] : [(float) $typed, 1];
            }
            $comment = cbt_field($comments[$id] ?? '', 500, 'a comment');
            if ($m !== $row['marks'] || $byTeacher !== (int) $row['by_teacher'] || $comment !== (string) $row['comment']) {
                $put->execute([$attemptId, $id, $m, $byTeacher, $comment !== '' ? $comment : null, time()]);
            }
        }
        $pdo->prepare('UPDATE cbt_attempts SET checked_at = ?, checked_by = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), mb_substr($by, 0, 150), $attemptId]);
        cbt_grade($pdo, $a, $questions);
        return cbt_rows($pdo, 'SELECT * FROM cbt_attempts WHERE id = ?', [$attemptId])[0];
    }, '');
}

/** Shows the scores to the students (or hides them again). Returns the ids of the students who took the test; none when they were shown already. */
function cbt_release(PDO $pdo, int $testId, bool $on): array
{
    cbt_close_due($pdo, $testId);
    return cbt_edit($pdo, $testId, static function (array $t) use ($pdo, $testId, $on) {
        if ($on) {
            if ($t['released_at'] !== null) {
                return []; // a second click
            }
            if ($t['kind'] === 'practice') {
                throw new CbtError('Students see the score of a practice test at once.');
            }
            if (cbt_state($t) !== 'closed') {
                throw new CbtError('Close the test first: the scores can show the right answers.');
            }
            $sheet = array_filter(cbt_sheet($pdo, $t), static fn($s) => $s['id'] !== null);
            if (!$sheet) {
                throw new CbtError('Nobody has taken this test.');
            }
            if (array_filter($sheet, static fn($s) => $s['submitted_at'] === null)) {
                throw new CbtError('A student is still writing. Wait until everyone has handed in.');
            }
            if ($n = count(array_filter($sheet, static fn($s) => (int) $s['to_mark'] > 0))) {
                throw new CbtError('Mark the written answers first: ' . $n . ($n === 1 ? ' student is' : ' students are') . ' waiting.');
            }
        }
        // status closed: a new closing time in Settings must not open a test whose answers are known
        $pdo->prepare("UPDATE cbt_tests SET released_at = ?, status = 'closed' WHERE id = ?")->execute([$on ? date('Y-m-d H:i:s') : null, $testId]);
        return $on ? array_map('intval', array_column($sheet, 'student_id')) : [];
    }, '');
}

/**
 * What "Copy to marks" would do: ['column' => name, 'max' => marks, 'rows' => [[student_id, name, score, max, scaled, current or null, 'absent' => has ABS], ...], 'waiting' => n], or null without a column.
 * waiting: students whose work is not finished or not marked yet.
 */
function cbt_ca(PDO $pdo, array $test): ?array
{
    $col = $test['kind'] === 'test' ? asg_ca_columns($pdo, (int) $test['class_id'])[(int) $test['ca_assessment_id']] ?? null : null;
    if (!$col || $col['marks'] <= 0 || empty($test['session']) || empty($test['term'])) {
        return null;
    }
    $have = asg_ca_existing($pdo, $test);
    require_once __DIR__ . '/mark-absent.php';
    $away = absent_pupils($pdo, $test['subject_id'], $test['ca_assessment_id'], $test['session'], $test['term']);
    $out = ['column' => $col['name'], 'max' => $col['marks'], 'rows' => [], 'waiting' => 0];
    foreach (cbt_sheet($pdo, $test) as $s) {
        if ($s['id'] === null || !(int) $s['in_class']) {
            continue;
        }
        if ($s['submitted_at'] === null || (int) $s['to_mark'] > 0 || (float) $s['max_score'] <= 0) {
            $out['waiting']++;
            continue;
        }
        $id = (int) $s['student_id'];
        $out['rows'][] = ['student_id' => $id, 'name' => $s['name'], 'score' => (float) $s['score'], 'max' => (float) $s['max_score'],
            'scaled' => round((float) $s['score'] / (float) $s['max_score'] * $col['marks'], 2), 'current' => $have[$id] ?? null, 'absent' => !isset($have[$id]) && isset($away[$id])];
    }
    return $out;
}

/** Fills the empty marks of the C.A. column with the scaled scores; a mark that is there already is never touched. Returns how many were filled. */
function cbt_ca_copy(PDO $pdo, int $testId): int
{
    cbt_close_due($pdo, $testId);
    $test = [];
    $log = [];
    $done = cbt_edit($pdo, $testId, static function (array $t) use ($pdo, &$test, &$log) { // locked, so a second click finds the marks of the first
        $ca = cbt_ca($pdo, $t);
        if (!$ca) {
            throw new CbtError('Choose a C.A. column under Settings first.');
        }
        if ($why = asg_ca_closed($pdo, $t)) {
            throw new CbtError($why);
        }
        $test = $t;
        $ins = $pdo->prepare('INSERT INTO assessment_marks (student_id, subject_id, class_id, session, term, assessment_id, mark) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $n = 0;
        foreach ($ca['rows'] as $r) {
            if ($r['current'] === null && !$r['absent']) {
                $ins->execute([$r['student_id'], (int) $t['subject_id'], (int) $t['class_id'], (string) $t['session'], (int) $t['term'], (string) (int) $t['ca_assessment_id'], $r['scaled']]);
                $log[] = [$r['student_id'], null, $r['scaled']];
                $n++;
            }
        }
        return $n;
    }, '');
    asg_ca_log($pdo, $test, $log);
    return $done;
}

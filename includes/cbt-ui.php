<?php
/**
 * Online tests on the school's side: the list, making a test, watching it while it runs, marking and results.
 * Teachers see their own tests, owner and admin all. The rules are in includes/cbt.php; this file only shows forms and passes them on.
 *   (list)  ?new=1  ?id=5[&tab=questions|students|results|settings]  &q=new|12  &paste=1  &ai=1  &preview=1  &attempt=9  &export=1   ?image=12
 */
declare(strict_types=1);

require_once __DIR__ . '/cbt.php';
require_once __DIR__ . '/cbt-image.php';
require_once __DIR__ . '/cbt-import.php';
require_once __DIR__ . '/sheet-excel.php';
require_once __DIR__ . '/cbt-parent.php';
require_once dirname(__DIR__) . '/super-admin/includes/dash.php';

/** The test, if this person may see it. */
function cbt_ui_test(PDO $pdo, array $viewer, int $id): ?array
{
    $t = $id > 0 ? cbt_get($pdo, $id) : null;
    return $t && ($viewer['office'] || (int) $t['teacher_id'] === $viewer['id']) ? $t : null;
}

function cbt_ui_url(array $viewer, array $args): string
{
    return $viewer['self'] . ($args ? '?' . http_build_query($args) : '');
}

function cbt_ui_n(int $n, string $one, string $many = ''): string
{
    return $n . ' ' . ($n === 1 ? $one : ($many ?: $one . 's'));
}

/** Keeps what was typed for the form that is shown again after a refusal. */
function cbt_ui_keep(string $form): void
{
    $_SESSION['cbt_form'] = [$form, array_diff_key($_POST, ['csrf_token' => 1])];
}

function cbt_ui_kept(string $form): array
{
    $k = $_SESSION['cbt_form'] ?? null;
    if (!is_array($k) || $k[0] !== $form) {
        return [];
    }
    unset($_SESSION['cbt_form']);
    return $k[1];
}

/** The answer of the question form, as cbt_check_question() wants it. */
function cbt_ui_answer(string $type, array $post)
{
    $text = static fn(string $k): string => is_string($post[$k] ?? null) ? $post[$k] : '';
    if ($type === 'single' || $type === 'multi') {
        return array_map('intval', (array) ($post['right'] ?? []));
    }
    if ($type === 'truefalse') {
        return ['true' => true, 'false' => false][$text('tf')] ?? null;
    }
    return $type === 'blank' ? preg_split('/\R/u', $text('accepted')) : $text('model');
}

// ---------- Forms sent ----------

function cbt_ui_post(PDO $pdo, array $viewer): void
{
    $do = (string) ($_POST['do'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $staffId = $viewer['office'] ? null : $viewer['id'];
    $by = $viewer['name'] ?: 'School';
    $url = static fn(array $a = []) => cbt_ui_url($viewer, $id ? ['id' => $id] + $a : $a);
    $back = $url();
    try {
        $t = $id ? cbt_ui_test($pdo, $viewer, $id) : null;
        if ($id && !$t) {
            $back = $viewer['self'];
            throw new CbtError('This test was not found.');
        }
        $what = $t ? '"' . $t['title'] . '" (' . $t['subject'] . ', ' . $t['class'] . ')' : '';
        if ($do === 'save') {
            $back = $t ? $url(['tab' => 'settings']) : $url(['new' => 1]);
            cbt_ui_keep('test' . $id);
            [$new, $moved] = cbt_save_test($pdo, $_POST, $staffId, $by, $t);
            unset($_SESSION['cbt_form']);
            $now = cbt_get($pdo, $new);
            sp_log($pdo, $viewer, $t ? 'Online test changed' : 'Online test made', '"' . $now['title'] . '" (' . $now['subject'] . ', ' . $now['class'] . ')');
            if ($t && $t['status'] === 'open') {
                cbt_ui_tell_changed($pdo, $t, $now);
            }
            $short = $now['opens_at'] !== null && $now['closes_at'] !== null && $now['closes_at'] - $now['opens_at'] < 60 * $now['minutes'];
            sp_back(cbt_ui_url($viewer, ['id' => $new] + ($t ? ['tab' => 'settings'] : [])), ($t ? 'Saved.' : 'The test is a draft. Now add the questions.') . ($moved ? ' The time left changed for the students who are writing now.' : '')
                . ($short ? ' Note: the test closes before anyone can use all ' . (int) $now['minutes'] . ' minutes.' : ''), $short ? 'warning' : 'success');
        }
        if (!$t) {
            throw new CbtError('Choose a test first.');
        }
        $q = (int) ($_POST['q'] ?? 0);
        $student = (int) ($_POST['student'] ?? 0);
        $tab = static fn(string $name) => $url(['tab' => $name]);
        $name = static function (int $who = 0) use ($pdo, $student): string {
            return cbt_rows($pdo, "SELECT TRIM(CONCAT(firstName, ' ', lastName)) AS n FROM students WHERE id = ?", [$who ?: $student])[0]['n'] ?? 'The student';
        };
        switch ($do) {
            case 'status':
                $to = (string) ($_POST['to'] ?? '');
                $now = cbt_set_status($pdo, $id, $to);
                sp_log($pdo, $viewer, ['open' => 'Online test opened', 'closed' => 'Online test closed', 'draft' => 'Online test back to draft'][$to], $what);
                if ($to === 'open' && $t['status'] !== 'open') {
                    cbt_ui_tell_open($pdo, $t, $now);
                }
                if ($to !== 'open') {
                    require_once __DIR__ . '/notices.php';
                    notice_drop($pdo, 'test_change', 't' . $id); // it says when to write the test
                }
                $drafts = count(array_filter(cbt_questions($pdo, $id, false), static fn($x) => !(int) $x['approved']));
                sp_back($url($to === 'draft' ? [] : ['tab' => 'students']), $to === 'open'
                    ? (cbt_state($now) === 'upcoming' ? 'Ready. Students can start ' . cbt_when($now['opens_at']) . '.' : 'The test is open. Students can start now.') . ($drafts ? ' Left out: ' . cbt_ui_n($drafts, 'question') . ' you have not checked yet.' : '')
                    : ($to === 'closed' ? 'The test is closed. Whoever was writing has a few seconds to hand in, and what they saved counts.' : 'The test is a draft again. Students do not see it.'));
                // no break: sp_back ends the page
            case 'delete':
                cbt_delete_test($pdo, $id);
                require_once __DIR__ . '/notices.php';
                foreach (['test_change', 'test_scores', 'test_done'] as $kind) {
                    notice_drop($pdo, $kind, 't' . $id);
                }
                notice_drop($pdo, 'test_change', 'again' . $id);
                cbt_parent_untell($pdo, $id);
                sp_log($pdo, $viewer, 'Online test deleted', $what);
                sp_back($viewer['self'], $what . ' was deleted.');
            case 'copy':
                $back = $tab('settings');
                $new = cbt_copy($pdo, $t, (int) ($_POST['subject_id'] ?? 0), $staffId, $by);
                $now = cbt_get($pdo, $new);
                sp_log($pdo, $viewer, 'Online test copied', $what . ' to ' . $now['class']);
                sp_back(cbt_ui_url($viewer, ['id' => $new, 'tab' => 'settings']), 'This is the copy for ' . $now['subject'] . ', ' . $now['class'] . '. It is a draft: set its times here.');
            case 'question':
                $back = $url(['q' => $q ?: 'new']);
                cbt_ui_keep('question' . $id . '-' . $q);
                cbt_ui_save_question($pdo, $viewer, $t, $q, $url);
            case 'q_delete':
                cbt_delete_question($pdo, $id, $q);
                sp_back($back, 'The question was deleted.');
            case 'q_move':
                cbt_move_question($pdo, $id, $q, (int) ($_POST['by'] ?? 1));
                header('Location: ' . $back . '&open=' . $q . '#q' . $q);
                exit;
            case 'q_approve':
                $n = cbt_approve($pdo, $id, (array) ($_POST['ids'] ?? []));
                sp_back($back, cbt_ui_n($n, 'question') . ' approved.');
            case 'paste':
                $back = $url(['paste' => 1]);
                $text = is_string($_POST['text'] ?? null) ? $_POST['text'] : '';
                if (mb_strlen($text) > 100000) {
                    throw new CbtError('That is too much at once. Paste at most about 100 questions.');
                }
                $_SESSION['cbt_paste'] = [$id, $text];
                if (empty($_POST['add'])) {
                    header('Location: ' . $back . '&look=1#found');
                    exit;
                }
                $parsed = cbt_parse($text);
                $n = cbt_add_parsed($pdo, $id, $parsed);
                $left = array_column(array_filter($parsed, static fn($p) => !$p['question']), 'text');
                if ($left) { // stays in the box to be put right
                    $_SESSION['cbt_paste'] = [$id, implode("\n\n", $left)];
                    sp_back($back . '&look=1', cbt_ui_n($n, 'question') . ' added. ' . (count($left) === 1 ? 'One still needs' : count($left) . ' still need') . ' a correction: see below.', 'warning');
                }
                unset($_SESSION['cbt_paste']);
                sp_back($url(), cbt_ui_n($n, 'question') . ' added.');
            case 'ai':
                $back = $url(['ai' => 1]);
                cbt_ui_keep('ai' . $id);
                cbt_ui_ai($pdo, $viewer, $t, $url);
            case 'time':
                $back = $tab('students');
                $m = (int) ($_POST['minutes'] ?? 0);
                $last = $student ? cbt_attempts($pdo, ['id' => $student], $id)[0] ?? null : null;
                $n = cbt_add_time($pdo, $id, $student ?: null, $m);
                sp_log($pdo, $viewer, 'Online test: time added', $what . ', ' . cbt_ui_n($m, 'minute') . ' for ' . ($student ? 'student #' . $student : cbt_ui_n($n, 'student')));
                if ($last && !cbt_running($last)) { // handed in already, so they may not be looking at the test
                    sp_push($pdo, [$student], 'More time for a test', 'You have ' . cbt_ui_n($m, 'more minute') . ' for ' . $t['title'] . '. The time is running.', 'dashboard/tests.php', 'test_change', 'again' . $id);
                }
                $end = cbt_get($pdo, $id)['closes_at'];
                sp_back($back, cbt_ui_n($m, 'more minute') . ' for ' . ($student ? $name() : cbt_ui_n($n, 'student') . ' writing now' . ($end !== null ? '. The test now closes ' . cbt_when($end) : '')) . '.');
            case 'again':
                $back = $tab('students');
                $on = !empty($_POST['on']);
                $changed = cbt_allow_again($pdo, $id, $student, $on);
                sp_log($pdo, $viewer, $on ? 'Online test: may start again' : 'Online test: start again taken back', $what . ', student #' . $student);
                if ($changed && $on) {
                    sp_push($pdo, [$student], 'Another try for a test', 'You can take ' . $t['title'] . ' again' . (cbt_state($t) === 'open' ? '' : ' when it is open') . '.', 'dashboard/tests.php', 'test_change', 'again' . $id);
                } elseif ($changed) {
                    try {
                        $pdo->prepare("DELETE FROM app_notices WHERE who = 'student' AND user_id = ? AND kind = 'test_change' AND ref = ? AND read_at IS NULL")->execute([$student, 'again' . $id]);
                    } catch (Throwable $x) {
                        // no notice was ever made here
                    }
                }
                sp_back($back, $name() . ($on ? ' can start again from the beginning' . (cbt_state($t) === 'open' ? '.' : ' when the test is open.') . ' The first try stays on record until then.' : ' can no longer start again.'));
            case 'mark':
                $attempt = (int) ($_POST['attempt'] ?? 0);
                $back = $url(['attempt' => $attempt]);
                cbt_ui_keep('mark' . $attempt);
                $a = cbt_save_marks($pdo, $id, $attempt, (int) ($_POST['seen'] ?? 0), (array) ($_POST['m'] ?? []), (array) ($_POST['was'] ?? []), (array) ($_POST['c'] ?? []), $by);
                unset($_SESSION['cbt_form']);
                sp_log($pdo, $viewer, 'Online test marked', $what . ', student #' . (int) $a['student_id'] . ': ' . cbt_num($a['score']) . ' of ' . cbt_num($a['max_score']));
                $next = (int) ($_POST['next'] ?? 0);
                sp_back($next ? $url(['attempt' => $next]) : (isset($_POST['next']) ? $tab('results') : $back), 'Saved, ' . $name((int) $a['student_id']) . ': ' . cbt_num($a['score']) . ' of ' . cbt_num($a['max_score']) . '.');
            case 'release':
                $back = $tab('results');
                $on = !empty($_POST['on']);
                $ids = cbt_release($pdo, $id, $on);
                sp_log($pdo, $viewer, $on ? 'Online test: scores released' : 'Online test: scores hidden', $what);
                if ($on) {
                    cbt_ui_tell_scores($pdo, $t, $ids);
                    cbt_parent_tell($pdo, $t, $ids);
                } else {
                    cbt_parent_untell($pdo, $id);
                }
                sp_back($back, $on ? 'Students can see their score now' . ((int) $t['show_answers'] ? ', with the right answers.' : '.') . ' Parents see the score of their own child.' : 'The scores are hidden from the students and their parents again.');
            case 'ca_copy':
                $back = $tab('results');
                if (!$viewer['office'] && !isset(array_column(asg_subjects($pdo, $viewer['id']), null, 'id')[(int) $t['subject_id']])) {
                    throw new CbtError('You no longer teach this subject, so its marks cannot be filled from here.');
                }
                $n = cbt_ca_copy($pdo, $id);
                sp_log($pdo, $viewer, 'Online test copied to marks', $what . ': ' . $n . ' filled');
                sp_back($back, $n ? cbt_ui_n($n, 'empty mark') . ' filled.' : 'There was no empty mark to fill.', $n ? 'success' : 'warning');
        }
        throw new CbtError('Nothing was changed.');
    } catch (CbtError $e) {
        sp_back($back, $e->getMessage(), 'danger');
    } catch (Throwable $e) {
        error_log('online tests (' . $do . '): ' . $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
        sp_back($back, 'This could not be saved. Please try again.', 'danger');
    }
}

// ---------- Notices ----------

/** ", opens Thu 26 Nov, 9:00am, closes Thu 26 Nov, 10:00am" */
function cbt_ui_times(array $t): string
{
    return (cbt_state($t) === 'upcoming' ? ', opens ' . date('D j M, g:ia', (int) $t['opens_at']) : ', open now') . ($t['closes_at'] !== null ? ', closes ' . date('D j M, g:ia', (int) $t['closes_at']) : '');
}

/** What the class was told about a test: another open with the same is not told again. */
function cbt_ui_told(array $t): string
{
    return implode('|', [$t['class_id'], $t['minutes'], $t['opens_at'], $t['closes_at']]);
}

function cbt_ui_tell_new(PDO $pdo, array $now): void
{
    $_SESSION['cbt_told'][(int) $now['id']] = cbt_ui_told($now);
    sp_push($pdo, (int) $now['class_id'], 'New test: ' . $now['subject'], $now['title'] . '. ' . cbt_ui_n((int) $now['minutes'], 'minute') . cbt_ui_times($now) . '.', 'dashboard/tests.php', 'test_new', 't' . (int) $now['id']);
}

/** Tells the students of the class who still have to take the test. */
function cbt_ui_tell_waiting(PDO $pdo, array $now, string $title): void
{
    try {
        $id = (int) $now['id'];
        $_SESSION['cbt_told'][$id] = cbt_ui_told($now);
        $done = array_column(cbt_rows($pdo, 'SELECT a.student_id FROM cbt_attempts a WHERE a.test_id = ? AND a.submitted_at IS NOT NULL AND a.again = 0
            AND NOT EXISTS (SELECT 1 FROM cbt_attempts b WHERE b.test_id = a.test_id AND b.student_id = a.student_id AND b.number > a.number)', [$id]), 'student_id');
        sp_push($pdo, array_diff(sp_class_students($pdo, (int) $now['class_id']), $done), $title, $now['title'] . ' (' . $now['subject'] . '): ' . cbt_ui_n((int) $now['minutes'], 'minute') . cbt_ui_times($now) . '.', 'dashboard/tests.php', 'test_change', 't' . $id);
    } catch (Throwable $e) {
        error_log('online tests, notice: ' . $e->getMessage());
    }
}

/** A draft or a closed test was opened. */
function cbt_ui_tell_open(PDO $pdo, array $t, array $now): void
{
    if ($now['kind'] !== 'test') {
        return;
    }
    $told = $_SESSION['cbt_told'][(int) $now['id']] ?? '';
    if ($t['status'] === 'closed') {
        cbt_ui_tell_waiting($pdo, $now, 'Test open again');
    } elseif ($told === '' || (int) explode('|', $told)[0] !== (int) $now['class_id']) {
        cbt_ui_tell_new($pdo, $now);
    } elseif ($told !== cbt_ui_told($now)) {
        cbt_ui_tell_waiting($pdo, $now, 'Test time changed');
    }
}

/** The settings of an open test were saved: only new times count, not a new title. */
function cbt_ui_tell_changed(PDO $pdo, array $t, array $now): void
{
    if ($now['kind'] !== 'test' || $now['status'] !== 'open' || cbt_state($now) === 'closed') {
        return;
    }
    if ($t['kind'] !== 'test' || (int) $t['class_id'] !== (int) $now['class_id']) {
        cbt_ui_tell_new($pdo, $now);
    } elseif (cbt_ui_told($t) !== cbt_ui_told($now)) {
        cbt_ui_tell_waiting($pdo, $now, 'Test time changed');
    }
}

/** Scores are out. Left out: who was told since they wrote (the scores were only hidden for a while), and who may not see scores now. */
function cbt_ui_tell_scores(PDO $pdo, array $t, array $ids): void
{
    try {
        $id = (int) $t['id'];
        $told = [];
        try {
            $told = array_column(cbt_rows($pdo, "SELECT user_id, MAX(created_at) AS at FROM app_notices WHERE who = 'student' AND kind = 'test_scores' AND ref = ? GROUP BY user_id", ['t' . $id]), 'at', 'user_id');
        } catch (Throwable $x) {
            // no notice was ever made here
        }
        $wrote = array_column(cbt_rows($pdo, 'SELECT student_id, MAX(submitted_at) AS at FROM cbt_attempts WHERE test_id = ? GROUP BY student_id', [$id]), 'at', 'student_id');
        $ids = array_filter($ids, static fn($s) => (!isset($told[$s]) || strtotime($told[$s]) < (int) ($wrote[$s] ?? 0)) && sp_results_allowed($pdo, $s));
        sp_push($pdo, $ids, 'Test scores are ready', $t['subject'] . ': ' . $t['title'] . '. Open the portal to see how you did.', 'dashboard/tests.php', 'test_scores', 't' . $id);
    } catch (Throwable $e) {
        error_log('online tests, notice: ' . $e->getMessage());
    }
}

/** The scores of a test as [student id => text], to see whose changed. */
function cbt_ui_scores(PDO $pdo, int $id): array
{
    return array_column(cbt_rows($pdo, "SELECT student_id, GROUP_CONCAT(score, '/', max_score ORDER BY number) AS s FROM cbt_attempts WHERE test_id = ? AND submitted_at IS NOT NULL GROUP BY student_id", [$id]), 's', 'student_id');
}

// ---------- Forms sent, continued ----------

function cbt_ui_save_question(PDO $pdo, array $viewer, array $t, int $q, callable $url): void
{
    $id = (int) $t['id'];
    $old = $q ? cbt_questions($pdo, $id, false)[$q] ?? null : null;
    if ($q && !$old) {
        throw new CbtError('This question was not found.');
    }
    $type = $old && cbt_started($pdo, $id) ? $old['type'] : (string) ($_POST['type'] ?? '');
    $in = ['type' => $type, 'answer' => cbt_ui_answer($type, $_POST)] + array_intersect_key($_POST, ['body' => 1, 'options' => 1, 'marks' => 1, 'explanation' => 1]);
    if (!empty($_POST['correct'])) {
        $before = $t['released_at'] !== null ? cbt_ui_scores($pdo, $id) : [];
        $n = cbt_correct_question($pdo, $id, $q, $in);
        if ($before) {
            $ids = array_filter(array_keys(array_diff_assoc(cbt_ui_scores($pdo, $id), $before)), static fn($s) => sp_results_allowed($pdo, $s));
            sp_push($pdo, $ids, 'Test marked again', 'Your score for ' . $t['title'] . ' was checked again.', 'dashboard/tests.php', 'test_scores', 't' . $id);
        }
        unset($_SESSION['cbt_form']);
        sp_log($pdo, $viewer, 'Online test: question corrected', '"' . $t['title'] . '", question #' . $q . ', marked again: ' . $n);
        sp_back($url(['open' => $q]) . '#q' . $q, 'Saved.' . ($n ? ' The work of ' . cbt_ui_n($n, 'student') . ' was marked again.' : ''));
    }
    $checked = cbt_check_question($in);
    $file = $_FILES['image'] ?? null;
    $new = cbt_image_save(is_array($file) ? $file : null);
    $more = ['approved' => 1];
    if ($new !== null || !empty($_POST['no_image'])) {
        $more['image'] = $new;
    }
    try {
        $saved = cbt_edit($pdo, $id, static fn() => cbt_put_question($pdo, $id, $checked, $more, $q ?: null));
    } catch (Throwable $e) {
        cbt_image_delete($new);
        throw $e;
    }
    if ($old && array_key_exists('image', $more)) {
        cbt_image_delete($old['image']);
    }
    unset($_SESSION['cbt_form']);
    if (!empty($_POST['another'])) {
        $_SESSION['cbt_last_type'] = $type;
        sp_back($url(['q' => 'new']), 'Saved. Write the next question.');
    }
    sp_back($url(['open' => $saved]) . '#q' . $saved, 'Saved.');
}

function cbt_ui_ai(PDO $pdo, array $viewer, array $t, callable $url): void
{
    if (!ai_ready($pdo)) {
        throw new CbtError('AI drafting is switched off.');
    }
    // The same limit as for lesson notes: the school pays for every draft.
    $recent = array_filter((array) ($_SESSION['cbt_ai_times'] ?? []), static fn($x) => $x > time() - 3600);
    if (count($recent) >= 20) {
        throw new CbtError('You have asked for drafts 20 times in the last hour. Please wait a while.');
    }
    $topic = cbt_field($_POST['topic'] ?? '', 255, 'the topic');
    $text = '';
    if ($noteId = (int) ($_POST['note'] ?? 0)) {
        if (!isset(cbt_ui_notes($pdo, $viewer, $t)[$noteId])) {
            throw new CbtError('Choose a lesson note of this class and subject.');
        }
        $n = ln_get($pdo, $noteId);
        $topic = $topic !== '' ? $topic : trim($n['topic'] . (trim((string) $n['subtopic']) !== '' ? ': ' . $n['subtopic'] : ''));
        foreach (['objectives', 'presentation', 'evaluation', 'conclusion'] as $k) {
            $text .= trim((string) ($n[$k] ?? '')) !== '' ? LN_SECTIONS[$k][0] . ":\n" . trim(strip_tags((string) $n[$k])) . "\n\n" : '';
        }
        $text = mb_substr($text, 0, 9000);
    }
    $_SESSION['cbt_ai_times'] = array_merge(array_values($recent), [time()]);
    @set_time_limit(180);
    session_write_close(); // the teacher's other pages can load meanwhile
    $error = null;
    try {
        [$good, $bad] = cbt_ai_draft($pdo, $t, (string) ($_POST['type'] ?? ''), (int) ($_POST['count'] ?? 0), (string) ($_POST['level'] ?? ''), $topic, $text);
    } catch (PDOException $e) {
        $error = $e;
    } catch (RuntimeException $e) { // the AI file's own texts are written for the teacher
        $error = new CbtError($e->getMessage());
    }
    session_start();
    if ($error) {
        throw $error;
    }
    if (!$good) {
        throw new CbtError('None of the drafts were usable. Please try again, or describe the topic more closely.');
    }
    unset($_SESSION['cbt_form']);
    sp_log($pdo, $viewer, 'Online test: questions drafted with AI', '"' . $t['title'] . '": ' . $good);
    sp_back($url() . '#drafts', cbt_ui_n($good, 'draft') . ' to check. Read each question and its answer: students get only what you approve.' . ($bad ? ' ' . cbt_ui_n($bad, 'draft') . ' could not be used.' : ''));
}

/** Lesson notes of the test's class and subject: a teacher's own, and approved ones of others. */
function cbt_ui_notes(PDO $pdo, array $viewer, array $t): array
{
    ln_ensure($pdo);
    return array_column(array_filter(ln_list($pdo, ['class_id' => (int) $t['class_id'], 'subject_id' => (int) $t['subject_id']]),
        static fn($n) => $viewer['office'] || (int) $n['teacher_id'] === $viewer['id'] || $n['status'] === 'approved'), null, 'id');
}

// ---------- Pages ----------

function cbt_ui_html(PDO $pdo, array $viewer): string
{
    if (isset($_GET['image'])) {
        $q = cbt_rows($pdo, 'SELECT * FROM cbt_questions WHERE id = ?', [(int) $_GET['image']])[0] ?? null;
        cbt_image_send($q && cbt_ui_test($pdo, $viewer, (int) $q['test_id']) ? $q : null);
    }
    $css = '<style>@media(max-width:767px){.cbt-tabs{gap:0;justify-content:space-between}.cbt-tabs .nav-link{margin-right:0;padding-left:.5rem;padding-right:.5rem}}.cbt-text{white-space:pre-line;overflow-wrap:anywhere}.cbt-pic{display:block;max-width:100%;max-height:320px;margin:.5rem 0;border:1px solid var(--border);border-radius:var(--r-md);background:#fff}'
        . '.cbt-opts{list-style:none;margin:.5rem 0;padding:0}.cbt-opts li{display:flex;gap:.625rem;align-items:baseline;padding:.375rem .75rem;margin-bottom:.25rem;border:1px solid var(--border);border-radius:var(--r-md);overflow-wrap:anywhere}'
        . '.cbt-opts li.is-right{background:var(--ok-bg);border-color:var(--ok-line);color:var(--ok-text)}.cbt-opts li.is-wrong{background:var(--bad-bg);border-color:var(--bad-line);color:var(--bad-text)}.cbt-opts small{margin-left:auto;flex:none}'
        . '.cbt-edit{display:flex;align-items:center;gap:.25rem;margin-bottom:.5rem}.cbt-edit label{flex:none;display:flex;align-items:center;justify-content:center;gap:.5rem;min-width:56px;min-height:44px;margin:0}.cbt-edit input[type=radio],.cbt-edit input[type=checkbox]{width:20px;height:20px}'
        . '.cbt-pick{display:flex;align-items:center;gap:.75rem;min-height:44px;margin:0 0 .375rem;padding:.5rem .75rem;border:1px solid var(--border);border-radius:var(--r-md);cursor:pointer}.cbt-pick input{flex:none;width:20px;height:20px}'
        . '.cbt-fold>summary .row-main{overflow:hidden}.cbt-fold>summary strong{overflow-wrap:anywhere}.cbt-mark{display:grid;grid-template-columns:8rem minmax(0,1fr);gap:.75rem}.cbt-q{padding:1rem 1.5rem;border-top:1px solid var(--border)}.cbt-act{display:flex;flex-wrap:wrap;gap:.5rem;align-items:flex-end;margin-top:.75rem}'
        . '.cbt-act .form-control{width:6rem}@media(max-width:767.98px){.cbt-q{padding:1rem}.cbt-act .btn{min-height:44px}}@media(max-width:400px){.cbt-mark{grid-template-columns:minmax(0,1fr)}}</style>';
    if (isset($_GET['new'])) {
        return $css . cbt_ui_form($pdo, $viewer, null);
    }
    if (!isset($_GET['id'])) {
        cbt_close_due($pdo);
        return $css . cbt_ui_list($pdo, $viewer);
    }
    $t = cbt_ui_test($pdo, $viewer, (int) $_GET['id']);
    if (!$t) {
        return '<section class="block">' . ui_empty('This test was not found', 'It may have been deleted, or it belongs to another teacher.', 'edit-3', '<a class="btn btn-primary" href="' . sp_h($viewer['self']) . '">All tests</a>') . '</section>';
    }
    cbt_close_due($pdo, (int) $t['id']);
    if (isset($_GET['live'])) {
        header('Cache-Control: no-store');
        exit(cbt_ui_live($pdo, $viewer, $t));
    }
    if (isset($_GET['export'])) {
        cbt_ui_export($pdo, $t);
    }
    foreach (['q' => 'cbt_ui_question', 'paste' => 'cbt_ui_paste', 'ai' => 'cbt_ui_ai_form', 'preview' => 'cbt_ui_preview', 'attempt' => 'cbt_ui_marking'] as $k => $page) {
        if (isset($_GET[$k])) {
            return $css . $page($pdo, $viewer, $t);
        }
    }
    return $css . cbt_ui_detail($pdo, $viewer, $t);
}

/** A small form of one button. $fields are hidden inputs; $extra is ready-made HTML before the button. */
function cbt_ui_button(int $id, string $do, string $label, string $class = 'btn-secondary', array $fields = [], string $ask = '', string $extra = ''): string
{
    $h = '';
    foreach (['id' => $id, 'do' => $do] + $fields as $k => $v) {
        $h .= '<input type="hidden" name="' . sp_h($k) . '" value="' . sp_h($v) . '">';
    }
    return '<form method="post" class="' . ($extra !== '' ? 'cbt-act mt-0' : 'd-inline') . '" autocomplete="off"' . ($ask !== '' ? ' onsubmit="return confirm(' . sp_h(json_encode($ask)) . ')"' : '') . '>' . sp_token() . $h . $extra . '<button class="btn ' . $class . '">' . $label . '</button></form>';
}

function cbt_ui_badge(array $t): string
{
    $state = cbt_state($t);
    [$tone, $text] = ['draft' => ['secondary', 'Draft'], 'upcoming' => ['info', 'Opens ' . ($t['opens_at'] !== null ? explode(',', cbt_when($t['opens_at']))[0] : 'later')], 'open' => ['success', 'Open'], 'closed' => $t['released_at'] !== null ? ['secondary', 'Scores released'] : ['warning', 'Closed']][$state];
    return '<span class="badge badge-' . $tone . '">' . sp_h($text) . '</span>';
}

function cbt_ui_head(array $viewer, array $t, string $title, string $sub, string $tab = ''): string
{
    return '<div class="phead"><div><h1 class="page-title">' . sp_h($title) . '</h1><p>' . sp_h($sub) . '</p></div><div class="phead-actions"><a class="btn btn-secondary" href="' . sp_h(cbt_ui_url($viewer, ['id' => (int) $t['id']] + ($tab !== '' ? ['tab' => $tab] : []))) . '">Back</a></div></div>';
}

function cbt_ui_options(array $items, $selected, string $blank): string
{
    $h = $blank !== '' ? '<option value="">' . sp_h($blank) . '</option>' : '';
    foreach ($items as $k => $v) {
        $h .= '<option value="' . sp_h($k) . '"' . ((string) $k === (string) $selected ? ' selected' : '') . '>' . sp_h($v) . '</option>';
    }
    return $h;
}

function cbt_ui_list(PDO $pdo, array $viewer): string
{
    $office = $viewer['office'];
    $get = static fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
    $all = cbt_list($pdo, $office ? [] : ['teacher_id' => $viewer['id']]);
    $f = ['class_id' => (int) $get('class'), 'subject' => $get('subject'), 'q' => mb_substr($get('find'), 0, 100), 'teacher_id' => $office ? (int) $get('teacher') : $viewer['id']];
    $on = $f['class_id'] || $f['subject'] !== '' || $f['q'] !== '' || ($office && $f['teacher_id']);
    $rows = $on ? cbt_list($pdo, $f) : $all;
    $new = '<a class="btn btn-primary" href="' . sp_h($viewer['self']) . '?new=1"><i class="fe fe-plus mr-1" aria-hidden="true"></i>New test</a>';
    $out = '<div class="phead"><div><h1 class="page-title">Online tests</h1><p>' . ($office ? 'Tests set by every teacher. Students take them in the student portal, on a phone or in the computer room.' : 'Tests you set for your classes. Students take them in the student portal, on a phone or in the computer room.') . '</p></div><div class="phead-actions">' . $new . '</div></div>';
    if (!$all) {
        return $out . '<section class="block">' . ui_empty('No tests yet', 'Make a test, add the questions and open it when the class is ready.', 'edit-3', $new) . '</section>';
    }
    if ($on || count($all) > 5) {
        $pick = static function (string $k, string $v) use ($all): array {
            $x = array_filter(array_column($all, $v, $k), static fn($n) => trim((string) $n) !== '');
            asort($x, SORT_NATURAL);
            return $x;
        };
        $out .= '<form method="get" class="filters"><div><label for="fClass">Class</label><select class="custom-select" id="fClass" name="class">' . cbt_ui_options($pick('class_id', 'class'), $f['class_id'] ?: '', 'All classes') . '</select></div>'
            . '<div><label for="fSubject">Subject</label><select class="custom-select" id="fSubject" name="subject">' . cbt_ui_options($pick('subject', 'subject'), $f['subject'], 'All subjects') . '</select></div>'
            . ($office ? '<div><label for="fTeacher">Teacher</label><select class="custom-select" id="fTeacher" name="teacher">' . cbt_ui_options($pick('teacher_id', 'teacher'), $f['teacher_id'] ?: '', 'All teachers') . '</select></div>' : '')
            . '<div><label for="fFind">Title</label><input class="form-control" id="fFind" name="find" value="' . sp_h($f['q']) . '"></div><button class="btn btn-secondary">Show</button>'
            . ($on ? '<a class="btn btn-link" href="' . sp_h($viewer['self']) . '">Show all</a>' : '') . '</form>';
    }
    if (!$rows) {
        return $out . '<section class="block">' . ui_empty('No test matches', 'Try another class, subject or title.', 'search') . '</section>';
    }
    $groups = ['Open now' => [], 'Opens later' => [], 'Drafts' => [], 'Closed' => []];
    foreach ($rows as $t) {
        $groups[['open' => 'Open now', 'upcoming' => 'Opens later', 'draft' => 'Drafts', 'closed' => (int) $t['writing'] ? 'Open now' : 'Closed'][cbt_state($t)]][] = $t;
    }
    foreach ($groups as $name => $list) {
        if (!$list) {
            continue;
        }
        $out .= '<section class="block"><header class="block-head"><h2>' . $name . '</h2><p>' . count($list) . '</p></header><ul class="rows">';
        foreach ($list as $t) {
            $bits = array_filter([$t['subject'], $t['class'], $office ? ($t['teacher'] ?: 'No teacher') : '', $t['kind'] === 'practice' ? 'Practice' : '', cbt_ui_n((int) $t['minutes'], 'minute'), cbt_ui_n((int) $t['questions'], 'question')]);
            $more = array_filter([(int) $t['drafts'] ? (int) $t['drafts'] . ' to check' : '', (int) $t['writing'] ? (int) $t['writing'] . ' writing now' : '', (int) $t['started'] ? (int) $t['started'] . ' started' : '',
                $name === 'Opens later' ? 'opens ' . cbt_when($t['opens_at']) : '', $name === 'Open now' && $t['closes_at'] !== null && (int) $t['closes_at'] > time() ? 'closes ' . cbt_when($t['closes_at']) : '']);
            $out .= '<li class="is-link"><span class="row-ico"><i class="fe fe-' . ($t['kind'] === 'practice' ? 'repeat' : 'edit-3') . '" aria-hidden="true"></i></span><span class="row-main"><a class="stretched-link text-reset" href="' . sp_h(cbt_ui_url($viewer, ['id' => (int) $t['id']])) . '"><strong>' . sp_h($t['title']) . '</strong></a><small>'
                . sp_h(implode(' · ', $bits)) . '</small>' . ($more ? '<small>' . sp_h(implode(' · ', $more)) . '</small>' : '') . '</span>' . ((int) $t['to_mark'] ? '<span class="badge badge-warning">' . (int) $t['to_mark'] . ' to mark</span>' : cbt_ui_badge($t)) . '</li>';
        }
        $out .= '</ul></section>';
    }
    return $out;
}

/** The form for a new test, and the Settings of one that exists. */
function cbt_ui_form(PDO $pdo, array $viewer, ?array $t): string
{
    $subjects = cbt_subjects($pdo, $viewer['office'] ? null : $viewer['id']);
    $kept = cbt_ui_kept('test' . (int) ($t['id'] ?? 0));
    if ($kept) { // a box that was not ticked is not sent
        $kept += ['shuffle_questions' => 0, 'shuffle_options' => 0, 'show_answers' => 0];
    }
    $time = static fn($at): string => $at === null || $at === '' ? '' : (is_numeric($at) ? date('Y-m-d\TH:i', (int) $at) : (string) $at);
    $v = $kept + ($t ?? []) + ['title' => '', 'kind' => 'test', 'subject_id' => is_string($_GET['subject_id'] ?? null) ? (int) $_GET['subject_id'] : '', 'instructions' => '', 'minutes' => 30, 'opens_at' => null, 'closes_at' => null, 'shuffle_questions' => 1, 'shuffle_options' => 1, 'show_answers' => 1, 'ca_assessment_id' => ''];
    $out = '';
    if (!$t) {
        $out = '<div class="phead"><div><h1 class="page-title">New test</h1><p>Give the test a name and a time. On the next page you add the questions.</p></div><div class="phead-actions"><a class="btn btn-secondary" href="' . sp_h($viewer['self']) . '">Cancel</a></div></div>';
        if (!$subjects) {
            return $out . '<section class="block">' . ui_empty('No subject to set a test for', $viewer['office'] ? 'Choose which classes use the student portal, and check that they have subjects.' : 'None of your subjects are in a class that uses the student portal. Please ask the school office.', 'book') . '</section>';
        }
    }
    $names = array_map(static fn($s) => trim($s['subject']) . ' - ' . trim($s['class']), $subjects);
    if ($t && !isset($names[(int) $t['subject_id']])) {
        $names[(int) $t['subject_id']] = $t['subject'] . ' - ' . $t['class'];
    }
    if (!$t && !$viewer['office'] && count($names) === 1 && (string) $v['subject_id'] === '') {
        $v['subject_id'] = array_key_first($names); // the only subject needs no choice
    }
    $started = $t && cbt_started($pdo, (int) $t['id']);
    $ca = [];
    foreach (array_unique(array_merge(array_column($subjects, 'class_id'), $t ? [$t['class_id']] : [])) as $c) {
        foreach (asg_ca_columns($pdo, (int) $c) as $k => $col) {
            $ca[(int) $c][] = [$k, $col['name'] . ' (' . cbt_marks_text($col['marks']) . ')'];
        }
    }
    $classOf = array_map('intval', array_column($subjects, 'class_id', 'id')) + ($t ? [(int) $t['subject_id'] => (int) $t['class_id']] : []);
    $check = static fn(string $k, string $label, string $help) => '<div class="custom-control custom-checkbox mb-2"><input type="checkbox" class="custom-control-input" id="t_' . $k . '" name="' . $k . '" value="1"' . (!empty($v[$k]) ? ' checked' : '') . '><label class="custom-control-label" for="t_' . $k . '"><strong>' . $label . '</strong><span class="d-block small text-muted">' . $help . '</span></label></div>';
    $kind = static fn(string $k, string $label, string $help) => '<div class="custom-control custom-radio mb-2"><input type="radio" class="custom-control-input" id="kind_' . $k . '" name="kind" value="' . $k . '"' . ($v['kind'] === $k ? ' checked' : '') . ($started && $v['kind'] !== $k ? ' disabled' : '') . '><label class="custom-control-label" for="kind_' . $k . '"><strong>' . $label . '</strong><span class="d-block small text-muted">' . $help . '</span></label></div>';
    $out .= '<form method="post" class="block" autocomplete="off">' . sp_token() . '<input type="hidden" name="do" value="save">' . ($t ? '<input type="hidden" name="id" value="' . (int) $t['id'] . '">' : '')
        . '<div class="block-body pt-4"><div class="form-group"><label for="tTitle">Title</label><input class="form-control" id="tTitle" name="title" maxlength="200" required value="' . sp_h($v['title']) . '" placeholder="For example: Fractions, first test"></div>'
        . '<div class="form-row"><div class="form-group col-md-6"><label for="tSubject">Subject and class</label>' . ($started ? '<input type="hidden" name="subject_id" value="' . (int) $t['subject_id'] . '">' : '')
        . '<select class="custom-select" id="tSubject" name="subject_id" required' . ($started ? ' disabled' : '') . '>' . cbt_ui_options($names, $v['subject_id'], 'Choose...') . '</select></div>'
        . '<div class="form-group col-md-6"><label for="tMinutes">Minutes to write</label><input type="number" inputmode="numeric" class="form-control" id="tMinutes" name="minutes" min="1" max="300" required value="' . sp_h($v['minutes']) . '"><small class="form-text">The time starts for each student when they open the test.</small></div></div>'
        . '<fieldset class="form-group"><legend class="col-form-label pt-0">Kind</legend>' . $kind('test', 'Test', 'One try. You release the scores.') . $kind('practice', 'Practice', 'As often as a student likes. The score and the right answers show at once.') . '</fieldset>'
        . '<div class="form-group"><label for="tText">Instructions <span class="text-muted">(optional)</span></label><textarea class="form-control" id="tText" name="instructions" rows="3" maxlength="3000" placeholder="For example: Answer all questions. You may use rough paper.">' . sp_h($v['instructions']) . '</textarea></div>'
        . '<div class="form-row"><div class="form-group col-md-6"><label for="tOpens">Opens <span class="text-muted">(optional)</span></label><input type="datetime-local" class="form-control" id="tOpens" name="opens_at" value="' . sp_h($time($v['opens_at'])) . '"><small class="form-text">Empty: as soon as you press "Open the test".</small></div>'
        . '<div class="form-group col-md-6"><label for="tCloses">Closes <span class="text-muted">(optional)</span></label><input type="datetime-local" class="form-control" id="tCloses" name="closes_at" value="' . sp_h($time($v['closes_at'])) . '"><small class="form-text">All tests are handed in at this time, even for a student who started late.</small></div></div>'
        . $check('shuffle_questions', 'Mix the questions', 'Each student gets them in another order.') . $check('shuffle_options', 'Mix the options', 'Options such as "Both A and B" or "None of the above" keep their order.')
        . $check('show_answers', 'Show the right answers with the scores', 'Only after you release the scores.')
        . '<div class="form-group mt-3" id="tCaBox"><label for="tCa">Marks column <span class="text-muted">(optional)</span></label><select class="custom-select" id="tCa" name="ca_assessment_id" data-now="' . (int) $v['ca_assessment_id'] . '"><option value="">None</option></select>'
        . '<small class="form-text">After the test you can copy the scores into this C.A. column. Only empty marks are filled, and only when you press the button.</small></div>'
        . '<div class="form-actions"><button class="btn btn-primary">' . ($t ? 'Save' : 'Save and add questions') . '</button></div></div></form>';
    $GLOBALS['spScripts'] = ($GLOBALS['spScripts'] ?? '') . '<script>(function(){var ca=' . json_encode((object) $ca, JSON_HEX_TAG | JSON_HEX_AMP) . ',cls=' . json_encode((object) $classOf) . ',s=document.getElementById("tSubject"),c=document.getElementById("tCa"),b=document.getElementById("tCaBox");'
        . 'function fill(){var keep=c.value||c.dataset.now;c.length=1;(ca[cls[s.value]]||[]).forEach(function(x){var o=new Option(x[1],x[0]);o.selected=String(x[0])===String(keep);c.add(o)});c.dataset.now=""}'
        . 'function kind(){b.hidden=document.getElementById("kind_practice").checked}s.addEventListener("change",fill);document.querySelectorAll("[name=kind]").forEach(function(r){r.addEventListener("change",kind)});fill();kind()})();</script>';
    if (!$t) {
        return $out;
    }
    $id = (int) $t['id'];
    unset($names[(int) $t['subject_id']]);
    $out .= $names ? '<section class="block"><header class="block-head"><h2>Copy to another class</h2></header><div class="block-body"><p>The copy has all questions and is a draft of its own.</p>'
        . cbt_ui_button($id, 'copy', 'Copy the test', 'btn-secondary', [], '', '<div class="flex-fill"><label for="tCopy">Subject and class</label><select class="custom-select" id="tCopy" name="subject_id" required>' . cbt_ui_options($names, '', 'Choose...') . '</select></div>') . '</div></section>' : '';
    return $out . ($started ? '<p class="text-muted">Students have taken this test, so it cannot be deleted.</p>' : '<section class="block"><header class="block-head"><h2>Delete</h2></header><div class="block-body"><p>Nobody has started this test yet.</p>'
        . cbt_ui_button($id, 'delete', 'Delete the test', 'btn-outline-danger', [], 'Delete "' . $t['title'] . '" and its questions? This cannot be undone.') . '</div></section>');
}

function cbt_ui_detail(PDO $pdo, array $viewer, array $t): string
{
    $id = (int) $t['id'];
    $state = cbt_state($t);
    $questions = cbt_questions($pdo, $id, false);
    $ready = array_filter($questions, static fn($q) => (int) $q['approved']);
    $started = cbt_started($pdo, $id);
    $tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : ($state === 'draft' || isset($_GET['open']) ? 'questions' : ($state === 'closed' ? 'results' : 'students'));
    $tabs = ['questions' => 'Questions'] + ($state === 'draft' ? [] : ['students' => 'Students', 'results' => 'Results']) + ['settings' => 'Settings'];
    $tab = isset($tabs[$tab]) ? $tab : 'questions';
    $act = '';
    if ($state === 'draft') {
        $act = $ready ? cbt_ui_button($id, 'status', 'Open the test', 'btn-primary', ['to' => 'open'], $t['kind'] === 'practice' ? 'Open this practice test for ' . $t['class'] . '?'
            : 'Open "' . $t['title'] . '" for ' . $t['class'] . ($t['opens_at'] !== null && (int) $t['opens_at'] > time() ? '? Students can start ' . cbt_when($t['opens_at']) . '.' : '? Students can start at once.') . ' They get a notice on their phones.') : '';
    } elseif ($state === 'closed') {
        $act = $t['released_at'] === null ? cbt_ui_button($id, 'status', 'Open again', 'btn-secondary', ['to' => 'open'], 'Open the test again? Students who have not taken it can start.') : '';
    } else {
        $act = cbt_ui_button($id, 'status', 'Close the test', 'btn-secondary', ['to' => 'closed'], 'Close the test now? The work of everyone who is still writing is handed in as it is.') . (!$started ? cbt_ui_button($id, 'status', 'Back to draft', 'btn-secondary', ['to' => 'draft']) : '');
    }
    $out = '<div class="phead"><div><p class="mb-1 mt-0"><a href="' . sp_h($viewer['self']) . '"><i class="fe fe-arrow-left mr-1" aria-hidden="true"></i>All tests</a></p><h1 class="page-title">' . sp_h($t['title']) . '</h1><p>' . sp_h(implode(' · ', array_filter([$t['subject'], $t['class'], $viewer['office'] ? $t['teacher'] : '', $t['kind'] === 'practice' ? 'Practice' : '',
        cbt_ui_n((int) $t['minutes'], 'minute'), cbt_ui_n(count($ready), 'question') . ' (' . cbt_marks_text(array_sum(array_column($ready, 'marks'))) . ')']))) . '</p><p>' . cbt_ui_badge($t)
        . ($state === 'upcoming' ? ' <span class="text-muted">' . sp_h(date('g:ia', (int) $t['opens_at'])) . '</span>' : '') . ($state === 'open' && $t['closes_at'] !== null ? ' <span class="text-muted">Closes ' . sp_h(cbt_when($t['closes_at'])) . '</span>' : '') . '</p></div><div class="phead-actions">' . $act
        . ($ready ? '<a class="btn btn-secondary" href="' . sp_h(cbt_ui_url($viewer, ['id' => $id, 'preview' => 1])) . '">See it as a student</a>' : '') . '</div></div><nav class="nav nav-tabs mb-3 cbt-tabs" aria-label="Parts of this test">';
    foreach ($tabs as $k => $label) {
        $out .= '<a class="nav-link' . ($k === $tab ? ' active" aria-current="page' : '') . '" href="' . sp_h(cbt_ui_url($viewer, ['id' => $id, 'tab' => $k])) . '">' . $label . '</a>';
    }
    $out .= '</nav>';
    if ($tab === 'settings') {
        return $out . cbt_ui_form($pdo, $viewer, $t);
    }
    if ($tab === 'students') {
        $GLOBALS['spScripts'] = ($GLOBALS['spScripts'] ?? '') . '<script>(function(){var box=document.getElementById("live");setInterval(function(){if(document.hidden||box.querySelector("details[open]")||box.contains(document.activeElement))return;'
            . 'fetch(' . json_encode(cbt_ui_url($viewer, ['id' => $id, 'live' => 1])) . ',{headers:{"X-Requested-With":"XMLHttpRequest"},cache:"no-store"}).then(function(r){return r.ok?r.text():""}).then(function(h){if(h.indexOf("data-cbt-live")>0&&!box.querySelector("details[open]"))box.innerHTML=h}).catch(function(){})},15000)})();</script>';
        return $out . '<div id="live">' . cbt_ui_live($pdo, $viewer, $t) . '</div>';
    }
    return $out . ($tab === 'results' ? cbt_ui_results($pdo, $viewer, $t) : cbt_ui_questions($viewer, $t, $questions, $started, $viewer['office'] && !ai_ready($pdo), ai_ready($pdo)));
}

/** The right answer of a question, for the teacher. */
function cbt_ui_right(array $q): string
{
    if ($q['options']) {
        $h = '<ul class="cbt-opts">';
        foreach ($q['options'] as $i => $o) {
            $right = in_array($i, (array) $q['answer'], true);
            $h .= '<li' . ($right ? ' class="is-right"' : '') . '><span>' . chr(65 + $i) . '</span><span>' . sp_h($o) . '</span>' . ($right ? '<small><i class="fe fe-check" aria-hidden="true"></i> Right</small>' : '') . '</li>';
        }
        return $h . '</ul>';
    }
    $text = $q['type'] === 'truefalse' ? ($q['answer'] ? 'True' : 'False') : implode(' / ', array_filter((array) $q['answer'], static fn($x) => (string) $x !== ''));
    return '<p class="cbt-text mb-2"><span class="text-muted">' . ($q['type'] === 'written' ? 'You mark this answer.' . ($text !== '' ? ' Model answer:' : '') : 'Answer:') . '</span> ' . sp_h($text) . '</p>';
}

function cbt_ui_picture(array $viewer, array $q): string
{
    return $q['image'] ? '<img class="cbt-pic" loading="lazy" alt="Picture for this question" src="' . sp_h(cbt_ui_url($viewer, ['image' => (int) $q['id']])) . '">' : '';
}

function cbt_ui_questions(array $viewer, array $t, array $questions, bool $started, bool $aiHint, bool $ai): string
{
    $id = (int) $t['id'];
    $link = static fn(array $a): string => sp_h(cbt_ui_url($viewer, ['id' => $id] + $a));
    $add = $started ? '' : '<div class="btn-row mb-3"><a class="btn btn-primary" href="' . $link(['q' => 'new']) . '"><i class="fe fe-plus mr-1" aria-hidden="true"></i>Add a question</a><a class="btn btn-secondary" href="' . $link(['paste' => 1]) . '">Paste many</a>'
        . ($ai ? '<a class="btn btn-secondary" href="' . $link(['ai' => 1]) . '">Draft questions with AI</a>' : '') . '</div>';
    $hint = $aiHint && !$started ? '<p class="text-muted">AI can draft questions from a lesson note when AI drafting is switched on in Settings.</p>' : '';
    if (!$questions) {
        return $add . '<section class="block">' . ui_empty('No questions yet', 'Write them one by one, or paste a list you already have.', 'help-circle') . '</section>' . $hint;
    }
    $out = $add . ($started ? '<div class="note"><i class="fe fe-lock" aria-hidden="true"></i><p>Students have started, so the questions stay as they are. If a right answer or the marks are wrong, correct them: everybody\'s work is then marked again.</p></div>' : '');
    $show = (int) ($_GET['open'] ?? 0);
    $item = static function (array $q, string $n, bool $open) use ($viewer, $id, $link, $started): string {
        $qid = (int) $q['id'];
        $draft = !(int) $q['approved'];
        return '<details class="fold px-4 cbt-fold" id="q' . $qid . '"' . ($open ? ' open' : '') . '><summary><span class="row-main"><strong>' . $n . sp_h(mb_strimwidth(preg_replace('/\s+/u', ' ', $q['body']), 0, 110, '...')) . '</strong><small class="d-block text-muted">' . CBT_TYPES[$q['type']] . ' · ' . cbt_marks_text($q['marks']) . ($q['image'] ? ' · picture' : '') . '</small></span>'
            . ($draft ? '<span class="badge badge-warning ml-auto">Check this</span>' : '') . '</summary><div>' . (mb_strlen($q['body']) > 100 || strpos($q['body'], "\n") !== false ? '<p class="cbt-text">' . sp_h($q['body']) . '</p>' : '') . cbt_ui_picture($viewer, $q) . cbt_ui_right($q)
            . ((string) $q['explanation'] !== '' ? '<p class="cbt-text text-muted mb-2">' . sp_h($q['explanation']) . '</p>' : '') . '<div class="cbt-act">'
            . ($draft && !$started ? cbt_ui_button($id, 'q_approve', 'Approve', 'btn-primary', ['ids[]' => $qid]) : '')
            . ($draft && $started ? '' : '<a class="btn btn-secondary" href="' . $link(['q' => $qid]) . '">' . ($started ? 'Correct the answer or marks' : 'Edit') . '</a>')
            . ($started || $draft ? '' : cbt_ui_button($id, 'q_move', '<i class="fe fe-arrow-up" aria-hidden="true"></i><span class="sr-only">Move up</span>', 'btn-secondary', ['q' => $qid, 'by' => -1]) . cbt_ui_button($id, 'q_move', '<i class="fe fe-arrow-down" aria-hidden="true"></i><span class="sr-only">Move down</span>', 'btn-secondary', ['q' => $qid, 'by' => 1]))
            . ($started && !$draft ? '' : cbt_ui_button($id, 'q_delete', 'Delete', 'btn-outline-danger', ['q' => $qid], 'Delete this question?')) . '</div></div></details>';
    };
    $drafts = array_filter($questions, static fn($q) => !(int) $q['approved']);
    if ($drafts) {
        $out .= '<section class="block" id="drafts"><header class="block-head"><h2>Drafts to check</h2><p>Written by AI. It makes mistakes: check the question and the answer.</p></header>';
        foreach ($drafts as $q) {
            $out .= $item($q, '', true);
        }
        if (!$started) {
            $ids = '';
            foreach ($drafts as $q) {
                $ids .= '<input type="hidden" name="ids[]" value="' . (int) $q['id'] . '">';
            }
            $out .= '<div class="block-body pt-3 border-top">' . cbt_ui_button($id, 'q_approve', 'I have read them: approve all ' . count($drafts), 'btn-primary', [], 'Approve all ' . count($drafts) . ' drafts as they are?', $ids) . '</div>';
        }
        $out .= '</section>';
    }
    if ($ready = array_diff_key($questions, $drafts)) {
        $out .= '<section class="block"><header class="block-head"><h2>Questions</h2><p>' . count($ready) . ', together ' . cbt_marks_text(array_sum(array_column($ready, 'marks'))) . '</p></header>';
        $n = 0;
        foreach ($ready as $q) {
            $out .= $item($q, ++$n . '. ', $show === (int) $q['id']);
        }
        $out .= '</section>';
    }
    return $out . $hint;
}

/** Add, edit or (once students have started) correct one question. */
function cbt_ui_question(PDO $pdo, array $viewer, array $t): string
{
    $id = (int) $t['id'];
    $qid = (int) $_GET['q'];
    $q = $qid ? cbt_questions($pdo, $id, false)[$qid] ?? null : null;
    $started = cbt_started($pdo, $id);
    if (($qid && !$q) || (!$qid && $started)) {
        return cbt_ui_head($viewer, $t, 'Question', $qid ? 'This question was not found.' : 'Students have started this test, so no questions can be added.', 'questions');
    }
    $kept = cbt_ui_kept('question' . $id . '-' . $qid);
    $type = $started ? $q['type'] : (string) ($kept['type'] ?? $q['type'] ?? $_SESSION['cbt_last_type'] ?? 'single');
    $type = isset(CBT_TYPES[$type]) ? $type : 'single';
    $is = static fn(string $x): bool => $type === $x;
    $v = static fn(string $k, $else = '') => is_string($kept[$k] ?? null) ? $kept[$k] : $else;
    $options = $kept && !$started ? array_map(static fn($o) => is_string($o) ? $o : '', array_values((array) ($kept['options'] ?? []))) : ($q['options'] ?? []);
    $right = $kept ? array_map('intval', (array) ($kept['right'] ?? [])) : (in_array($type, ['single', 'multi'], true) ? (array) ($q['answer'] ?? []) : []);
    $tf = $kept ? $v('tf') : ($is('truefalse') && $q ? ($q['answer'] ? 'true' : 'false') : '');
    $for = static fn(string $types, string $html): string => '<div data-for="' . $types . '"' . (strpos($types, $type) === false ? ' hidden' : '') . '>' . $html . '</div>';
    $many = $is('multi') || $started; // when correcting, more than one option may be accepted
    $out = cbt_ui_head($viewer, $t, $started ? 'Correct a question' : ($q ? 'Edit question' : 'New question'), $t['title'], 'questions');
    if ($started) {
        $n = (int) cbt_rows($pdo, 'SELECT COUNT(DISTINCT student_id) AS n FROM cbt_attempts WHERE test_id = ? AND submitted_at IS NOT NULL', [$id])[0]['n'];
        $ask = $n ? 'Save this? The work of ' . cbt_ui_n($n, 'student') . ' is marked again and scores can go up or down.' : '';
        $out .= '<div class="alert alert-warning">Students have started this test. ' . ($n ? 'When you save, the work of ' . cbt_ui_n($n, 'student') . ' is marked again' . ($t['released_at'] !== null ? ', and they see the new score at once' : '') . '.' : 'Your change counts for everyone.') . ' Marks you gave by hand stay.</div>';
    }
    $out .= '<form method="post" enctype="multipart/form-data" class="block" id="qForm" autocomplete="off"' . ($started && $ask !== '' ? ' onsubmit="return confirm(' . sp_h(json_encode($ask)) . ')"' : '') . '>' . sp_token() . '<input type="hidden" name="do" value="question"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="q" value="' . $qid . '">' . ($started ? '<input type="hidden" name="correct" value="1">' : '') . '<div class="block-body pt-4">';
    if ($started) {
        $out .= '<p class="cbt-text"><strong>' . sp_h($q['body']) . '</strong></p>' . cbt_ui_picture($viewer, $q);
    } else {
        $out .= '<div class="form-group"><label for="qType">Kind of question</label><select class="custom-select" id="qType" name="type">' . cbt_ui_options(CBT_TYPES, $type, '') . '</select></div>'
            . '<div class="form-group"><label for="qBody">Question</label><textarea class="form-control" id="qBody" name="body" rows="3" maxlength="5000" required>' . sp_h($v('body', $q['body'] ?? '')) . '</textarea></div>'
            . '<div class="form-group"><label for="qImage">Picture <span class="text-muted">(optional)</span></label>' . ($q ? cbt_ui_picture($viewer, $q) : '')
            . ($q && $q['image'] ? '<div class="custom-control custom-checkbox mb-2"><input type="checkbox" class="custom-control-input" id="qNoImage" name="no_image" value="1"><label class="custom-control-label" for="qNoImage">Remove this picture</label></div>' : '')
            . '<input type="file" class="form-control-file" id="qImage" name="image" accept="image/jpeg,image/png,image/webp,image/gif"><small class="form-text">A diagram, map or photo, at most 10 MB.</small></div>';
    }
    $list = '';
    for ($i = 0; $i < ($started ? count($options) : 8); $i++) {
        $l = chr(65 + $i);
        $list .= '<div class="cbt-edit"' . (!$started && $i >= max(4, count($options)) ? ' hidden' : '') . '><label><input type="' . ($many ? 'checkbox' : 'radio') . '" name="right[]" value="' . $i . '"' . (in_array($i, $right, true) ? ' checked' : '') . ' aria-label="' . $l . ' is right"><span>' . $l . '</span></label>'
            . ($started ? '<span class="cbt-text">' . sp_h($options[$i]) . '</span>' : '<input class="form-control" name="options[]" maxlength="500" value="' . sp_h($options[$i] ?? '') . '" aria-label="Option ' . $l . '">') . '</div>';
    }
    $out .= $for('single multi', '<div class="form-group"><p class="mb-2"><strong>Options</strong> <span class="text-muted" id="qHow">' . ($started && $is('single') ? 'Tick every option you accept as right.' : 'Mark the right ' . ($is('multi') ? 'ones' : 'one') . ' on the left.') . '</span></p>' . $list
            . ($started ? '' : '<button type="button" class="btn btn-secondary btn-sm" id="qMore">Add an option</button>') . '</div>')
        . $for('truefalse', '<div class="form-group"><p class="mb-2"><strong>Right answer</strong></p><label class="cbt-pick"><input type="radio" name="tf" value="true"' . ($tf === 'true' ? ' checked' : '') . '>True</label><label class="cbt-pick"><input type="radio" name="tf" value="false"' . ($tf === 'false' ? ' checked' : '') . '>False</label></div>')
        . $for('blank', '<div class="form-group"><label for="qAccepted">Accepted answers, one on each line</label><textarea class="form-control" id="qAccepted" name="accepted" rows="3">' . sp_h($v('accepted', $is('blank') && $q ? implode("\n", (array) $q['answer']) : '')) . '</textarea><small class="form-text">Capitals, spaces and full stops do not matter. 1/2 and 0.5 count as the same number.</small></div>')
        . $for('written', '<div class="form-group"><label for="qModel">Model answer <span class="text-muted">(optional)</span></label><textarea class="form-control" id="qModel" name="model" rows="4" maxlength="3000">' . sp_h($v('model', $is('written') && $q ? (string) $q['answer'] : '')) . '</textarea><small class="form-text">You see it while marking. Students see it only together with the right answers.</small></div>')
        . '<div class="form-group"><label for="qMarks">Marks</label><input class="form-control" style="max-width:8rem" id="qMarks" name="marks" inputmode="decimal" required value="' . sp_h($v('marks', cbt_num($q['marks'] ?? 1))) . '"></div>'
        . '<div class="form-group"><label for="qWhy">Explanation <span class="text-muted">(optional)</span></label><textarea class="form-control" id="qWhy" name="explanation" rows="2" maxlength="2000">' . sp_h($v('explanation', (string) ($q['explanation'] ?? ''))) . '</textarea><small class="form-text">Shown with the right answer after the scores are released.</small></div>'
        . '<div class="form-actions">' . ($started || $q ? '' : '<button class="btn btn-secondary" name="another" value="1">Save and add another</button>') . '<button class="btn btn-primary">' . ($started ? 'Save and mark again' : ($q && !(int) $q['approved'] ? 'Save and approve' : 'Save')) . '</button></div></div></form>';
    if (!$started) {
        $GLOBALS['spScripts'] = ($GLOBALS['spScripts'] ?? '') . '<script>(function(){var f=document.getElementById("qForm"),t=document.getElementById("qType"),more=document.getElementById("qMore");'
            . 'function rows(){return [].slice.call(f.querySelectorAll(".cbt-edit"))}function kind(){f.querySelectorAll("[data-for]").forEach(function(d){d.hidden=d.dataset.for.split(" ").indexOf(t.value)<0});'
            . 'if(t.value!=="multi"&&t.value!=="single")return;var multi=t.value==="multi",all=rows().map(function(r){return r.querySelector("[name=\'right[]\']")}),on=all.filter(function(i){return i.checked}).slice(0,multi?8:1);'
            . 'all.forEach(function(i){i.checked=false;i.type=multi?"checkbox":"radio"});on.forEach(function(i){i.checked=true});'
            . 'document.getElementById("qHow").textContent="Mark the right "+(multi?"ones":"one")+" on the left."}'
            . 'function add(){var h=rows().filter(function(r){return r.hidden});if(h.length){h[0].hidden=false;h[0].querySelector(".form-control").focus()}more.hidden=h.length<2}'
            . 't.addEventListener("change",kind);more.addEventListener("click",add);more.hidden=!rows().some(function(r){return r.hidden});kind()})();</script>';
    }
    return $out;
}

function cbt_ui_paste(PDO $pdo, array $viewer, array $t): string
{
    $id = (int) $t['id'];
    $kept = $_SESSION['cbt_paste'] ?? null;
    $text = is_array($kept) && $kept[0] === $id ? (string) $kept[1] : '';
    $out = cbt_ui_head($viewer, $t, 'Paste questions', $t['title'], 'questions');
    if (cbt_started($pdo, $id)) {
        return $out . '<div class="alert alert-warning">Students have started this test, so no questions can be added.</div>';
    }
    $out .= '<form method="post" class="block" autocomplete="off">' . sp_token() . '<input type="hidden" name="do" value="paste"><input type="hidden" name="id" value="' . $id . '"><div class="block-body pt-4"><div class="form-group"><label for="pText">Your questions, for example from Word</label>'
        . '<textarea class="form-control" id="pText" name="text" rows="12" required>' . sp_h($text) . '</textarea></div><details class="fold"><summary>How to write them</summary><div class="row"><div class="col-md-6"><pre class="p-3 rounded" style="background:var(--surface-2);color:var(--text);white-space:pre-wrap">1. What is the capital of Nigeria?
A) Lagos
B) Abuja
C) Kano
D) Jos
Answer: B

2. Pick the even numbers
(a) 2 (b) 3 (c) 4
Answer: A, C
Marks: 2</pre></div><div class="col-md-6"><pre class="p-3 rounded" style="background:var(--surface-2);color:var(--text);white-space:pre-wrap">3. The sun is a star.
Answer: True

4. What is the largest ocean?
Answer: Pacific; Pacific Ocean
Explanation: It covers a third of the earth.

5. Explain how soil erosion happens.
Marks: 5</pre></div></div><p class="mb-0 text-muted">A question without options and without an answer is one you mark yourself. "Marks" and "Explanation" can be left out.</p></details>'
        . '<div class="form-actions"><button class="btn btn-primary">Check the questions</button></div></div></form>';
    if (!isset($_GET['look']) || $text === '') {
        return $out;
    }
    $parsed = cbt_parse($text);
    $good = count(array_filter($parsed, static fn($p) => $p['question']));
    $out .= '<section class="block" id="found"><header class="block-head"><h2>Found: ' . cbt_ui_n(count($parsed), 'question') . '</h2>' . ($good < count($parsed) ? '<span class="badge badge-warning">' . (count($parsed) - $good) . ' to correct</span>' : '') . '</header>';
    foreach ($parsed as $i => $p) {
        $q = $p['question'];
        $out .= '<div class="cbt-q">' . ($q ? '<p class="cbt-text mb-1"><strong>' . ($i + 1) . '. ' . sp_h($q['body']) . '</strong></p><p class="small text-muted mb-1">' . CBT_TYPES[$q['type']] . ' · ' . cbt_marks_text($q['marks']) . '</p>' . cbt_ui_right($q) . ($q['explanation'] !== '' ? '<p class="cbt-text text-muted mb-0">' . sp_h($q['explanation']) . '</p>' : '')
            : '<div class="alert alert-danger">' . sp_h($p['problem']) . '</div><p class="cbt-text mb-0">' . sp_h($p['text']) . '</p>') . '</div>';
    }
    return $out . ($good ? '<div class="block-body border-top pt-3"><p class="text-muted">' . ($good < count($parsed) ? 'Those with a problem are not added; they stay in the box above so you can correct them.' : 'Is everything as you meant it?') . '</p>'
        . cbt_ui_button($id, 'paste', 'Add ' . cbt_ui_n($good, 'question'), 'btn-primary', ['add' => 1, 'text' => $text]) . '</div>' : '') . '</section>';
}

function cbt_ui_ai_form(PDO $pdo, array $viewer, array $t): string
{
    $id = (int) $t['id'];
    $out = cbt_ui_head($viewer, $t, 'Draft questions with AI', $t['title'] . ' · ' . $t['subject'] . ', ' . $t['class'], 'questions');
    if (!ai_ready($pdo)) {
        return $out . '<div class="alert alert-warning">AI drafting is switched off.</div>';
    }
    $k = cbt_ui_kept('ai' . $id) + ['type' => 'single', 'count' => 5, 'level' => 'medium', 'note' => '', 'topic' => ''];
    $notes = array_map(static fn($n) => 'Term ' . (int) $n['term'] . ', week ' . (int) $n['week'] . ': ' . $n['topic'] . (trim((string) $n['subtopic']) !== '' ? ' (' . $n['subtopic'] . ')' : ''), cbt_ui_notes($pdo, $viewer, $t));
    return $out . '<form method="post" class="block" autocomplete="off" onsubmit="var b=this.querySelector(\'.btn-primary\');b.disabled=true;b.textContent=\'Writing the drafts, this can take a minute...\'">' . sp_token() . '<input type="hidden" name="do" value="ai"><input type="hidden" name="id" value="' . $id . '"><div class="block-body pt-4">'
        . ($notes ? '<div class="form-group"><label for="aNote">Lesson note</label><select class="custom-select" id="aNote" name="note">' . cbt_ui_options($notes, $k['note'], 'None: use the topic below') . '</select></div>' : '')
        . '<div class="form-group"><label for="aTopic">Topic' . ($notes ? ' <span class="text-muted">(optional with a lesson note)</span>' : '') . '</label><input class="form-control" id="aTopic" name="topic" maxlength="255"' . ($notes ? '' : ' required') . ' value="' . sp_h($k['topic']) . '" placeholder="For example: adding fractions with different denominators"></div>'
        . '<div class="form-row"><div class="form-group col-md-5"><label for="aType">Kind of question</label><select class="custom-select" id="aType" name="type">' . cbt_ui_options(CBT_TYPES, $k['type'], '') . '</select></div>'
        . '<div class="form-group col-6 col-md-3"><label for="aCount">How many</label><input type="number" inputmode="numeric" class="form-control" id="aCount" name="count" min="1" max="15" required value="' . sp_h($k['count']) . '"></div>'
        . '<div class="form-group col-6 col-md-4"><label for="aLevel">Level</label><select class="custom-select" id="aLevel" name="level">' . cbt_ui_options(CBT_LEVELS, $k['level'], '') . '</select></div></div>'
        . '<p class="text-muted">You get drafts marked "Check this". Students see a question only after you have approved it.</p><div class="form-actions"><button class="btn btn-primary">Draft the questions</button></div></div></form>';
}

/** The test as a student gets it. Nothing is kept. */
function cbt_ui_preview(PDO $pdo, array $viewer, array $t): string
{
    $questions = cbt_questions($pdo, (int) $t['id']);
    $layout = json_decode((string) json_encode(cbt_layout($t, $questions)), true);
    $out = cbt_ui_head($viewer, $t, $t['title'], 'This is how a student sees it. You can try it; nothing is saved.' . ((int) $t['shuffle_questions'] || (int) $t['shuffle_options'] ? ' The order is different for each student: load the page again to see another one.' : ''), 'questions');
    if (!$questions) {
        return $out . '<section class="block">' . ui_empty('No questions yet', 'Questions you have not approved are not shown to students.', 'help-circle') . '</section>';
    }
    $out .= '<section class="block"><header class="block-head"><h2>' . sp_h($t['subject']) . '</h2><p>' . cbt_ui_n((int) $t['minutes'], 'minute') . ' · ' . cbt_marks_text(array_sum(array_column($questions, 'marks'))) . '</p></header>' . ((string) $t['instructions'] !== '' ? '<div class="block-body cbt-text">' . sp_h($t['instructions']) . '</div>' : '');
    foreach (cbt_paper_questions($questions, $layout) as $q) {
        $out .= '<div class="cbt-q"><p class="cbt-text"><strong>' . $q['n'] . '. ' . sp_h($q['body']) . '</strong> <span class="text-muted">' . cbt_marks_text($q['marks']) . '</span></p>' . cbt_ui_picture($viewer, $q);
        if ($q['type'] === 'written') {
            $out .= '<textarea class="form-control" rows="5" aria-label="Answer to question ' . $q['n'] . '"></textarea>';
        } elseif ($q['type'] === 'blank') {
            $out .= '<input class="form-control" aria-label="Answer to question ' . $q['n'] . '">';
        } else {
            $out .= $q['type'] === 'multi' ? '<p class="text-muted mb-2">Choose all the right answers.</p>' : '';
            foreach ($q['type'] === 'truefalse' ? [['true', 'True'], ['false', 'False']] : $q['options'] as $i => [, $text]) {
                $out .= '<label class="cbt-pick"><input type="' . ($q['type'] === 'multi' ? 'checkbox' : 'radio') . '" name="p' . $q['id'] . '">' . ($q['type'] === 'truefalse' ? '' : '<strong>' . chr(65 + $i) . '</strong>') . '<span>' . sp_h($text) . '</span></label>';
            }
        }
        $out .= '</div>';
    }
    return $out . '</section>';
}

/** Students tab: who is writing, who is not. Loaded again every 15 seconds. */
function cbt_ui_live(PDO $pdo, array $viewer, array $t): string
{
    $id = (int) $t['id'];
    $total = count(cbt_questions($pdo, $id));
    $groups = ['Writing now' => [], 'Not started' => [], 'Handed in' => []];
    foreach (cbt_sheet($pdo, $t) as $s) {
        $groups[$s['id'] === null ? 'Not started' : ($s['submitted_at'] === null ? 'Writing now' : 'Handed in')][] = $s;
    }
    $all = array_sum(array_map('count', $groups));
    $state = cbt_state($t);
    $out = '<div class="stats" data-cbt-live="1">' . dash_kpi('Not started', (string) count($groups['Not started']), $state === 'closed' ? 'did not take the test' : 'of ' . cbt_ui_n($all, 'student'), 'clock', 'warning')
        . dash_kpi('Writing now', (string) count($groups['Writing now']), $state === 'closed' ? 'the test is closed' : ($t['closes_at'] !== null && $state === 'open' ? 'closes ' . cbt_when($t['closes_at']) : 'this list renews itself'), 'edit-3', 'info')
        . dash_kpi('Handed in', (string) count($groups['Handed in']), 'of ' . cbt_ui_n($all, 'student'), 'check-circle', 'success', '', $all ? 100 * count($groups['Handed in']) / $all : null) . '</div>';
    if (!$all) {
        return $out . '<section class="block">' . ui_empty('No students in this class', '', 'users') . '</section>';
    }
    $minutes = static fn(string $for, int $n) => '<div><label for="' . $for . '">Minutes</label><input type="number" inputmode="numeric" class="form-control" id="' . $for . '" name="minutes" min="1" max="120" value="' . $n . '" required></div>';
    foreach ($groups as $name => $list) {
        if (!$list) {
            continue;
        }
        $out .= '<section class="block"><header class="block-head"><h2>' . $name . '</h2><p>' . count($list) . '</p></header>';
        if ($name === 'Writing now') {
            $out .= '<div class="block-body">' . cbt_ui_button($id, 'time', 'Give everyone more time', 'btn-secondary', [], 'Give more time to everyone who is writing?' . ($t['closes_at'] !== null ? ' The test then also closes later.' : ''), $minutes('mAll', 5)) . '</div>';
        }
        if ($name === 'Not started') {
            $out .= '<ul class="rows">';
            foreach ($list as $s) {
                $out .= '<li><span class="row-main"><strong>' . sp_h($s['name']) . '</strong><small>' . sp_h($s['admission_no']) . '</small></span></li>';
            }
            $out .= '</ul></section>';
            continue;
        }
        foreach ($list as $s) {
            $sid = (int) $s['student_id'];
            $writing = $s['submitted_at'] === null;
            $left = (int) $s['ends_at'] - time();
            $facts = [(int) $s['answered'] . ' of ' . $total . ' answered'];
            if (!$writing) {
                $facts[] = 'handed in ' . cbt_when($s['submitted_at']) . ['time' => ' when the time was over', 'teacher' => ' when you closed the test', 'student' => ''][(string) $s['how']];
            }
            if ((int) $s['left_page']) {
                $away = true;
                $facts[] = 'was on another page or app ' . cbt_ui_n((int) $s['left_page'], 'time');
            }
            if ((int) $s['number'] > 1) {
                $facts[] = 'try ' . (int) $s['number'];
            }
            $act = '';
            if ($t['kind'] === 'test' && $t['released_at'] === null) {
                $act .= cbt_ui_button($id, 'time', $writing ? 'Give more time' : 'Let them go on writing', 'btn-secondary', ['student' => $sid], $writing ? '' : 'Give the test back to ' . $s['name'] . '? They go on with the answers they have.', $minutes('m' . $sid, 5));
                if (!$writing) {
                    $act .= (int) $s['again'] ? cbt_ui_button($id, 'again', 'Do not let them start again', 'btn-secondary', ['student' => $sid, 'on' => 0])
                        : cbt_ui_button($id, 'again', 'Let them start again', 'btn-secondary', ['student' => $sid, 'on' => 1], 'Let ' . $s['name'] . ' take the test again from the beginning? Only the new try will count once they start it.');
                }
            }
            $act .= $writing ? '' : '<a class="btn btn-secondary" href="' . sp_h(cbt_ui_url($viewer, ['id' => $id, 'attempt' => (int) $s['id']])) . '">See the answers</a>';
            $right = $writing ? ($left > 60 ? (int) ceil($left / 60) . ' min left' : ($left > 0 ? 'under 1 min left' : 'time is over')) : ((int) $s['again'] ? 'May start again' : ((int) $s['to_mark'] ? 'To mark' : 'Handed in'));
            $out .= '<details class="fold px-4 cbt-fold"><summary><span class="row-main"><strong>' . sp_h($s['name']) . '</strong><small class="d-block text-muted">' . sp_h(implode(' · ', $facts)) . '</small></span><span class="badge badge-' . ($writing ? ($left > 300 ? 'info' : 'warning') : ((int) $s['again'] ? 'info' : ((int) $s['to_mark'] ? 'warning' : 'success'))) . ' ml-auto">' . $right . '</span></summary>'
                . '<div class="cbt-act mt-0">' . ($act ?: '<span class="text-muted">Nothing to do here. Practice can be repeated at any time.</span>') . '</div></details>';
        }
        $out .= '</section>';
    }
    return $out . (empty($away) ? '' : '<p class="text-muted">A phone also leaves the test page for a call or a message, so "another page or app" does not prove anything by itself.</p>');
}

function cbt_ui_results(PDO $pdo, array $viewer, array $t): string
{
    $id = (int) $t['id'];
    $sheet = cbt_sheet($pdo, $t);
    $done = array_values(array_filter($sheet, static fn($s) => $s['id'] !== null && $s['submitted_at'] !== null));
    if (!$done) {
        return '<section class="block">' . ui_empty('No results yet', 'Scores show here as soon as a student has handed in.', 'bar-chart-2') . '</section>';
    }
    $percent = static fn($s): float => (float) $s['max_score'] > 0 ? 100 * (float) $s['score'] / (float) $s['max_score'] : 0;
    $waiting = count(array_filter($done, static fn($s) => (int) $s['to_mark'] > 0));
    $marked = array_filter($done, static fn($s) => !(int) $s['to_mark']);
    $avg = $marked ? array_sum(array_map($percent, $marked)) / count($marked) : null;
    $writing = count(array_filter($sheet, static fn($s) => $s['id'] !== null && $s['submitted_at'] === null));
    $out = '<div class="stats">' . dash_kpi('Handed in', (string) count($done), 'of ' . cbt_ui_n(count($sheet), 'student'), 'check-circle', 'success') . dash_kpi('Average', $avg === null ? '-' : round($avg) . '%', $avg === null ? 'nothing marked yet' : ($waiting ? 'from ' . cbt_ui_n(count($marked), 'fully marked paper') . ", $waiting still to mark. Highest " : 'highest ') . round(max(array_map($percent, $marked))) . '%, lowest ' . round(min(array_map($percent, $marked))) . '%', 'bar-chart-2', 'info')
        . dash_kpi('To mark', (string) $waiting, $waiting ? ($waiting === 1 ? 'written answer is waiting' : 'written answers are waiting') : 'everything is marked', 'edit-3', $waiting ? 'warning' : 'success') . '</div>';
    $act = '';
    $say = '';
    if ($t['kind'] === 'test') {
        if ($t['released_at'] !== null) {
            $say = 'Students and their parents have been able to see the scores since ' . date('j M, g:ia', strtotime($t['released_at'])) . ((int) $t['show_answers'] ? ', with the right answers.' : '.');
            $act = cbt_ui_button($id, 'release', 'Hide the scores again', 'btn-secondary', ['on' => 0], 'Hide the scores from the students and their parents again?' . ((int) $t['show_answers'] ? ' Some may have seen the right answers already.' : ''));
        } elseif (cbt_state($t) !== 'closed' || $writing) {
            $say = 'Students do not see scores yet. You can release them when the test is closed and everyone has handed in.';
        } elseif ($waiting) {
            $say = 'Mark the written answers, then you can release the scores.';
        } else {
            $say = 'Students do not see their scores yet.';
            $act = cbt_ui_button($id, 'release', 'Release scores to students', 'btn-primary', ['on' => 1], 'Show every student their own score' . ((int) $t['show_answers'] ? ' and the right answers' : '') . '? Parents see the score of their own child too. They all get a notice without the score.');
        }
    } else {
        $say = 'Practice: students see their score at once. This list shows the latest try of each.';
    }
    $out .= '<section class="block"><div class="block-body pt-3 d-flex flex-wrap align-items-center" style="gap:.75rem"><p class="mb-0 mr-auto">' . sp_h($say) . '</p>' . $act . '<a class="btn btn-secondary" href="' . sp_h(cbt_ui_url($viewer, ['id' => $id, 'export' => 1])) . '">Download for Excel</a></div></section>';
    $out .= '<section class="block"><header class="block-head"><h2>Scores</h2></header><ul class="rows">';
    usort($done, static fn($a, $b) => [(int) $b['to_mark'] > 0, $a['name']] <=> [(int) $a['to_mark'] > 0, $b['name']]);
    foreach ($done as $s) {
        $out .= '<li class="is-link"><span class="row-main"><a class="stretched-link text-reset" href="' . sp_h(cbt_ui_url($viewer, ['id' => $id, 'attempt' => (int) $s['id']])) . '"><strong>' . sp_h($s['name']) . '</strong></a><small>' . sp_h($s['admission_no']) . ((int) $s['number'] > 1 ? ' · try ' . (int) $s['number'] : '') . (!(int) $s['in_class'] ? ' · no longer in this class' : '') . '</small></span>'
            . ((int) $s['to_mark'] ? '<span class="badge badge-warning">' . (int) $s['to_mark'] . ' to mark</span>' : '') . '<span class="row-end"><strong>' . cbt_num($s['score']) . '</strong> / ' . cbt_num($s['max_score']) . '<br>' . round($percent($s)) . '%</span></li>';
    }
    $out .= '</ul></section>' . cbt_ui_ca($pdo, $viewer, $t);
    $out .= '<section class="block"><header class="block-head"><h2>How each question went</h2><p>Students who got it fully right</p></header>';
    foreach (cbt_analysis($pdo, $t) as $i => $q) {
        $out .= '<div class="cbt-q"><div class="d-flex" style="gap:1rem"><span class="flex-fill" style="min-width:0;overflow-wrap:anywhere">' . ($i + 1) . '. ' . sp_h(mb_strimwidth(preg_replace('/\s+/u', ' ', $q['body']), 0, 140, '...')) . '</span><strong class="tnum">' . ($q['percent'] === null ? '-' : $q['percent'] . '%') . '</strong></div>'
            . ($q['percent'] === null ? '<small class="text-muted">Not marked yet</small>' : '<div class="meter my-2"><span style="width:' . $q['percent'] . '%"></span></div><small class="text-muted">' . $q['right'] . ' of ' . $q['of'] . ($q['wrong'] ? ' · wrong answer chosen most: ' . sp_h($q['wrong'][0]) . ' (' . $q['wrong'][1] . ')' : '') . '</small>') . '</div>';
    }
    return $out . '</section>';
}

function cbt_ui_ca(PDO $pdo, array $viewer, array $t): string
{
    $ca = cbt_ca($pdo, $t);
    if (!$ca) {
        return '';
    }
    $away = count(array_filter($ca['rows'], static fn($r) => $r['absent']));
    $empty = array_filter($ca['rows'], static fn($r) => $r['current'] === null && !$r['absent']);
    $other = array_filter($ca['rows'], static fn($r) => $r['current'] !== null && abs($r['current'] - $r['scaled']) >= 0.005);
    $same = count($ca['rows']) - count($empty) - count($other) - $away;
    $out = '<section class="block"><header class="block-head"><h2>Copy to marks</h2><p>' . sp_h($ca['column'] . ', ' . cbt_marks_text($ca['max']) . ' · ' . $t['session'] . ', term ' . (int) $t['term']) . '</p></header><div class="block-body"><p>'
        . ($empty ? cbt_ui_n(count($empty), 'mark is', 'marks are') . ' still empty and can be filled with the score, scaled to ' . cbt_num($ca['max']) . '.' : 'No empty marks are left to fill.') . ($same ? ' ' . cbt_ui_n($same, 'mark is', 'marks are') . ' already the same.' : '')
        . ($away ? ' ' . cbt_ui_n($away, 'student has', 'students have') . ' ABS (absent) on the marks page and stay' . ($away === 1 ? 's' : '') . ' so.' : '')
        . ($ca['waiting'] ? ' ' . cbt_ui_n($ca['waiting'], 'student is', 'students are') . ' left out until their work is handed in and marked.' : '') . '</p>'
        . ($empty && ($closed = asg_ca_closed($pdo, $t)) ? result_lock_note($closed) : ($empty ? cbt_ui_button((int) $t['id'], 'ca_copy', 'Fill ' . cbt_ui_n(count($empty), 'empty mark'), 'btn-primary', [], 'Write ' . cbt_ui_n(count($empty), 'mark') . ' into ' . $ca['column'] . '? Marks that are there already stay as they are. ' . asg_ca_past($pdo, $t)) : ''));
    if ($other) {
        $out .= '<p class="mt-3 mb-1"><strong>These have another mark already. It stays as it is.</strong></p></div><ul class="rows">';
        foreach ($other as $r) {
            $out .= '<li><span class="row-main"><strong>' . sp_h($r['name']) . '</strong><small>This test: ' . cbt_num($r['score']) . ' of ' . cbt_num($r['max']) . ', that is ' . cbt_num($r['scaled']) . '</small></span><span class="row-end">Mark now<br><strong>' . cbt_num($r['current']) . '</strong></span></li>';
        }
        return $out . '</ul></section>';
    }
    return $out . '</div></section>';
}

/** One student's work: read it, mark the written answers, change a mark. */
function cbt_ui_marking(PDO $pdo, array $viewer, array $t): string
{
    $id = (int) $t['id'];
    $a = cbt_rows($pdo, "SELECT a.*, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name FROM cbt_attempts a JOIN students s ON s.id = a.student_id WHERE a.id = ? AND a.test_id = ?", [(int) $_GET['attempt'], $id])[0] ?? null;
    if (!$a || $a['submitted_at'] === null) {
        return cbt_ui_head($viewer, $t, $a ? $a['name'] : 'Answers', $a ? 'This student is still writing. You can mark the work when it is handed in.' : 'This work was not found.', 'results');
    }
    $tries = cbt_rows($pdo, 'SELECT id, number, score, max_score, submitted_at FROM cbt_attempts WHERE test_id = ? AND student_id = ? ORDER BY number', [$id, (int) $a['student_id']]);
    $latest = end($tries);
    $queue = array_values(array_filter(cbt_sheet($pdo, $t), static fn($s) => $s['id'] !== null && $s['submitted_at'] !== null && (int) $s['to_mark'] > 0 && (int) $s['id'] !== (int) $a['id']));
    $score = cbt_num($a['score']) . ' of ' . cbt_num($a['max_score']) . ((int) $a['to_mark'] ? ' so far, ' . (int) $a['to_mark'] . ' to mark' : '');
    $out = cbt_ui_head($viewer, $t, $a['name'], $t['title'] . ' · ' . $score . ' · took ' . cbt_ui_n(max(1, (int) round(((int) $a['submitted_at'] - (int) $a['started_at']) / 60)), 'minute') . ($a['checked_by'] !== null ? ' · marked by ' . $a['checked_by'] : ''), 'results');
    if (count($tries) > 1) {
        $out .= '<div class="chips">';
        foreach ($tries as $x) {
            $out .= $x['submitted_at'] === null ? '<span class="chip">Try ' . (int) $x['number'] . ': writing</span>' : '<a class="chip' . ($x['id'] === $a['id'] ? ' active' : '') . '" href="' . sp_h(cbt_ui_url($viewer, ['id' => $id, 'attempt' => (int) $x['id']])) . '">Try ' . (int) $x['number'] . ': ' . cbt_num($x['score']) . '</a>';
        }
        $out .= '</div>' . ($latest['id'] !== $a['id'] ? '<p class="text-muted">The latest try is the one that counts.</p>' : '');
    }
    $out .= '<form method="post" class="block" autocomplete="off">' . sp_token() . '<input type="hidden" name="do" value="mark"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="attempt" value="' . (int) $a['id'] . '"><input type="hidden" name="seen" value="' . (int) $a['submitted_at'] . '">';
    $kept = cbt_ui_kept('mark' . (int) $a['id']);
    $kept = (string) ($kept['seen'] ?? '') === (string) $a['submitted_at'] ? $kept : []; // the student has written since: read again
    foreach (cbt_review_rows($pdo, $a) as $q) {
        $qid = $q['id'];
        $wait = $q['got'] === null;
        $was = $wait ? '' : cbt_num($q['got']);
        $out .= '<div class="cbt-q"' . ($wait ? ' style="box-shadow:inset 3px 0 0 var(--warn)"' : '') . '><p class="cbt-text mb-2"><strong>' . $q['n'] . '. ' . sp_h($q['body']) . '</strong></p>' . cbt_ui_picture($viewer, $q);
        if ($q['options']) {
            $out .= '<ul class="cbt-opts">';
            foreach ($q['options'] as $o) {
                $out .= '<li' . ($o['right'] ? ' class="is-right"' : ($o['chosen'] ? ' class="is-wrong"' : '')) . '><span>' . sp_h($o['text']) . '</span>' . ($o['chosen'] || $o['right'] ? '<small>' . ($o['chosen'] ? 'Chosen' : 'Right answer') . '</small>' : '') . '</li>';
            }
            $out .= '</ul>';
        }
        if ($q['own'] === null) {
            $out .= '<p class="text-muted">No answer.</p>';
        } elseif (!$q['options']) {
            $out .= '<div class="cbt-text p-3 mb-2 rounded" style="background:var(--surface-2)">' . sp_h($q['own']) . '</div>';
        }
        if (!$q['options'] && $q['right']) {
            $out .= '<p class="cbt-text text-muted mb-2">' . ($q['type'] === 'written' ? 'Model answer: ' : 'Right answer: ') . sp_h(implode(' / ', $q['right'])) . '</p>';
        }
        $typed = is_string($kept['m'][$qid] ?? null) ? $kept['m'][$qid] : $was;
        $said = is_string($kept['c'][$qid] ?? null) ? $kept['c'][$qid] : $q['comment'];
        $fold = $typed === $was && $said === $q['comment'] && $q['type'] !== 'written' && !$q['by_teacher'] && $q['comment'] === '';
        $out .= $fold ? '<details class="fold border-0 pb-0"><summary>' . $was . ' of ' . cbt_marks_text($q['marks']) . '<span class="text-muted ml-auto">Change</span></summary>' : '';
        $out .= '<div class="cbt-mark"><div><label for="m' . $qid . '">Marks <span class="text-muted">/ ' . cbt_num($q['marks']) . '</span></label><input class="form-control" id="m' . $qid . '" name="m[' . $qid . ']" inputmode="decimal" oninvalid="var d=this.closest(\'details\');if(d)d.open=true" oninput="var v=this.value.trim().replace(\',\',\'.\');this.setCustomValidity(v===\'\'||/^\d*\.?\d*$/.test(v)&&v<=' . cbt_num($q['marks']) . '?\'\':\'Type a mark from 0 to ' . cbt_num($q['marks']) . '.\')" value="' . sp_h($typed) . '"' . ($wait ? ' placeholder="?"' : '') . '><input type="hidden" name="was[' . $qid . ']" value="' . $was . '">' . ($q['by_teacher'] ? '<small class="form-text">Given by hand</small>' : '') . '</div>'
            . '<div><label for="c' . $qid . '">Comment <span class="text-muted">(optional)</span></label><input class="form-control" id="c' . $qid . '" name="c[' . $qid . ']" maxlength="500" value="' . sp_h($said) . '"></div></div>' . ($fold ? '</details>' : '') . '</div>';
    }
    return $out . '<div class="block-body border-top pt-3"><p class="text-muted">The computer marked all but the written answers. Type another mark to change one; clear it to go back.</p><div class="form-actions mt-0 border-0 pt-0"><button class="btn btn-secondary">Save</button><button class="btn btn-primary" name="next" value="' . (int) ($queue[0]['id'] ?? 0) . '">'
        . ($queue ? 'Save, next student to mark' : 'Save and go to the results') . '</button></div></div></form>';
}

function cbt_ui_export(PDO $pdo, array $t): void
{
    $questions = cbt_questions($pdo, (int) $t['id']);
    $head = ['Name', 'Admission number', 'State', 'Score', 'Out of', 'Percent', 'Try', 'Minutes used', 'Handed in'];
    foreach (array_keys($questions) as $i => $q) {
        $head[] = 'Question ' . ($i + 1) . ' (' . cbt_num($questions[$q]['marks']) . ')';
    }
    $rows = [];
    foreach (cbt_sheet($pdo, $t) as $s) {
        $done = $s['id'] !== null && $s['submitted_at'] !== null;
        $row = [$s['name'], $s['admission_no'], $done ? ((int) $s['to_mark'] ? 'To mark' : 'Marked') : ($s['id'] !== null ? 'Writing' : 'Not taken')];
        array_push($row, ...($done ? [sheet_number($s['score'], true), sheet_number($s['max_score'], true), (float) $s['max_score'] > 0 ? (int) round(100 * (float) $s['score'] / (float) $s['max_score']) : '', (int) $s['number'], (int) round(((int) $s['submitted_at'] - (int) $s['started_at']) / 60), sheet_time(date('Y-m-d H:i', (int) $s['submitted_at']))] : ['', '', '', '', '', '']));
        $got = $done ? array_column(cbt_rows($pdo, 'SELECT question_id, marks FROM cbt_answers WHERE attempt_id = ?', [(int) $s['id']]), 'marks', 'question_id') : [];
        foreach (array_keys($questions) as $q) {
            $row[] = !$done ? '' : (array_key_exists($q, $got) ? ($got[$q] === null ? '' : sheet_number(min((float) $questions[$q]['marks'], (float) $got[$q]), true)) : 0);
        }
        $rows[] = $row;
    }
    sheet_excel($t['title'] . ' ' . $t['class'] . '.xlsx', $head, $rows);
}

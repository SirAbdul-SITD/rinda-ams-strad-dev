<?php
/**
 * Exam practice for JSS and SS students (Primary 5 and 6: entrance-practice.php, with the same rounds), and the page on which questions are answered one at a time.
 *
 * QUESTIONS are files in includes/data/practice/*.json:
 *   {subject, level: primary|jss|ss, exams: [Common Entrance | BECE | WAEC | NECO | JAMB], questions: [{id, topic, difficulty (easy | medium | hard, not in every file), q, options: [2 to 8 texts], answer: number of the option from 0, why}]}
 * A file or question that is not right is left out, so a mistake in one never stops the rest.
 *
 * ROUNDS are rows of practice_rounds. questions is JSON: [[file, question id, [option numbers in the order shown]], ...]; answers is JSON: {place from 1: option number}.
 * The browser gets the questions without the right answers; marking is done here, and the answers are shown when the round is finished.
 * A timed round has ends_at; when that is over it is finished the next time anybody looks, as in includes/cbt.php.
 *
 * quiz_page() is the page itself. The online tests (student/dashboard/test.php) and the practice rounds both use it, with student/js/student-test.js.
 */
declare(strict_types=1);

require_once __DIR__ . '/cbt.php';

const PR_EXAMS = ['primary' => ['Common Entrance'], 'jss' => ['BECE'], 'ss' => ['WAEC', 'NECO', 'JAMB']];
const PR_COUNTS = [10, 20, 40];
const PR_HARD = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'];

/** jss, ss, or '' for a class that has no exam practice. */
function pr_level(array $student): string
{
    $n = (int) sp_level((string) ($student['class'] ?? ''));
    return $n >= 10 ? 'ss' : ($n >= 7 ? 'jss' : '');
}

/** All question files that can be read: [file name => ['subject', 'level', 'exams', 'questions' => [id => row], 'topics' => [topic => how many],
 *  'hard' => [topic => [easy | medium | hard => how many]], empty when a question of the file has no difficulty]]. */
function pr_banks(): array
{
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $out = [];
    foreach (glob(__DIR__ . '/data/practice/*.json') ?: [] as $path) {
        $key = basename($path, '.json');
        $d = json_decode((string) file_get_contents($path), true);
        $level = is_array($d) ? ($d['level'] ?? '') : '';
        $exams = isset(PR_EXAMS[$level]) ? array_values(array_intersect(PR_EXAMS[$level], (array) ($d['exams'] ?? []))) : [];
        $subject = is_string($d['subject'] ?? null) ? trim($d['subject']) : '';
        if (!preg_match('/^[a-z0-9-]{1,40}$/', $key) || !$exams || $subject === '' || mb_strlen($subject) > 60 || !is_array($d['questions'] ?? null)) {
            error_log("practice questions: $key.json cannot be used");
            continue;
        }
        $questions = $topics = $hard = [];
        foreach ($d['questions'] as $q) {
            $id = is_array($q) && is_string($q['id'] ?? null) ? $q['id'] : '';
            $topic = is_string($q['topic'] ?? null) ? trim($q['topic']) : '';
            $options = is_array($q['options'] ?? null) ? array_values($q['options']) : [];
            $texts = array_filter($options, static fn($o) => is_string($o) && trim($o) !== '');
            if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id) || isset($questions[$id]) || $topic === '' || mb_strlen($topic) > 120 || !is_string($q['q'] ?? null) || trim($q['q']) === ''
                || count($texts) !== count($options) || count($options) < 2 || count($options) > 8 || count(array_unique($options)) !== count($options)
                || !is_int($q['answer'] ?? null) || !isset($options[$q['answer']])) {
                error_log("practice questions: a question of $key.json is left out ($id)");
                continue;
            }
            $questions[$id] = ['topic' => $topic, 'q' => trim($q['q']), 'options' => $options, 'answer' => $q['answer'], 'why' => is_string($q['why'] ?? null) ? trim($q['why']) : ''];
            $topics[$topic] = ($topics[$topic] ?? 0) + 1;
            $h = ($q['difficulty'] ?? '') === 'middle' ? 'medium' : (is_string($q['difficulty'] ?? null) ? $q['difficulty'] : '');
            $questions[$id]['hard'] = isset(PR_HARD[$h]) ? $h : '';
            $hard[$topic][$questions[$id]['hard']] = ($hard[$topic][$questions[$id]['hard']] ?? 0) + 1;
        }
        if ($questions) {
            $out[$key] = ['subject' => $subject, 'level' => $level, 'exams' => $exams, 'questions' => $questions, 'topics' => $topics,
                'hard' => array_filter($hard, static fn($h) => isset($h[''])) ? [] : $hard];
        }
    }
    uasort($out, static fn($a, $b) => strcasecmp($a['subject'], $b['subject']));
    return $out;
}

/** The files for this student's level. */
function pr_banks_for(array $student): array
{
    $level = pr_level($student);
    return array_filter(pr_banks(), static fn($b) => $b['level'] === $level);
}

/** Starts a round and gives its id. $topic '' = all topics; $hard '' = easy, medium and hard mixed. A round that was still open is ended first. */
function pr_start(PDO $pdo, array $student, string $exam, string $file, string $topic, int $count, bool $timed, string $hard = ''): int
{
    $bank = pr_banks_for($student)[$file] ?? null;
    if (!$bank || !in_array($exam, $bank['exams'], true)) {
        throw new CbtError('Choose a subject.');
    }
    $ids = array_keys(array_filter($bank['questions'], static fn($q) => $topic === '' || $q['topic'] === $topic));
    if (!$ids) {
        throw new CbtError('Choose a topic from the list.');
    }
    if ($hard !== '' && $bank['hard']) {
        $ids = array_values(array_filter($ids, static fn($id) => $bank['questions'][$id]['hard'] === $hard));
        if (!$ids) {
            throw new CbtError('There are no ' . (isset(PR_HARD[$hard]) ? $hard : 'such') . ' questions on this topic. Choose another one.');
        }
    }
    if (!in_array($count, PR_COUNTS, true)) {
        throw new CbtError('Choose how many questions you want.');
    }
    $me = (int) $student['id'];
    if ($open = pr_open($pdo, $student)) {
        pr_finish($pdo, $open);
    }
    // Questions not seen for the longest time come first; those never seen before all others.
    $seen = [];
    foreach (cbt_rows($pdo, 'SELECT questions FROM practice_rounds WHERE student_id = ? AND subject = ? ORDER BY id DESC LIMIT 40', [$me, $bank['subject']]) as $n => $r) {
        foreach (pr_items($r) as [$f, $id]) {
            if ($f === $file) {
                $seen[$id] = $seen[$id] ?? $n;
            }
        }
    }
    shuffle($ids);
    usort($ids, static fn($a, $b) => ($seen[$b] ?? 999) <=> ($seen[$a] ?? 999)); // sorting keeps the shuffled order of equals
    $ids = array_slice($ids, 0, $count);
    shuffle($ids);
    $items = [];
    foreach ($ids as $id) {
        $order = array_keys($bank['questions'][$id]['options']);
        if (!cbt_fixed_options($bank['questions'][$id]['options'])) {
            shuffle($order);
        }
        $items[] = [$file, $id, $order];
    }
    $now = time();
    $pdo->prepare('INSERT INTO practice_rounds (student_id, exam, subject, topic, questions, answers, total, started_at, ends_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$me, $exam, $bank['subject'], $topic !== '' ? $topic : null, json_encode($items), '{}', count($items), $now, $timed ? $now + 60 * count($items) : null]);
    return (int) $pdo->lastInsertId();
}

/** [[file, question id, order of the options], ...] */
function pr_items(array $round): array
{
    return array_filter((array) json_decode((string) $round['questions'], true), static fn($i) => is_array($i) && is_string($i[0] ?? null) && is_string($i[1] ?? null) && is_array($i[2] ?? null));
}

/** easy, medium or hard when all questions of the round are; '' when they are mixed or the file does not say. */
function pr_hardness(array $round): string
{
    $all = [];
    foreach (pr_items($round) as [$file, $qid]) {
        $all[pr_banks()[$file]['questions'][$qid]['hard'] ?? ''] = true;
    }
    return count($all) === 1 ? (string) array_key_first($all) : '';
}

/** [place from 1 => option number] */
function pr_answers(array $round): array
{
    return array_filter((array) json_decode((string) $round['answers'], true), 'is_int');
}

/** Own round, or null. One whose time is over is finished first; when nothing at all was answered it is not kept. */
function pr_round(PDO $pdo, array $student, int $id): ?array
{
    $r = cbt_rows($pdo, 'SELECT * FROM practice_rounds WHERE id = ? AND student_id = ?', [$id, (int) $student['id']])[0] ?? null;
    return $r && $r['finished_at'] === null && $r['ends_at'] !== null && (int) $r['ends_at'] + CBT_GRACE < time() ? pr_finish($pdo, $r) : $r;
}

/** The round this student is in the middle of, or null. */
function pr_open(PDO $pdo, array $student): ?array
{
    $id = cbt_rows($pdo, 'SELECT id FROM practice_rounds WHERE student_id = ? AND finished_at IS NULL ORDER BY id DESC LIMIT 1', [(int) $student['id']])[0]['id'] ?? 0;
    $r = $id ? pr_round($pdo, $student, (int) $id) : null;
    return $r && $r['finished_at'] === null ? $r : null;
}

/** Saves [place => option number as text, or null]. Returns the places that were refused. */
function pr_save(PDO $pdo, array $round, array $answers, string $page = '', int $n = 0): array
{
    return cbt_tx($pdo, static function () use ($pdo, $round, $answers, $page, $n) {
        $r = cbt_rows($pdo, 'SELECT * FROM practice_rounds WHERE id = ? FOR UPDATE', [(int) $round['id']])[0] ?? null;
        if (!$r || $r['finished_at'] !== null || ($r['ends_at'] !== null && (int) $r['ends_at'] + CBT_GRACE < time())) {
            throw new CbtError('This round is over.', 409);
        }
        $items = pr_items($r);
        $have = pr_answers($r);
        $sent = (array) (json_decode((string) $r['answers'], true)['sent'] ?? []); // as in cbt_save_answers()
        if ($page !== '' && $answers) {
            if ($n <= (int) ($sent[$page] ?? 0)) {
                return [];
            }
            unset($sent[$page]);
            $sent = array_slice($sent, -4, null, true) + [$page => $n];
        }
        $refused = [];
        foreach ($answers as $place => $v) {
            $order = $items[(int) $place - 1][2] ?? [];
            if ($v === null || $v === '') {
                unset($have[$place]);
            } elseif (is_string($v) && ctype_digit($v) && in_array((int) $v, $order, true)) {
                $have[$place] = (int) $v;
            } else {
                $refused[] = $place;
            }
        }
        $pdo->prepare('UPDATE practice_rounds SET answers = ? WHERE id = ?')->execute([json_encode((object) ($have + ($sent ? ['sent' => $sent] : []))), (int) $r['id']]);
        return $refused;
    });
}

/** Marks and closes a round. Safe to call twice. Null: nothing was answered, so the round is not kept. */
function pr_finish(PDO $pdo, array $round): ?array
{
    return cbt_tx($pdo, static function () use ($pdo, $round) {
        $id = (int) $round['id'];
        $r = cbt_rows($pdo, 'SELECT * FROM practice_rounds WHERE id = ? FOR UPDATE', [$id])[0] ?? null;
        if (!$r || $r['finished_at'] !== null) {
            return $r;
        }
        $answers = pr_answers($r);
        if (!$answers) {
            $pdo->prepare('DELETE FROM practice_rounds WHERE id = ? AND finished_at IS NULL')->execute([$id]);
            return null;
        }
        $score = 0;
        foreach (pr_items($r) as $i => [$file, $qid]) {
            $q = pr_banks()[$file]['questions'][$qid] ?? null;
            $score += $q && isset($answers[$i + 1]) && $answers[$i + 1] === $q['answer'] ? 1 : 0;
        }
        $r['score'] = $score;
        $r['finished_at'] = $r['ends_at'] !== null ? min(time(), (int) $r['ends_at']) : time();
        $pdo->prepare('UPDATE practice_rounds SET score = ?, finished_at = ? WHERE id = ?')->execute([$score, $r['finished_at'], $id]);
        return $r;
    });
}

/** The questions as the browser may have them, in the shape of cbt_paper(). */
function pr_paper(array $round): array
{
    $answers = pr_answers($round);
    $out = [];
    foreach (pr_items($round) as $i => [$file, $qid, $order]) {
        if (!($q = pr_banks()[$file]['questions'][$qid] ?? null)) {
            continue;
        }
        $n = $i + 1;
        $options = [];
        foreach ($order as $k) {
            if (isset($q['options'][$k])) {
                $options[] = [(string) $k, $q['options'][$k]];
            }
        }
        $out[] = ['id' => $n, 'n' => count($out) + 1, 'type' => 'single', 'body' => $q['q'], 'marks' => null, 'image' => false, 'options' => $options, 'value' => isset($answers[$n]) ? (string) $answers[$n] : null];
    }
    return $out;
}

/** The questions of a finished round with own and right answers, in the shape of cbt_review(), and 'topic'. */
function pr_review(array $round): array
{
    $answers = pr_answers($round);
    $out = [];
    foreach ($round['finished_at'] !== null ? pr_items($round) : [] as $i => [$file, $qid, $order]) {
        if (!($q = pr_banks()[$file]['questions'][$qid] ?? null)) {
            continue; // taken out of the file since
        }
        $own = $answers[$i + 1] ?? null;
        $row = ['id' => $i + 1, 'n' => $i + 1, 'type' => 'single', 'body' => $q['q'], 'image' => false, 'marks' => 1.0, 'got' => $own === $q['answer'] ? 1.0 : 0.0, 'comment' => '',
            'explanation' => $q['why'], 'options' => [], 'own' => $own !== null ? ($q['options'][$own] ?? '') : null, 'right' => [$q['options'][$q['answer']]], 'topic' => $q['topic']];
        foreach ($order as $k) {
            if (isset($q['options'][$k])) {
                $row['options'][] = ['text' => $q['options'][$k], 'chosen' => $k === $own, 'right' => $k === $q['answer']];
            }
        }
        $out[] = $row;
    }
    return $out;
}

/** Right and asked for each topic, weakest first: [topic => ['file', 'subject', 'right', 'of', 'percent']]. */
function pr_topics(array $rounds): array
{
    $out = [];
    foreach ($rounds as $r) {
        $answers = pr_answers($r);
        foreach (pr_items($r) as $i => [$file, $qid]) {
            $bank = pr_banks()[$file] ?? null;
            if (!($q = $bank['questions'][$qid] ?? null)) {
                continue;
            }
            $t = &$out[$file . '/' . $q['topic']];
            $t = $t ?? ['file' => $file, 'subject' => $bank['subject'], 'topic' => $q['topic'], 'exam' => $r['exam'], 'right' => 0, 'of' => 0];
            $t['of']++;
            $t['right'] += ($answers[$i + 1] ?? null) === $q['answer'] ? 1 : 0;
            unset($t);
        }
    }
    foreach ($out as &$t) {
        $t['percent'] = (int) round(100 * $t['right'] / $t['of']);
    }
    unset($t);
    uasort($out, static fn($a, $b) => [$a['percent'], $b['of'], $a['topic']] <=> [$b['percent'], $a['of'], $b['topic']]);
    return $out;
}

/** Finished rounds, newest first. */
function pr_history(PDO $pdo, array $student, int $limit = 200): array
{
    return cbt_rows($pdo, 'SELECT * FROM practice_rounds WHERE student_id = ? AND finished_at IS NOT NULL ORDER BY finished_at DESC, id DESC LIMIT ' . max(1, $limit), [(int) $student['id']]);
}

function pr_percent(array $round): int
{
    return (int) $round['total'] > 0 ? (int) round(100 * (int) $round['score'] / (int) $round['total']) : 0;
}

// ---------- Shared by the tests and the practice rounds ----------

/** 5 -> "5 minutes", 90 -> "1 hour 30 minutes" */
function quiz_minutes(int $m): string
{
    $h = intdiv($m, 60);
    $m %= 60;
    return trim(($h ? $h . ($h === 1 ? ' hour ' : ' hours ') : '') . ($m || !$h ? $m . ($m === 1 ? ' minute' : ' minutes') : ''));
}

/** Tells the page's script how it went, as JSON, and ends the request. */
function quiz_answer(array $d, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * What the script sends: [action (save | time | submit), answers]. Ends the request when the form token is not right. That answer carries the
 * right token: after signing in again in another tab the open page can go on, and other websites cannot read the answer.
 */
function quiz_request(): array
{
    if (!csrf_ok()) {
        quiz_answer(['ok' => false, 'message' => 'Please try again.', 'token' => (string) ($_SESSION['csrf_token'] ?? '')], 419);
    }
    session_write_close(); // the next request need not wait for this one
    $do = is_string($_POST['do'] ?? null) ? $_POST['do'] : '';
    $a = is_string($_POST['answers'] ?? null) ? json_decode($_POST['answers'], true) : null;
    return [in_array($do, ['time', 'submit'], true) ? $do : 'save', is_array($a) ? array_slice($a, 0, CBT_MAX_QUESTIONS, true) : []];
}

/** Questions with own and right answers. $marks: show "2 of 5 marks" (tests) or only right and wrong (practice). */
function quiz_review_html(array $rows, bool $marks): string
{
    $out = '';
    foreach ($rows as $r) {
        $full = $r['got'] !== null && $r['got'] >= $r['marks'];
        [$tone, $icon, $text] = $r['own'] === null ? ['secondary', 'minus', 'Not answered'] : ($r['got'] === null ? ['info', 'clock', 'Not marked yet']
            : ($full ? ['success', 'check', 'Right'] : ($r['got'] > 0 ? ['warning', 'check', 'Partly right'] : ['danger', 'x', $r['type'] === 'written' ? 'No marks' : 'Wrong'])));
        if ($marks && $r['got'] !== null) {
            $text .= ' · ' . cbt_num($r['got']) . ' of ' . cbt_marks_text($r['marks']);
        }
        $out .= '<article class="qr"><header><h3>Question ' . (int) $r['n'] . '</h3><span class="badge badge-' . $tone . '"><i class="fe fe-' . $icon . '" aria-hidden="true"></i> ' . sp_h($text) . '</span></header>'
            . '<div class="qr-text">' . sp_h($r['body']) . '</div>'
            . ($r['image'] ? '<img src="test-image.php?id=' . (int) $r['id'] . '" alt="Picture for question ' . (int) $r['n'] . '" loading="lazy">' : '');
        if ($r['options']) {
            $out .= '<ul class="qr-options">';
            foreach ($r['options'] as $o) {
                $say = $o['right'] ? ($o['chosen'] ? 'Your answer, right' : 'Right answer') : ($o['chosen'] ? 'Your answer' : '');
                $out .= '<li class="' . ($o['right'] ? 'is-right' : ($o['chosen'] ? 'is-wrong' : '')) . '"><i class="fe fe-' . ($o['right'] ? 'check' : ($o['chosen'] ? 'x' : 'circle')) . '" aria-hidden="true"></i><span>' . sp_h($o['text'])
                    . ($say !== '' ? '<small>' . $say . '</small>' : '') . '</span></li>';
            }
            $out .= '</ul>';
        } else {
            $out .= '<dl><dt>Your answer</dt><dd>' . ($r['own'] !== null ? sp_h($r['own']) : '<span class="text-muted">None</span>') . '</dd>'
                . ($r['right'] && !($full && $r['type'] !== 'written') ? '<dt>' . ($r['type'] === 'written' ? 'A good answer' : (count($r['right']) > 1 ? 'Right answers' : 'Right answer')) . '</dt><dd>' . sp_h(implode($r['type'] === 'written' ? "\n" : ' or ', $r['right'])) . '</dd>' : '') . '</dl>';
        }
        $out .= ($r['comment'] !== '' ? '<p class="qr-note"><strong>Your teacher wrote:</strong> ' . sp_h($r['comment']) . '</p>' : '')
            . ($r['explanation'] !== '' ? '<p class="qr-note"><strong>Why:</strong> ' . sp_h($r['explanation']) . '</p>' : '') . '</article>';
    }
    return $out;
}

/** For $extraHead of the pages that show quiz_review_html() or a score. */
const QUIZ_REVIEW_CSS = <<<'CSS'
<style>
  .qr{padding:1.25rem 1.5rem;border-top:1px solid var(--border)}
  .qr header{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.5rem;margin-bottom:.5rem}.qr h3{margin:0;font-size:.875rem;color:var(--text-2)}
  .qr-text,.qr dd,.qr-note{white-space:pre-wrap;overflow-wrap:anywhere;max-width:70ch}.qr-text{font-size:1rem}
  .qr img{display:block;max-width:100%;height:auto;margin-top:.75rem;border-radius:var(--r-md);background:#fff}
  .qr-options{list-style:none;margin:.75rem 0 0;padding:0;max-width:70ch}
  .qr-options li{display:flex;margin-bottom:.25rem;gap:.75rem;padding:.5rem .75rem;border:1px solid transparent;border-radius:var(--r-md);overflow-wrap:anywhere}.qr-options li>span{min-width:0}
  .qr-options .fe{flex:none;line-height:1.5;color:var(--text-3)}.qr-options small{display:block;font-weight:500;color:inherit}
  .qr-options .is-right{border-color:var(--ok-line);background:var(--ok-bg);color:var(--ok-text)}.qr-options .is-right .fe{color:inherit}
  .qr-options .is-wrong{border-color:var(--bad-line);background:var(--bad-bg);color:var(--bad-text)}.qr-options .is-wrong .fe{color:inherit}
  .qr dl{margin:.75rem 0 0}.qr dt{font-weight:500;font-size:.875rem;color:var(--text-2)}.qr dd{margin:0 0 .5rem}
  .qr-note{margin:.75rem 0 0;padding:.75rem 1rem;border-radius:var(--r-md);background:var(--surface-2)}
  .quiz-score{padding:1.5rem;text-align:center}.quiz-score strong{display:block;font-size:2.5rem;line-height:1.2;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
  .quiz-score p{margin:.25rem 0 0;color:var(--text-2)}.quiz-score progress{display:block;width:100%;max-width:20rem;height:10px;margin:1rem auto 0;accent-color:var(--accent)}
.quiz-score progress{appearance:none;border:0;border-radius:5px;overflow:hidden;background:var(--surface-3)}.quiz-score progress::-webkit-progress-bar{background:var(--surface-3)}.quiz-score progress::-webkit-progress-value{background:var(--accent)}.quiz-score progress::-moz-progress-bar{background:var(--accent)}
  .quiz-rules{margin:0 0 1.25rem;padding:0;list-style:none}.quiz-rules li{display:flex;gap:.75rem;padding:.5rem 0}.quiz-rules .fe{flex:none;margin-top:.2rem;color:var(--text-3)}
  .quiz-text{white-space:pre-wrap;overflow-wrap:anywhere;max-width:70ch}
  @media (max-width:767.98px){.qr{padding:1.25rem 1rem}}
</style>
CSS;

/**
 * The page on which questions are answered, without the portal's menu. Prints everything.
 * $o: title, sub (a line under it), key (names what this browser keeps, one for each attempt), id, url (where answers are sent), page (this page, to open again after signing in),
 *     left (seconds or null = no timer), questions (cbt_paper), count_leaving (bool), instructions, words: hand (button), ask (before handing in).
 */
function quiz_page(array $o): void
{
    require_once __DIR__ . '/ui.php';
    header('Cache-Control: no-store');
    $total = count($o['questions']);
    $config = ['key' => $o['key'], 'id' => $o['id'], 'url' => $o['url'], 'page' => $o['page'], 'left' => $o['left'], 'now' => time(), 'leaving' => $o['count_leaving'], 'token' => (string) $_SESSION['csrf_token']];
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= sp_h($o['title']) ?></title>
  <link rel="icon" href="../app.php?f=logo">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <?php rinda_ui_head(); ?>
  <style>
    body{background:var(--bg)}.qz [hidden]{display:none!important}
    .qz-top{position:sticky;top:0;z-index:5;background:var(--surface);border-bottom:1px solid var(--border)}
    .qz-bar{display:flex;flex-wrap:wrap;align-items:center;gap:.25rem 1rem;max-width:1120px;margin:0 auto;padding:.625rem 1rem}
    .qz-name{flex:1 1 9rem;min-width:0}.qz-name h1{margin:0;font-size:1rem;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.qz-name small{display:block;color:var(--text-2);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .qz-time{flex:none;padding:.25rem .75rem;border-radius:var(--r-full);background:var(--surface-2);font-size:1.125rem;font-weight:600;font-variant-numeric:tabular-nums}
    .qz-time.is-low{background:var(--warn-bg);color:var(--warn-text)}.qz-time.is-last{background:var(--bad-bg);color:var(--bad-text)}
    .qz-state{order:3;flex:1 0 100%;display:flex;align-items:center;gap:.5rem;font-size:.875rem;color:var(--text-2)}
    .qz-state.is-bad{margin:.25rem 0 0;padding:.5rem .75rem;border-radius:var(--r-md);background:var(--warn-bg);color:var(--warn-text);font-weight:500}
    .qz-in{display:grid;grid-template-columns:minmax(0,1fr);gap:1.5rem;max-width:1120px;margin:0 auto;padding:1rem}
    .qz-card{padding:1.25rem 1rem;border:1px solid var(--border);border-radius:var(--r-lg);background:var(--surface)}
    .qz-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.5rem;margin-bottom:.5rem}
    .qz-head h2{margin:0;font-size:.875rem;color:var(--text-2);outline:0}.qz-head h2 span{font-weight:400}
    .qz-body{margin-bottom:1rem;font-size:1.125rem;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere}
    .qz-card img{display:block;max-width:100%;max-height:70vh;width:auto;height:auto;margin-bottom:1rem;border-radius:var(--r-md);background:#fff}
    .qz-hint{margin:0 0 .5rem;color:var(--text-2)}
    .qz-opt{position:relative;display:flex;align-items:center;min-height:56px;margin:0 0 .625rem;padding:.75rem 1rem;border:1px solid var(--border-2);border-radius:var(--r-md);background:var(--surface);font-size:1rem;cursor:pointer}
    .qz-opt:hover{background:var(--surface-2)}
    .qz-opt input{flex:none;width:22px;height:22px;margin:0 .875rem 0 0;accent-color:var(--accent)}.qz-opt span{min-width:0;overflow-wrap:anywhere}
    .qz-opt.is-on{border-color:var(--accent);background:var(--accent-subtle);box-shadow:inset 0 0 0 1px var(--accent)}
    .qz-opt input:focus{outline:0}.qz-opt.is-focus{outline:2px solid var(--accent);outline-offset:2px}
    .qz .form-control{font-size:1rem}.qz textarea.form-control{min-height:14rem}
    .qz-flag[aria-pressed=true]{border-color:var(--warn-line);background:var(--warn-bg);color:var(--warn-text)}.qz-flag[aria-pressed=true]>.fe{color:inherit}
    .qz-nav{position:sticky;bottom:0;z-index:4;display:flex;flex-wrap:wrap;gap:.5rem;margin:0 -1rem;padding:.75rem 1rem calc(.75rem + var(--safe-b));background:var(--bg);border-top:1px solid var(--border)}
    .qz-nav .btn{flex:1 1 auto;white-space:nowrap;min-height:48px;padding-left:.5rem;padding-right:.5rem}
    #qzBack:disabled{visibility:hidden}
    @media (max-height:500px),(max-width:20em){.qz .qz-top,.qz .qz-nav{position:static}} /* little room: a phone on its side, very large text */
    .qz .btn{min-height:44px}
    .qz-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(3rem,1fr));gap:.5rem;margin:0 0 1rem;padding:0;list-style:none}
    .qz-grid button{position:relative;width:100%;min-height:48px;padding:0;border:1px solid var(--control);border-radius:var(--r-md);background:var(--surface);color:var(--text);font-weight:500;font-variant-numeric:tabular-nums}
    .qz-grid .is-done{border-color:var(--accent);background:var(--accent);color:var(--on-accent)}
    .qz-grid .is-flag::after{content:"";position:absolute;top:-5px;right:-5px;width:16px;height:16px;border:2px solid var(--surface);border-radius:50%;background:var(--warn)}
    .qz-grid .is-now{box-shadow:0 0 0 2px var(--surface),0 0 0 4px var(--text)}
    .qz-key{display:flex;flex-wrap:wrap;gap:.25rem 1rem;margin:0 0 1rem;padding:0;list-style:none;font-size:.875rem;color:var(--text-2)}.qz-key li{display:flex;align-items:center;gap:.375rem}
    .qz-key i{width:14px;height:14px;border:1px solid var(--control);border-radius:4px}.qz-key .k-done{border-color:var(--accent);background:var(--accent)}.qz-key .k-flag{border:0;border-radius:50%;background:var(--warn)}
    .qz-side h2,.qz-check h2,.qz-end h2{font-size:1.125rem;outline:0}
    .qz-links{display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1rem}.qz-links .btn{min-width:48px}
    .qz-end{max-width:34rem;margin:2rem auto;text-align:center}
    .qz-side,.qz-check,.qz-end{display:none}
    .qz[data-view=grid] .qz-main,.qz[data-view=check] .qz-main,.qz[data-view=end] .qz-main{display:none}
    .qz[data-view=grid] .qz-side,.qz[data-view=check] .qz-check,.qz[data-view=end] .qz-end{display:block}
    .qz.is-loading .qz-in{visibility:hidden}
    @media (min-width:992px){
      .qz-in{grid-template-columns:minmax(0,1fr) 18.5rem;padding:1.5rem 1rem;align-items:start}.qz-card{padding:1.5rem}
      .qz .qz-side{display:block;position:sticky;top:5.5rem;max-height:calc(100vh - 7rem);overflow:auto}
      .qz[data-view=end] .qz-side,.qz-to-grid,.qz-to-q{display:none}.qz[data-view=end] .qz-in{display:block}
      .qz[data-view=grid] .qz-main{display:block}
      .qz-nav{position:static;margin:0;padding:1rem 0;border:0}.qz-nav .btn{flex:0 1 11rem}.qz-nav{justify-content:space-between}
      .qz-state{flex:0 0 auto;order:1}.qz-state.is-bad{flex:1 0 100%;order:3}.qz-time{order:2}
    }
  </style>
</head>
<body>
<noscript><p class="alert alert-warning m-3">This page needs JavaScript. Turn it on in the browser's settings, or use another browser.</p></noscript>
<main class="qz is-loading" id="quiz" data-view="q" data-config="<?= sp_h(json_encode($config)) ?>">
  <div class="qz-top"><div class="qz-bar">
    <div class="qz-name"><h1><?= sp_h($o['title']) ?></h1><small><?= sp_h($o['sub']) ?></small></div>
    <div class="qz-state" id="qzState" role="status"></div>
    <?php if ($o['left'] !== null): ?><div class="qz-time" id="qzTime" role="timer" aria-label="Time left"></div><?php endif; ?>
  </div></div>
  <div class="sr-only" id="qzSay" aria-live="polite"></div>
  <div class="qz-in">
    <div class="qz-main">
      <div class="alert alert-info" id="qzNote" role="status" hidden></div>
      <?php foreach ($o['questions'] as $q): $id = (int) $q['id']; $name = 'q' . $id; $pick = $q['type'] === 'multi' ? 'checkbox' : 'radio'; ?>
      <section class="qz-card" data-q="<?= $id ?>" data-type="<?= sp_h($q['type']) ?>" hidden>
        <div class="qz-head">
          <h2 tabindex="-1">Question <?= (int) $q['n'] ?> of <?= $total ?><?= $q['marks'] !== null ? ' <span>· ' . cbt_marks_text($q['marks']) . '</span>' : '' ?></h2>
          <button type="button" class="btn btn-secondary qz-flag" aria-pressed="false"><i class="fe fe-flag" aria-hidden="true"></i> <span>Check later</span></button>
        </div>
        <div class="qz-body" id="b<?= $id ?>"><?= sp_h($q['body']) ?></div>
        <?php if ($q['image']): ?><img src="test-image.php?id=<?= $id ?>" alt="Picture for question <?= (int) $q['n'] ?>"><?php endif; ?>
        <?php if ($q['type'] === 'multi'): ?><p class="qz-hint" id="h<?= $id ?>">Choose all the right answers.</p><?php endif; ?>
        <?php if (in_array($q['type'], ['single', 'multi', 'truefalse'], true)): ?>
        <div role="<?= $pick === 'radio' ? 'radiogroup' : 'group' ?>" aria-labelledby="b<?= $id ?>"<?= $q['type'] === 'multi' ? ' aria-describedby="h' . $id . '"' : '' ?>>
          <?php foreach ($q['options'] ?? [['true', 'True'], ['false', 'False']] as [$key, $text]): ?>
          <label class="qz-opt"><input type="<?= $pick ?>" name="<?= $name ?>" value="<?= sp_h($key) ?>" autocomplete="off"<?= in_array((string) $key, (array) $q['value'], true) ? ' checked' : '' ?>><span><?= sp_h($text) ?></span></label>
          <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-link qz-clear" hidden>Clear my answer</button>
        <?php elseif ($q['type'] === 'blank'): ?>
        <label for="<?= $name ?>">Your answer</label>
        <input class="form-control" id="<?= $name ?>" name="<?= $name ?>" type="text" maxlength="500" autocomplete="off" autocapitalize="off" spellcheck="false" aria-describedby="b<?= $id ?>" value="<?= sp_h($q['value']) ?>">
        <?php else: ?>
        <label for="<?= $name ?>">Your answer</label>
        <textarea class="form-control" id="<?= $name ?>" name="<?= $name ?>" rows="9" maxlength="15000" autocomplete="off" aria-describedby="b<?= $id ?>"><?= "\n" . sp_h($q['value']) ?></textarea>
        <?php endif; ?>
      </section>
      <?php endforeach; ?>
      <div class="qz-nav">
        <button type="button" class="btn btn-secondary" id="qzBack"><i class="fe fe-chevron-left" aria-hidden="true"></i> Previous</button>
        <button type="button" class="btn btn-secondary qz-to-grid" id="qzGridOpen"></button>
        <button type="button" class="btn btn-primary" id="qzNext"></button>
      </div>
    </div>
    <div class="qz-check qz-card" id="qzCheck">
      <h2 tabindex="-1"><?= sp_h($o['words']['ask']) ?></h2>
      <div id="qzSum"></div>
      <div class="btn-row"><button type="button" class="btn btn-secondary" id="qzReturn">Go back to the questions</button><button type="button" class="btn btn-primary" id="qzHand"><?= sp_h($o['words']['hand']) ?></button></div>
    </div>
    <aside class="qz-side qz-card" aria-label="All questions">
      <h2 tabindex="-1">All questions</h2>
      <ol class="qz-grid" id="qzGrid"><?php foreach ($o['questions'] as $q): ?><li><button type="button"><?= (int) $q['n'] ?></button></li><?php endforeach; ?></ol>
      <ul class="qz-key"><li><i class="k-done"></i> Answered</li><li><i></i> Not answered</li><li><i class="k-flag"></i> Check later</li></ul>
      <?php if ($o['instructions'] !== ''): ?><details class="fold mb-3"><summary>Instructions</summary><div class="qz-hint" style="white-space:pre-wrap;overflow-wrap:anywhere"><?= sp_h($o['instructions']) ?></div></details><?php endif; ?>
      <div class="btn-row"><button type="button" class="btn btn-secondary qz-to-q" id="qzGridClose">Back to the question</button><button type="button" class="btn btn-primary" id="qzCheckOpen"><?= sp_h($o['words']['hand']) ?></button></div>
    </aside>
    <div class="qz-end qz-card"><h2 tabindex="-1" id="qzEndTitle"></h2><p id="qzEndText"></p><div id="qzEndButton"></div></div>
  </div>
</main>
<script src="../js/student-test.js?v=<?= (int) filemtime(__DIR__ . "/../student/js/student-test.js") ?>"></script>
</body>
</html>
<?php
}

<?php
/**
 * Practice for the National Common Entrance (Primary 5 and 6), marked at once. Teachers make nothing.
 *
 * The questions are includes/data/practice/ce-*.json, level "primary" (format: see practice.php). They were written for Rinda; they are not past questions.
 * Rounds are rows of practice_rounds with exam = CE_EXAM, so answering, time, marking and results are those of the other practice rounds.
 * Nothing here ever reaches a report card.
 *
 * SETTING, in app_settings: sp_entrance = JSON {"on": 1|0, "classes": null | [class ids]}.
 * classes null = the classes named Primary 5 and 6 (also Basic, Grade or Year 5 and 6). Until the school saves it, it is on
 * unless the school has switched exam practice off. It only works in classes for which the student portal is open.
 */
declare(strict_types=1);

require_once __DIR__ . '/practice.php';

const CE_EXAM = 'Common Entrance';
const CE_MOCK = 'Mixed mock';
const CE_COUNTS = [10, 20, 50];
/** File => how much of a mixed mock it is, of 50. This is also the order on the page. */
const CE_PARTS = ['ce-english' => 9, 'ce-mathematics' => 9, 'ce-quantitative' => 8, 'ce-verbal' => 8, 'ce-science' => 6, 'ce-values' => 5, 'ce-vocational' => 5];

/** ['on' => bool, 'classes' => null or list of class ids] */
function ce_setting(PDO $pdo): array
{
    $v = json_decode(sp_settings($pdo)['sp_entrance'] ?? '', true);
    if (!is_array($v)) {
        $parts = json_decode(sp_settings($pdo)['sp_features'] ?? '', true);
        return ['on' => !is_array($parts) || !empty($parts['practice'] ?? 1), 'classes' => null];
    }
    return ['on' => !empty($v['on']), 'classes' => is_array($v['classes'] ?? null) ? array_values(array_unique(array_map('intval', $v['classes']))) : null];
}

/** The setting as it is saved. $chosen: class ids; the usual classes are kept as null, so that a new Primary 5 or 6 class has it too. $classes: sp_all_classes(). */
function ce_setting_text(bool $on, array $chosen, array $classes): string
{
    $usual = array_keys(array_filter($classes, static fn($c) => ce_usual_class($c['class'])));
    sort($usual);
    sort($chosen);
    return json_encode(['on' => (int) $on, 'classes' => $chosen === $usual ? null : $chosen]);
}

/** What is saved now, written in the same way (classes that no longer exist are left out). */
function ce_setting_now(PDO $pdo, array $classes): string
{
    $s = ce_setting($pdo);
    return ce_setting_text($s['on'], $s['classes'] === null ? array_keys(array_filter($classes, static fn($c) => ce_usual_class($c['class']))) : array_values(array_intersect($s['classes'], array_keys($classes))), $classes);
}

/** Is it a class that has the practice until the school chooses otherwise? */
function ce_usual_class(string $class): bool
{
    return in_array(sp_level($class), [5, 6], true);
}

/** Is the practice open for a pupil of this class? $row: class_id and class (its name). */
function ce_open(PDO $pdo, array $row): bool
{
    $id = (int) ($row['class_id'] ?? 0);
    if ($id <= 0 || !in_array($id, sp_classes($pdo), true)) {
        return false;
    }
    $s = ce_setting($pdo);
    return $s['on'] && ($s['classes'] === null ? ce_usual_class((string) ($row['class'] ?? '')) : in_array($id, $s['classes'], true));
}

/** Classes in which the practice is open now: [id => name], in school order. */
function ce_classes(PDO $pdo): array
{
    if (!sp_classes($pdo) || !ce_setting($pdo)['on']) {
        return [];
    }
    $out = [];
    foreach (cbt_rows($pdo, 'SELECT id, TRIM(class) AS class FROM classes WHERE status = 1 ORDER BY class') as $c) {
        if (ce_open($pdo, ['class_id' => $c['id'], 'class' => $c['class']])) {
            $out[(int) $c['id']] = $c['class'];
        }
    }
    uasort($out, static fn($a, $b) => [sp_level($a) ?? 99, $a] <=> [sp_level($b) ?? 99, $b]);
    return $out;
}

/** Those of them where this teacher is class teacher or teaches a subject. */
function ce_staff_classes(PDO $pdo, int $staffId): array
{
    $open = ce_classes($pdo);
    return $open ? array_intersect_key($open, array_flip(array_map('intval', array_merge(sp_own_classes($pdo, $staffId), array_column(asg_subjects($pdo, $staffId), 'class_id'))))) : [];
}

/** The parts of the exam: [file => as in pr_banks()] */
function ce_banks(): array
{
    return array_intersect_key(array_replace(CE_PARTS, array_intersect_key(pr_banks(), CE_PARTS)), pr_banks());
}

/** How many questions of each part a mixed mock of $count has: [file => n]. */
function ce_mock_plan(int $count): array
{
    $parts = array_intersect_key(CE_PARTS, ce_banks());
    $all = array_sum($parts) ?: 1;
    $n = $rest = [];
    foreach ($parts as $file => $share) {
        $n[$file] = intdiv($count * $share, $all);
        $rest[$file] = $count * $share % $all;
    }
    arsort($rest); // equal ones keep the order of CE_PARTS
    foreach (array_slice(array_keys($rest), 0, $count - array_sum($n)) as $file) {
        $n[$file]++;
    }
    return $n;
}

/** $n questions of a file, those this pupil has not seen for the longest time (or never) first. $seen: ["file/id" => how many rounds ago]. */
function ce_pick(string $file, string $topic, int $n, array $seen): array
{
    $ids = array_keys(array_filter(pr_banks()[$file]['questions'], static fn($q) => $topic === '' || $q['topic'] === $topic));
    shuffle($ids);
    usort($ids, static fn($a, $b) => ($seen["$file/$b"] ?? PHP_INT_MAX) <=> ($seen["$file/$a"] ?? PHP_INT_MAX)); // sorting keeps the shuffled order of equals
    $ids = array_slice($ids, 0, $n);
    shuffle($ids);
    $items = [];
    foreach ($ids as $id) {
        $order = array_keys(pr_banks()[$file]['questions'][$id]['options']);
        shuffle($order);
        $items[] = [$file, $id, $order];
    }
    return $items;
}

/** Starts a round and gives its id. $part: a file of CE_PARTS, or 'mock'. $topic '' = all topics. A round that was still open is ended first. */
function ce_start(PDO $pdo, array $student, string $part, string $topic, int $count, bool $timed): int
{
    $banks = ce_banks();
    if (!ce_open($pdo, $student)) {
        throw new CbtError('This practice is not open for your class.');
    }
    if (!$banks || ($part !== 'mock' && !isset($banks[$part]))) {
        throw new CbtError('Choose a part of the exam.');
    }
    if (!in_array($count, CE_COUNTS, true)) {
        throw new CbtError('Choose how many questions you want.');
    }
    if ($part === 'mock') {
        $topic = '';
    } elseif ($topic !== '' && !isset($banks[$part]['topics'][$topic])) {
        throw new CbtError('Choose a topic from the list.');
    }
    $me = (int) $student['id'];
    [$id, $old] = cbt_tx($pdo, static function () use ($pdo, $me, $banks, $part, $topic, $count, $timed): array {
        cbt_rows($pdo, 'SELECT student_id FROM student_accounts WHERE student_id = ? FOR UPDATE', [$me]); // one start at a time
        $subject = $part === 'mock' ? CE_MOCK : $banks[$part]['subject'];
        $now = time();
        $open = cbt_rows($pdo, 'SELECT * FROM practice_rounds WHERE student_id = ? AND finished_at IS NULL ORDER BY id DESC', [$me]);
        foreach ($open as $r) { // "Start" pressed twice: the round that has just begun
            if ($r['exam'] === CE_EXAM && $r['subject'] === $subject && (string) $r['topic'] === $topic && (int) $r['started_at'] >= $now - 10 && !pr_answers($r)) {
                return [(int) $r['id'], []];
            }
        }
        $seen = [];
        foreach (cbt_rows($pdo, 'SELECT questions FROM practice_rounds WHERE student_id = ? AND exam = ? ORDER BY id DESC LIMIT 100', [$me, CE_EXAM]) as $ago => $r) {
            foreach (pr_items($r) as [$file, $qid]) {
                $seen["$file/$qid"] = $seen["$file/$qid"] ?? $ago;
            }
        }
        $items = [];
        foreach ($part === 'mock' ? ce_mock_plan($count) : [$part => $count] as $file => $n) { // a mock goes part by part, like the exam
            $items = array_merge($items, ce_pick($file, $topic, $n, $seen));
        }
        $pdo->prepare('INSERT INTO practice_rounds (student_id, exam, subject, topic, questions, answers, total, started_at, ends_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$me, CE_EXAM, $subject, $topic !== '' ? $topic : null, json_encode($items), '{}', count($items), $now, $timed ? $now + 60 * count($items) : null]);
        return [(int) $pdo->lastInsertId(), $open];
    });
    foreach ($old as $r) {
        pr_finish($pdo, $r);
    }
    return $id;
}

/** Finished rounds of one pupil, newest first; none when the school has no student portal yet. */
function ce_history(PDO $pdo, int $studentId, int $limit = 200): array
{
    try {
        return cbt_rows($pdo, 'SELECT * FROM practice_rounds WHERE student_id = ? AND exam = ? AND finished_at IS NOT NULL ORDER BY finished_at DESC, id DESC LIMIT ' . max(1, $limit), [$studentId, CE_EXAM]);
    } catch (PDOException $e) {
        error_log('ce_history: ' . $e->getMessage());
        return [];
    }
}

/**
 * How it goes, from finished rounds (newest first):
 *   rounds, month (rounds of the last 30 days), questions, last (time or null), percent (of all answers),
 *   parts: [subject => ['rounds', 'best', 'last' => percent of the newest round]], the mixed mock last,
 *   topics: [file => [topic => ['of', 'right', 'percent']]], from the newest 10 questions of each topic, so that progress shows.
 */
function ce_summary(array $rounds): array
{
    $out = ['rounds' => count($rounds), 'month' => 0, 'questions' => 0, 'last' => $rounds ? (int) $rounds[0]['finished_at'] : null, 'percent' => 0, 'parts' => [], 'topics' => []];
    $right = 0;
    foreach ($rounds as $r) {
        $out['month'] += (int) $r['finished_at'] >= time() - 30 * 86400 ? 1 : 0;
        $out['questions'] += (int) $r['total'];
        $right += (int) $r['score'];
        $p = &$out['parts'][$r['subject']];
        $p = $p ?? ['rounds' => 0, 'best' => 0, 'last' => pr_percent($r)];
        $p['rounds']++;
        $p['best'] = max($p['best'], pr_percent($r));
        unset($p);
        $answers = pr_answers($r);
        foreach (pr_items($r) as $i => [$file, $qid]) {
            if (!($q = pr_banks()[$file]['questions'][$qid] ?? null)) {
                continue;
            }
            $t = &$out['topics'][$file][$q['topic']];
            $t = $t ?? ['of' => 0, 'right' => 0];
            if ($t['of'] < 10) {
                $t['of']++;
                $t['right'] += ($answers[$i + 1] ?? null) === $q['answer'] ? 1 : 0;
            }
            unset($t);
        }
    }
    $out['percent'] = $out['questions'] ? (int) round(100 * $right / $out['questions']) : 0;
    foreach ($out['topics'] as &$list) {
        foreach ($list as &$t) {
            $t['percent'] = (int) round(100 * $t['right'] / $t['of']);
        }
        unset($t);
        uasort($list, static fn($a, $b) => [$a['percent'], $b['of']] <=> [$b['percent'], $a['of']]);
    }
    unset($list);
    $order = array_flip(array_merge(array_column(ce_banks(), 'subject'), [CE_MOCK]));
    uksort($out['parts'], static fn($a, $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));
    return $out;
}

/** Topics with less than 60% right after at least 3 questions, weakest first: [['file', 'subject', 'topic', 'right', 'of', 'percent'], ...] */
function ce_weak(array $summary, int $limit = 5): array
{
    $out = [];
    foreach ($summary['topics'] as $file => $list) {
        foreach ($list as $topic => $t) {
            if ($t['of'] >= 3 && $t['percent'] < 60) {
                $out[] = ['file' => $file, 'subject' => pr_banks()[$file]['subject'], 'topic' => (string) $topic] + $t;
            }
        }
    }
    usort($out, static fn($a, $b) => [$a['percent'], $b['of']] <=> [$b['percent'], $a['of']]);
    return array_slice($out, 0, $limit);
}

/** "3 rounds" */
function ce_n(int $n, string $one): string
{
    return number_format($n) . ' ' . $one . ($n === 1 ? '' : 's');
}

/** One line of a <ul class="rows"> with a percentage and a bar. */
function ce_bar(string $title, string $sub, int $percent): string
{
    return '<li><span class="row-main"><strong>' . sp_h($title) . '</strong>' . ($sub !== '' ? '<small>' . sp_h($sub) . '</small>' : '')
        . '<span class="meter" style="display:block;margin-top:.375rem"><span style="width:' . max(0, min(100, $percent)) . '%"></span></span></span><span class="row-end"><strong>' . $percent . '%</strong></span></li>';
}

/** For the parent's page of one child: how often and how well the child practises. '' where it is not open. The caller has checked that it is their child. */
function ce_parent_block(PDO $pdo, array $child): string
{
    if ((int) ($child['status'] ?? 0) !== 1 || !ce_open($pdo, $child)) {
        return '';
    }
    return ce_parent_html($child, ce_history($pdo, (int) $child['id']), 'entrance', 'Common Entrance practice', 'can practise for the National Common Entrance in the student portal, under Common Entrance.');
}

/** The block itself, also for the exam practice of JSS and SS. $can: "can practise ... in the student portal." */
function ce_parent_html(array $child, array $rounds, string $id, string $title, string $can): string
{
    $s = ce_summary($rounds);
    $out = '<section class="block" id="' . $id . '"><header class="block-head"><h2>' . $title . '</h2>' . ($s['rounds'] ? '<p>' . ce_n($s['month'], 'round') . ' in the last 30 days</p>' : '') . '</header>';
    if (!$s['rounds']) {
        return $out . '<div class="block-body"><p class="mb-0">' . sp_h(trim((string) $child['firstName'])) . ' ' . $can . ' Nothing has been practised yet.</p></div></section>';
    }
    $out .= '<div class="block-body pb-3"><p class="mb-0">Last practised ' . sp_h(cbt_when($s['last'])) . '. ' . ce_n($s['questions'], 'question') . ' so far, ' . $s['percent'] . '% right. This does not count for the report card.</p></div><ul class="rows">';
    foreach ($s['parts'] as $name => $p) {
        $out .= ce_bar((string) $name, ce_n($p['rounds'], 'round') . ' · last time ' . $p['last'] . '%, best ' . $p['best'] . '%', $p['last']);
    }
    $out .= '</ul>';
    if ($weak = ce_weak($s, 4)) {
        $out .= '<div class="block-body"><p class="mb-0"><strong>To work on:</strong> ' . sp_h(implode(', ', array_map(static fn($t) => $t['topic'] . ' (' . $t['subject'] . ')', $weak))) . '.</p></div>';
    }
    return $out . '</section>';
}

/** Every topic practised, part by part, weakest first. $banks: the parts, or the subjects of the exam practice. */
function ce_topics_html(array $summary, ?array $banks = null): string
{
    $out = '<section class="block"><header class="block-head"><h2>Topics</h2><p>The last 10 questions of each</p></header><div class="block-body">';
    foreach ($banks ?? ce_banks() as $file => $b) {
        if (empty($summary['topics'][$file])) {
            continue;
        }
        $out .= '<details class="fold"><summary>' . sp_h($b['subject']) . '</summary><ul class="rows" style="margin:0 -.5rem">';
        foreach ($summary['topics'][$file] as $topic => $t) {
            $out .= ce_bar((string) $topic, $t['right'] . ' of ' . $t['of'] . ' right', $t['percent']);
        }
        $out .= '</ul></details>';
    }
    return $out . '</div></section>';
}

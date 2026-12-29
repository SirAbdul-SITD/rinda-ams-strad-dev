<?php
/**
 * Online test scores for parents: on the child's page, and a notice when the teacher releases them.
 * Only tests whose scores the teacher has shown to the students; practice tests are the child's own and stay out.
 */
declare(strict_types=1);

require_once __DIR__ . '/cbt.php';
require_once __DIR__ . '/student-portal.php';

/** With fewer scores than this the class average would give away how the others did. */
const CBT_PARENT_AVERAGE_FROM = 5;

/** The child's released tests, newest first: title, subject, score, max, percent, at (handed in), average (percent of the class, or null). */
function cbt_parent_scores(PDO $pdo, int $studentId): array
{
    if (!sp_feature($pdo, 'tests')) {
        return [];
    }
    $last = 'a.submitted_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM cbt_attempts b WHERE b.test_id = a.test_id AND b.student_id = a.student_id AND b.number > a.number)';
    $rows = cbt_rows($pdo, "SELECT t.id, t.title, TRIM(s.subject) AS subject, a.score, a.max_score AS max, a.submitted_at AS at
        FROM cbt_attempts a INNER JOIN cbt_tests t ON t.id = a.test_id LEFT JOIN subjects s ON s.id = t.subject_id
        WHERE a.student_id = ? AND t.kind = 'test' AND t.released_at IS NOT NULL AND t.status IN ('open', 'closed') AND $last ORDER BY a.submitted_at DESC, t.id DESC", [$studentId]);
    if (!$rows) {
        return [];
    }
    // Parents see the class average on the results page, so they see it here too.
    $ids = array_map('intval', array_column($rows, 'id'));
    $class = array_column(cbt_rows($pdo, 'SELECT a.test_id, COUNT(*) AS n, AVG(100 * a.score / a.max_score) AS average FROM cbt_attempts a
        WHERE a.test_id IN (' . implode(',', $ids) . ") AND a.max_score > 0 AND $last GROUP BY a.test_id"), null, 'test_id');
    foreach ($rows as &$r) {
        $max = (float) $r['max'];
        $c = $class[$r['id']] ?? null;
        $r['percent'] = $max > 0 ? (int) round(100 * (float) $r['score'] / $max) : 0;
        $r['average'] = $c && (int) $c['n'] >= CBT_PARENT_AVERAGE_FROM ? (int) round((float) $c['average']) : null;
    }
    return $rows;
}

/** The block on the child's page; nothing while no score is out. */
function cbt_parent_block(PDO $pdo, array $child): string
{
    try {
        $rows = cbt_parent_scores($pdo, (int) $child['id']);
    } catch (Throwable $e) {
        error_log('online tests, child page: ' . $e->getMessage());
        return '';
    }
    if (!$rows) {
        return '';
    }
    $html = array_map(static fn(array $r): string => '<li><span class="row-main"><strong>' . sp_h($r['title']) . '</strong><small>' . sp_h(implode(' · ', array_filter([(string) $r['subject'], date('j M Y', (int) $r['at'])]))) . '</small>'
        . ($r['average'] !== null ? '<small>Class average ' . $r['average'] . '%</small>' : '') . '</span><span class="row-end text-nowrap"><strong>' . cbt_num($r['score']) . ' of ' . cbt_num($r['max']) . '</strong><br>' . $r['percent'] . '%</span></li>', $rows);
    $more = array_splice($html, 5);
    return '<section class="block" id="tests"><header class="block-head"><h2>Online tests</h2><p>Scores the teachers have released</p></header><ul class="rows">' . implode('', $html) . '</ul>'
        . ($more ? '<details class="fold"><summary class="px-4">Older tests (' . count($more) . ')</summary><ul class="rows">' . implode('', $more) . '</ul></details>' : '') . '</section>';
}

/** Scores were released: tells the parents of these students once for each test. The phone text names no child, test or score. */
function cbt_parent_tell(PDO $pdo, array $test, array $studentIds): void
{
    try {
        require_once __DIR__ . '/parent-notify.php';
        $id = (int) $test['id'];
        $told = [];
        try {
            $told = array_column(cbt_rows($pdo, "SELECT DISTINCT ref FROM app_notices WHERE who = 'parent' AND kind = 'test_scores_parent' AND ref LIKE ?", ["t$id-%"]), 'ref');
        } catch (Throwable $x) {
            // no notice was ever made here
        }
        foreach (array_unique(array_map('intval', $studentIds)) as $s) {
            if (!in_array("t$id-$s", $told, true)) {
                child_notice($pdo, 'test_scores_parent', $s, 'Online test scores are out', '{name}: ' . strtr($test['subject'] . ', ' . $test['title'], ['{' => '(', '}' => ')']) . '.',
                    'The scores of an online test are out. Open the portal to see them.', 'dashboard/student.php?admission_no={no}#tests', "t$id-$s");
            }
        }
    } catch (Throwable $e) {
        error_log('online tests, notice to parents: ' . $e->getMessage());
    }
}

/** The scores were hidden again or the test was deleted: notices nobody read yet go. */
function cbt_parent_untell(PDO $pdo, int $testId): void
{
    try {
        $pdo->prepare("DELETE FROM app_notices WHERE kind = 'test_scores_parent' AND ref LIKE ? AND read_at IS NULL")->execute(["t$testId-%"]);
    } catch (Throwable $e) {
        // no table yet: nothing to take back
    }
}

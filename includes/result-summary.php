<?php
/**
 * Total, average, grade and place on top of the result page on screen, for the five portals. The figures come from the
 * same functions as the printed card (rc_marks, rc_class_stats), so screen and paper always agree.
 * The page has already checked that this person may see this pupil's results of that term.
 *
 * The office and teachers always see the position. Parents and students see it, here and on the standard printout, only
 * when the school switched that on in Settings > Results (app_settings: result_show_position). It is off until then.
 */
require_once __DIR__ . '/report-card.php';

if (!function_exists('result_summary')) {
    /** May parents and students see the position? */
    function result_position_shown(PDO $pdo): bool
    {
        static $on = null;
        if ($on === null) {
            try {
                $on = $pdo->query("SELECT value FROM app_settings WHERE name = 'result_show_position'")->fetchColumn() === '1';
            } catch (PDOException $e) {
                $on = false; // no settings yet
            }
        }
        return $on;
    }

    /** $student carries the classes of that term (result_apply_term_classes). $who: 'main' or 'second' class. */
    function result_summary(PDO $pdo, $student, $classId, $session, $term, bool $past, bool $position, string $who = 'main'): string
    {
        if (!is_array($student) || !(int) $classId) {
            return '';
        }
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $classId = (int) $classId;
        $m = rc_marks($pdo, (int) $student['id'], $classId, (string) $session, (int) $term, $past, $who);
        $f = $m['f'];
        $with = count(array_filter($m['rows'], static fn($r) => $r['has'])); // subjects with any mark
        if (!$with) {
            return '';
        }
        $size = $who === 'second' && !$past ? rc_second_size($pdo, $classId) : result_class_size($pdo, $classId, $session, $term, $past);
        $abs = count(array_filter($m['rows'], static fn($r) => $r['left_out']));
        $tiles = [];
        if ($f['total'] === '') {
            $tiles[] = ['Average', '&mdash;', $abs === $with ? 'Absent for the exams (ABS)' : 'The average shows when the exam marks are in'];
        } else {
            $n = (int) $f['subjects'];
            $tiles[] = ['Total', $h($f['total']), 'of ' . $h($f['total_possible']) . ', ' . $n . ($n === 1 ? ' subject' : ' subjects')];
            $tiles[] = ['Average', $h($f['average']), $f['class_average'] === '' ? '' : 'Class average ' . $h($f['class_average'])];
            if ($f['grade'] !== '') {
                $tiles[] = ['Overall grade', $h($f['grade']), $h($f['grade_remark'])];
            }
            if ($position && $f['position'] !== '') {
                $tiles[] = ['Position', $h($f['position']), 'of ' . count(rc_class_stats($pdo, $classId, (string) $session, (int) $term)['avg']) . ' with results'];
            }
        }
        $tiles[] = ['Number in class', (string) $size, ''];
        $out = '<div class="stats result-top no-print">';
        foreach ($tiles as [$label, $value, $sub]) {
            $out .= '<div class="stat"><span class="stat-label">' . $label . '</span><strong class="stat-value">' . $value . '</strong>' . ($sub === '' ? '' : '<span class="stat-meta">' . $sub . '</span>') . '</div>';
        }
        $out .= '</div>';
        if ($f['total'] !== '' && $abs) {
            $out .= '<p class="text-muted no-print">' . ($abs === 1 ? '1 subject is' : "$abs subjects are") . ' not counted: absent for the exam (ABS).</p>';
            $with -= $abs;
        }
        if ($f['total'] !== '' && ($wait = $with - (int) $f['subjects']) > 0) {
            $out .= '<p class="text-muted no-print">' . ($wait === 1 ? '1 subject is' : "$wait subjects are") . ' not counted yet: the exam mark is not in.</p>';
        }
        return $out;
    }

    /** For the page's <head>: one row on a wide screen, two figures beside each other on a phone. */
    function result_summary_css(): string
    {
        return '<style>
  .stats.result-top { grid-template-columns: repeat(auto-fit, minmax(8.5rem, 1fr)); }
  @media screen and (max-width: 767.98px) {
    .stats.result-top { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .stats.result-top > .stat { padding: .75rem 1rem; }
    .stats.result-top > .stat:only-child, .stats.result-top > .stat:nth-child(odd):last-child { grid-column: 1 / -1; }
  }
</style>';
    }
}

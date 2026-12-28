<?php
// Which terms a parent can open for one of their children: only terms the school has released
// (includes/result-release.php) that have marks or remarks. Read only. The student portal uses the same rules (student/dashboard/results.php).
// The page that calls this has already checked that the child is the parent's own, or the student who is signed in.
require_once __DIR__ . '/../../includes/result-release.php';

if (!function_exists('parent_result_terms')) {
    /** A result_info row counts when something is written in it. */
    function parent_results_info_filled(): string
    {
        return "CONCAT_WS('', i.days_present, i.start_height, i.start_weight, i.end_height, i.end_weight, i.office_held, i.award, i.contributions,
            i.class_teacher, i.islamiyya_teacher, i.primary_head, i.islamiyya_head, i.school_head) <> ''";
    }

    /** Is there anything on this child's report for the term? */
    function parent_term_has_results(PDO $pdo, int $studentId, string $session, int $term): bool
    {
        $st = $pdo->prepare('SELECT EXISTS (SELECT 1 FROM assessment_marks m WHERE m.student_id = ? AND m.session = ? AND m.term = ?)
            OR EXISTS (SELECT 1 FROM result_info i WHERE i.student_id = ? AND i.session = ? AND i.term = ? AND ' . parent_results_info_filled() . ')');
        $st->execute([$studentId, $session, $term, $studentId, $session, $term]);
        return (bool) $st->fetchColumn();
    }

    /** Released terms with results, newest first: [['session' => '2024/2025', 'term' => 2], ...]. $kid is the students row with its class. */
    function parent_result_terms(PDO $pdo, array $kid): array
    {
        // The year as the school wrote it in Sessions, matched the way results.php looks it up.
        $years = [];
        foreach ($pdo->query('SELECT session FROM sessions')->fetchAll(PDO::FETCH_COLUMN) as $y) {
            $years[mb_strtolower(rtrim((string) $y))] = (string) $y;
        }
        $rows = [];
        foreach (['SELECT DISTINCT m.session, m.term FROM assessment_marks m WHERE m.student_id = ?',
            'SELECT DISTINCT i.session, i.term FROM result_info i WHERE i.student_id = ? AND ' . parent_results_info_filled()] as $sql) {
            $st = $pdo->prepare($sql);
            $st->execute([(int) $kid['id']]);
            $rows = array_merge($rows, $st->fetchAll(PDO::FETCH_ASSOC));
        }
        $terms = [];
        foreach ($rows as $r) {
            $session = $years[mb_strtolower(rtrim((string) $r['session']))] ?? null;
            $term = (int) $r['term'];
            if ($session === null) {
                continue;
            }
            if (in_array($term, [1, 2, 3], true) && !isset($terms["$session $term"])
                && release_open($pdo, result_term_classes($pdo, $kid, $session, $term)['class_id'], $session, $term)) {
                $terms["$session $term"] = ['session' => $session, 'term' => $term];
            }
        }
        krsort($terms, SORT_STRING);
        return array_values($terms);
    }

    /** The report card in the school's own format, for a child and a term the page has already checked. Needs report-card-ui.php; $o is rf_options(). */
    function parent_report_card_set(PDO $pdo, array $kid, string $session, int $term, array $o): array
    {
        $set = rc_print_set($pdo, [(int) $kid['id']], $session, $term, $o);
        // Earlier terms the school has not released stay out: their totals, and anything worked out from them.
        $closed = array_filter(range(1, $term), fn($t) => $t < $term && !release_open($pdo, result_term_classes($pdo, $kid, $session, $t)['class_id'], $session, $t));
        if ($closed) {
            foreach ($set['cards'] as &$c) {
                $c['f']['cum_average'] = $c['f']['cum_position'] = '';
                foreach (['main', 'second'] as $k) {
                    foreach ($c[$k] ?? [] as $i => $_) {
                        $c[$k][$i]['cum'] = $c[$k][$i]['cum_grade'] = '';
                        foreach ($closed as $t) {
                            $c[$k][$i]["t$t"] = '';
                        }
                    }
                }
            }
            unset($c);
        }
        return $set;
    }
}

<?php
/**
 * The marks tables (by subject and by pupil, this term and past terms, in every portal):
 *  - what stands in a box: 14, 12.5, ABS or nothing (mark_box);
 *  - a column with the total and grade, worked out as the report card does (mark_sum, the same sums as result_marks_table).
 *    The page's script (mark_limit_script) works them out again while somebody types.
 * Also: what a class can reach on the report card, for Assessment Types and the set-up guide (types_total, types_not_100).
 * Marks are only read here.
 */
require_once __DIR__ . '/mark-absent.php';

if (!function_exists('mark_box')) {
    /** What to show in a box. $mark: the saved mark, or null. */
    function mark_box(PDO $pdo, $mark, $studentId, $subjectId, $assessmentId, $session, $term): string
    {
        if (is_numeric($mark)) {
            require_once __DIR__ . '/mark-limit.php';
            return mark_num((float) $mark);
        }
        $a = absent_of($pdo, $studentId, $subjectId, $session, $term);
        if (isset($a['ca'][(int) $assessmentId])) {
            return 'ABS';
        }
        return $a['exam'] && in_array((int) $assessmentId, mark_exam_ids($pdo), true) ? 'ABS' : '';
    }

    /** The assessments that are an exam, of every class. */
    function mark_exam_ids(PDO $pdo): array
    {
        static $ids = null;
        return $ids ??= array_map('intval', $pdo->query("SELECT assessment_id FROM assessment_types WHERE assessment_type = 'Exams'")->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Every mark of one subject (or one pupil) in a term, the oldest first: "pupil|subject" => [['id' => assessment, 'mark', 'exam' => bool], ...]. */
    function mark_grid_marks(PDO $pdo, string $by, int $id, $session, $term): array
    {
        static $all = [];
        $key = "$by|$id|$session|$term";
        if (!isset($all[$key])) {
            $all[$key] = [];
            $st = $pdo->prepare("SELECT m.student_id, m.subject_id, m.mark, t.assessment_id, (t.assessment_type = 'Exams') AS is_exam FROM assessment_marks m
                INNER JOIN assessment_types t ON t.assessment_id = m.assessment_id AND t.assessment_type IS NOT NULL
                WHERE " . ($by === 'student' ? 'm.student_id' : 'm.subject_id') . ' = ? AND m.session = ? AND m.term = ? ORDER BY m.id');
            $st->execute([$id, (string) $session, (int) $term]);
            foreach ($st as $m) {
                $all[$key][(int) $m['student_id'] . '|' . (int) $m['subject_id']][] = ['id' => (int) $m['assessment_id'], 'mark' => (float) $m['mark'], 'exam' => (int) $m['is_exam'] === 1];
            }
        }
        return $all[$key];
    }

    /** The class's assessments in the order of the table, for the script. */
    function mark_grid_rules(PDO $pdo, $classId, $session, $term): array
    {
        static $all = [];
        $key = (int) $classId . "|$session|$term";
        if (!isset($all[$key])) {
            require_once __DIR__ . '/result-marks.php';
            $st = $pdo->prepare('SELECT assessment_id FROM assessment_types WHERE class_id = ?');
            $st->execute([(int) $classId]);
            $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
            $all[$key] = ['types' => $ids, 'exams' => array_values(array_intersect($ids, mark_exam_ids($pdo))), 'best' => grading_best_ca($pdo, $session, $term),
                'waits' => result_exam_waits($pdo, $classId, $session, $term), 'zero' => absent_is_zero($pdo, $session, $term),
                'scale' => array_map(static fn($b) => [(float) $b['min_score'], (float) $b['max_score'], (string) $b['grade']], array_values(grading_scale($pdo, $session, $term)))];
        }
        return $all[$key];
    }

    /** Head of the total column. */
    function mark_sum_head(PDO $pdo, $classId, $session, $term): string
    {
        return '<th class="mark-sum" data-rules="' . htmlspecialchars((string) json_encode(mark_grid_rules($pdo, $classId, $session, $term)), ENT_QUOTES, 'UTF-8') . '">Total</th>';
    }

    /**
     * One subject of one pupil as the report card has it: ['total' => number or null (nothing to add up), 'grade', 'note'].
     * note: why there is no grade yet.
     */
    function mark_sum(PDO $pdo, string $by, $studentId, $subjectId, $classId, $session, $term): array
    {
        $rules = mark_grid_rules($pdo, $classId, $session, $term);
        $marks = mark_grid_marks($pdo, $by, (int) ($by === 'student' ? $studentId : $subjectId), $session, $term)[(int) $studentId . '|' . (int) $subjectId] ?? [];
        $ca = $exam = [];
        foreach ($marks as $m) {
            if ($m['exam']) {
                $exam[] = $m['mark'];
            } else {
                $ca[] = ['id' => $m['id'], 'mark' => $m['mark']];
            }
        }
        $abs = absent_of($pdo, $studentId, $subjectId, $session, $term);
        $e = $exam[0] ?? ($abs['exam'] && $rules['zero'] ? 0.0 : null);
        if (!$ca && $e === null && !($rules['zero'] && $abs['ca'])) {
            return ['total' => null, 'grade' => '', 'note' => ''];
        }
        $total = result_ca_pick($ca, $rules['best'])['sum'] + ($e ?? 0);
        if ($rules['waits'] && $e === null) {
            return ['total' => $total, 'grade' => '', 'note' => $abs['exam'] ? 'Exam absent' : 'No exam'];
        }
        return ['total' => $total, 'grade' => (string) (grade_for($total, grading_scale($pdo, $session, $term))['grade'] ?? ''), 'note' => ''];
    }

    /** The total and grade of one row, with what the script needs beside the boxes: marks that count but have no box of their own on this page. */
    function mark_sum_cell(PDO $pdo, string $by, $studentId, $subjectId, $classId, $session, $term): string
    {
        $rules = mark_grid_rules($pdo, $classId, $session, $term);
        $more = $seen = $exams = [];
        foreach (mark_grid_marks($pdo, $by, (int) ($by === 'student' ? $studentId : $subjectId), $session, $term)[(int) $studentId . '|' . (int) $subjectId] ?? [] as $m) {
            $mine = in_array($m['id'], $rules['types'], true);
            if ($m['exam']) {
                $exams[] = [$mine, $m['mark']];
            } elseif (!$mine) {
                $more['ca'][] = $m['mark']; // of another class, before the pupil moved
            } elseif (isset($seen[$m['id']])) {
                $more['copies'][$m['id']][] = $m['mark']; // an old second copy: it counts until the box is emptied
            }
            $seen[$m['id']] = true;
        }
        foreach ($exams as $i => [$mine, $mark]) {
            if (!$mine) {
                $more[$i === 0 ? 'first' : 'other'] ??= $mark; // first: the exam mark that counts whatever is in the box here
            }
        }
        $s = mark_sum($pdo, $by, $studentId, $subjectId, $classId, $session, $term);
        return '<td class="mark-sum"' . ($more ? ' data-more="' . htmlspecialchars((string) json_encode($more), ENT_QUOTES, 'UTF-8') . '"' : '') . '>'
            . ($s['total'] === null ? '' : '<strong' . ($s['note'] === '' ? '' : ' class="text-muted"') . '>' . mark_num($s['total']) . '</strong><small>' . htmlspecialchars($s['note'] ?: $s['grade'], ENT_QUOTES, 'UTF-8') . '</small>') . '</td>';
    }

    // ------------------------------------------------------------------ what a class can reach

    /**
     * The most a subject can give on the report card: the best C.A. maximums plus the exam. Null for a class without any.
     * @param list<array{0: string, 1: mixed}> $types name and maximum
     */
    function types_total(array $types, int $best): ?float
    {
        if (!$types) {
            return null;
        }
        $ca = [];
        $exam = null;
        foreach ($types as [$name, $max]) {
            if (strcasecmp(trim((string) $name), 'Exams') === 0) {
                $exam ??= (float) $max;
            } else {
                $ca[] = (float) $max;
            }
        }
        rsort($ca, SORT_NUMERIC);
        return array_sum(array_slice($ca, 0, max(1, $best))) + (float) $exam;
    }

    /** Is this a total that a report card can use? Report cards count every subject out of 100. */
    function types_total_ok(?float $total): bool
    {
        return $total === null || abs($total - 100) < 0.005;
    }

    /** "Primary 6A (60) and JSS 1 (110)": the classes in use whose marks do not add up to 100, as [class => total]. */
    function types_not_100(PDO $pdo): array
    {
        require_once __DIR__ . '/grading.php';
        $types = $names = $out = [];
        foreach ($pdo->query('SELECT t.class_id, TRIM(c.class) AS class, t.assessment_type, t.marks FROM assessment_types t INNER JOIN classes c ON c.id = t.class_id AND c.status = 1
                WHERE t.assessment_type IS NOT NULL ORDER BY c.section_id, c.class, t.assessment_id') as $t) {
            $types[(int) $t['class_id']][] = [$t['assessment_type'], $t['marks']];
            $names[(int) $t['class_id']] = $t['class'];
        }
        foreach ($types as $id => $list) {
            $total = types_total($list, grading_best_ca($pdo));
            if (!types_total_ok($total)) {
                $out[$names[$id]] = $total;
            }
        }
        return $out;
    }
}

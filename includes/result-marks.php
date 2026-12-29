<?php
/**
 * The marks of a report card, put together once for every place that shows them: the result pages of the five
 * portals and the school's own report card formats (includes/report-card.php).
 *
 * The subject total is the best N C.A. marks plus the exam (Settings > Grading). The best N are chosen by mark, and
 * each one is then shown under the C.A. it was typed for, not in the order of its size.
 *
 * It also tells which marks are still missing (Release Results, the Assessments dashboard and the broadsheet).
 * Marks are only read here.
 */
require_once __DIR__ . '/grading.php';
require_once __DIR__ . '/result-class.php';
require_once __DIR__ . '/result-highest.php';
require_once __DIR__ . '/mark-absent.php';

if (!function_exists('result_ca_pick')) {
    /**
     * The term from which an empty exam box means "not entered yet": ['session', 'term'], or null when it is not known.
     * It is the current term of the day this rule arrived at the school, kept once. Report cards of earlier terms stay
     * as they were: there an empty box adds nothing to the total, and the subject counts all the same.
     */
    function result_blank_from(PDO $pdo): ?array
    {
        static $from = false;
        if ($from !== false) {
            return $from;
        }
        $from = null;
        try {
            require_once __DIR__ . '/admin-permissions.php';
            admin_perm_ensure($pdo); // the settings table
            $read = static fn() => $pdo->query("SELECT value FROM app_settings WHERE name = 'exam_blank_from'")->fetchColumn();
            $v = $read();
            if ($v === false) {
                $now = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
                $session = trim((string) ($now['curr_session'] ?? ''));
                if ($session === '' || (int) ($now['term_id'] ?? 0) < 1) {
                    return null; // a new school that has not chosen its term yet
                }
                $pdo->prepare("INSERT IGNORE INTO app_settings (name, value) VALUES ('exam_blank_from', ?)")->execute([$session . '|' . (int) $now['term_id']]);
                $v = $read();
            }
            if (preg_match('/^(.+)\|([123])$/', (string) $v, $m)) {
                $from = ['session' => $m[1], 'term' => (int) $m[2]];
            }
        } catch (Throwable $e) {
            error_log('result_blank_from: ' . $e->getMessage());
        }
        return $from;
    }

    /**
     * True when a subject of this class with C.A. marks but no exam mark is not finished in that term: it gets no grade
     * and stays out of the total, average and position until the exam mark is typed. A typed 0 is a mark like any other.
     */
    function result_exam_waits(PDO $pdo, $classId, $session, $term): bool
    {
        return result_blank_waits($pdo, $session, $term) && result_types($pdo, $classId)['exam'] !== null;
    }

    /** True from the term in which that rule began. */
    function result_blank_waits(PDO $pdo, $session, $term): bool
    {
        $from = result_blank_from($pdo);
        if ($from === null) {
            return false;
        }
        $order = strcasecmp(rtrim((string) $session), $from['session']);
        return $order === 0 ? (int) $term >= $from['term'] : $order > 0;
    }

    /** class id => ['ca' => [assessment id => name, in order], 'exam' => name or null] */
    function result_types(PDO $pdo, $classId): array
    {
        static $all = null;
        if ($all === null) {
            $all = [];
            foreach ($pdo->query('SELECT assessment_id, class_id, assessment_type FROM assessment_types WHERE assessment_type IS NOT NULL ORDER BY assessment_id') as $t) {
                $all[(int) $t['class_id']] ??= ['ca' => [], 'exam' => null];
                $name = trim((string) $t['assessment_type']);
                if (strcasecmp($name, 'Exams') === 0) {
                    $all[(int) $t['class_id']]['exam'] ??= $name;
                } else {
                    $all[(int) $t['class_id']]['ca'][(int) $t['assessment_id']] = $name;
                }
            }
        }
        return $all[(int) $classId] ?? ['ca' => [], 'exam' => null];
    }

    /**
     * The C.A. marks that count. $marks: [['id' => assessment id, 'name' => its name, 'mark' => mark], ...].
     * 'marks' is the best $best of them in the order of the assessments, 'sum' what they add up to.
     */
    function result_ca_pick(array $marks, int $best): array
    {
        $marks = array_values($marks);
        usort($marks, fn($a, $b) => [(float) $b['mark'], $a['id']] <=> [(float) $a['mark'], $b['id']]);
        $marks = array_slice($marks, 0, max(0, $best));
        $sum = array_sum(array_map(fn($m) => (float) $m['mark'], $marks));
        usort($marks, fn($a, $b) => $a['id'] <=> $b['id']);
        return ['marks' => $marks, 'sum' => $sum];
    }

    /**
     * The C.A. columns of one marks table. A class with no more C.A.s than the number that counts has a column for each,
     * with its name; otherwise there is a column for each C.A. that counts.
     * $picked: the 'marks' of result_ca_pick() for every subject in the table.
     * @return array{heads: list<string>, at: ?array<int, int>}  at = assessment id => column
     */
    function result_ca_columns(PDO $pdo, $classId, int $best, array $picked): array
    {
        $heads = $at = [];
        foreach (result_types($pdo, $classId)['ca'] as $id => $name) {
            $at[$id] = count($heads);
            $heads[] = $name;
        }
        // A mark typed for another class's C.A. (the pupil has moved) goes under the one of the same name.
        foreach ($picked as $marks) {
            foreach ($marks as $m) {
                if (!isset($at[$m['id']])) {
                    $same = array_search(mb_strtolower($m['name']), array_map('mb_strtolower', $heads), true);
                    $at[$m['id']] = $same === false ? count($heads) : $same;
                    if ($same === false) {
                        $heads[] = $m['name'];
                    }
                }
            }
        }
        if (count($heads) <= $best) {
            return ['heads' => $heads, 'at' => $at];
        }
        return ['heads' => array_map(fn($n) => 'Best C.A. ' . $n, range(1, $best)), 'at' => null];
    }

    /** One subject's marks for those columns; '' where nothing was typed. */
    function result_ca_cells(array $marks, array $columns): array
    {
        $out = array_fill(0, count($columns['heads']), '');
        foreach ($marks as $i => $m) {
            $c = $columns['at'] === null ? $i : $columns['at'][$m['id']];
            $n = result_mark_text($m['mark']);
            $out[$c] = $out[$c] === '' ? $n : $out[$c] . ' + ' . $n; // an old second copy of the same mark counts too
        }
        return $out;
    }

    /** Writes ABS into the empty cells of result_ca_cells(). $absent: assessment id => its name (absent_of()['ca']). */
    function result_ca_absent(array $cells, array $absent, array $columns): array
    {
        foreach ($absent as $id => $name) {
            $at = $columns['at'] === null ? array_search('', $cells, true) : ($columns['at'][$id] ?? array_search(mb_strtolower($name), array_map('mb_strtolower', $columns['heads']), true));
            if ($at !== false && ($cells[$at] ?? null) === '') {
                $cells[$at] = 'ABS';
            }
        }
        return $cells;
    }

    /** 14.00 -> "14", 12.50 -> "12.5" */
    function result_mark_text($n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    }

    /** One pupil's marks for a term: subject id => ['ca' => [as for result_ca_pick()], 'exam' => mark or null when none was typed]. */
    function result_term_marks(PDO $pdo, $studentId, $session, $term): array
    {
        $st = $pdo->prepare("SELECT m.subject_id, m.mark, t.assessment_id, t.assessment_type, (t.assessment_type = 'Exams') AS is_exam
                               FROM assessment_marks m INNER JOIN assessment_types t ON t.assessment_id = m.assessment_id
                              WHERE m.student_id = ? AND m.session = ? AND m.term = ? AND t.assessment_type IS NOT NULL ORDER BY m.id");
        $st->execute([$studentId, $session, $term]);
        $out = [];
        foreach ($st as $m) {
            $sid = (int) $m['subject_id'];
            $out[$sid] ??= ['ca' => [], 'exam' => null];
            if ((int) $m['is_exam'] === 1) {
                $out[$sid]['exam'] ??= (float) $m['mark'];
            } else {
                $out[$sid]['ca'][] = ['id' => (int) $m['assessment_id'], 'name' => trim((string) $m['assessment_type']), 'mark' => (float) $m['mark']];
            }
        }
        return $out;
    }

    /** Said on the screen beside a subject whose exam mark has not been typed, or whose pupil was absent for it. */
    function result_no_exam_note(bool $waits = false, bool $absent = false): string
    {
        return '<small class="d-block text-muted no-print">' . ($absent ? 'Absent for the exam' : 'Exam not entered') . ($waits ? ($absent ? ', so not counted' : ', so not counted yet') : '') . '</small>';
    }

    /**
     * The marks table of a result page. $who: 'main' or 'second' class, for the highest score (result-highest.php);
     * $highClass: the class to compare with, when it is not the class whose subjects are listed.
     */
    function result_marks_table(PDO $pdo, $studentId, $classId, $session, $term, bool $past, string $who = 'main', $highClass = null): string
    {
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $scale = grading_scale($pdo, $session, $term);
        $best = grading_best_ca($pdo, $session, $term);
        $marks = result_term_marks($pdo, $studentId, $session, $term);
        $zero = absent_is_zero($pdo, $session, $term); // an absent exam counts as 0
        $rows = $picked = [];
        foreach (result_subjects($pdo, $classId, $session, $term, $studentId) as $s) {
            $m = $marks[(int) $s['id']] ?? ['ca' => [], 'exam' => null];
            $picked[] = ($pick = result_ca_pick($m['ca'], $best))['marks'];
            $abs = absent_of($pdo, $studentId, $s['id'], $session, $term);
            $abs['exam'] = $abs['exam'] && $m['exam'] === null;
            $e = $abs['exam'] && $zero ? 0.0 : $m['exam'];
            $rows[] = ['subject' => $s, 'pick' => $pick, 'exam' => $e, 'has' => $m['ca'] || $e !== null || ($zero && $abs['ca']), 'abs' => $abs];
        }
        $columns = result_ca_columns($pdo, $classId, $best, $picked);
        $exam = result_types($pdo, $classId)['exam'];
        $waits = result_exam_waits($pdo, $classId, $session, $term);
        $out = '<table class="table table-borderless table-hover" data-sum="TOTAL MARKS,SUBJECT GRADE" data-sum-none="No marks yet"><thead><tr><th>SUBJECTS</th>'
            . implode('', array_map(fn($n) => '<th>' . $h($n) . '</th>', $columns['heads'])) . '<th>' . $h($exam ?? 'Exams') . '</th><th>TOTAL MARKS</th><th>SUBJECT GRADE</th><th>HIGHEST SCORE</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $total = $r['pick']['sum'] + ($r['exam'] ?? 0);
            $high = result_highest_score($pdo, $past ? 'subjects' : $who, $highClass ?? $classId, $r['subject']['id'], $session, $term, 'Exams', $best);
            $out .= '<tr class="text-center"><td class="text-left">' . $h($r['subject']['subject']) . ($r['has'] && $r['exam'] === null && $exam !== null ? ' ' . result_no_exam_note($waits, $r['abs']['exam']) : '') . '</td>';
            foreach (result_ca_absent(result_ca_cells($r['pick']['marks'], $columns), $r['abs']['ca'], $columns) as $c) {
                $out .= '<td>' . $h($c) . '</td>';
            }
            $done = $r['has'] && !($waits && $r['exam'] === null);
            // A subject with no marks yet is left blank, as on the broadsheet, not graded as zero.
            $out .= '<td>' . ($r['abs']['exam'] ? 'ABS' : (!$r['has'] ? '' : ($r['exam'] === null ? '&mdash;' : result_mark_text($r['exam'])))) . '</td>'
                . '<td>' . ($r['has'] ? result_mark_text($total) : '') . '</td>'
                . '<td class="text-left">' . ($done ? grade_label($total, $scale) : '&mdash;') . '</td>'
                . '<td>' . ($done || $high > 0 ? result_mark_text($high) : '') . '</td></tr>';
        }
        return $out . '</tbody></table>';
    }

    /**
     * What is still to be typed for a term.
     *  - subjects: class id => [subject id => name], subjects in use without a single mark;
     *  - exam: student id => [subject id => ['subject', 'class_id', 'class', 'name' (of the pupil)]], C.A. marks but no exam mark.
     *    A pupil marked absent (ABS) for the exam is not in it: nothing is still to be typed there.
     * A class without an exam among its assessment types is not asked for one.
     */
    function result_missing(PDO $pdo, string $session, int $term): array
    {
        static $cache = [];
        if (isset($cache["$session|$term"])) {
            return $cache["$session|$term"];
        }
        $out = ['subjects' => [], 'exam' => []];
        $past = result_is_past_term($pdo, $session, $term);
        $until = null;
        if ($past) { // a subject added after that term was never taught in it
            try {
                $st = $pdo->prepare('SELECT end_date FROM academic_terms WHERE session = ? AND term_id = ?');
                $st->execute([$session, $term]);
                $until = (string) ($st->fetchColumn() ?: '');
            } catch (PDOException $e) {
                $until = '';
            }
        }
        $st = $pdo->prepare('SELECT b.id, TRIM(b.subject) AS subject, b.class_id, b.create_datetime FROM subjects b INNER JOIN classes c ON c.id = b.class_id
                              WHERE b.status = 1 AND b.id NOT IN (SELECT m.subject_id FROM assessment_marks m WHERE m.session = ? AND m.term = ?) ORDER BY b.subject');
        $st->execute([$session, $term]);
        foreach ($st as $b) {
            $t = result_types($pdo, $b['class_id']);
            if (($t['ca'] || $t['exam'] !== null) && (!$past || ($until !== '' && substr((string) $b['create_datetime'], 0, 10) <= $until))) {
                $out['subjects'][(int) $b['class_id']][(int) $b['id']] = $b['subject'];
            }
        }
        // This term's card lists the subjects of the pupil's class today, so marks left behind in an earlier class are not asked about.
        $st = $pdo->prepare("SELECT m.student_id, m.subject_id, TRIM(b.subject) AS subject, b.class_id, TRIM(c.class) AS class, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name
                               FROM assessment_marks m
                              INNER JOIN assessment_types t ON t.assessment_id = m.assessment_id AND t.assessment_type IS NOT NULL
                              INNER JOIN subjects b ON b.id = m.subject_id
                              INNER JOIN classes c ON c.id = b.class_id
                              INNER JOIN students s ON s.id = m.student_id
                              WHERE m.session = ? AND m.term = ?" . ($past ? '' : ' AND s.status = 1 AND (s.class_id = b.class_id OR s.`2ndClass_id` = b.class_id)') . "
                              GROUP BY m.student_id, m.subject_id, b.subject, b.class_id, c.class, s.firstName, s.lastName
                             HAVING MAX(t.assessment_type = 'Exams') = 0
                              ORDER BY b.subject, name");
        $st->execute([$session, $term]);
        foreach ($st as $m) {
            if (result_types($pdo, $m['class_id'])['exam'] !== null && !absent_exam($pdo, $m['student_id'], $m['subject_id'], $session, $term)) {
                $out['exam'][(int) $m['student_id']][(int) $m['subject_id']] = ['subject' => $m['subject'], 'class_id' => (int) $m['class_id'], 'class' => $m['class'], 'name' => $m['name']];
            }
        }
        return $cache["$session|$term"] = $out;
    }

    /**
     * Pupils (active) with marks and no exam mark missing: some marks, none of them a C.A. without its exam mark, and no
     * subject without marks in their class. 'no_exam' counts those with a missing exam mark, once exams have started that term.
     * @return array{done: int, no_exam: int}
     */
    function result_marks_done(PDO $pdo, string $session, int $term): array
    {
        $gone = result_missing($pdo, $session, $term);
        $st = $pdo->prepare("SELECT DISTINCT m.student_id, b.class_id FROM assessment_marks m INNER JOIN subjects b ON b.id = m.subject_id
                              INNER JOIN students s ON s.id = m.student_id AND s.status = 1 WHERE m.session = ? AND m.term = ?");
        $st->execute([$session, $term]);
        $done = [];
        foreach ($st as $m) {
            $id = (int) $m['student_id'];
            $done[$id] = ($done[$id] ?? !isset($gone['exam'][$id])) && !isset($gone['subjects'][(int) $m['class_id']]);
        }
        $st = $pdo->prepare("SELECT 1 FROM assessment_marks m INNER JOIN assessment_types t ON t.assessment_id = m.assessment_id
                              WHERE m.session = ? AND m.term = ? AND t.assessment_type = 'Exams' LIMIT 1");
        $st->execute([$session, $term]);
        return ['done' => count(array_filter($done)), 'no_exam' => $st->fetchColumn() ? count(array_intersect_key($gone['exam'], $done)) : 0];
    }
}

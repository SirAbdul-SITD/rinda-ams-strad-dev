<?php
/**
 * "Highest score" column on a student's result page.
 *
 * The page used to work this out with 2 queries per classmate per subject
 * (thousands of queries for a big second/Islamiyya class). This loads the
 * class's marks for the term in ONE query and does the same arithmetic in
 * PHP: for each student and subject, total = best N C.A. marks + the exam
 * mark; the highest score is the largest total in the class (0 if none).
 * Read-only: it never changes marks.
 */

/**
 * @param string $who 'main'   = students whose class_id is $classId
 *                    'second' = students whose class_id or 2ndClass_id is $classId
 *                    'subjects' = everyone with marks in $classId's subjects that
 *                                 term (past terms: classmates then, not today)
 */
function result_highest_score(PDO $pdo, string $who, $classId, $subjectId, $session, $term, string $exams, int $bestCa)
{
    static $cache = [];
    $key = implode('|', [$who, (string) $classId, (string) $session, (string) $term, $exams, $bestCa]);
    if (!isset($cache[$key])) {
        $cache[$key] = result_highest_scores_for_class($pdo, $who, $classId, $session, $term, $exams, $bestCa);
    }
    return $cache[$key][(string) $subjectId] ?? 0;
}

/** @return array<string, float|int> subject_id => highest total */
function result_highest_scores_for_class(PDO $pdo, string $who, $classId, $session, $term, string $exams, int $bestCa): array
{
    $params = [$exams, $session, $term, $classId];
    if ($who === 'subjects') {
        $filter = 'm.subject_id IN (SELECT sb.id FROM subjects sb WHERE sb.class_id = ?)';
    } elseif ($who === 'second') {
        $filter = 'm.student_id IN (SELECT s.id FROM students s WHERE s.class_id = ? OR s.`2ndClass_id` = ?)';
        $params[] = $classId;
    } else {
        $filter = 'm.student_id IN (SELECT s.id FROM students s WHERE s.class_id = ?)';
    }
    // Same join and filters as the old per-student queries. is_exam is NULL
    // when the type has no name; such rows were ignored by both old queries.
    $sql = "SELECT m.student_id, m.subject_id, m.mark, (t.assessment_type = ?) AS is_exam
              FROM assessment_marks m
             INNER JOIN assessment_types t ON m.assessment_id = t.assessment_id
             WHERE m.session = ? AND m.term = ?
               AND $filter
             ORDER BY m.id";
    $st = $pdo->prepare($sql);
    $st->execute($params);

    $ca = [];
    $exam = [];
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        if ($r['is_exam'] === null) {
            continue;
        }
        $sub = (string) $r['subject_id'];
        $stu = (string) $r['student_id'];
        if ((int) $r['is_exam'] === 1) {
            // The old query took the first exam row it found.
            if (!isset($exam[$sub][$stu])) {
                $exam[$sub][$stu] = $r['mark'];
            }
        } else {
            $ca[$sub][$stu][] = (float) $r['mark'];
        }
    }

    require_once __DIR__ . '/result-marks.php';
    $waits = result_exam_waits($pdo, $classId, $session, $term); // a pupil without the exam mark is not compared yet
    $zero = absent_is_zero($pdo, $session, $term); // an absent exam (ABS) is a mark of 0
    $highest = [];
    foreach (array_unique(array_merge(array_keys($ca), array_keys($exam))) as $sub) {
        $sub = (string) $sub;
        $max = 0;
        $students = array_unique(array_merge(array_keys($ca[$sub] ?? []), array_keys($exam[$sub] ?? [])));
        foreach ($students as $stu) {
            if ($waits && !isset($exam[$sub][$stu]) && !($zero && absent_exam($pdo, $stu, $sub, $session, $term))) {
                continue;
            }
            $marks = $ca[$sub][$stu] ?? [];
            rsort($marks, SORT_NUMERIC);
            $total = array_sum(array_slice($marks, 0, max(0, $bestCa)));
            $total += isset($exam[$sub][$stu]) ? $exam[$sub][$stu] : 0;
            if ($total > $max) {
                $max = $total;
            }
        }
        $highest[$sub] = $max;
    }
    return $highest;
}

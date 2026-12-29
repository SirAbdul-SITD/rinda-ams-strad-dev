<?php
// Class results broadsheet: every student in a class against every subject for
// one term, using the same rule as the report cards (best N C.A.s + exam,
// Settings > Grading). Used by broadsheet.php and ../export.php?type=results.
declare(strict_types=1);

require_once __DIR__ . '/../../includes/grading.php';
require_once __DIR__ . '/../../includes/result-class.php';
require_once __DIR__ . '/../../includes/result-marks.php';

/**
 * @return array{subjects: array<int,string>, students: list<array>, class: ?string, waits: bool}
 *   students[i] = [id, admission_no, name, scores => [subject_id => total|null], total, average, position, grades => [...],
 *                  no_exam => [subject_id => true] where C.A. marks have no exam mark]
 *   waits = true when such a subject is not graded or counted until the exam mark is typed (result_exam_waits)
 */
function broadsheet_build(PDO $pdo, int $classId, string $session, int $term): array
{
    $scale = grading_scale($pdo, $session, $term);
    $best = grading_best_ca($pdo, $session, $term);

    $cls = $pdo->prepare('SELECT class FROM classes WHERE id = ?');
    $cls->execute([$classId]);
    $className = $cls->fetchColumn();

    $subjects = [];
    foreach (result_subjects($pdo, $classId, $session, $term) as $r) {
        $subjects[(int) $r['id']] = trim($r['subject']);
    }

    // Students: those marked in this class that term, plus those in the class now (current session only).
    $st = $pdo->prepare("SELECT DISTINCT s.id, s.admission_no, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name
        FROM students s
        WHERE s.id IN (SELECT m.student_id FROM assessment_marks m WHERE m.class_id = ? AND m.session = ? AND m.term = ?)
           OR (s.status = 1 AND (s.class_id = ? OR s.`2ndClass_id` = ?)
               AND ? = (SELECT curr_session FROM general_settings LIMIT 1))
        ORDER BY name");
    $st->execute([$classId, $session, $term, $classId, $classId, $session]);
    $students = $st->fetchAll(PDO::FETCH_ASSOC);

    $waits = result_exam_waits($pdo, $classId, $session, $term);
    // All marks for those students in this class's subjects, that term.
    $marks = [];
    if ($students && $subjects) {
        $ids = array_map(fn($s) => (int) $s['id'], $students);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $sin = implode(',', array_fill(0, count($subjects), '?'));
        $q = $pdo->prepare("SELECT m.student_id, m.subject_id, m.mark, t.assessment_type
            FROM assessment_marks m INNER JOIN assessment_types t ON t.assessment_id = m.assessment_id
            WHERE m.session = ? AND m.term = ? AND m.student_id IN ($in) AND m.subject_id IN ($sin)");
        $q->execute(array_merge([$session, $term], $ids, array_keys($subjects)));
        foreach ($q as $m) {
            $k = $m['assessment_type'] === 'Exams' || ($waits && strcasecmp(trim((string) $m['assessment_type']), 'Exams') === 0) ? 'exam' : 'ca';
            $marks[(int) $m['student_id']][(int) $m['subject_id']][$k][] = (float) $m['mark'];
        }
    }

    $hasExam = result_types($pdo, $classId)['exam'] !== null;
    $out = [];
    foreach ($students as $s) {
        $sid = (int) $s['id'];
        $scores = [];
        $grades = $noExam = [];
        $sum = 0.0;
        $taken = 0;
        foreach ($subjects as $subId => $_) {
            $m = $marks[$sid][$subId] ?? null;
            if ($m === null) {
                $scores[$subId] = null;
                $grades[$subId] = '';
                continue;
            }
            $ca = $m['ca'] ?? [];
            rsort($ca);
            $total = array_sum(array_slice($ca, 0, $best)) + (float) ($m['exam'][0] ?? 0);
            $scores[$subId] = $total;
            $grades[$subId] = '';
            if ($hasExam && !isset($m['exam'])) {
                $noExam[$subId] = true;
                if ($waits) {
                    continue;
                }
            }
            $band = grade_for($total, $scale);
            $grades[$subId] = $band ? $band['grade'] : '';
            $sum += $total;
            $taken++;
        }
        $out[] = ['id' => $sid, 'admission_no' => (string) $s['admission_no'], 'name' => $s['name'],
            'scores' => $scores, 'grades' => $grades, 'no_exam' => $noExam, 'total' => $sum, 'subjects_taken' => $taken,
            'average' => $taken ? $sum / $taken : null, 'position' => null];
    }

    // Position by average (students with no marks are not ranked); ties share a position.
    $ranked = array_filter($out, fn($r) => $r['average'] !== null);
    uasort($ranked, fn($a, $b) => $b['average'] <=> $a['average']);
    $pos = 0;
    $prev = null;
    $i = 0;
    foreach ($ranked as $k => $r) {
        $i++;
        if ($prev === null || abs($r['average'] - $prev) > 0.0001) {
            $pos = $i;
            $prev = $r['average'];
        }
        $out[$k]['position'] = $pos;
    }

    return ['subjects' => $subjects, 'students' => $out, 'class' => $className === false ? null : (string) $className, 'waits' => $waits];
}

function broadsheet_ordinal(?int $n): string
{
    if ($n === null) {
        return '';
    }
    $s = ['th', 'st', 'nd', 'rd'];
    $v = $n % 100;
    return $n . ($s[($v - 20) % 10] ?? $s[$v] ?? $s[0]);
}

/** Sends the broadsheet as a spreadsheet download (super-admin export.php and admin broadsheet). */
function broadsheet_download(PDO $pdo, int $classId, string $session, int $term): void
{
    require_once __DIR__ . '/../../includes/spreadsheet.php';
    $data = broadsheet_build($pdo, $classId, $session, $term);
    $header = ['Position', 'Admission no', 'Student'];
    foreach ($data['subjects'] as $s) {
        $header[] = $s;
        $header[] = $s . ' grade';
    }
    array_push($header, 'Total', 'Average', 'Subjects with marks');
    $rows = [];
    foreach ($data['students'] as $r) {
        $line = [broadsheet_ordinal($r['position']), $r['admission_no'], $r['name']];
        foreach ($data['subjects'] as $sid => $_) {
            $line[] = $r['scores'][$sid] === null ? '' : round($r['scores'][$sid], 2);
            $line[] = $r['grades'][$sid];
        }
        array_push($line, round($r['total'], 2), $r['average'] === null ? '' : round($r['average'], 2), $r['subjects_taken']);
        $rows[] = $line;
    }
    $name = preg_replace('/[^A-Za-z0-9]+/', '-', (string) $data['class']) . '-' . str_replace('/', '-', $session) . "-term$term";
    sheet_download("results-$name.csv", $header, $rows);
}

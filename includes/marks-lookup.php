<?php
/**
 * Marks for the marking pages, loaded once per page instead of once per box.
 *
 * The marking grids (Mark by Subject / Mark by Student and their "past results"
 * versions) used to run one query per student per assessment type, each one
 * scanning assessment_marks. marks_cell() loads every mark the grid needs in a
 * single read the first time it is called, then answers from memory.
 * Read only: nothing here writes to assessment_marks or changes the table.
 * Where a box has more than one row (old duplicates), the oldest row wins,
 * the same row save-marks.php updates.
 */

if (!function_exists('marks_cell')) {
    /**
     * @param string $by 'subject' (one subject, every student) or 'student' (one student, every subject)
     * @return array{mark: mixed}|false  like PDOStatement::fetch() on the old per-box query
     */
    function marks_cell(PDO $pdo, string $by, $studentId, $subjectId, $assessmentId, $session, $term)
    {
        static $cache = [];
        $key = $by === 'student'
            ? 'st|' . (int) $studentId . '|' . $session . '|' . (int) $term
            : 'su|' . (int) $subjectId . '|' . $session . '|' . (int) $term;
        if (!isset($cache[$key])) {
            $sql = 'SELECT id, student_id, subject_id, assessment_id, mark FROM assessment_marks WHERE '
                . ($by === 'student' ? 'student_id' : 'subject_id') . ' = ? AND session = ? AND term = ? ORDER BY id';
            $st = $pdo->prepare($sql);
            $st->execute([(int) ($by === 'student' ? $studentId : $subjectId), (string) $session, (int) $term]);
            $map = [];
            foreach ($st as $r) {
                $k = (int) $r['student_id'] . '|' . (int) $r['subject_id'] . '|' . (int) $r['assessment_id'];
                $map[$k] ??= $r; // oldest row wins
            }
            $cache[$key] = $map;
        }
        return $cache[$key][(int) $studentId . '|' . (int) $subjectId . '|' . (int) $assessmentId] ?? false;
    }
}

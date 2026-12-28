<?php
// A subject's teacher can be stored in two places: subjects.assigned (set from
// Academics and the Assessments dashboard) and assigned_subjects (older
// Academics > Subjects assign). The staff portal accepts either, so assigning,
// replacing and removing a teacher must keep both in step, or a removed
// teacher would keep access. Marks and past results are never touched here.

if (!function_exists('subject_teacher_names_sql')) {
    /** SQL for a column with the names of every teacher of subject alias $s. */
    function subject_teacher_names_sql(string $s = 's'): string
    {
        return "(SELECT GROUP_CONCAT(DISTINCT TRIM(CONCAT(TRIM(stt.first_name), ' ', TRIM(stt.last_name))) SEPARATOR ', ')
                   FROM staffs stt
                  WHERE stt.id = $s.assigned
                     OR stt.id IN (SELECT ast.teacher_id FROM assigned_subjects ast WHERE ast.subject_id = $s.id))";
    }

    /** Teacher ids linked to a subject in either place. */
    function subject_teacher_ids(PDO $pdo, int $subjectId): array
    {
        $st = $pdo->prepare('SELECT assigned FROM subjects WHERE id = ?');
        $st->execute([$subjectId]);
        $ids = [];
        $a = $st->fetchColumn();
        if ($a !== false && $a !== null && (int) $a > 0) {
            $ids[] = (int) $a;
        }
        $st = $pdo->prepare('SELECT teacher_id FROM assigned_subjects WHERE subject_id = ?');
        $st->execute([$subjectId]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $t) {
            $ids[] = (int) $t;
        }
        return array_values(array_unique(array_filter($ids)));
    }

    /** Make $teacherId the only teacher of the subject. */
    function subject_teacher_set(PDO $pdo, int $subjectId, int $teacherId, int $by): void
    {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE subjects SET assigned = ?, modified_by = ? WHERE id = ?')->execute([$teacherId, $by, $subjectId]);
            $pdo->prepare('DELETE FROM assigned_subjects WHERE subject_id = ?')->execute([$subjectId]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Take every teacher off the subject. Returns how many were removed. */
    function subject_teacher_clear(PDO $pdo, int $subjectId, int $by): int
    {
        $n = count(subject_teacher_ids($pdo, $subjectId));
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE subjects SET assigned = NULL, modified_by = ? WHERE id = ?')->execute([$by, $subjectId]);
            $pdo->prepare('DELETE FROM assigned_subjects WHERE subject_id = ?')->execute([$subjectId]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return $n;
    }
}

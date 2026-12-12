<?php
/**
 * Staff portal: which marks and results the logged-in teacher may change.
 * Used by the save handlers so a teacher can't save for another class or
 * subject by changing the ids sent with the form. Same rules as the pages:
 *  - marks: the class teacher of the subject's class, or the subject's
 *    teacher (set on the subject, or in assigned_subjects);
 *  - result remarks/info: a class teacher of the student's class (main or
 *    second, today or the class they were in that term).
 * Read only.
 */

if (!function_exists('staff_can_mark_subject')) {
    function staff_can_mark_subject(PDO $pdo, $teacherId, $subjectId): bool
    {
        $st = $pdo->prepare('SELECT 1 FROM subjects s
                              WHERE s.id = :sid
                                AND (s.assigned = :me
                                     OR s.class_id IN (SELECT ac.class_id FROM assigned_classes ac WHERE ac.teacher_id = :me2)
                                     OR s.id IN (SELECT asub.subject_id FROM assigned_subjects asub WHERE asub.teacher_id = :me3))
                              LIMIT 1');
        $st->execute([
            ':sid' => (int) $subjectId,
            ':me' => (int) $teacherId,
            ':me2' => (int) $teacherId,
            ':me3' => (int) $teacherId,
        ]);
        return (bool) $st->fetchColumn();
    }
}

if (!function_exists('staff_can_remark_student')) {
    function staff_can_remark_student(PDO $pdo, $teacherId, $studentId, $session, $term): bool
    {
        $st = $pdo->prepare('SELECT s.*, c.class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
        $st->execute([(int) $studentId]);
        $student = $st->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            return false;
        }
        $classIds = [(int) ($student['class_id'] ?? 0), (int) ($student['2ndClass_id'] ?? 0)];
        require_once __DIR__ . '/../../includes/result-class.php';
        $rc = result_term_classes($pdo, $student, $session, $term);
        $classIds[] = (int) ($rc['class_id'] ?? 0);
        $classIds[] = (int) ($rc['second_id'] ?? 0);
        $classIds = array_values(array_unique(array_filter($classIds)));
        if (!$classIds) {
            return false;
        }
        $in = implode(',', array_fill(0, count($classIds), '?'));
        $chk = $pdo->prepare("SELECT 1 FROM assigned_classes WHERE teacher_id = ? AND class_id IN ($in) LIMIT 1");
        $chk->execute(array_merge([(int) $teacherId], $classIds));
        return (bool) $chk->fetchColumn();
    }
}

// Opened directly: nothing to show.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

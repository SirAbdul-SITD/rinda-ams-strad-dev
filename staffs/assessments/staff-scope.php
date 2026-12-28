<?php
/**
 * Staff portal: which marks and results the logged-in teacher may change.
 * Used by the save handlers so a teacher can't save for another class or
 * subject by changing the ids sent with the form. Same rules as the pages:
 *  - marks: the class teacher of the subject's class, or the subject's
 *    teacher (set on the subject, or in assigned_subjects);
 *  - result remarks/info: a class teacher of the student's class (main or
 *    second, today or the class they were in that term);
 *  - pupil details: a class the teacher is class teacher of or teaches a subject in.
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
        // The class of a past term (read from that term's marks) counts only when
        // the student has marks of a term that really is past: the database treats
        // "2025/2026 " (trailing space) or term "01" as equal to the current ones,
        // and marks of the current term must not open this rule.
        $cur = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $past = $pdo->prepare('SELECT 1 FROM assessment_marks m
                                WHERE m.student_id = ? AND m.session = ? AND m.term = ?
                                  AND NOT (m.session = ? AND m.term = ?) LIMIT 1');
        $past->execute([(int) $studentId, (string) $session, (string) $term,
            (string) ($cur['curr_session'] ?? ''), (int) ($cur['term_id'] ?? 0)]);
        if ($past->fetchColumn()) {
            $rc = result_term_classes($pdo, $student, $session, $term);
            $classIds[] = (int) ($rc['class_id'] ?? 0);
            $classIds[] = (int) ($rc['second_id'] ?? 0);
        }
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

if (!function_exists('staff_teaches_class')) {
    /**
     * True when the teacher is a class teacher of the class or teaches one of its
     * subjects that is still in use (set on the subject, or in assigned_subjects): the classes whose
     * pupils the staff pages list for them.
     */
    function staff_teaches_class(PDO $pdo, $teacherId, $classId): bool
    {
        $classId = (int) $classId;
        if ($classId < 1) {
            return false;
        }
        $st = $pdo->prepare('SELECT 1 FROM assigned_classes WHERE teacher_id = :me AND class_id = :cid
                             UNION
                             SELECT 1 FROM subjects s
                              WHERE s.class_id = :cid2 AND s.status = 1
                                AND (s.assigned = :me2
                                     OR s.id IN (SELECT asub.subject_id FROM assigned_subjects asub WHERE asub.teacher_id = :me3))
                             LIMIT 1');
        $st->execute([
            ':me' => (int) $teacherId,
            ':cid' => $classId,
            ':cid2' => $classId,
            ':me2' => (int) $teacherId,
            ':me3' => (int) $teacherId,
        ]);
        return (bool) $st->fetchColumn();
    }
}

if (!function_exists('staff_class_ids')) {
    /** Every class staff_teaches_class() is true for: class teacher of it, or teaching one of its subjects. */
    function staff_class_ids(PDO $pdo, $teacherId): array
    {
        $st = $pdo->prepare('SELECT class_id FROM assigned_classes WHERE teacher_id = ?
                             UNION
                             SELECT s.class_id FROM subjects s
                              WHERE s.status = 1
                                AND (s.assigned = ? OR s.id IN (SELECT asub.subject_id FROM assigned_subjects asub WHERE asub.teacher_id = ?))');
        $st->execute([(int) $teacherId, (int) $teacherId, (int) $teacherId]);
        return array_values(array_filter(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN))));
    }
}

/**
 * True when the student belongs to the class of that subject: in it today
 * (main or second class) or, for a past term, already holding marks in that
 * class's subjects for that session and term - the students the marks pages
 * list (includes/result-class.php). Read-only.
 */
if (!function_exists('staff_pupil_in_subject_class')) {
    function staff_pupil_in_subject_class(PDO $pdo, $studentId, $subjectId, $session, $term): bool
    {
        $st = $pdo->prepare('SELECT 1 FROM subjects sb
                              INNER JOIN students s ON (s.class_id = sb.class_id OR s.`2ndClass_id` = sb.class_id)
                              WHERE sb.id = ? AND s.id = ? LIMIT 1');
        $st->execute([(int) $subjectId, (int) $studentId]);
        if ($st->fetchColumn()) {
            return true;
        }
        require_once __DIR__ . '/../../includes/result-class.php';
        if (!result_is_past_term($pdo, $session, $term)) {
            return false;
        }
        // Marks of the current term never count here, however the session or
        // term is written in the request ("2025/2026 " with a space, term "01":
        // the database treats those as equal to the current ones), so this
        // stays a rule about past terms only.
        $cur = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $st = $pdo->prepare('SELECT 1 FROM assessment_marks m
                              WHERE m.student_id = ? AND m.session = ? AND m.term = ?
                                AND NOT (m.session = ? AND m.term = ?)
                                AND m.subject_id IN (SELECT sb2.id FROM subjects sb2
                                                      WHERE sb2.class_id = (SELECT sb.class_id FROM subjects sb WHERE sb.id = ?))
                              LIMIT 1');
        $st->execute([(int) $studentId, (string) $session, (string) $term,
            (string) ($cur['curr_session'] ?? ''), (int) ($cur['term_id'] ?? 0), (int) $subjectId]);
        return (bool) $st->fetchColumn();
    }
}

// Opened directly: nothing to show.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

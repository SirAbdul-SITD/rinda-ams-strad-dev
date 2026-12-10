<?php
/**
 * Which class a student was in for a past term, for "View Past Results".
 *
 * Result pages used the class the student is in today, so after a promotion a
 * past term listed the new class's subjects and the old marks did not show.
 * Subjects belong to one class, so the classes of the subjects the student has
 * marks in for that session and term are the classes they were in then.
 * Read-only: it never changes marks or students.
 *
 * For the current session and term nothing changes: the student's own class is used.
 */

/**
 * @return array{past: bool, class_id: mixed, class: mixed, second_id: mixed, from_marks: bool}
 */
function result_term_classes(PDO $pdo, array $student, $session, $term): array
{
    $out = [
        'past' => false,
        'class_id' => $student['class_id'] ?? null,
        'class' => $student['class'] ?? null,
        'second_id' => $student['2ndClass_id'] ?? null,
        'from_marks' => false,
    ];

    try {
        $cur = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        return $out;
    }
    if ((string) ($cur['curr_session'] ?? '') === (string) $session && (string) ($cur['term_id'] ?? '') === (string) $term) {
        return $out;
    }
    $out['past'] = true;

    $st = $pdo->prepare('SELECT sb.class_id, c.class, c.section_id, COUNT(*) AS n
                           FROM assessment_marks m
                          INNER JOIN subjects sb ON sb.id = m.subject_id
                          INNER JOIN classes c ON c.id = sb.class_id
                          WHERE m.student_id = ? AND m.session = ? AND m.term = ?
                          GROUP BY sb.class_id, c.class, c.section_id
                          ORDER BY n DESC, sb.class_id');
    $st->execute([$student['id'], $session, $term]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        return $out; // No marks that term: keep today's class.
    }

    // The second (e.g. Islamiyya) class is told apart from the main one by its section.
    $secondSection = null;
    if ((int) ($student['multiClass'] ?? 0) === 1 && !empty($student['2ndClass_id'])) {
        $s = $pdo->prepare('SELECT section_id FROM classes WHERE id = ?');
        $s->execute([$student['2ndClass_id']]);
        $secondSection = $s->fetchColumn();
        $secondSection = $secondSection === false ? null : (string) $secondSection;
    }

    $out['from_marks'] = true;
    $main = null;
    $second = null;
    foreach ($rows as $r) {
        $isSecond = $secondSection !== null && (string) $r['section_id'] === $secondSection;
        if ($isSecond && $second === null) {
            $second = $r;
        } elseif (!$isSecond && $main === null) {
            $main = $r;
        }
    }
    if ($main) {
        $out['class_id'] = $main['class_id'];
        $out['class'] = $main['class'];
    }
    if ($second) {
        $out['second_id'] = $second['class_id'];
    }
    return $out;
}

/** Puts the term's classes onto $student so the rest of the page uses them. */
function result_apply_term_classes(array $student, array $rc): array
{
    $student['current_class_id'] = $student['class_id'] ?? null;
    $student['class_id'] = $rc['class_id'];
    $student['class'] = $rc['class'];
    $student['2ndClass_id'] = $rc['second_id'];
    return $student;
}

/**
 * "Number in class". Current term: students in the class today (as before).
 * Past term: students who had marks in that class's subjects that term.
 */
function result_class_size(PDO $pdo, $classId, $session, $term, bool $past): int
{
    if ($past) {
        $st = $pdo->prepare('SELECT COUNT(DISTINCT m.student_id) FROM assessment_marks m
                              WHERE m.session = ? AND m.term = ?
                                AND m.subject_id IN (SELECT id FROM subjects WHERE class_id = ?)');
        $st->execute([$session, $term, $classId]);
        $n = (int) $st->fetchColumn();
        if ($n > 0) {
            return $n;
        }
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE class_id = ?');
    $st->execute([$classId]);
    return (int) $st->fetchColumn();
}

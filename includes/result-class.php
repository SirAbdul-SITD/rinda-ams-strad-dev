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

/** True unless $session/$term is the current one in School & Term. */
function result_is_past_term(PDO $pdo, $session, $term): bool
{
    static $cur = null;
    if ($cur === null) {
        try {
            $cur = $pdo->query('SELECT curr_session, term_id FROM general_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            return false;
        }
    }
    // Compared the way the database compares them when it looks up marks: the session
    // ignores letter case and spaces at the end, the term is a number ('01' and ' 1' are
    // term 1). Another spelling of the current term is therefore still the current term.
    if (!is_scalar($session) || !is_scalar($term)) {
        return true;
    }
    $sameSession = strcasecmp(rtrim((string) ($cur['curr_session'] ?? '')), rtrim((string) $session)) === 0;
    $sameTerm = is_numeric($cur['term_id'] ?? null) && (float) $cur['term_id'] === (float) trim((string) $term);
    return !($sameSession && $sameTerm);
}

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

    if (!result_is_past_term($pdo, $session, $term)) {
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
    if (!empty($student['2ndClass_id'])) {
        $s = $pdo->prepare('SELECT section_id FROM classes WHERE id = ?');
        $s->execute([$student['2ndClass_id']]);
        $secondSection = $s->fetchColumn();
        $secondSection = $secondSection === false ? null : (string) $secondSection;
    } else {
        // A pupil who has left Islamiyyah since then keeps both parts of the old report cards.
        $s = $pdo->query("SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1")->fetchColumn();
        $islamiyyah = (string) ($s === false ? 3 : $s);
        $s = $pdo->prepare('SELECT section_id FROM classes WHERE id = ?');
        $s->execute([(int) ($student['class_id'] ?? 0)]);
        if ((string) $s->fetchColumn() !== $islamiyyah || count(array_unique(array_column($rows, 'section_id'))) > 1) {
            $secondSection = $islamiyyah;
        }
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
 * "Number in class". Current term: active students in the class today.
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
    $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE class_id = ? AND status = 1');
    $st->execute([$classId]);
    return (int) $st->fetchColumn();
}

/**
 * The subjects of $classId to list for one session and term, the same on every
 * result page, marks page and broadsheet: the class's subjects in use now, plus
 * any removed since that still hold marks for that term (of $studentId, or of
 * anyone when it is null), so those marks are never hidden.
 */
function result_subjects(PDO $pdo, $classId, $session, $term, $studentId = null): array
{
    $sql = 'SELECT s.*, s.id AS subject_id, c.class FROM subjects s INNER JOIN classes c ON c.id = s.class_id
             WHERE s.class_id = ?
               AND (s.status = 1 OR s.id IN (SELECT m.subject_id FROM assessment_marks m WHERE m.session = ? AND m.term = ?'
        . ($studentId === null ? '' : ' AND m.student_id = ?') . '))
             ORDER BY s.subject ASC';
    $params = [(string) $classId, (string) $session, (int) $term];
    if ($studentId !== null) {
        $params[] = (int) $studentId;
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Edit Past Results, by subject: the students who were in $classId in a past
 * term (they have marks in that class's subjects then), whatever class they
 * are in now and including students who have since left. Null for the
 * current term or when nobody has marks yet, so the page uses today's list.
 */
function past_term_class_students(PDO $pdo, $classId, $session, $term): ?array
{
    if (!result_is_past_term($pdo, $session, $term)) {
        return null;
    }
    $st = $pdo->prepare('SELECT s.* FROM students s
                          WHERE s.id IN (SELECT DISTINCT m.student_id FROM assessment_marks m
                                          WHERE m.session = ? AND m.term = ?
                                            AND m.subject_id IN (SELECT sb.id FROM subjects sb WHERE sb.class_id = ?))
                          ORDER BY s.firstName ASC, s.lastName ASC');
    $st->execute([$session, $term, $classId]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    return $rows ?: null;
}

/**
 * Edit Past Results, by student: one row per student per class they had marks
 * in that term (main and Islamiyya), with the class they were in then.
 * $teacherId limits it to classes that teacher is assigned to (staff portal).
 * Null for the current term or when the term has no marks.
 */
function past_term_student_rows(PDO $pdo, $session, $term, $teacherId = null): ?array
{
    if (!result_is_past_term($pdo, $session, $term)) {
        return null;
    }
    $sql = "SELECT s.admission_no, s.id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class, c.id AS class_id,
                   (SELECT GROUP_CONCAT(DISTINCT TRIM(CONCAT(TRIM(u.first_name), ' ', TRIM(u.last_name))) ORDER BY u.first_name SEPARATOR ', ')
                      FROM assigned_classes a INNER JOIN staffs u ON u.id = a.teacher_id WHERE a.class_id = c.id) AS teacher_name
              FROM (SELECT DISTINCT m.student_id, sb.class_id
                      FROM assessment_marks m INNER JOIN subjects sb ON sb.id = m.subject_id
                     WHERE m.session = ? AND m.term = ?) x
             INNER JOIN students s ON s.id = x.student_id
             INNER JOIN classes c ON c.id = x.class_id";
    $params = [$session, $term];
    if ($teacherId !== null) {
        $sql .= ' WHERE c.id IN (SELECT a2.class_id FROM assigned_classes a2 WHERE a2.teacher_id = ?)';
        $params[] = $teacherId;
    }
    $st = $pdo->prepare($sql . ' ORDER BY s.firstName ASC, s.lastName ASC, c.class ASC');
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    return $rows ?: null;
}

/**
 * Edit Past Results, by student: which class's subjects to show. The class
 * picked in the list if the student belongs to it (now, or by their marks that
 * term); otherwise, for a past term, the class they were in then; otherwise
 * their class today.
 */
function past_term_student_class(PDO $pdo, array $student, $session, $term, $picked)
{
    $picked = (int) $picked;
    if ($picked > 0) {
        if (in_array($picked, [(int) ($student['class_id'] ?? 0), (int) ($student['2ndClass_id'] ?? 0)], true)) {
            return $picked;
        }
        $st = $pdo->prepare('SELECT 1 FROM assessment_marks m INNER JOIN subjects sb ON sb.id = m.subject_id
                              WHERE m.student_id = ? AND m.session = ? AND m.term = ? AND sb.class_id = ? LIMIT 1');
        $st->execute([$student['id'], $session, $term, $picked]);
        if ($st->fetchColumn()) {
            return $picked;
        }
    }
    $rc = result_term_classes($pdo, $student, $session, $term);
    return $rc['class_id'];
}

/**
 * What the attendance register holds for a student in one term, to help whoever
 * fills in "Days Present" on the result (nothing is filled in for them). Needs the
 * term's dates from the academic calendar. Null when there is nothing to show.
 * @return array{present: int, marked: int}|null
 */
function result_register_days(PDO $pdo, $studentId, $session, $term): ?array
{
    try {
        $st = $pdo->prepare("SELECT COUNT(DISTINCT IF(a.status = 'Present', a.date, NULL)) AS present, COUNT(DISTINCT a.date) AS marked
                               FROM attendance a
                              INNER JOIN academic_terms t ON a.date BETWEEN t.start_date AND t.end_date
                              WHERE a.student_id = ? AND t.session = ? AND t.term_id = ?");
        $st->execute([(int) $studentId, (string) $session, (int) $term]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return null; // Table not there yet.
    }
    return $r && (int) $r['marked'] > 0 ? ['present' => (int) $r['present'], 'marked' => (int) $r['marked']] : null;
}

/**
 * The remarks form sends all five remarks at once, and a teacher and a head can
 * have it open together. $was holds the remarks as they were when the form was
 * opened: one the sender did not touch keeps what is saved now, so nobody wipes
 * a remark someone else has just written.
 * @param array<string, string> $values column => posted remark
 */
function result_remarks_merge(PDO $pdo, $studentId, $session, $term, array $values, $was): array
{
    if (!is_array($was)) {
        return $values;
    }
    $st = $pdo->prepare('SELECT * FROM result_info WHERE student_id = ? AND session = ? AND term = ? LIMIT 1');
    $st->execute([(int) $studentId, (string) $session, (string) $term]);
    $now = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $norm = static fn($v) => trim(str_replace("\r\n", "\n", (string) $v));
    foreach ($values as $col => $v) {
        if (isset($was[$col]) && is_string($was[$col]) && $norm($was[$col]) === $norm($v)) {
            $values[$col] = (string) ($now[$col] ?? '');
        }
    }
    return $values;
}

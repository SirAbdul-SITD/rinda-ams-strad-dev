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

    /** Writes the only teacher of the subject (0 = nobody) in both places, inside the caller's transaction and without telling anyone. */
    function subject_teacher_write(PDO $pdo, int $subjectId, int $teacherId, int $by): void
    {
        $pdo->prepare('UPDATE subjects SET assigned = ?, modified_by = ? WHERE id = ?')->execute([$teacherId ?: null, $by, $subjectId]);
        $pdo->prepare('DELETE FROM assigned_subjects WHERE subject_id = ?')->execute([$subjectId]);
    }

    /** Make $teacherId the only teacher of the subject. */
    function subject_teacher_set(PDO $pdo, int $subjectId, int $teacherId, int $by): void
    {
        $old = subject_teacher_ids($pdo, $subjectId);
        $pdo->beginTransaction();
        try {
            subject_teacher_write($pdo, $subjectId, $teacherId, $by);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        subject_teacher_told($pdo, $subjectId, $old, $teacherId, $by);
    }

    /** Take every teacher off the subject. Returns how many were removed. */
    function subject_teacher_clear(PDO $pdo, int $subjectId, int $by): int
    {
        $old = subject_teacher_ids($pdo, $subjectId);
        $pdo->beginTransaction();
        try {
            subject_teacher_write($pdo, $subjectId, 0, $by);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        subject_teacher_told($pdo, $subjectId, $old, 0, $by);
        return count($old);
    }

    // ---------- Telling the teachers

    /** The staff member who is doing this, who needs no notice (0 in the super admin portal, whose ids are not staff ids). */
    function duty_me(int $by): int
    {
        return basename(dirname((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''), 2)) === 'super-admin' ? 0 : $by;
    }

    /** Tells the new teacher of a subject and those who no longer teach it. $new = 0: nobody took over. */
    function subject_teacher_told(PDO $pdo, int $subjectId, array $old, int $new, int $by): void
    {
        try {
            require_once __DIR__ . '/notices.php';
            $me = duty_me($by);
            $st = $pdo->prepare('SELECT TRIM(s.subject) AS subject, TRIM(c.class) AS class FROM subjects s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
            $st->execute([$subjectId]);
            $s = $st->fetch(PDO::FETCH_ASSOC);
            $what = $s['subject'] . ($s['class'] ? ' in ' . $s['class'] : '');
            $page = ['staffs' => 'academics/subjects.php', 'admin' => 'academics/subjects.php'];
            if ($new && $new !== $me && !in_array($new, $old, true)) {
                // Often several one after the other: one line, which says how many there are now.
                $st = $pdo->prepare('SELECT COUNT(*) FROM subjects s WHERE s.status = 1 AND (s.assigned = ? OR s.id IN (SELECT a.subject_id FROM assigned_subjects a WHERE a.teacher_id = ?))');
                $st->execute([$new, $new]);
                $n = (int) $st->fetchColumn();
                notice_drop($pdo, 'duty', 'off' . $subjectId, 'staff', [$new]); // given back
                notice($pdo, 'duty', 'staff', [$new], 'New subject', "You now teach $what." . ($n > 1 ? " You have $n subjects in all." : ''), $page, 'subjects');
            }
            foreach (array_diff($old, [$new, $me]) as $x) { // the line that said the opposite
                $pdo->prepare("DELETE FROM app_notices WHERE who = 'staff' AND user_id = ? AND kind = 'duty' AND ref = 'subjects' AND read_at IS NULL AND LOCATE(?, body) = 1")->execute([$x, "You now teach $what."]);
            }
            notice($pdo, 'duty', 'staff', array_diff($old, [$new, $me]), 'Subject change', "You no longer teach $what.", $page, 'off' . $subjectId);
        } catch (Throwable $e) {
            error_log('subject_teacher_told: ' . $e->getMessage());
        }
    }

    /** Who holds this class now: position 1 = class teacher, 2 = assistant. Read it before a change. */
    function class_teacher_ids(PDO $pdo, int $classId, int $pos): array
    {
        $st = $pdo->prepare('SELECT teacher_id FROM assigned_classes WHERE class_id = ? AND pos = ?');
        $st->execute([$classId, $pos]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Tells the new class teacher (or assistant) and those who were taken off. $new = 0: nobody took over. */
    function class_teacher_told(PDO $pdo, int $classId, int $pos, array $old, int $new, int $by): void
    {
        try {
            require_once __DIR__ . '/notices.php';
            $me = duty_me($by);
            $st = $pdo->prepare('SELECT TRIM(class) FROM classes WHERE id = ?');
            $st->execute([$classId]);
            $what = 'the ' . ($pos === 2 ? 'assistant ' : '') . 'class teacher of ' . ($st->fetchColumn() ?: 'a class') . '.';
            $page = ['staffs' => 'academics/classes.php', 'admin' => 'academics/classes.php'];
            if ($new && $new !== $me && !in_array($new, $old, true)) {
                notice($pdo, 'duty', 'staff', [$new], 'New class', "You are now $what", $page, "class$classId-$pos");
            }
            notice($pdo, 'duty', 'staff', array_diff($old, [$new, $me]), 'Class change', "You are no longer $what", $page, "class$classId-$pos");
        } catch (Throwable $e) {
            error_log('class_teacher_told: ' . $e->getMessage());
        }
    }
}

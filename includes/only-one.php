<?php
/**
 * A teacher with one class, or one subject, goes straight to it on the pages that ask for one first.
 * The pages that open in this way do not point Back at the list, or Back would lead straight here again.
 */
require_once __DIR__ . '/assignments.php';

if (!function_exists('only_one')) {
    /** The id when the list has exactly one row, else 0. */
    function only_one(array $rows): int
    {
        return count($rows) === 1 ? (int) reset($rows)['id'] : 0;
    }

    /** The only subject this teacher enters marks for (own, or of their class), else 0. */
    function only_subject(PDO $pdo, int $staff): int
    {
        try {
            $st = $pdo->prepare('SELECT s.id FROM subjects s INNER JOIN classes c ON c.id = s.class_id WHERE s.status = 1 AND c.status = 1
                AND (s.assigned = ? OR s.class_id IN (SELECT class_id FROM assigned_classes WHERE teacher_id = ?) OR s.id IN (SELECT subject_id FROM assigned_subjects WHERE teacher_id = ?)) LIMIT 2');
            $st->execute([$staff, $staff, $staff]);
            return only_one($st->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $e) {
            error_log('only_subject: ' . $e->getMessage());
            return 0;
        }
    }

    /** The only class this teacher is class teacher or assistant of, else 0. */
    function only_class(PDO $pdo, int $staff): int
    {
        try {
            $st = $pdo->prepare('SELECT DISTINCT c.id FROM classes c INNER JOIN assigned_classes a ON a.class_id = c.id WHERE a.teacher_id = ? AND c.status = 1 LIMIT 2');
            $st->execute([$staff]);
            return only_one($st->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $e) {
            error_log('only_class: ' . $e->getMessage());
            return 0;
        }
    }

    /** Sends a teacher with one subject from the list to its marks. Before any output. */
    function only_subject_go(PDO $pdo, int $staff): void
    {
        if ($id = only_subject($pdo, $staff)) {
            header('Location: subject-assessment.php?subject=' . $id);
            exit;
        }
    }
}

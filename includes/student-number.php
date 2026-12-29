<?php
/**
 * Finds a student by admission number, also when the number was saved with a space in front or behind (typed or
 * imported long ago). Only reads: the saved number stays as it is.
 */
declare(strict_types=1);

if (!function_exists('student_ids_by_number')) {
    /** The number without spaces around it, small letters. */
    function student_number_plain(string $no): string
    {
        return mb_strtolower((string) preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', mb_scrub($no, 'UTF-8')));
    }

    /** Ids of the students with this number: first the one that is written exactly like this, spaces included. */
    function student_ids_by_number(PDO $pdo, $no): array
    {
        $plain = is_string($no) ? student_number_plain($no) : '';
        if ($plain === '') {
            return [];
        }
        $st = $pdo->prepare('SELECT id, admission_no FROM students WHERE admission_no = ? ORDER BY id');
        $st->execute([$no]);
        $rows = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        if (!$rows) {
            $st = $pdo->prepare('SELECT id, admission_no FROM students WHERE admission_no LIKE ? ORDER BY id');
            $st->execute(['%' . addcslashes($plain, '\\%_') . '%']);
            $rows = array_filter($st->fetchAll(PDO::FETCH_KEY_PAIR), static fn($saved) => student_number_plain((string) $saved) === $plain);
        }
        $same = array_keys(array_filter($rows, static fn($saved) => $saved === $no));
        return array_map('intval', array_values(array_unique(array_merge($same, array_keys($rows)))));
    }

    /** The id of the student with this number, or 0. */
    function student_id_by_number(PDO $pdo, $no): int
    {
        return student_ids_by_number($pdo, $no)[0] ?? 0;
    }
}

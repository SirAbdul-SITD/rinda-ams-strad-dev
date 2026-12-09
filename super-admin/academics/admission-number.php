<?php
// Shared admission-number generator (Admit New Student, Grant Admission).
// Uses the highest number already issued, so a deleted or out-of-order
// student never causes a duplicate.
declare(strict_types=1);

const ADMISSION_PREFIX = 'GHA/2017/';

function next_admission_no(PDO $pdo): string
{
    $stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(admission_no, ?) AS UNSIGNED))
        FROM students WHERE admission_no LIKE ?");
    $stmt->execute([strlen(ADMISSION_PREFIX) + 1, ADMISSION_PREFIX . '%']);
    $next = (int) $stmt->fetchColumn() + 1;
    return ADMISSION_PREFIX . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

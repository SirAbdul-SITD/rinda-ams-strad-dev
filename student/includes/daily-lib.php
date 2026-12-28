<?php
/** Small helpers for the homework pages: only homework that is really this student's. */
require_once __DIR__ . '/../../includes/assignments.php';

/** One homework from the student's own list (with class name), or null: another class's, and last year's, are not found. */
function daily_homework(PDO $pdo, array $student, int $id): ?array
{
    foreach (asg_for_student($pdo, $student) as $a) {
        if ((int) $a['id'] === $id) {
            return asg_get($pdo, $id);
        }
    }
    return null;
}

/** Largest file this server takes, in words: "20 MB", or less when PHP is set lower. */
function daily_file_limit(): string
{
    $max = 20 * 1048576;
    foreach (['upload_max_filesize', 'post_max_size'] as $k) {
        $raw = trim((string) ini_get($k));
        $n = (float) $raw * (['G' => 1073741824, 'M' => 1048576, 'K' => 1024][strtoupper(substr($raw, -1))] ?? 1);
        $max = $n > 0 ? min($max, $n) : $max;
    }
    return $max >= 1048576 ? round($max / 1048576, 1) . ' MB' : max(1, (int) round($max / 1024)) . ' KB';
}

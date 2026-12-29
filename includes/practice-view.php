<?php
/**
 * Exam practice of JSS and SS (practice.php), besides the rounds themselves: the subjects a pupil chose to have first, and how often and
 * how well a pupil practises, for the parent and the school. The Common Entrance has the same in entrance-practice.php.
 *
 * practice_subjects: one row for each pupil who chose, subjects = JSON list of question files. Without the table nobody has chosen.
 */
declare(strict_types=1);

require_once __DIR__ . '/entrance-practice.php';

/** Files of the subjects this pupil chose. */
function pr_chosen(PDO $pdo, int $studentId): array
{
    try {
        $v = json_decode((string) (cbt_rows($pdo, 'SELECT subjects FROM practice_subjects WHERE student_id = ?', [$studentId])[0]['subjects'] ?? ''), true);
    } catch (PDOException $e) {
        return []; // no table yet
    }
    return is_array($v) ? array_values(array_filter($v, 'is_string')) : [];
}

/** Saves them. The same table is in new database/migrations_cleanup.sql. */
function pr_choose(PDO $pdo, int $studentId, array $files): void
{
    $save = static function () use ($pdo, $studentId, $files): void {
        $pdo->prepare('INSERT INTO practice_subjects (student_id, subjects, saved_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE subjects = VALUES(subjects), saved_at = VALUES(saved_at)')
            ->execute([$studentId, json_encode(array_values($files)), date('Y-m-d H:i:s')]);
    };
    try {
        $save();
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S02' || $pdo->inTransaction()) {
            throw $e;
        }
        $pdo->exec('CREATE TABLE IF NOT EXISTS practice_subjects (
            student_id INT NOT NULL PRIMARY KEY,
            subjects TEXT NOT NULL,
            saved_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        $save();
    }
}

/**
 * Subjects in the order that helps this pupil: [files to show first, all others]. First: those practised, the last one on top (the 4 latest,
 * and every chosen one), then chosen ones not practised yet. $rounds: finished rounds, newest first.
 */
function pr_subject_order(array $banks, array $rounds, array $chosen): array
{
    $used = [];
    foreach ($rounds as $r) {
        $file = (string) (pr_items($r)[0][0] ?? '');
        if (isset($banks[$file])) {
            $used[$file] = true;
        }
    }
    $used = array_keys($used);
    $chosen = array_values(array_intersect(array_keys($banks), $chosen));
    $first = array_merge(array_filter($used, static fn($f) => in_array($f, $chosen, true) || in_array($f, array_slice($used, 0, 4), true)), array_diff($chosen, $used));
    return [array_values($first), array_values(array_diff(array_keys($banks), $first))];
}

// ---------- For the parent and the school ----------

/** Is JSS and SS exam practice open for a pupil of this class? $row: class_id and class (its name). */
function pr_open_for(PDO $pdo, array $row): bool
{
    return sp_feature($pdo, 'practice') && in_array((int) ($row['class_id'] ?? 0), sp_classes($pdo), true) && pr_level($row) !== '';
}

/** Classes that have it: [id => name], in school order; for a teacher only the own ones (class teacher or a subject there). */
function pr_classes(PDO $pdo, ?int $staffId = null): array
{
    if (!sp_classes($pdo) || !sp_feature($pdo, 'practice')) {
        return [];
    }
    $out = [];
    foreach (cbt_rows($pdo, 'SELECT id, TRIM(class) AS class FROM classes WHERE status = 1 ORDER BY class') as $c) {
        if (pr_open_for($pdo, ['class_id' => $c['id'], 'class' => $c['class']])) {
            $out[(int) $c['id']] = $c['class'];
        }
    }
    uasort($out, static fn($a, $b) => [sp_level($a) ?? 99, $a] <=> [sp_level($b) ?? 99, $b]);
    return $staffId === null || !$out ? $out
        : array_intersect_key($out, array_flip(array_map('intval', array_merge(sp_own_classes($pdo, $staffId), array_column(asg_subjects($pdo, $staffId), 'class_id')))));
}

/** Finished rounds of one pupil without those of the Common Entrance, newest first. */
function pr_school_history(PDO $pdo, int $studentId, int $limit = 200): array
{
    try {
        return cbt_rows($pdo, 'SELECT * FROM practice_rounds WHERE student_id = ? AND exam <> ? AND finished_at IS NOT NULL ORDER BY finished_at DESC, id DESC LIMIT ' . max(1, $limit), [$studentId, CE_EXAM]);
    } catch (PDOException $e) {
        error_log('pr_school_history: ' . $e->getMessage());
        return [];
    }
}

/** For the parent's page of one child. '' where it is not open. The caller has checked that it is their child. */
function pr_parent_block(PDO $pdo, array $child): string
{
    if ((int) ($child['status'] ?? 0) !== 1 || !pr_open_for($pdo, $child)) {
        return '';
    }
    return ce_parent_html($child, pr_school_history($pdo, (int) $child['id']), 'practice', 'Exam practice',
        'can practise for ' . (pr_level($child) === 'ss' ? 'WAEC, NECO and JAMB' : 'the BECE') . ' in the student portal, under Exam practice.');
}

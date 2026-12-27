<?php
// Shared helpers for enrolling a student in a paid school service
// (breakfast, lunch, shuttle, IEP, shadow teacher, Islamiyyah).

/** The student's parent (from Academics > Parents), or null if none is linked. */
function membership_parent_id(PDO $pdo, int $student_id): ?int
{
    try {
        $stmt = $pdo->prepare('SELECT parent_id FROM parent_student WHERE student_id = ? ORDER BY status DESC, parent_student_id ASC LIMIT 1');
        $stmt->execute([$student_id]);
        $id = $stmt->fetchColumn();
        return $id ? (int) $id : null;
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Enroll a student for the current session (and term, where the table has one).
 * $cfg: table, plan_col (e.g. 'iep_id'), fee_col ('fee' or 'fare'), per_term (bool),
 *       extra (column => value, optional), whole (durations that last the session, optional), label (for messages).
 * Returns ['type' => 'success'|'error', 'message' => ...].
 */
function membership_enroll(PDO $pdo, array $cfg, int $plan_id, int $student_id, float $fee, string $session, int $term): array
{
    $label = $cfg['label'];
    if ($plan_id <= 0 || $student_id <= 0) {
        return ['type' => 'error', 'message' => "Please select both a student and a $label plan."];
    }
    if ($fee < 0) {
        return ['type' => 'error', 'message' => 'The fee cannot be negative.'];
    }
    $per_term = $cfg['per_term'] ?? true;
    $table = $cfg['table'];

    try {
        $sql = "SELECT id FROM `$table` WHERE student_id = ? AND session = ?" . ($per_term ? ' AND term = ?' : '');
        $args = $per_term ? [$student_id, $session, $term] : [$student_id, $session];
        if ($per_term && !empty($cfg['whole'])) {
            // Bought for the whole session in an earlier term.
            $sql = str_replace(' AND term = ?', ' AND (term = ? OR (term < ? AND duration IN (' . implode(', ', array_fill(0, count($cfg['whole']), '?')) . ')))', $sql);
            $args = array_merge($args, [$term], $cfg['whole']);
        }
        $check = $pdo->prepare($sql);
        $check->execute($args);
        if ($check->fetchColumn()) {
            return ['type' => 'error', 'message' => 'That student is already enrolled for this ' . ($per_term ? 'term' : 'session') . '.'];
        }

        $cols = [$cfg['plan_col'] => $plan_id, 'parent_id' => membership_parent_id($pdo, $student_id),
                 'student_id' => $student_id, $cfg['fee_col'] => $fee, 'session' => $session, 'status' => 'Unpaid'];
        if ($per_term) {
            $cols['term'] = $term;
        }
        $cols += $cfg['extra'] ?? [];

        $names = implode(', ', array_map(fn($c) => "`$c`", array_keys($cols)));
        $marks = implode(', ', array_fill(0, count($cols), '?'));
        $pdo->prepare("INSERT INTO `$table` ($names) VALUES ($marks)")->execute(array_values($cols));
        return ['type' => 'success', 'message' => "Student enrolled in $label."];
    } catch (PDOException $e) {
        error_log("membership_enroll($table): " . $e->getMessage());
        return ['type' => 'error', 'message' => 'Unable to enroll the student. Please try again.'];
    }
}

/** Unenroll (delete) a membership row; refuses once money has been recorded against it. */
function membership_remove(PDO $pdo, string $table, int $id): array
{
    try {
        $stmt = $pdo->prepare("SELECT paid_amount FROM `$table` WHERE id = ?");
        $stmt->execute([$id]);
        $paid = $stmt->fetchColumn();
        if ($paid === false) {
            return ['type' => 'error', 'message' => 'That enrolment no longer exists.'];
        }
        if ((float) $paid > 0) {
            return ['type' => 'error', 'message' => 'This student has payments recorded, so the enrolment cannot be removed.'];
        }
        $pdo->prepare("DELETE FROM `$table` WHERE id = ?")->execute([$id]);
        return ['type' => 'success', 'message' => 'Enrolment removed.'];
    } catch (PDOException $e) {
        error_log("membership_remove($table): " . $e->getMessage());
        return ['type' => 'error', 'message' => 'Unable to remove the enrolment. Please try again.'];
    }
}

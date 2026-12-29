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
 *       extra (column => value, optional), kind (breakfast, lunch, iep, shadow or shuttle: the same rule as in the
 *       parents' portal, so another week or another plan can be added), label (for messages).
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

    require_once __DIR__ . '/../../includes/service-plans.php';
    $locked = false;
    try {
        $locked = service_lock($pdo, $student_id); // two people enrolling the same child at once
        if (!$locked) {
            return ['type' => 'error', 'message' => 'Please try again in a moment.'];
        }
        $kind = (string) ($cfg['kind'] ?? '');
        if ($kind !== '' && $kind !== 'shuttle') {
            $st = $pdo->prepare("SELECT TRIM(CONCAT(firstName, ' ', lastName)) FROM students WHERE id = ?");
            $st->execute([$student_id]);
            $name = $st->fetchColumn() ?: 'That student';
            if (service_term_covered($pdo, $kind, $student_id, $session, $term)) {
                return ['type' => 'error', 'message' => "$name already has " . strtolower($label) . ' for this term.'];
            }
            if (service_already_subscribed($pdo, $kind, $plan_id, $student_id, $session, $term, (string) ($cfg['extra']['duration'] ?? ''))) {
                return ['type' => 'error', 'message' => "$name is already on this plan."
                    . (in_array($kind, ['breakfast', 'lunch'], true) ? ' Mark it as paid before you add it again.' : '')];
            }
            if (in_array($kind, ['iep', 'shadow'], true)) { // a plan for the term and another for the year would be charged twice
                $o = $pdo->prepare("SELECT term, duration FROM `$table` WHERE student_id = ? AND session = ? AND term <= ?");
                $o->execute([$student_id, $session, $term]);
                foreach ($o->fetchAll(PDO::FETCH_ASSOC) as $m) {
                    $len = service_length($kind, $m['duration']);
                    if ($len === 'session' || ($len === 'term' && (int) $m['term'] === $term)) {
                        return ['type' => 'error', 'message' => "$name already has $label for this term. Remove that enrolment first if the plan is wrong."];
                    }
                }
            }
        } else {
            $sql = "SELECT id FROM `$table` WHERE student_id = ? AND session = ?" . ($per_term ? ' AND term = ?' : '');
            $args = $per_term ? [$student_id, $session, $term] : [$student_id, $session];
            if ($kind === 'shuttle') { // a child can use one route on weekdays and another for Saturday lessons
                $sql .= " AND `{$cfg['plan_col']}` = ?";
                $args[] = $plan_id;
            }
            $check = $pdo->prepare($sql);
            $check->execute($args);
            if ($check->fetchColumn()) {
                return ['type' => 'error', 'message' => 'That student is already enrolled ' . ($kind === 'shuttle' ? 'on this route ' : '') . 'for this ' . ($per_term ? 'term' : 'session') . '.'];
            }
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
    } finally {
        if ($locked) {
            service_lock($pdo, $student_id, false);
        }
    }
}

/** Unenroll (delete) a membership row; refuses once money has been recorded against it. */
function membership_remove(PDO $pdo, string $table, int $id): array
{
    try {
        $pdo->beginTransaction(); // locked, so that a payment recorded at this moment is not lost with it
        $stmt = $pdo->prepare("SELECT paid_amount FROM `$table` WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $paid = $stmt->fetchColumn();
        if ($paid === false) {
            $pdo->rollBack();
            return ['type' => 'error', 'message' => 'That enrolment no longer exists.'];
        }
        if ((float) $paid > 0) {
            $pdo->rollBack();
            return ['type' => 'error', 'message' => 'This student has payments recorded, so the enrolment cannot be removed.'];
        }
        $pdo->prepare("DELETE FROM `$table` WHERE id = ?")->execute([$id]);
        $pdo->commit();
        return ['type' => 'success', 'message' => 'Enrolment removed.'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("membership_remove($table): " . $e->getMessage());
        return ['type' => 'error', 'message' => 'Unable to remove the enrolment. Please try again.'];
    }
}

<?php
// One way to put a pupil in Islamiyyah, used by the parent portal (own child)
// and by the owner's Enroll into Islamiyyah, so both sides give the same
// result: the class membership, the invoices, the subscription record and the
// "already enrolled" test. Whether the caller may act on this pupil is checked
// by the page that calls it.

require_once __DIR__ . '/../../includes/school-refs.php';

if (!function_exists('islamiyyah_enrol')) {
    /** Id of the Islamiyyah section. */
    function islamiyyah_section_id(PDO $pdo): int
    {
        $id = $pdo->query("SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1")->fetchColumn();
        return $id === false ? 3 : (int) $id;
    }

    /**
     * The Islamiyyah section as parents see it, or null when the school has none. (The plain id above
     * falls back to 3, which at some schools is an ordinary section; here it must have Islamiyyah fees.)
     */
    function islamiyyah_offered_section(PDO $pdo): ?int
    {
        static $known = null; // the menu and the page both ask
        if ($known === null) {
            $id = $pdo->query("SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1")->fetchColumn();
            if ($id === false) {
                $id = $pdo->query('SELECT 1 FROM classes c INNER JOIN islamiyyah_fees f ON f.class_id = c.id WHERE c.section_id = 3 LIMIT 1')->fetchColumn() ? 3 : 0;
            }
            $known = (int) $id;
        }
        return $known ?: null;
    }

    /**
     * The invoices an enrolment makes: [fee row, amount, validity, term] each.
     * Used for the bill itself and for the price shown before enrolling, so they always agree.
     */
    function islamiyyah_bill(array $fees, int $term): array
    {
        $lines = [];
        foreach ($fees as $fee) {
            $perTerm = [1 => (float) $fee['first_term'], 2 => (float) $fee['second_term'], 3 => (float) $fee['third_term']];
            if (array_sum($perTerm) == 0) {
                if ((float) $fee['annual'] > 0) {
                    $lines[] = [$fee, (float) $fee['annual'], 'Annual', $term]; // annual-only fee: once
                }
                continue;
            }
            for ($t = $term; $t <= 3; $t++) {
                if ($perTerm[$t] > 0) {
                    $lines[] = [$fee, $perTerm[$t], 'Per Term', $t];
                }
            }
        }
        return $lines;
    }

    /** The fees that apply to a class: school fees for the days chosen, and every other fee. */
    function islamiyyah_fees_for(PDO $pdo, int $classId, string $days): array
    {
        $feeType = $days === 'Weekdays & Weekends' ? 'School Fees (Weekdays & Weekends)' : 'School Fees (Weekends)';
        $st = $pdo->prepare("SELECT id, type, first_term, second_term, third_term, annual FROM islamiyyah_fees
            WHERE class_id = ? AND (type = ? OR type NOT LIKE 'School Fees%') ORDER BY id");
        $st->execute([$classId, $feeType]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Islamiyyah classes a parent can enrol in: active, with fees set. */
    function islamiyyah_open_classes(PDO $pdo): array
    {
        $section = islamiyyah_offered_section($pdo);
        if ($section === null) {
            return [];
        }
        $st = $pdo->prepare('SELECT c.id, c.class FROM classes c WHERE c.section_id = ? AND c.status = 1
            AND EXISTS (SELECT 1 FROM islamiyyah_fees f WHERE f.class_id = c.id) ORDER BY c.class');
        $st->execute([$section]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Show Islamiyyah in this parent's menu? Yes when a class is open, or their child already attends. */
    function islamiyyah_in_menu(?PDO $pdo, int $parentId): bool
    {
        if (!$pdo) {
            return false;
        }
        try {
            if (islamiyyah_open_classes($pdo)) {
                return true;
            }
            $section = islamiyyah_offered_section($pdo);
            if ($section === null) {
                return false;
            }
            $st = $pdo->prepare('SELECT 1 FROM students s
                INNER JOIN parent_student p ON p.student_id = s.id AND p.parent_id = ? AND p.status = 1
                INNER JOIN classes c ON c.id IN (s.class_id, s.`2ndClass_id`) AND c.section_id = ?
                WHERE s.status = 1 LIMIT 1');
            $st->execute([$parentId, $section]);
            return (bool) $st->fetchColumn();
        } catch (Throwable $e) {
            error_log('islamiyyah menu: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Enrol and invoice for the rest of the session. Everything is saved or
     * nothing is. Returns ['success' => bool, 'message' => string, 'name' => ?, 'amount' => ?].
     */
    function islamiyyah_enrol(PDO $pdo, int $studentId, int $classId, string $days, string $session, int $term, ?int $parentId = null): array
    {
        $no = fn(string $m): array => ['success' => false, 'message' => $m];
        $term = max(1, min(3, $term));
        // Two requests at the same moment (double click, or parent and school together) take turns.
        $lock = 'isl_enrol_' . $studentId;
        $lk = $pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lk->execute([$lock]);
        if ((int) $lk->fetchColumn() !== 1) {
            return $no('Please try again in a moment.');
        }
        try {
            $st = $pdo->prepare("SELECT s.id, s.class_id, s.`2ndClass_id` AS second_id, s.multiClass, c2.section_id AS second_section,
                    CONCAT(s.firstName, ' ', s.lastName) AS full_name
                FROM students s LEFT JOIN classes c2 ON c2.id = s.`2ndClass_id`
                WHERE s.id = ? AND s.status = 1");
            $st->execute([$studentId]);
            $student = $st->fetch(PDO::FETCH_ASSOC);
            if (!$student) {
                return $no('Student not found.');
            }
            $section = islamiyyah_section_id($pdo);
            $st = $pdo->prepare('SELECT 1 FROM classes WHERE id = ? AND section_id = ?');
            $st->execute([$classId, $section]);
            if (!$st->fetchColumn()) {
                return $no('Please choose an Islamiyyah class.');
            }

            // Already enrolled = has an Islamiyyah invoice for this session: one for an
            // Islamiyyah class, or one that matches a fee on the Islamiyyah fee list (the
            // class test still works after the school deletes a fee and adds it again).
            // A second class left from an earlier session does not block a new enrolment, and neither does
            // a cancelled invoice or a one-off item (an excursion).
            $dup = $pdo->prepare("SELECT COUNT(*) FROM fees_invoices fi
                WHERE fi.student_id = ? AND fi.session = ? AND fi.term >= ? AND COALESCE(fi.validity, '') <> 'One-off' AND NOT (COALESCE(fi.status, '') = 'Cancelled' AND fi.amount = 0)
                  AND (EXISTS (SELECT 1 FROM islamiyyah_fees f WHERE f.id = fi.fee_id AND f.type = fi.type AND f.class_id = fi.class_id)
                    OR EXISTS (SELECT 1 FROM classes c WHERE c.id = fi.class_id AND c.section_id = ?))");
            // An annual fee is invoiced once, in the term of enrolment, so earlier terms count for it.
            $dup->execute([$studentId, $session, $term, $section]);
            $annual = $pdo->prepare("SELECT COUNT(*) FROM fees_invoices fi INNER JOIN classes c ON c.id = fi.class_id AND c.section_id = ?
                WHERE fi.student_id = ? AND fi.session = ? AND fi.validity = 'Annual' AND NOT (COALESCE(fi.status, '') = 'Cancelled' AND fi.amount = 0)");
            $annual->execute([$section, $studentId, $session]);
            if ((int) $dup->fetchColumn() > 0 || (int) $annual->fetchColumn() > 0) {
                return $no($student['full_name'] . ' is already enrolled in Islamiyyah for this session.');
            }
            if (!empty($student['second_id']) && $student['second_section'] !== null && (int) $student['second_section'] !== $section) {
                return $no($student['full_name'] . ' already attends a second class. Remove that class first, then enroll in Islamiyyah.');
            }

            $fees = islamiyyah_fees_for($pdo, $classId, $days);
            if (!$fees) {
                return $no('No Islamiyyah fees are set for this class yet.');
            }

            $pdo->beginTransaction();
            // A pupil whose own class is this Islamiyyah class needs no second class.
            // (multiClass marks a pupil with two classes: report cards, ID cards and promotion read it.)
            if ((int) $student['class_id'] !== $classId) {
                $pdo->prepare('UPDATE students SET `2ndClass_id` = ?, multiClass = 1 WHERE id = ?')->execute([$classId, $studentId]);
            }

            $insert = $pdo->prepare('INSERT INTO fees_invoices (fee_id, invoice_ref, student_id, class_id, type, amount, validity, session, term)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $total = 0.0;
            $made = [];
            foreach (islamiyyah_bill($fees, $term) as [$fee, $amount, $validity, $t]) {
                $insert->execute([(int) $fee['id'], new_invoice_ref($pdo), $studentId, $classId,
                    $fee['type'], $amount, $validity, $session, $t]);
                $made[] = (int) $pdo->lastInsertId();
                $total += $amount;
            }
            $schoolFeeId = null;
            foreach ($fees as $fee) {
                if (strpos((string) $fee['type'], 'School Fees') === 0) {
                    $schoolFeeId = (int) $fee['id'];
                }
            }

            $member = 0;
            $byParent = $parentId;
            // Subscription record, so Islamiyyah shows in the school's counts.
            try {
                if ($parentId === null) {
                    $st = $pdo->prepare('SELECT parent_id FROM parent_student WHERE student_id = ? AND status = 1 ORDER BY parent_student_id LIMIT 1');
                    $st->execute([$studentId]);
                    $parentId = (int) $st->fetchColumn() ?: null;
                }
                $pdo->prepare("INSERT INTO islamiyyah_members (islamiyyah_id, fee, student_id, parent_id, session, status) VALUES (?, ?, ?, ?, ?, 'Unpaid')")
                    ->execute([$schoolFeeId ?? (int) $fees[0]['id'], $total, $studentId, $parentId, $session]);
                $member = (int) $pdo->lastInsertId();
            } catch (PDOException $e) {
                error_log('islamiyyah enrol: subscription record not saved: ' . $e->getMessage());
            }
            $pdo->commit();
            if ($byParent !== null) { // the parent may take it back today (dashboard/cancel-signup.php)
                require_once __DIR__ . '/../../includes/service-signup.php';
                service_signup_note($pdo, 'islamiyyah', $member, $studentId, $byParent, ['invoices' => $made, 'class' => $classId, 'second_set' => (int) $student['class_id'] !== $classId,
                    'second_before' => $student['second_id'] === null ? null : (int) $student['second_id'], 'multi_before' => (int) $student['multiClass']]);
            }
            return ['success' => true, 'message' => $student['full_name'] . ' was enrolled in Islamiyyah. Fees invoiced: ₦' . number_format($total, 2),
                'name' => $student['full_name'], 'amount' => $total];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('islamiyyah enrol: ' . $e->getMessage());
            return $no('Something went wrong and the enrolment was not saved. Please try again.');
        } finally {
            try {
                $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
            } catch (Throwable $ignored) {
            }
        }
    }
}

<?php
// One way to put a pupil in Islamiyyah, used by the parent portal (own child)
// and by the owner's Enroll into Islamiyyah, so both sides give the same
// result: the class membership, the invoices, the subscription record and the
// "already enrolled" test. Whether the caller may act on this pupil is checked
// by the page that calls it.

if (!function_exists('islamiyyah_enrol')) {
    /** Id of the Islamiyyah section. */
    function islamiyyah_section_id(PDO $pdo): int
    {
        $id = $pdo->query("SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1")->fetchColumn();
        return $id === false ? 3 : (int) $id;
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
            $st = $pdo->prepare("SELECT s.id, s.class_id, s.`2ndClass_id` AS second_id, c2.section_id AS second_section,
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
            // A second class left from an earlier session does not block a new enrolment.
            $dup = $pdo->prepare("SELECT COUNT(*) FROM fees_invoices fi
                WHERE fi.student_id = ? AND fi.session = ? AND fi.term >= ?
                  AND (EXISTS (SELECT 1 FROM islamiyyah_fees f WHERE f.id = fi.fee_id AND f.type = fi.type AND f.class_id = fi.class_id)
                    OR EXISTS (SELECT 1 FROM classes c WHERE c.id = fi.class_id AND c.section_id = ?))");
            // An annual fee is invoiced once, in the term of enrolment, so earlier terms count for it.
            $dup->execute([$studentId, $session, $term, $section]);
            $annual = $pdo->prepare("SELECT COUNT(*) FROM fees_invoices fi INNER JOIN classes c ON c.id = fi.class_id AND c.section_id = ?
                WHERE fi.student_id = ? AND fi.session = ? AND fi.validity = 'Annual'");
            $annual->execute([$section, $studentId, $session]);
            if ((int) $dup->fetchColumn() > 0 || (int) $annual->fetchColumn() > 0) {
                return $no($student['full_name'] . ' is already enrolled in Islamiyyah for this session.');
            }
            if (!empty($student['second_id']) && $student['second_section'] !== null && (int) $student['second_section'] !== $section) {
                return $no($student['full_name'] . ' already attends a second class. Remove that class first, then enroll in Islamiyyah.');
            }

            // School fees depend on the days chosen; every other Islamiyyah fee always applies.
            $feeType = $days === 'Weekdays & Weekends' ? 'School Fees (Weekdays & Weekends)' : 'School Fees (Weekends)';
            $st = $pdo->prepare("SELECT id, type, first_term, second_term, third_term, annual FROM islamiyyah_fees
                WHERE class_id = ? AND (type = ? OR type NOT LIKE 'School Fees%') ORDER BY id");
            $st->execute([$classId, $feeType]);
            $fees = $st->fetchAll(PDO::FETCH_ASSOC);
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
            $bill = function (array $fee, float $amount, string $validity, int $t) use ($insert, $studentId, $classId, $session, &$total): void {
                if ($amount > 0) {
                    $insert->execute([(int) $fee['id'], 'GHA_inv' . time() . bin2hex(random_bytes(3)), $studentId, $classId,
                        $fee['type'], $amount, $validity, $session, $t]);
                    $total += $amount;
                }
            };
            $schoolFeeId = null;
            foreach ($fees as $fee) {
                if (strpos((string) $fee['type'], 'School Fees') === 0) {
                    $schoolFeeId = (int) $fee['id'];
                }
                $perTerm = [1 => (float) $fee['first_term'], 2 => (float) $fee['second_term'], 3 => (float) $fee['third_term']];
                if (array_sum($perTerm) == 0) {
                    $bill($fee, (float) $fee['annual'], 'Annual', $term); // annual-only fee: once
                    continue;
                }
                for ($t = $term; $t <= 3; $t++) {
                    $bill($fee, $perTerm[$t], 'Per Term', $t);
                }
            }

            // Subscription record, so Islamiyyah shows in the school's counts.
            try {
                if ($parentId === null) {
                    $st = $pdo->prepare('SELECT parent_id FROM parent_student WHERE student_id = ? AND status = 1 ORDER BY parent_student_id LIMIT 1');
                    $st->execute([$studentId]);
                    $parentId = (int) $st->fetchColumn() ?: null;
                }
                $pdo->prepare("INSERT INTO islamiyyah_members (islamiyyah_id, fee, student_id, parent_id, session, status) VALUES (?, ?, ?, ?, ?, 'Unpaid')")
                    ->execute([$schoolFeeId ?? (int) $fees[0]['id'], $total, $studentId, $parentId, $session]);
            } catch (PDOException $e) {
                error_log('islamiyyah enrol: subscription record not saved: ' . $e->getMessage());
            }
            $pdo->commit();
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

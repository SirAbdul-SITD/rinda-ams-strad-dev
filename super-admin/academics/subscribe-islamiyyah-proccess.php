<?php
// Academics > Enroll into Islamiyyah: put an existing student in an Islamiyyah
// class and invoice the Islamiyyah fees for the rest of this session.
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

header('Content-Type: application/json');

function islamiyyah_fail(string $message): void
{
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

$student_id = (int) ($_POST['id'] ?? 0);
$class_id = (int) ($_POST['class'] ?? 0);
$days = (string) ($_POST['days'] ?? '');

if ($student_id <= 0 || $class_id <= 0 || $days === '') {
    islamiyyah_fail('Please select a student, an Islamiyyah class and the days.');
}

try {
    $stmt = $pdo->prepare("SELECT id, CONCAT(firstName, ' ', lastName) AS full_name, `2ndClass_id` FROM students WHERE id = ? AND status = 1");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) {
        islamiyyah_fail('Student not found.');
    }
    if (!empty($student['2ndClass_id'])) {
        islamiyyah_fail($student['full_name'] . ' is already enrolled in Islamiyyah.');
    }

    $stmt = $pdo->prepare("SELECT c.id FROM classes c
        WHERE c.id = ? AND c.section_id = COALESCE((SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1), 3)");
    $stmt->execute([$class_id]);
    if (!$stmt->fetchColumn()) {
        islamiyyah_fail('Please choose an Islamiyyah class.');
    }

    // School fees depend on the days chosen; every other Islamiyyah fee (e.g. Essentials) always applies
    $fee_type = ($days === 'Weekdays & Weekends') ? 'School Fees (Weekdays & Weekends)' : 'School Fees (Weekends)';
    $stmt = $pdo->prepare("SELECT id, type, first_term, second_term, third_term, annual
        FROM islamiyyah_fees
        WHERE class_id = ? AND (type = ? OR type NOT LIKE 'School Fees%')");
    $stmt->execute([$class_id, $fee_type]);
    $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$fees) {
        islamiyyah_fail('No Islamiyyah fees are set for this class yet. Add them under Administration > Islamiyyah first.');
    }

    $current_term = max(1, min(3, (int) $term));

    $pdo->beginTransaction();

    $pdo->prepare("UPDATE students SET `2ndClass_id` = ? WHERE id = ?")->execute([$class_id, $student_id]);

    $insert = $pdo->prepare("INSERT INTO fees_invoices
        (fee_id, invoice_ref, student_id, class_id, type, amount, validity, session, term)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $grand_total = 0.0;
    $school_fee_id = null;
    foreach ($fees as $fee) {
        $per_term = [1 => (float) $fee['first_term'], 2 => (float) $fee['second_term'], 3 => (float) $fee['third_term']];
        if (strpos($fee['type'], 'School Fees') === 0) {
            $school_fee_id = (int) $fee['id'];
        }

        if (array_sum($per_term) == 0) {
            // Annual-only fee: invoice it once, in the current term
            if ((float) $fee['annual'] > 0) {
                $insert->execute([$fee['id'], 'GHA_inv' . time() . bin2hex(random_bytes(3)), $student_id, $class_id, $fee['type'], (float) $fee['annual'], 'Annual', $curr_session, $current_term]);
                $grand_total += (float) $fee['annual'];
            }
            continue;
        }

        for ($t = $current_term; $t <= 3; $t++) {
            if ($per_term[$t] > 0) {
                $insert->execute([$fee['id'], 'GHA_inv' . time() . bin2hex(random_bytes(3)), $student_id, $class_id, $fee['type'], $per_term[$t], 'Per Term', $curr_session, $t]);
                $grand_total += $per_term[$t];
            }
        }
    }

    // Keep a membership record so Islamiyyah shows in subscription counts
    try {
        $parent = $pdo->prepare('SELECT parent_id FROM parent_student WHERE student_id = ? LIMIT 1');
        $parent->execute([$student_id]);
        $pdo->prepare("INSERT INTO islamiyyah_members (islamiyyah_id, fee, student_id, parent_id, session, status) VALUES (?, ?, ?, ?, ?, 'Unpaid')")
            ->execute([$school_fee_id ?? (int) $fees[0]['id'], $grand_total, $student_id, $parent->fetchColumn() ?: null, $curr_session]);
    } catch (PDOException $e) {
        error_log('subscribe-islamiyyah: membership row not saved: ' . $e->getMessage());
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => $student['full_name'] . ' was enrolled in Islamiyyah. Fees invoiced: ₦' . number_format($grand_total, 2),
        'amount' => $grand_total,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('subscribe-islamiyyah-proccess.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}

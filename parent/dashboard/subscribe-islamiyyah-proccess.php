<?php
require '../settings.php';
require_once __DIR__ . '/../includes/own-child.php';

try {
    if (isset($_POST['class'], $_POST['days'], $_POST['id']) && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {


        $term_id = $term;
        $id = $_POST['id'];
        $days = $_POST['days'];
        $class_id = $_POST['class'];

        // Only this parent's own children (parent_student link).
        if (!parent_owns_student($pdo, $user_id, $id)) {
            echo json_encode(['success' => false, 'message' => 'Student not found']);
            exit();
        }

        


        // Fetch the applicable fee types based on the $days variable
        $fee_type_condition = ($days === 'Weekdays & Weekends') ? 'School Fees (Weekdays & Weekends)' : 'School Fees (Weekends)';

        // Adjust query to select fees based on the 'days' condition and include all other fee types
        $query = "SELECT 
                CONCAT(s.firstName, ' ', s.lastName) AS full_name, 
                s.id AS student_id, 
                i.id AS fee_id, 
                i.type,
                CASE
                    WHEN i.first_term = 0 AND i.second_term = 0 AND i.third_term = 0 THEN i.annual
                    ELSE i.first_term
                END AS first_term,
                CASE
                    WHEN i.first_term = 0 AND i.second_term = 0 AND i.third_term = 0 THEN i.annual
                    ELSE i.second_term
                END AS second_term,
                CASE
                    WHEN i.first_term = 0 AND i.second_term = 0 AND i.third_term = 0 THEN i.annual
                    ELSE i.third_term
                END AS third_term,
                i.annual 
              FROM students s 
              INNER JOIN islamiyyah_fees i ON i.class_id = :class_id 
              WHERE s.status = 1 AND s.id = :id 
              AND (i.type = :fee_type OR i.type NOT LIKE 'School Fees%')";

        $stmt = $pdo->prepare($query);
        if (!$stmt) {
            throw new Exception("Failed to prepare statement: " . implode(", ", $pdo->errorInfo()));
        }
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':class_id', $class_id, PDO::PARAM_INT);
        $stmt->bindParam(':fee_type', $fee_type_condition, PDO::PARAM_STR);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$students) {
            echo json_encode(['success' => false, 'message' => 'No Islamiyyah fees are set for that class. Please choose another class or contact the school.']);
            exit();
        }

        // One enrolment per child per session. Without this a repeated or
        // double-clicked request billed the child a second (third...) time.
        // The named lock makes two requests sent at the same moment take turns.
        $lockName = 'isl_enrol_' . (int) $id;
        $lk = $pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lk->execute([$lockName]);
        if ((int) $lk->fetchColumn() !== 1) {
            echo json_encode(['success' => false, 'message' => 'Please try again in a moment.']);
            exit();
        }
        $islLocked = true;
        // An Islamiyyah invoice is one for an Islamiyyah class (the section this
        // form offers), or one that matches a fee on the Islamiyyah fee list.
        // The class test matters: when the school deletes a fee and adds it
        // again, the old invoices no longer match the fee list, and the child
        // could be enrolled and billed a second time.
        $dup = $pdo->prepare("SELECT COUNT(*) FROM fees_invoices fi
              WHERE fi.student_id = ? AND fi.session = ? AND fi.term >= ?
                AND (EXISTS (SELECT 1 FROM islamiyyah_fees f WHERE f.id = fi.fee_id AND f.type = fi.type AND f.class_id = fi.class_id)
                  OR EXISTS (SELECT 1 FROM classes c WHERE c.id = fi.class_id
                        AND c.section_id = COALESCE((SELECT id FROM sections WHERE section = 'Islamiyyah' LIMIT 1), 3)))");
        $dup->execute([(int) $id, $curr_session, (int) $term_id]);
        if ((int) $dup->fetchColumn() > 0) {
            $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
            echo json_encode(['success' => false, 'message' => $students[0]['full_name'] . ' is already enrolled in Islamiyyah for this session. Please contact the school to change the class or days.']);
            exit();
        }
        // All of the child's invoices are saved, or none.
        $pdo->beginTransaction();

        $grand_total = 0;
        foreach ($students as $student) {
            $student_id = $student['student_id'];
            $student_name = $student['full_name'];
            $fee_id = $student['fee_id'];
            $fee_type = $student['type'];
            $first_term = $student['first_term'];
            $second_term = $student['second_term'];
            $third_term = $student['third_term'];
            $annual = $student['annual'];

            $invoice_ref = 'GHA_inv' . time() . bin2hex(random_bytes(3));

            $terms = [
                1 => $first_term,
                2 => $second_term,
                3 => $third_term
            ];

            $validity = 'Per Term';

            $amounts = 0; // Initialize amounts

            // Determine which terms to process based on $term_id
            for ($i = $term_id; $i <= 3; $i++) {
                if ($term_id <= $i) {
                    $amount = $terms[$i];
                    $amounts += $amount;

                    if ($amount != 0) {
                         $insertQuery = "INSERT INTO fees_invoices (invoice_ref, student_id, class_id, fee_id, type, amount, validity, session, term) 
                    VALUES (:invoice_ref, :student_id, :class_id, :fee_id, :type, :amount, :validity, :session, :term)";
                    $insertQ = $pdo->prepare($insertQuery);
                    if (!$insertQ) {
                        throw new Exception("Failed to prepare insert statement: " . implode(", ", $pdo->errorInfo()));
                    }
                    $invoice_ref = 'GHA_inv' . time() . bin2hex(random_bytes(3)); // one reference per invoice
                    $insertQ->bindParam(':invoice_ref', $invoice_ref, PDO::PARAM_STR);
                    $insertQ->bindParam(':student_id', $student_id, PDO::PARAM_INT);
                    $insertQ->bindParam(':class_id', $class_id, PDO::PARAM_INT); // Use the original class_id
                    $insertQ->bindParam(':fee_id', $fee_id, PDO::PARAM_INT);
                    $insertQ->bindParam(':type', $fee_type, PDO::PARAM_STR);
                    $insertQ->bindParam(':amount', $amount, PDO::PARAM_STR);
                    $insertQ->bindParam(':validity', $validity, PDO::PARAM_STR);
                    $insertQ->bindParam(':session', $curr_session, PDO::PARAM_STR);
                    $insertQ->bindParam(':term', $i, PDO::PARAM_INT);
                    $insertQ->execute();
                    }

                   
                }
            }
            $grand_total += $amounts;
        }
        $pdo->commit();
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);


        echo json_encode(['success' => true, 'message' => 'Student successfuly enrolled in Islamiyyah class', 'amount' => $grand_total]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid Request']);
    }
} catch (Throwable $e) {
    // Rollback the transaction on error (only if one was started)
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (!empty($islLocked)) {
        try {
            $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
        } catch (Throwable $ignored) {
        }
    }

    // The details go to the server log; the page gets a plain message.
    error_log('parent islamiyyah enrol: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Something went wrong and the enrolment was not saved. Please try again.']);
}






































        // $query = "SELECT status FROM islamiyyah_members WHERE days_id = :days_id AND student_id = :student_id AND session = :session AND term = :term";
        // $stmt = $pdo->prepare($query);
        // $stmt->bindParam(':days_id', $dayss['id'], PDO::PARAM_INT);
        // $stmt->bindParam(':student_id', $id, PDO::PARAM_INT);
        // $stmt->bindParam(':session', $session, PDO::PARAM_STR);
        // $stmt->bindParam(':term', $term, PDO::PARAM_INT);
        // $stmt->execute();
        // $dayss_available = $stmt->fetchAll(PDO::FETCH_ASSOC);



        // if (count($dayss_available) > 0) {
        //     echo json_encode(['success' => false, 'message' => 'A subscription like this already exist']);
        //     exit();
        // }




        // $query = "SELECT id, CONCAT(firstName, ' ', lastName) AS  full_name FROM students WHERE id = :id";
        // $stmt = $pdo->prepare($query);
        // $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        // $stmt->execute();
        // $student = $stmt->fetch(PDO::FETCH_ASSOC);

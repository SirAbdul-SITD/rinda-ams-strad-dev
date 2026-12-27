<?php
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../includes/own-child.php';

try {
    if (isset($_POST['id']) && isset($_POST['duration'])) {
        $id = $_POST['id'];
        $duration = $_POST['duration'];
        // The page offers 1 or 2 only; anything else is not a real option
        // (it used to be priced as the long option and saved as typed).
        if (!is_string($duration) || !in_array($duration, ['1', '2'], true)) {
            echo json_encode(['success' => false, 'message' => 'Please choose a duration.']);
            exit();
        }

        // Only this parent's own children (parent_student link).
        if (!parent_owns_student($pdo, $user_id, $id)) {
            echo json_encode(['success' => false, 'message' => 'Student not found']);
            exit();
        }

        // Fetch the student details
        $query = "SELECT s.id, s.class_id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.section_id, t.section 
                  FROM students s 
                  INNER JOIN classes c ON s.class_id = c.id 
                  INNER JOIN sections t ON c.section_id = t.id 
                  WHERE s.id = :id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student not found']);
            exit();
        }

        // Determine shadow based on the class_id and section_id
        $shadow = null;

        if ($student['class_id'] == 1) {
            echo json_encode(['success' => false, 'message' => 'Not applicable to student class']);
            exit();
        } elseif (in_array($student['class_id'], [2, 19, 20])) {
            $shadow = 1;
        } elseif ($student['section_id'] == 4) {
            $shadow = 2;
        } elseif ($student['section_id'] == 5) {
            $shadow = 3;
        }

        if (!$shadow) {
            echo json_encode(['success' => false, 'message' => 'Invalid duration or class/section: ']);
            exit();
        }

        // Fetch the shadow amount
        $query = "SELECT amount FROM shadow_fees WHERE id = :shadow";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':shadow', $shadow, PDO::PARAM_INT);
        $stmt->execute();
        $shadowes = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$shadowes) {
            echo json_encode(['success' => false, 'message' => 'Shadow amount not found']);
            exit();
        }

        $amount = ($duration == '1') ? $shadowes['amount'] : $shadowes['amount'] * 3;

        // Check if the subscription already exists
        $query = "
            SELECT status 
            FROM shadow_members 
            WHERE shadow_id = :shadow AND student_id = :student_id AND session = :session AND term = :term AND duration = :duration";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':shadow', $shadow, PDO::PARAM_INT);
        $stmt->bindParam(':student_id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':session', $curr_session, PDO::PARAM_STR);
        $stmt->bindParam(':term', $term, PDO::PARAM_INT);
        $stmt->bindParam(':duration', $duration, PDO::PARAM_STR);
        $stmt->execute();
        $member_available = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($member_available) > 0) {
            echo json_encode(['success' => false, 'message' => 'A subscription like this already exists']);
            exit();
        }


        // Format the amount with the Naira sign
        $formatted_amount = '₦ ' . number_format($amount, 2);

        // Keep the server's price; the save step uses it, not the browser's.
        sub_quote_set('shadow', $student['id'], ['id' => (int) $shadow, 'amount' => $amount, 'duration' => (string) $duration]);
        echo json_encode([
            'success' => true,
            'formatted_amount' => $formatted_amount,
            'duration' => $duration,
            'amount' => $amount,
            'shadow_id' => $shadow,
            'student_id' => $student['id'],
            'student_name' => $student['full_name']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid Request']);
    }
} catch (Exception $e) {
    // The details go to the server log; the page gets a plain message.
    error_log('parent subscribe shadow: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
}

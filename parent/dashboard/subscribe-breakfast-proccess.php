<?php
require '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../includes/own-child.php';

try {
    if (isset($_POST['id']) && isset($_POST['duration'])) {
        $id = $_POST['id'];
        $duration = $_POST['duration'];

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

        // Determine breakfast_id based on the class_id and section_id
        $breakfast_id = null;
        if ($duration == 1) {
            if ($student['class_id'] == 1) {
                $breakfast_id = 1;
            } elseif ($student['class_id'] == 2) {
                $breakfast_id = 2;
            } elseif (in_array($student['class_id'], [19, 20])) {
                $breakfast_id = 3;
            } elseif ($student['section_id'] == 4) {
                $breakfast_id = 4;
            } elseif ($student['section_id'] == 5) {
                $breakfast_id = 5;
            }
        } elseif (in_array($duration, [6, 7, 8])) {
            $breakfast_id = $duration;
        }

        if (!$breakfast_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid duration or class/section']);
            exit();
        }

        // Fetch the breakfast amount
        $query = "SELECT amount FROM breakfast_fees WHERE id = :breakfast_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':breakfast_id', $breakfast_id, PDO::PARAM_INT);
        $stmt->execute();
        $breakfastes = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$breakfastes) {
            echo json_encode(['success' => false, 'message' => 'Breakfast amount not found']);
            exit();
        }

        $amount = $breakfastes['amount'];


        // Check if the subscription already exists
        $query = "
            SELECT status 
            FROM breakfast_members 
            WHERE breakfast_id = :breakfast_id AND student_id = :student_id AND session = :session AND term = :term";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':breakfast_id', $breakfast_id, PDO::PARAM_INT);
        $stmt->bindParam(':student_id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':session', $curr_session, PDO::PARAM_STR);
        $stmt->bindParam(':term', $term, PDO::PARAM_INT);
        $stmt->execute();
        $member_available = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($member_available) > 0) {
            echo json_encode(['success' => false, 'message' => 'A subscription like this already exists']);
            exit();
        }

        $formatted_amount = '₦ ' . number_format($amount, 2);

        // Keep the server's price; the save step uses it, not the browser's.
        sub_quote_set('breakfast', $student['id'], ['id' => (int) $breakfast_id, 'amount' => $amount]);
        echo json_encode([
            'success' => true,
            'amount_fare' => $formatted_amount,
            'amount' => $amount,
            'breakfast_id' => $breakfast_id,
            'student_id' => $student['id'],
            'student_name' => $student['full_name']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid Request']);
    }
} catch (Exception $e) {
    // The details go to the server log; the page gets a plain message.
    error_log('parent subscribe breakfast: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
}

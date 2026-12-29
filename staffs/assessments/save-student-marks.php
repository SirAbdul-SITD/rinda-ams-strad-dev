<?php
require_once '../settings.php'; // Include your settings file with database connection
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

// Initialize response array
$response = ['success' => false, 'message' => '', 'data' => []];

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $student_id = $_POST['student_id'] ?? '';
    $assessment_id = $_POST['assessment_id'] ?? '';
    $subject_id = $_POST['subject_id'] ?? '';
    $class_id = $_POST['class_id'] ?? '';
    $marks = $_POST['marks'] = is_string($_POST['marks'] ?? null) ? str_replace(',', '.', $_POST['marks']) : ''; // 7,5 is 7.5

    // The ids come from the form and can be changed: they must be whole numbers
    // (same checks as save-marks.php).
    foreach ([$student_id, $assessment_id, $subject_id, $class_id] as $n) {
        if (!(is_int($n) || (is_string($n) && ctype_digit($n)))) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Some details are missing. Reload the page and try again.', 'data' => []]);
            exit;
        }
    }

    // Only the class teacher of the subject's class or the subject's own teacher.
    require_once __DIR__ . '/staff-scope.php';
    if (!staff_can_mark_subject($pdo, $user_id, $subject_id)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'You are not the teacher of this subject or class.', 'data' => []]);
        exit;
    }
    // And the student must belong to that subject's class.
    if (!staff_pupil_in_subject_class($pdo, $student_id, $subject_id, $curr_session, $term)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'This student is not in the class of this subject.', 'data' => []]);
        exit;
    }

    // The mark must be a number the column can hold and never negative.
    // An emptied box, confirmed on the page: remove that mark.
    require_once __DIR__ . '/../../includes/mark-limit.php';
    if ($cleared = mark_clear($pdo, 'staffs', $user_id, $full_name, $student_id, $subject_id, $assessment_id, $curr_session, $term)) {
        header('Content-Type: application/json');
        echo json_encode($cleared);
        exit;
    }
    $marks = is_string($marks) ? trim($marks) : '';
    if ($marks === '' || !is_numeric($marks) || (float) $marks < 0 || (float) $marks > 999.99) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Enter the mark as a number, 0 or more.', 'data' => []]);
        exit;
    }
    $marks = (string) round((float) $marks, 2);

    // Get session_id and term from settings.php
    $session_id = $curr_session; // e.g. 2024/2025, from settings.php
    // $term (current term id) comes from settings.php

    // Check if assessment type exists
    $query_check_assessment_type = "SELECT * FROM assessment_types WHERE assessment_id = :assessment_id";
    $stmt_check_assessment_type = $pdo->prepare($query_check_assessment_type);
    $stmt_check_assessment_type->bindParam(':assessment_id', $assessment_id, PDO::PARAM_INT);
    $stmt_check_assessment_type->execute();
    $assessment_type = $stmt_check_assessment_type->fetch(PDO::FETCH_ASSOC);

    if ($assessment_type) {
        // Check if marks already exist for this student, assessment type, subject, term, and session_id
        $query_check_marks = "SELECT * FROM assessment_marks WHERE student_id = :student_id AND assessment_id = :assessment_id AND subject_id = :subject_id AND session = :session_id AND term = :term";
        $stmt_check_marks = $pdo->prepare($query_check_marks);
        $stmt_check_marks->bindParam(':student_id', $student_id, PDO::PARAM_INT);
        $stmt_check_marks->bindParam(':assessment_id', $assessment_id, PDO::PARAM_INT);
        $stmt_check_marks->bindParam(':subject_id', $subject_id, PDO::PARAM_INT);
        $stmt_check_marks->bindParam(':session_id', $session_id, PDO::PARAM_STR);
        $stmt_check_marks->bindParam(':term', $term, PDO::PARAM_INT);
        $stmt_check_marks->execute();
        $existing_marks = $stmt_check_marks->fetch(PDO::FETCH_ASSOC);

        // A new mark can't be above the assessment's maximum (marks saved before stay as they are).
        require_once __DIR__ . '/../../includes/mark-limit.php';
        if ($tooHigh = mark_too_high($assessment_type, $marks, $existing_marks['mark'] ?? null)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $tooHigh, 'data' => []]);
            exit;
        }

        if ($existing_marks) {
            // Update existing marks
            $query_update_marks = "UPDATE assessment_marks SET mark = :marks WHERE student_id = :student_id AND assessment_id = :assessment_id AND subject_id = :subject_id AND session = :session_id AND term = :term";
            $stmt_update_marks = $pdo->prepare($query_update_marks);
            $stmt_update_marks->bindParam(':marks', $marks, PDO::PARAM_INT);
            $stmt_update_marks->bindParam(':student_id', $student_id, PDO::PARAM_INT);
            $stmt_update_marks->bindParam(':assessment_id', $assessment_id, PDO::PARAM_INT);
            $stmt_update_marks->bindParam(':subject_id', $subject_id, PDO::PARAM_INT);
            $stmt_update_marks->bindParam(':session_id', $session_id, PDO::PARAM_STR);
            $stmt_update_marks->bindParam(':term', $term, PDO::PARAM_INT);
            $stmt_update_marks->execute();
            $response['success'] = true;
            $response['message'] = 'Marks updated successfully.';
        } else {
            // Insert new marks
            $query_insert_marks = "INSERT INTO assessment_marks (student_id, assessment_id, subject_id, class_id, mark, session, term) VALUES (:student_id, :assessment_id, :subject_id, :class_id, :marks, :session_id, :term)";
            $stmt_insert_marks = $pdo->prepare($query_insert_marks);
            $stmt_insert_marks->bindParam(':student_id', $student_id, PDO::PARAM_INT);
            $stmt_insert_marks->bindParam(':assessment_id', $assessment_id, PDO::PARAM_INT);
            $stmt_insert_marks->bindParam(':subject_id', $subject_id, PDO::PARAM_INT);
            $stmt_insert_marks->bindParam(':class_id', $class_id, PDO::PARAM_INT);
            $stmt_insert_marks->bindParam(':marks', $marks, PDO::PARAM_INT);
            $stmt_insert_marks->bindParam(':session_id', $session_id, PDO::PARAM_STR);
            $stmt_insert_marks->bindParam(':term', $term, PDO::PARAM_INT);
            $stmt_insert_marks->execute();
            $response['success'] = true;
            $response['message'] = 'Marks saved successfully.';
        }
        absent_lift($pdo, $student_id, $subject_id, $assessment_id, $session_id, $term); // a mark takes ABS away
    } else {
        $response['message'] = 'Assessment Type not found.';
    }
}

// Include all received data in the response
$response['data'] = $_POST;

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>

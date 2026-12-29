<?php
require_once '../settings.php'; // Include your settings file with database connection
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

// Initialize response array
$response = ['success' => false, 'message' => ''];

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $student_id = $_POST['student_id'] ?? '';
    $assessment_id = $_POST['assessment_id'] ?? '';
    $subject_id = $_POST['subject_id'] ?? '';
    $class_id = $_POST['class_id'] ?? '';
    $marks = $_POST['marks'] = is_string($_POST['marks'] ?? null) ? str_replace(',', '.', $_POST['marks']) : ''; // 7,5 is 7.5
    $session = $_POST['session'] ?? '';
    $term = $_POST['term'] ?? '';

    // The ids come from the form and can be changed: they must be whole numbers
    // (same checks as super-admin/assessments/save-marks.php).
    foreach ([$student_id, $assessment_id, $subject_id, $class_id, $term] as $n) {
        if (!(is_int($n) || (is_string($n) && ctype_digit($n)))) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Some details are missing. Reload the page and try again.']);
            exit;
        }
    }
    if (!is_string($session)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Some details are missing. Reload the page and try again.']);
        exit;
    }

    // Only the class teacher of the subject's class or the subject's own teacher
    // may save its marks (the ids come from the form and can be changed).
    require_once __DIR__ . '/staff-scope.php';
    if (!staff_can_mark_subject($pdo, $user_id, $subject_id)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'You are not the teacher of this subject or class.']);
        exit;
    }
    // The student must belong to that subject's class, so a changed student id
    // cannot put marks on a pupil of another class.
    if (!staff_pupil_in_subject_class($pdo, $student_id, $subject_id, $session, $term)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'This student is not in the class of this subject.']);
        exit;
    }

    // A past term is closed for teachers unless the owner opened it.
    require_once __DIR__ . '/../../includes/result-lock.php';
    if ($why = result_lock_subject($pdo, $subject_id, $session, $term)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $why]);
        exit;
    }

    // The mark must be a number the column can hold and never negative (the page
    // only checks that in the browser). Decimals and zero are fine; the
    // assessment's maximum is checked below.
    // An emptied box, confirmed on the page: remove that mark.
    require_once __DIR__ . '/../../includes/mark-limit.php';
    if ($wait = mark_turn($pdo, $student_id, $subject_id, $assessment_id, $session, $term)) {
        header('Content-Type: application/json');
        echo json_encode($wait);
        exit;
    }
    if ($absent = absent_save($pdo, 'staffs', $user_id, $full_name, $student_id, $subject_id, $assessment_id, $session, $term)) { // ABS: the pupil was absent
        header('Content-Type: application/json');
        echo json_encode($absent);
        exit;
    }
    if ($cleared = mark_clear($pdo, 'staffs', $user_id, $full_name, $student_id, $subject_id, $assessment_id, $session, $term)) {
        header('Content-Type: application/json');
        echo json_encode($cleared);
        exit;
    }
    $marks = is_string($marks) ? trim($marks) : '';
    if ($marks === '' || !is_numeric($marks) || (float) $marks < 0 || (float) $marks > 999.99) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Enter the mark as a number, 0 or more.']);
        exit;
    }
    $marks = (string) round((float) $marks, 2);
    $stmt_check_student = $pdo->prepare('SELECT COUNT(*) FROM students WHERE id = ?');
    $stmt_check_student->execute([(int) $student_id]);
    if (!(int) $stmt_check_student->fetchColumn()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Student not found. Reload the page and try again.']);
        exit;
    }

    // Check if assessment type exists
    $query_check_assessment_type = "SELECT * FROM assessment_types WHERE assessment_id = :assessment_id";
    $stmt_check_assessment_type = $pdo->prepare($query_check_assessment_type);
    $stmt_check_assessment_type->bindParam(':assessment_id', $assessment_id, PDO::PARAM_INT);
    $stmt_check_assessment_type->execute();
    $assessment_type = $stmt_check_assessment_type->fetch(PDO::FETCH_ASSOC);

    if ($assessment_type) {
        // Find the existing mark the marks pages show: same student, subject,
        // assessment, session and term, whatever class is recorded on it. (It
        // used to match the class too, so a mark recorded under another class
        // got a second copy instead of being corrected.) Oldest row first, the
        // one the pages read.
        $query_check_marks = "SELECT id, mark FROM assessment_marks WHERE student_id = :student_id AND assessment_id = :assessment_id AND session = :session AND term = :term AND subject_id = :subject_id ORDER BY id ASC LIMIT 1";
        $stmt_check_marks = $pdo->prepare($query_check_marks);
        $stmt_check_marks->bindParam(':student_id', $student_id, PDO::PARAM_INT);
        $stmt_check_marks->bindParam(':subject_id', $subject_id, PDO::PARAM_INT);
        $stmt_check_marks->bindParam(':assessment_id', $assessment_id, PDO::PARAM_INT);
        $stmt_check_marks->bindParam(':session', $session);
        $stmt_check_marks->bindParam(':term', $term, PDO::PARAM_INT);
        $stmt_check_marks->execute();
        $existing_marks = $stmt_check_marks->fetch(PDO::FETCH_ASSOC);

        // A new mark can't be above the assessment's maximum (marks saved before stay as they are).
        require_once __DIR__ . '/../../includes/mark-limit.php';
        if ($tooHigh = mark_too_high($assessment_type, $marks, $existing_marks['mark'] ?? null)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $tooHigh]);
            exit;
        }

        if ($existing_marks) {
            // Update that one mark only; its recorded class is left as it is.
            $stmt_update_marks = $pdo->prepare("UPDATE assessment_marks SET mark = :marks WHERE id = :id");
            $stmt_update_marks->bindParam(':marks', $marks, PDO::PARAM_INT);
            $stmt_update_marks->bindValue(':id', (int) $existing_marks['id'], PDO::PARAM_INT);
            $stmt_update_marks->execute();
            $response['success'] = true;
            $response['message'] = 'Marks updated successfully.';
        } else {
            // Insert new marks
            $query_insert_marks = "INSERT INTO assessment_marks (student_id, subject_id, class_id, session, term, assessment_id, mark) VALUES (:student_id, :subject_id, :class_id, :session, :term, :assessment_id, :marks)";
            $stmt_insert_marks = $pdo->prepare($query_insert_marks);
            $stmt_insert_marks->bindParam(':student_id', $student_id, PDO::PARAM_INT);
            $stmt_insert_marks->bindParam(':assessment_id', $assessment_id, PDO::PARAM_INT);
            $stmt_insert_marks->bindParam(':marks', $marks, PDO::PARAM_INT);
            $stmt_insert_marks->bindParam(':subject_id', $subject_id, PDO::PARAM_INT);
            $stmt_insert_marks->bindParam(':class_id', $class_id, PDO::PARAM_INT);
            $stmt_insert_marks->bindParam(':session', $session);
            $stmt_insert_marks->bindParam(':term', $term, PDO::PARAM_INT);
            $stmt_insert_marks->execute();
            $response['success'] = true;
            $response['message'] = 'Marks saved successfully.';
        }
        $wasAbsent = absent_lift($pdo, $student_id, $subject_id, $assessment_id, $session, $term); // a mark takes ABS away
        result_lock_log($pdo, 'staffs', $user_id, $full_name, $student_id, $subject_id, $assessment_id, $session, $term, $existing_marks['mark'] ?? ($wasAbsent ? 'ABS' : null), $marks);
    } else {
        $response['message'] = 'Assessment Type not found.';
        $response['success'] = false;
    }
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);

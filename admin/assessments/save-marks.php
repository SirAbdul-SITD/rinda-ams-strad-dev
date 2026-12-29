<?php
require_once '../settings.php'; // Include your settings file with database connection
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

// Initialize response array
$response = ['success' => false, 'message' => ''];

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['student_id']) || !isset($_POST['assessment_id']) || !isset($_POST['subject_id']) || !isset($_POST['class_id']) || !isset($_POST['marks']) || !isset($_POST['session']) || !isset($_POST['term'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Some details are missing. Reload the page and try again.']);
        exit;
    }
    // Get form data
    $student_id = $_POST['student_id'];
    $assessment_id = $_POST['assessment_id'];
    $subject_id = $_POST['subject_id'];
    $class_id = $_POST['class_id'];
    $marks = $_POST['marks'] = is_string($_POST['marks']) ? str_replace(',', '.', $_POST['marks']) : ''; // 7,5 is 7.5
    $session = $_POST['session'];
    $term = $_POST['term'];

    // Same checks as the super-admin handler. The ids come from the form and can
    // be changed: they must be whole numbers, the mark a number the column can
    // hold and never negative (the page only checks that in the browser), and
    // the student must exist. Decimals and 0 are fine;
    // the type's maximum is checked below.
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
    // A past term: the page has asked first.
    require_once __DIR__ . '/../../includes/result-lock.php';
    if ($wait = result_past_wait($pdo, $session, $term)) {
        header('Content-Type: application/json');
        echo json_encode($wait);
        exit;
    }
    // An emptied box, confirmed on the page: remove that mark.
    require_once __DIR__ . '/../../includes/mark-limit.php';
    if ($wait = mark_turn($pdo, $student_id, $subject_id, $assessment_id, $session, $term)) {
        header('Content-Type: application/json');
        echo json_encode($wait);
        exit;
    }
    if ($absent = absent_save($pdo, 'admin', $user_id, $full_name, $student_id, $subject_id, $assessment_id, $session, $term)) { // ABS: the pupil was absent
        header('Content-Type: application/json');
        echo json_encode($absent);
        exit;
    }
    if ($cleared = mark_clear($pdo, 'admin', $user_id, $full_name, $student_id, $subject_id, $assessment_id, $session, $term)) {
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
        result_lock_log($pdo, 'admin', $user_id, $full_name, $student_id, $subject_id, $assessment_id, $session, $term, $existing_marks['mark'] ?? ($wasAbsent ? 'ABS' : null), $marks);
    } else {
        $response['message'] = 'Assessment Type not found.';
        $response['success'] = false;
    }
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);

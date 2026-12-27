<?php
// update-result-info.php
header('Content-Type: application/json');

require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

function checkEmpty($input)
{
    return empty($input) ? "" : $input;
}

$student_id = checkEmpty($_POST['student_id'] ?? '');
$daysPresent = checkEmpty($_POST['daysPresent'] ?? '');
$startHeight = checkEmpty($_POST['startHeight'] ?? '');
$startWeight = checkEmpty($_POST['startWeight'] ?? '');
$officeHeld = checkEmpty($_POST['officeHeld'] ?? '');
$award = checkEmpty($_POST['award'] ?? '');
$endHeight = checkEmpty($_POST['endHeight'] ?? '');
$endWeight = checkEmpty($_POST['endWeight'] ?? '');
$contributions = checkEmpty($_POST['contributions'] ?? '');
$session = checkEmpty($_POST['session'] ?? '');
$term = checkEmpty($_POST['term'] ?? '');

// The ids come from the form and can be changed: the student must exist and the
// session and term must be real ones, or the record is saved where no report
// card reads it (it used to answer "saved" for those too).
$stmt_check_student = $pdo->prepare('SELECT COUNT(*) FROM students WHERE id = ?');
$stmt_check_student->execute([(int) $student_id]);
if (!ctype_digit((string) $student_id) || !(int) $stmt_check_student->fetchColumn()
    || trim((string) $session) === '' || mb_strlen((string) $session) > 50 || !in_array((string) $term, ['1', '2', '3'], true)) {
    echo json_encode(['success' => false, 'message' => 'Some details are missing. Reload the page and try again.']);
    exit;
}
// Days present, heights and weights are numbers on the form: keep them so.
foreach ([$daysPresent, $startHeight, $startWeight, $endHeight, $endWeight] as $number) {
    if ($number !== '' && (!is_numeric($number) || (float) $number < 0)) {
        echo json_encode(['success' => false, 'message' => 'Days present, height and weight must be numbers.']);
        exit;
    }
}

try {
    // Check if entry exists
    $query = "SELECT COUNT(*) FROM result_info WHERE session = :session AND term = :term AND student_id = :student_id";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':session', $session);
    $stmt->bindParam(':term', $term);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->execute();
    $count = $stmt->fetchColumn();

    if ($count > 0) {
        // Update existing record
        $query = "UPDATE result_info SET days_present = :daysPresent, start_height = :startHeight, start_weight = :startWeight, office_held = :officeHeld, award = :award, end_height = :endHeight, end_weight = :endWeight, contributions = :contributions WHERE session = :session AND term = :term AND student_id = :student_id";
    } else {
        // Insert new record
        $query = "INSERT INTO result_info (student_id, days_present, start_height, start_weight, office_held, award, end_height, end_weight, contributions, session, term) VALUES (:student_id, :daysPresent, :startHeight, :startWeight, :officeHeld, :award, :endHeight, :endWeight, :contributions, :session, :term)";
    }

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->bindParam(':daysPresent', $daysPresent);
    $stmt->bindParam(':startHeight', $startHeight);
    $stmt->bindParam(':startWeight', $startWeight);
    $stmt->bindParam(':officeHeld', $officeHeld);
    $stmt->bindParam(':award', $award);
    $stmt->bindParam(':endHeight', $endHeight);
    $stmt->bindParam(':endWeight', $endWeight);
    $stmt->bindParam(':contributions', $contributions);
    $stmt->bindParam(':session', $session);
    $stmt->bindParam(':term', $term);
    $stmt->execute();

    // Class teacher / assistant for this term. Applies to the whole class and
    // is only saved when changed, so saving other fields doesn't fix the name.
    $message = 'Record saved successfully';
    if (isset($_POST['classTeacherName']) || isset($_POST['classAssistantName'])) {
        require_once __DIR__ . '/../../includes/result-class.php';
        require_once __DIR__ . '/../../includes/result-teacher.php';
        try {
            $st = $pdo->prepare('SELECT s.*, c.class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
            $st->execute([$student_id]);
            $stu = $st->fetch(PDO::FETCH_ASSOC);
            if ($stu) {
                $rc = result_term_classes($pdo, $stu, $session, $term);
                foreach ([1 => 'classTeacherName', 2 => 'classAssistantName'] as $pos => $field) {
                    if (!isset($_POST[$field]) || empty($rc['class_id'])) {
                        continue;
                    }
                    $new = trim((string) preg_replace('/\s+/', ' ', (string) $_POST[$field]));
                    $now = trim(result_class_teacher_name($pdo, $rc['class_id'], $pos, $session, $term, !empty($rc['past'])));
                    if ($new !== $now) {
                        class_teacher_set_manual($pdo, $session, $term, $rc['class_id'], $pos, $new);
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('update-result-info class teacher: ' . $e->getMessage());
            $message = 'Saved, but the class teacher could not be saved. Run Settings > Database update first.';
        }
    }

    echo json_encode(['success' => true, 'message' => $message]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}

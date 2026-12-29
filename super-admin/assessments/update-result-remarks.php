<?php
// update-result-info.php
header('Content-Type: application/json');

require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

function checkEmpty($input)
{
    return is_scalar($input) ? trim((string) $input) : ''; // a typed 0 stays 0
}

$student_id = checkEmpty($_POST['student_id'] ?? '');
$session = checkEmpty($_POST['session'] ?? '');
$term = checkEmpty($_POST['term'] ?? '');
$class_teacher = checkEmpty($_POST['class_teacher'] ?? '');
$primary_head = checkEmpty($_POST['primary_head'] ?? '');
$islamiyya_teacher = checkEmpty($_POST['islamiyya_teacher'] ?? '');
$islamiyya_head = checkEmpty($_POST['islamiyya_head'] ?? '');
$school_head = checkEmpty($_POST['school_head'] ?? '');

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

// A past term: the page has asked first.
require_once __DIR__ . '/../../includes/result-lock.php';
if ($wait = result_past_wait($pdo, $session, $term)) {
    echo json_encode($wait);
    exit;
}
require_once __DIR__ . '/../../includes/result-info.php';
result_info_turn($pdo, $student_id, $session, $term); // one save at a time for one pupil
// A comment whose box was not in the form keeps what is saved.
require_once __DIR__ . '/../../includes/head-comments.php';
[$kept, $refused] = remark_form_kept($pdo, $student_id, $session, $term, $_POST, null);
if ($refused !== null) {
    echo json_encode(['success' => false, 'message' => $refused]);
    exit;
}
extract($kept);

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
        // A remark the sender did not change keeps what is saved now.
        require_once __DIR__ . '/../../includes/result-class.php';
        extract(result_remarks_merge($pdo, $student_id, $session, $term,
            compact('class_teacher', 'islamiyya_teacher', 'islamiyya_head', 'primary_head', 'school_head'), $_POST['was'] ?? null));
        // Update existing record
        $query = "UPDATE result_info SET class_teacher = :class_teacher, islamiyya_teacher = :islamiyya_teacher, islamiyya_head = :islamiyya_head, primary_head = :primary_head, school_head = :school_head WHERE session = :session AND term = :term AND student_id = :student_id";
    } else {
        // Insert new record
        $query = "INSERT INTO result_info (student_id, session, term, class_teacher, islamiyya_teacher, islamiyya_head, primary_head, school_head) VALUES (:student_id, :session, :term, :class_teacher, :islamiyya_teacher, :islamiyya_head, :primary_head, :school_head)";
    }

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->bindParam(':session', $session);
    $stmt->bindParam(':term', $term);
    $stmt->bindParam(':class_teacher', $class_teacher);
    $stmt->bindParam(':islamiyya_teacher', $islamiyya_teacher);
    $stmt->bindParam(':islamiyya_head', $islamiyya_head);
    $stmt->bindParam(':primary_head', $primary_head);
    $stmt->bindParam(':school_head', $school_head);
    $stmt->execute();

    echo json_encode(['success' => true, 'message' => 'Record saved successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}

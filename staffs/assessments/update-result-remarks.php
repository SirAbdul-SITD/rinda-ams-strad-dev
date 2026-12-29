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

// Only a class teacher of the student's class may save its result details.
require_once __DIR__ . '/staff-scope.php';
if (!staff_can_remark_student($pdo, $user_id, $student_id, $session, $term)) {
    echo json_encode(['success' => false, 'message' => "You are not a class teacher of this student's class."]);
    exit;
}
// A past term is closed for teachers unless the owner opened it.
require_once __DIR__ . '/../../includes/result-lock.php';
if ($why = result_lock_pupil($pdo, $student_id, $session, $term)) {
    echo json_encode(['success' => false, 'message' => $why]);
    exit;
}
$class_teacher = checkEmpty($_POST['class_teacher'] ?? '');
$primary_head = checkEmpty($_POST['primary_head'] ?? '');
$islamiyya_teacher = checkEmpty($_POST['islamiyya_teacher'] ?? '');
$islamiyya_head = checkEmpty($_POST['islamiyya_head'] ?? '');
$school_head = checkEmpty($_POST['school_head'] ?? '');

require_once __DIR__ . '/../../includes/result-info.php';
result_info_turn($pdo, $student_id, $session, $term); // one save at a time for one pupil
// A comment whose box was not in the form, or that only the heads may write, keeps what is saved.
require_once __DIR__ . '/../../includes/head-comments.php';
[$kept, $refused] = remark_form_kept($pdo, $student_id, $session, $term, $_POST, (int) $user_id);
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

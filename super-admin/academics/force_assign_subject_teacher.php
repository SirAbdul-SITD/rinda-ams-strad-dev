<?php

require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

$teacher = filter_var($_POST['teacher'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$subject = filter_var($_POST['subject'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($teacher !== false && $subject !== false) {

    try {
        // First, remove any existing assignment for this subject
        $deleteQuery = "DELETE FROM `assigned_subjects` WHERE `subject_id` = :subject_id";
        $deleteStmt = $pdo->prepare($deleteQuery);
        $deleteStmt->bindParam(':subject_id', $subject, PDO::PARAM_INT);
        $deleteStmt->execute();

        // Then insert the new assignment
        $insertQuery = "INSERT INTO `assigned_subjects` (`subject_id`, `teacher_id`, `modified_by`) VALUES (:subject_id, :teacher_id, :user)";
        
        $insertStmt = $pdo->prepare($insertQuery);
        $insertStmt->bindParam(':subject_id', $subject, PDO::PARAM_INT);
        $insertStmt->bindParam(':teacher_id', $teacher, PDO::PARAM_INT);
        $insertStmt->bindParam(':user', $user, PDO::PARAM_INT);
        $insertStmt->execute();

        $response = ['success' => true, 'message' => 'Subject Force Assigned Successfully.'];

    } catch (PDOException $e) {
        error_log('force_assign_subject_teacher: ' . $e->getMessage());
        $response = ['success' => false, 'message' => 'Error occurred. Please contact Admin.'];
    }

} else {
    $response = ['success' => false, 'message' => 'Missing required parameters.'];
}

// Output the JSON response
echo json_encode($response);

?>

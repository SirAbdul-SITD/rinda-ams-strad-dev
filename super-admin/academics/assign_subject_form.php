<?php

require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

$teacher = filter_var($_POST['teacher'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$subject = filter_var($_POST['subject'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($teacher !== false && $subject !== false) {

    try {
        // Check if this subject is already assigned to this teacher
        $checkQuery = "SELECT * FROM `assigned_subjects` WHERE `subject_id` = :subject AND `teacher_id` = :teacher";
        $checkStmt = $pdo->prepare($checkQuery);
        $checkStmt->bindParam(':subject', $subject, PDO::PARAM_INT);
        $checkStmt->bindParam(':teacher', $teacher, PDO::PARAM_INT);
        $checkStmt->execute();
        $existingAssignment = $checkStmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($existingAssignment) > 0) {
            $response = ['success' => false, 'message' => 'Subject is already assigned to this teacher.'];
        } else {
            // Insert into assigned_subjects table
            $insertQuery = "INSERT INTO `assigned_subjects` (`subject_id`, `teacher_id`, `modified_by`) VALUES (:subject_id, :teacher_id, :user)";
            
            $insertStmt = $pdo->prepare($insertQuery);
            $insertStmt->bindParam(':subject_id', $subject, PDO::PARAM_INT);
            $insertStmt->bindParam(':teacher_id', $teacher, PDO::PARAM_INT);
            $insertStmt->bindParam(':user', $user, PDO::PARAM_INT);
            $insertStmt->execute();

            $response = ['success' => true, 'message' => 'Subject Assigned Successfully.'];
        }
    } catch (PDOException $e) {
        error_log('assign_subject_form: ' . $e->getMessage());
        // 'invalid' tells the page to show this message instead of the "already assigned" prompt
        $response = ['success' => false, 'invalid' => true, 'message' => 'Error occurred. Please contact Admin.'];
    }
} else {
    $response = ['success' => false, 'invalid' => true, 'message' => 'Please select a subject and a teacher.'];
}

echo json_encode($response);
?>

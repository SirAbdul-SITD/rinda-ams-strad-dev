<?php

require('../settings.php');

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

if (isset($_POST['teacher']) && isset($_POST['subject'])) {

    $teacher = $_POST['teacher'];
    $subject = $_POST['subject'];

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
        $response = ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
} else {
    $response = ['success' => false, 'message' => 'Missing required parameters.'];
}

echo json_encode($response);
?>

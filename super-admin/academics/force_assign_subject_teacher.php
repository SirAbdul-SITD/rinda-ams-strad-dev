<?php

require('../settings.php');

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

if (isset($_POST['teacher']) && isset($_POST['subject'])) {

    $teacher = $_POST['teacher'];
    $subject = $_POST['subject'];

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
        $response = ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }

} else {
    $response = ['success' => false, 'message' => 'Missing required parameters.'];
}

// Output the JSON response
echo json_encode($response);

?>

<?php

require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

if (isset($_POST['teacher']) && isset($_POST['subject'])) {

    $teacher = $_POST['teacher'];
    $subject = $_POST['subject'];

    $query = "SELECT * FROM `subjects` WHERE `id` = :subject AND `assigned` IS NULL";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':subject', $subject, PDO::PARAM_INT);
    $stmt->execute();
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($subjects) > 0) {
        $updateQuery = "UPDATE `subjects` SET `assigned` = :teacher_id, `modified_by` = :user WHERE `id` = :subject_id";
    
        $updateQ = $pdo->prepare($updateQuery);
        $updateQ->bindParam(':subject_id', $subject, PDO::PARAM_INT);
        $updateQ->bindParam(':teacher_id', $teacher, PDO::PARAM_INT);
        $updateQ->bindParam(':user', $user, PDO::PARAM_INT);
        $updateQ->execute();

        $response = ['success' => true, 'message' => 'Subject Assigned Successfully.'];
    } else {
        $response = ['success' => false, 'message' => 'Subject is already assigned to a teacher.'];
    }
} else {
    $response = ['success' => false, 'message' => 'Missing required parameters.'];
}

echo json_encode($response);
?>

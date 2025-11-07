<?php

require('../settings.php');

$user = 1;

if (isset($_POST['teacher']) && isset($_POST['subject'])) {

    $teacher = $_POST['teacher'];
    $subject = $_POST['subject'];

    $checkSql = "SELECT 1 FROM `assigned_subjects` WHERE `subject_id` = :subject LIMIT 1";
    $stmt = $pdo->prepare($checkSql);
    $stmt->bindParam(':subject', $subject, PDO::PARAM_INT);
    $stmt->execute();
    $alreadyAssigned = $stmt->fetchColumn();

    if ($alreadyAssigned) {
        $response = ['success' => false, 'message' => 'Subject is already assigned to a teacher.'];
    } else {
        $insertSql = "INSERT INTO `assigned_subjects` (`teacher_id`, `subject_id`, `modified_by`) VALUES (:teacher, :subject, :user)";
        $ins = $pdo->prepare($insertSql);
        $ins->bindParam(':teacher', $teacher, PDO::PARAM_INT);
        $ins->bindParam(':subject', $subject, PDO::PARAM_INT);
        $ins->bindParam(':user', $user, PDO::PARAM_INT);
        $ins->execute();

        try {
            $syncSql = "UPDATE `subjects` SET `assigned` = :teacher_id, `modified_by` = :user WHERE `id` = :subject_id";
            $sync = $pdo->prepare($syncSql);
            $sync->bindParam(':subject_id', $subject, PDO::PARAM_INT);
            $sync->bindParam(':teacher_id', $teacher, PDO::PARAM_INT);
            $sync->bindParam(':user', $user, PDO::PARAM_INT);
            $sync->execute();
        } catch (Exception $e) {}

        $response = ['success' => true, 'message' => 'Subject Assigned Successfully.'];
    }
}

echo json_encode($response);
?>

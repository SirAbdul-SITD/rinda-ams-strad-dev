<?php

require('../settings.php');
require_once __DIR__ . '/../../includes/subject-teacher.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

if (isset($_POST['teacher']) && isset($_POST['class']) && isset($_POST['position'])) {

    $teacher = $_POST['teacher'];
    $class = $_POST['class'];
    $pos = $_POST['position'];

    $old = class_teacher_ids($pdo, (int) $class, (int) $pos);
    $updateQuery = "UPDATE assigned_classes SET teacher_id = :teacher_id, modified_by = :user WHERE class_id = :class_id AND pos = :pos";
    

    $updateQ = $pdo->prepare($updateQuery);
    $updateQ->bindParam(':class_id', $class, PDO::PARAM_INT);
    $updateQ->bindParam(':teacher_id', $teacher, PDO::PARAM_INT);
    $updateQ->bindParam(':pos', $pos, PDO::PARAM_INT);
    $updateQ->bindParam(':user', $user, PDO::PARAM_INT);
    $updateQ->execute();
    if ($old) {
        class_teacher_told($pdo, (int) $class, (int) $pos, $old, (int) $teacher, $user);
    }

    $response = ['success' => true, 'message' => 'Class Assigned Successfully.'];

} else {
    $response = ['success' => false, 'message' => 'Class Assigned not Successful.'];
}

// Output the JSON response
echo json_encode($response);

?>

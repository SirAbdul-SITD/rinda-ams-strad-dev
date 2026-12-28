<?php

require('../settings.php');
require_once __DIR__ . '/../../includes/subject-teacher.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');


$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by
$response = ['success' => false, 'message' => 'Please choose a teacher and a position.'];


if (isset($_POST['teacher']) && isset($_POST['class']) && isset($_POST['position'])) {

    $teacher = $_POST['teacher'];
    $class = $_POST['class'];
    $pos = $_POST['position'];

    $query = "SELECT * FROM assigned_classes WHERE `class_id` = :class AND `pos` = :pos";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':class', $class, PDO::PARAM_INT);
    $stmt->bindParam(':pos', $pos, PDO::PARAM_INT);
    $stmt->execute();
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($classes) > 0) {
        $response = ['success' => false, 'message' => 'false'];
    } else {
        
    // Add class
    $insertQuery = "INSERT INTO `assigned_classes` (`class_id`, `teacher_id`, `pos`, `modified_by`) VALUES (:class_id, :teacher_id, :pos, :user)";
    $insertQ = $pdo->prepare($insertQuery);
    $insertQ->bindParam(':class_id', $class, PDO::PARAM_INT);
    $insertQ->bindParam(':teacher_id', $teacher, PDO::PARAM_INT);
    $insertQ->bindParam(':pos', $pos, PDO::PARAM_INT);
    $insertQ->bindParam(':user', $user, PDO::PARAM_INT);
    $insertQ->execute();
    class_teacher_told($pdo, (int) $class, (int) $pos, [], (int) $teacher, $user);

    $response = ['success' => true, 'message' => 'Class Assigned Successfully.'];
   
    }
    

    // $response = ['success' => true, 'message' => 'New Section Added Successfully.'];
    // $response = ['success' => false, 'message' => 'Failed to update student data. Fatal Error'];
    // Output the JSON response
   
}

 echo json_encode($response);
?>
<?php

require('../settings.php');
require_once __DIR__ . '/../../includes/class-list.php';


header('Content-Type: application/json; charset=utf-8');

// CSRF validation
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh and try again.']);
    exit;
}

$user = (int) ($_SESSION['user_id'] ?? $_SESSION['staff_id'] ?? 1);

// Check if class name and section are set in the POST data
if (isset($_POST['class']) && isset($_POST['section_id'])) {
    $class = trim($_POST['class']);
    $section_id = (int) $_POST['section_id'];

    if (strlen($class) > 100 || $class === '') {
        echo json_encode(['success' => false, 'message' => 'Class name is required (max 100 characters).']);
        exit;
    }

    // Check if the class with the same name and section already exists
    if ($section_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid section selected.']);
        exit;
    }

    if (class_name_taken($pdo, $section_id, $class)) {
        $response = ['success' => false, 'message' => 'Class with the same name already exists in this section.'];
    } elseif (($back = class_bring_back($pdo, $section_id, $class, $user)) !== null) {
        // A removed class of this name comes back with everything kept under it.
        $response = ['success' => true, 'back' => true, 'message' => $back];
    } else {
        // Add the new class
        $insertQuery = "INSERT INTO `classes` (`class`, `section_id`, `modified_by`) VALUES (:class, :section_id, :user)";
        $insertQ = $pdo->prepare($insertQuery);
        $insertQ->bindParam(':class', $class, PDO::PARAM_STR);
        $insertQ->bindParam(':section_id', $section_id, PDO::PARAM_INT);
        $insertQ->bindParam(':user', $user, PDO::PARAM_INT);
        $insertQ->execute();

        // Success message
        $response = ['success' => true, 'message' => 'New Class Added Successfully.'];
    }
} else {
    // Invalid request: Class name or section is not provided
    $response = ['success' => false, 'message' => 'Please enter a valid name and select section!'];
}

// Output the JSON response
echo json_encode($response);
?>

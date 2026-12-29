<?php

require('../settings.php');
require_once __DIR__ . '/../../includes/class-list.php';
require_once __DIR__ . '/../../includes/bulk-setup.php';


header('Content-Type: application/json; charset=utf-8');

// CSRF validation
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh and try again.']);
    exit;
}

$user = (int) ($_SESSION['user_id'] ?? $_SESSION['staff_id'] ?? 1);

// Check if class and subject are set in the POST data
if (isset($_POST['class']) && isset($_POST['subject'])) {
    $class = (int) $_POST['class'];
    $subject = trim($_POST['subject']);

    if (strlen($subject) > 100 || $subject === '') {
        echo json_encode(['success' => false, 'message' => 'Subject name is required (max 100 characters).']);
        exit;
    }

    if (!bulk_turn($pdo)) { // two people who add the same subject: the second one hears that it is there
        echo json_encode(['success' => false, 'message' => BULK_BUSY]);
        exit;
    }

    // Check if the subject with the same name already exists for the selected class
    $query = "SELECT * FROM subjects WHERE class_id = :class AND status <> 3 AND LOWER(TRIM(subject)) = LOWER(TRIM(:subject))";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':class', $class, PDO::PARAM_STR);
    $stmt->bindParam(':subject', $subject, PDO::PARAM_STR);
    $stmt->execute();
    $existingSubject = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingSubject) {
        // Subject with the same name already exists for the selected class
        $response = ['success' => false, 'message' => 'Subject with the same name already exists for the selected class.'];
    } elseif (($back = subject_bring_back($pdo, $class, $subject, $user)) !== null) {
        // A removed subject of this name comes back with its marks, instead of a second one beside it.
        $response = ['success' => true, 'back' => true, 'message' => $back];
    } else {
        // Add the new subject
        $insertQuery = "INSERT INTO `subjects` (`class_id`, `subject`, `modified_by`) VALUES (:class, :subject, :user)";
        $insertQ = $pdo->prepare($insertQuery);
        $insertQ->bindParam(':subject', $subject, PDO::PARAM_STR);
        $insertQ->bindParam(':class', $class, PDO::PARAM_STR);
        $insertQ->bindParam(':user', $user, PDO::PARAM_INT);
        $insertQ->execute();

        // Success message
        $response = ['success' => true, 'message' => 'New Subject Added Successfully.'];
    }
} else {
    // Invalid request: Class or subject is not provided
    $response = ['success' => false, 'message' => 'Please enter a valid name and select subject!'];
}

// Output the JSON response
echo json_encode($response);
?>

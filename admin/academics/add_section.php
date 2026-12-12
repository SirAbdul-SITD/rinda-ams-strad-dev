<?php

require('../settings.php');


header('Content-Type: application/json; charset=utf-8');

// CSRF validation
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh and try again.']);
    exit;
}

$user = (int) ($_SESSION['user_id'] ?? $_SESSION['staff_id'] ?? 1);

if (isset($_POST['section'])) {
    $section = trim($_POST['section']);

    if (strlen($section) > 50 || $section === '') {
        echo json_encode(['success' => false, 'message' => 'Section name is required (max 50 characters).']);
        exit;
    }

    // Refuse a duplicate section name
    $dup = $pdo->prepare('SELECT COUNT(*) FROM sections WHERE section = ?');
    $dup->execute([$section]);
    if ($dup->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'A section with that name already exists.']);
        exit;
    }

       // Add section
       $insertQuery = "INSERT INTO `sections` (`section`, `added_by`) VALUES (:section, :user)";
       $insertQ = $pdo->prepare($insertQuery);
       $insertQ->bindParam(':section', $section, PDO::PARAM_STR);
       $insertQ->bindParam(':user', $user, PDO::PARAM_INT);
       $insertQ->execute();

    $response = ['success' => true, 'message' => 'New Section Added Successfully.'];
// $response = ['success' => false, 'message' => 'Failed to update student data. Fatal Error'];
    // Output the JSON response
    echo json_encode($response);
} else {
    echo json_encode(['success' => false, 'message' => 'Enter a section name.']);
}
?>

<?php

require('../settings.php');
require_once __DIR__ . '/../../includes/class-rename.php';


header('Content-Type: application/json; charset=utf-8');

// CSRF validation
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please refresh and try again.']);
    exit;
}

$user = (int) ($_SESSION['user_id'] ?? $_SESSION['staff_id'] ?? 1);

if (isset($_POST['id']) && isset($_POST['newName'])) {
    $classId = (int) $_POST['id'];
    $newName = trim($_POST['newName']);

    if ($classId <= 0 || strlen($newName) > 100 || $newName === '') {
        echo json_encode(['success' => false, 'message' => 'Invalid class ID or name.']);
        exit;
    }

    // Fetch the class's section
    $query = "SELECT section_id, class FROM classes WHERE id = :classId";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':classId', $classId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        $classSection = $result['section_id'];

        // Check if a class with the new name exists in the same section
        // (excluding this class itself, so a case/spacing correction of its own name is allowed)
        $query = "SELECT id FROM classes WHERE section_id = :classSection AND id <> :classId AND LOWER(TRIM(class)) = LOWER(TRIM(:newName)) LIMIT 1";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':newName', $newName, PDO::PARAM_STR);
        $stmt->bindParam(':classSection', $classSection, PDO::PARAM_INT);
        $stmt->bindParam(':classId', $classId, PDO::PARAM_INT);
        $stmt->execute();
        $existingClass = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingClass) {
            $response = ['success' => false, 'message' => 'A class with the same name already exists in this section.'];
        } else {
            // Update the class's name (materials are filed under the class name, so they follow it)
            $pdo->beginTransaction();
            class_rename_files($pdo, $classId, (string) $result['class'], $newName);
            $updateQuery = "UPDATE classes SET class = :newName, modified_by = :user WHERE id = :classId";
            $updateStmt = $pdo->prepare($updateQuery);
            $updateStmt->bindParam(':newName', $newName, PDO::PARAM_STR);
            $updateStmt->bindParam(':user', $user, PDO::PARAM_INT);
            $updateStmt->bindParam(':classId', $classId, PDO::PARAM_INT);
            $updateStmt->execute();
            $pdo->commit();

            $response = ['success' => true, 'message' => 'Class name updated successfully.'];
        }
    } else {
        $response = ['success' => false, 'message' => 'Class not found.'];
    }

    echo json_encode($response);
} else {
    $response = ['success' => false, 'message' => 'Invalid request.'];
    echo json_encode($response);
}
?>

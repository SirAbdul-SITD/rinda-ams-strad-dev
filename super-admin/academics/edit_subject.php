<?php

require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');

$user = (int) ($user_id ?? 0); // the logged-in admin, recorded as modified_by

if (isset($_POST['id']) && isset($_POST['newName'])) {
    $subjectId = (int) $_POST['id'];
    $newName = is_string($_POST['newName']) ? trim($_POST['newName']) : '';

    if ($subjectId <= 0 || $newName === '' || mb_strlen($newName) > 100) {
        echo json_encode(['success' => false, 'message' => 'Invalid subject ID or name.']);
        exit;
    }

    // Fetch the subject's class
    $query = "SELECT class_id FROM subjects WHERE id = :subjectId";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':subjectId', $subjectId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        $classId = $result['class_id'];

        // Check if another (not removed) subject with the new name exists in the same class.
        // This subject itself is excluded, so a case/spacing correction of its own name is allowed.
        $query = "SELECT id FROM subjects WHERE class_id = :classId AND id <> :subjectId AND status <> 3 AND LOWER(TRIM(subject)) = LOWER(TRIM(:newName))";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':newName', $newName, PDO::PARAM_STR);
        $stmt->bindParam(':classId', $classId, PDO::PARAM_INT);
        $stmt->bindParam(':subjectId', $subjectId, PDO::PARAM_INT);
        $stmt->execute();
        $existingSubject = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($existingSubject) > 0) {
            $response = ['success' => false, 'message' => 'A subject with the same name already exists in this class.'];
        } else {
            // Update the subject's name
            $updateQuery = "UPDATE subjects SET subject = :newName, modified_by = :user WHERE id = :subjectId";
            $updateStmt = $pdo->prepare($updateQuery);
            $updateStmt->bindParam(':newName', $newName, PDO::PARAM_STR);
            $updateStmt->bindParam(':user', $user, PDO::PARAM_INT);
            $updateStmt->bindParam(':subjectId', $subjectId, PDO::PARAM_INT);
            $updateStmt->execute();

            $response = ['success' => true, 'message' => 'Subject name updated successfully.'];
        }
    } else {
        $response = ['success' => false, 'message' => 'Subject not found.'];
    }

    echo json_encode($response);
} else {
    $response = ['success' => false, 'message' => 'Invalid request.'];
    echo json_encode($response);
}
?>

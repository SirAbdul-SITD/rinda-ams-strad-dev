<?php
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
header('Content-Type: application/json; charset=utf-8');

// Admin keeps the link row and marks it inactive (status 0) instead of deleting it.
if (isset($_POST['id'], $_POST['parent_id']) && is_numeric($_POST['id']) && is_numeric($_POST['parent_id'])) {
    $id = (int) $_POST['id'];
    $parent_id = (int) $_POST['parent_id'];
    $status = 0;

    try {
        $updateQuery = "UPDATE `parent_student` SET `status` = :status, `modified_by` = :user_id WHERE parent_id = :parent_id AND student_id = :id AND `status` = 1";
        $stmt = $pdo->prepare($updateQuery);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':parent_id', $parent_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':status', $status, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            require_once __DIR__ . '/../../includes/parent-notify.php';
            child_unlinked_notice($pdo, $id, $parent_id);
            $response = ['success' => true, 'message' => 'Dependants Unlinked Successfully'];
        } else {
            $response = ['success' => false, 'message' => 'Student not found or already removed.'];
        }
    } catch (PDOException $e) {
        error_log('unlink-student error: ' . $e->getMessage());
        $response = ['success' => false, 'message' => 'An error occurred while removing dependant.'];
    }
} else {
    $response = ['success' => false, 'message' => 'Invalid request.'];
}


echo json_encode($response);
?>

<?php
require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

header('Content-Type: application/json; charset=utf-8');

$user = (int) ($_SESSION['user_id'] ?? $_SESSION['staff_id'] ?? 1);

// Fix operator precedence: original was || with && which evaluates wrong
if (isset($_POST['relationship'], $_POST['id'], $_POST['parent_id']) && is_numeric($_POST['parent_id'])) {
    $id = (int) $_POST['id'];
    $parent_id = (int) $_POST['parent_id'];
    $relationship_type = trim($_POST['relationship']);

    try {
        $pdo->beginTransaction();

        $sql = "SELECT * FROM parent_student WHERE status = 1 AND parent_id = :parent_id AND student_id = :student_id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':student_id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':parent_id', $parent_id, PDO::PARAM_INT);
        $stmt->execute();
        $existing = $stmt->fetch(PDO::FETCH_ASSOC); // fetch single row, not fetchAll

        if ($existing) {
            // Update relationship if different
            if ($existing['relationship_type'] != $relationship_type) {
                $updateQuery = "UPDATE parent_student SET relationship_type = :relationship_type, modified_by = :modified_by WHERE parent_id = :parent_id AND student_id = :student_id";
                $stmt = $pdo->prepare($updateQuery);
                $stmt->bindParam(':parent_id', $parent_id, PDO::PARAM_INT);
                $stmt->bindParam(':student_id', $id, PDO::PARAM_INT);
                $stmt->bindParam(':relationship_type', $relationship_type, PDO::PARAM_STR);
                $stmt->bindParam(':modified_by', $user, PDO::PARAM_INT);
                $stmt->execute();
            }
            $response = ['success' => true, 'message' => 'Dependant Linked Successfully'];
        } else {
            // Insert new link
            $insertQuery = "INSERT INTO `parent_student` (`parent_id`, `student_id`, `relationship_type`, `modified_by`) VALUES (:parent_id, :student_id, :relationship_type, :modified_by)";
            $stmt = $pdo->prepare($insertQuery);
            $stmt->bindParam(':student_id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':parent_id', $parent_id, PDO::PARAM_INT);
            $stmt->bindParam(':relationship_type', $relationship_type, PDO::PARAM_STR);
            $stmt->bindParam(':modified_by', $user, PDO::PARAM_INT);
            $stmt->execute();
            $response = ['success' => true, 'message' => 'Dependant Linked Successfully'];
        }

        $pdo->commit();
        if (!$existing) {
            require_once __DIR__ . '/../../includes/parent-notify.php';
            child_linked_notice($pdo, $id, $parent_id);
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('proccess_link error: ' . $e->getMessage());
        $response = ['success' => false, 'message' => 'An error occurred while linking dependant.'];
    }
} else {
    $response = ['success' => false, 'message' => 'Invalid request.'];
}

echo json_encode($response);

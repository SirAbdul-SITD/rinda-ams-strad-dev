<?php
require('../settings.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    if (empty($_POST['id'])) {
        echo json_encode(['success' => false, 'message' => 'Penalty ID is required']);
        exit;
    }

    $penalty_id = $_POST['id'];

    // Verify the penalty belongs to a student assigned to the logged-in teacher
    $verify_sql = "SELECT p.id FROM penalties p
                   INNER JOIN students s ON p.student_id = s.id
                   INNER JOIN classes c ON s.class_id = c.id OR s.`2ndClass_id` = c.id
                   INNER JOIN assigned_classes a ON c.id = a.class_id
                   WHERE p.id = :penalty_id AND a.teacher_id = :user_id";
    $verify_stmt = $pdo->prepare($verify_sql);
    $verify_stmt->bindParam(':penalty_id', $penalty_id);
    $verify_stmt->bindParam(':user_id', $user_id);
    $verify_stmt->execute();

    if ($verify_stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Penalty not found or access denied']);
        exit;
    }

    // Delete the penalty
    $sql = "DELETE FROM penalties WHERE id = :penalty_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':penalty_id', $penalty_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Penalty deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete penalty']);
    }

} catch (PDOException $e) {
    error_log("Database error in delete_penalty.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Exception $e) {
    error_log("Error in delete_penalty.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?> 
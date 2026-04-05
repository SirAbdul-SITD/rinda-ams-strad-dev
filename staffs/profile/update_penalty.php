<?php
require('../settings.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    // Validate required fields
    $required_fields = ['penalty_id', 'student_id', 'type', 'severity', 'penalty_date', 'description', 'status'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
            exit;
        }
    }

    $penalty_id = $_POST['penalty_id'];
    $student_id = $_POST['student_id'];
    $type = $_POST['type'];
    $severity = $_POST['severity'];
    $penalty_date = $_POST['penalty_date'];
    $description = $_POST['description'];
    $action_taken = $_POST['action_taken'] ?? '';
    $status = $_POST['status'];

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

    // Verify the new student is also assigned to the logged-in teacher
    $verify_student_sql = "SELECT s.id FROM students s
                          INNER JOIN classes c ON s.class_id = c.id OR s.`2ndClass_id` = c.id
                          INNER JOIN assigned_classes a ON c.id = a.class_id
                          WHERE s.id = :student_id AND a.teacher_id = :user_id AND s.status = 1";
    $verify_student_stmt = $pdo->prepare($verify_student_sql);
    $verify_student_stmt->bindParam(':student_id', $student_id);
    $verify_student_stmt->bindParam(':user_id', $user_id);
    $verify_student_stmt->execute();

    if ($verify_student_stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Student not found or not assigned to you']);
        exit;
    }

    // Update the penalty
    $sql = "UPDATE penalties SET 
            student_id = :student_id,
            type = :type,
            severity = :severity,
            penalty_date = :penalty_date,
            description = :description,
            action_taken = :action_taken,
            status = :status,
            updated_at = NOW()
            WHERE id = :penalty_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->bindParam(':type', $type);
    $stmt->bindParam(':severity', $severity);
    $stmt->bindParam(':penalty_date', $penalty_date);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':action_taken', $action_taken);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':penalty_id', $penalty_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Penalty updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update penalty']);
    }

} catch (PDOException $e) {
    error_log("Database error in update_penalty.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Exception $e) {
    error_log("Error in update_penalty.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?> 
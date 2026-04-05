<?php
require('../settings.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    // Validate required fields
    $required_fields = ['student_id', 'type', 'severity', 'penalty_date', 'description'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
            exit;
        }
    }

    $student_id = $_POST['student_id'];
    $type = $_POST['type'];
    $severity = $_POST['severity'];
    $penalty_date = $_POST['penalty_date'];
    $description = $_POST['description'];
    $action_taken = $_POST['action_taken'] ?? '';

    // Verify the student is assigned to the logged-in teacher
    $verify_sql = "SELECT s.id FROM students s
                   INNER JOIN classes c ON s.class_id = c.id OR s.`2ndClass_id` = c.id
                   INNER JOIN assigned_classes a ON c.id = a.class_id
                   WHERE s.id = :student_id AND a.teacher_id = :user_id AND s.status = 1";
    $verify_stmt = $pdo->prepare($verify_sql);
    $verify_stmt->bindParam(':student_id', $student_id);
    $verify_stmt->bindParam(':user_id', $user_id);
    $verify_stmt->execute();

    if ($verify_stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Student not found or not assigned to you']);
        exit;
    }

    // Insert the penalty
    $sql = "INSERT INTO penalties (student_id, type, severity, penalty_date, description, action_taken, status, created_by, created_at) 
            VALUES (:student_id, :type, :severity, :penalty_date, :description, :action_taken, 'active', :created_by, NOW())";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->bindParam(':type', $type);
    $stmt->bindParam(':severity', $severity);
    $stmt->bindParam(':penalty_date', $penalty_date);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':action_taken', $action_taken);
    $stmt->bindParam(':created_by', $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Penalty added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add penalty']);
    }

} catch (PDOException $e) {
    error_log("Database error in add_penalty.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Exception $e) {
    error_log("Error in add_penalty.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?> 
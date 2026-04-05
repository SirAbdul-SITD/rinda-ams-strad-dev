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

    // Fetch penalty details, ensuring it belongs to a student assigned to the logged-in teacher
    $sql = "SELECT p.* FROM penalties p
            INNER JOIN students s ON p.student_id = s.id
            INNER JOIN classes c ON s.class_id = c.id OR s.`2ndClass_id` = c.id
            INNER JOIN assigned_classes a ON c.id = a.class_id
            WHERE p.id = :penalty_id AND a.teacher_id = :user_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':penalty_id', $penalty_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    $penalty = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($penalty) {
        echo json_encode(['success' => true, 'penalty' => $penalty]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Penalty not found or access denied']);
    }

} catch (PDOException $e) {
    error_log("Database error in get_penalty.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Exception $e) {
    error_log("Error in get_penalty.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?> 
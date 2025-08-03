<?php
require('../settings.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    if (empty($_POST['id'])) {
        echo json_encode(['success' => false, 'message' => 'Leave ID is required']);
        exit;
    }

    $leave_id = $_POST['id'];
    $user_id = $_POST['user_id'] ?? $user_id;

    // Check if leave request exists and belongs to the user
    $check_sql = "SELECT id, status FROM leave_applications WHERE id = :id AND staff_id = :staff_id";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->bindParam(':id', $leave_id);
    $check_stmt->bindParam(':staff_id', $user_id);
    $check_stmt->execute();
    
    $leave = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$leave) {
        echo json_encode(['success' => false, 'message' => 'Leave request not found']);
        exit;
    }

    if ($leave['status'] !== 'pending') {
        echo json_encode(['success' => false, 'message' => 'Only pending leave requests can be canceled']);
        exit;
    }

    // Update the leave request status to canceled
    $sql = "UPDATE leave_applications SET status = 'canceled' WHERE id = :id AND staff_id = :staff_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $leave_id);
    $stmt->bindParam(':staff_id', $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Leave request canceled successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to cancel leave request']);
    }

} catch (PDOException $e) {
    error_log("Database error in cancel_leave.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Exception $e) {
    error_log("Error in cancel_leave.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?> 
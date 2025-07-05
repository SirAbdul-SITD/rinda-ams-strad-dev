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

    // Fetch leave request details - match super-admin structure
    $sql = "SELECT la.*, lc.category as category_name 
            FROM leave_applications la 
            LEFT JOIN leave_categories lc ON la.category_id = lc.id 
            WHERE la.id = :id AND la.staff_id = :staff_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $leave_id);
    $stmt->bindParam(':staff_id', $user_id);
    $stmt->execute();
    
    $leave = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($leave) {
        echo json_encode(['success' => true, 'leave' => $leave]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Leave request not found']);
    }

} catch (PDOException $e) {
    error_log("Database error in get_leave.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Exception $e) {
    error_log("Error in get_leave.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?> 
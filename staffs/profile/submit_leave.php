<?php
require('../settings.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    // Validate required fields - match super-admin structure
    if (!isset($_POST['category_id']) || !isset($_POST['start_date']) || !isset($_POST['explanatory_note']) || 
        empty($_POST['category_id']) || empty($_POST['start_date']) || empty($_POST['explanatory_note'])) {
        echo json_encode(['success' => false, 'message' => 'Please Fill The Request Form Properly']);
        exit;
    }

    $category_id = $_POST['category_id'];
    $start_date = $_POST['start_date'];
    $explanatory_note = $_POST['explanatory_note'];
    $user_id = $_POST['user_id'] ?? $user_id;

    // Validate dates
    $start = new DateTime($start_date);
    $today = new DateTime();
    $today->setTime(0,0,0);

    if ($start < $today) {
        echo json_encode(['success' => false, 'message' => 'Start date cannot be in the past']);
        exit;
    }

    // Check for overlapping leave requests
    $overlap_sql = "SELECT id FROM leave_applications 
                    WHERE staff_id = :user_id 
                    AND status IN ('pending', 'approved')
                    AND start_date = :start_date";
    $overlap_stmt = $pdo->prepare($overlap_sql);
    $overlap_stmt->bindParam(':user_id', $user_id);
    $overlap_stmt->bindParam(':start_date', $start_date);
    $overlap_stmt->execute();

    if ($overlap_stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'You have overlapping leave requests for these dates']);
        exit;
    }

    // Insert the leave request - match super-admin structure exactly
    $sql = "INSERT INTO leave_applications (staff_id, category_id, start_date, explanatory_note) 
            VALUES (:user_id, :category_id, :start_date, :explanatory_note)";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':category_id', $category_id);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':explanatory_note', $explanatory_note);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'New Leave Request Submitted Successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit leave request']);
    }

} catch (PDOException $e) {
    error_log("Database error in submit_leave.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Exception $e) {
    error_log("Error in submit_leave.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?> 
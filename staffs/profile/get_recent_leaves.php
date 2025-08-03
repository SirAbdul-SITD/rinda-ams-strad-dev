<?php
require('../settings.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // First check if leave_categories table exists and has data
    $check_categories = "SHOW TABLES LIKE 'leave_categories'";
    $check_stmt = $pdo->prepare($check_categories);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() == 0) {
        // Create leave_categories table if it doesn't exist
        $create_categories = "CREATE TABLE IF NOT EXISTS leave_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category VARCHAR(100) NOT NULL,
            days INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($create_categories);
        
        // Insert default categories
        $default_categories = [
            ['Sick Leave', 3],
            ['Casual Leave', 2],
            ['Annual Leave', 14],
            ['Emergency Leave', 1]
        ];
        
        $insert_sql = "INSERT INTO leave_categories (category, days) VALUES (?, ?)";
        $insert_stmt = $pdo->prepare($insert_sql);
        
        foreach ($default_categories as $category) {
            $insert_stmt->execute($category);
        }
    }
    
    // Get recent leave requests (last 5) - with fallback if join fails
    try {
        $sql = "SELECT la.explanatory_note, la.start_date, la.end_date, la.status, lc.category 
                FROM leave_applications la
                INNER JOIN leave_categories lc ON la.category_id = lc.id
                WHERE la.staff_id = ? 
                ORDER BY la.id DESC 
                LIMIT 5";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        $leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Fallback: get leave applications without category info
        $sql = "SELECT explanatory_note, start_date, end_date, status, 'General' as category 
                FROM leave_applications 
                WHERE staff_id = ? 
                ORDER BY id DESC 
                LIMIT 5";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        $leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Format dates
    foreach ($leaves as &$leave) {
        $leave['start_date'] = date('M d, Y', strtotime($leave['start_date']));
        // Use end_date if it exists, otherwise calculate based on start date
        if (!empty($leave['end_date'])) {
            $leave['end_date'] = date('M d, Y', strtotime($leave['end_date']));
        } else {
            // For leave applications without end_date, we'll use the category days to calculate end date
            $start_date = new DateTime($leave['start_date']);
            $end_date = clone $start_date;
            $end_date->add(new DateInterval('P1D')); // Default to 1 day
            $leave['end_date'] = $end_date->format('M d, Y');
        }
    }

    echo json_encode([
        'success' => true,
        'leaves' => $leaves,
        'debug' => [
            'user_id' => $user_id,
            'count' => count($leaves)
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} 
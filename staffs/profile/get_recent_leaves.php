<?php
require('../settings.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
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
        'leaves' => $leaves
    ]);
} catch (PDOException $e) {
    error_log('[staffs get_recent_leaves.php] ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Could not load your leave requests.'
    ]);
} 
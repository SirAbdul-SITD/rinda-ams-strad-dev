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
        $sql = "SELECT la.explanatory_note, la.start_date, la.end_date, la.days, la.status, COALESCE(lc.category, 'Leave') AS category, lc.days AS cat_days 
                FROM leave_applications la
                LEFT JOIN leave_categories lc ON la.category_id = lc.id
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
    require_once __DIR__ . '/../../includes/hr-self.php';
    foreach ($leaves as &$leave) {
        $end = hr_self_leave_end($leave) ?? $leave['start_date']; // requests without a last day end after the category's days
        $leave['start_date'] = date('M d, Y', strtotime($leave['start_date']));
        $leave['end_date'] = date('M d, Y', strtotime($end));
        unset($leave['days'], $leave['cat_days']);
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
<?php
require('../settings.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Get recent attendance records (last 5 days)
    $sql = "SELECT date, status FROM staffs_attendance 
            WHERE staff_id = ? 
            ORDER BY date DESC 
            LIMIT 5";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format dates
    foreach ($attendance as &$record) {
        $record['date'] = date('M d, Y', strtotime($record['date']));
    }

    echo json_encode([
        'success' => true,
        'attendance' => $attendance
    ]);
} catch (PDOException $e) {
    error_log('[staffs get_recent_attendance.php] ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Could not load your attendance.'
    ]);
} 
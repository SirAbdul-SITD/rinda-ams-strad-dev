<?php
require('../settings.php');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // The last 5 days with attendance or approved leave
    require_once __DIR__ . '/../../includes/hr-self.php';
    $attendance = array_map(fn($r) => ['date' => $r['date'], 'status' => $r['leave'] ? 'on leave' : $r['status']],
        array_slice(hr_self_attendance($pdo, (int) $user_id)['days'], 0, 5));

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
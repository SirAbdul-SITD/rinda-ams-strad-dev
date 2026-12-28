<?php
require_once '../settings.php';
require_once __DIR__ . '/../../includes/hr.php';

header('Content-Type: application/json');

try {
    // Penalties recorded by hand plus lateness/absence taken from attendance.
    $s = hr_penalty_stats(hr_all_penalties($pdo));
    echo json_encode([
        'success' => true,
        'data' => [
            'active_count' => $s['active_count'],
            'pending_count' => $s['pending_count'],
            'resolved_count' => $s['resolved_count'],
            'total_amount' => $s['active_amount'],
        ],
    ]);
} catch (Throwable $e) {
    error_log('get-penalty-stats: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Could not load penalty statistics.',
    ]);
}

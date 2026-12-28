<?php
require_once '../settings.php';
// The sync writes attendance: only as a POST with this session's token (a plain link could start it before).
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once 'tomprint-config.php';
require_once 'tomprint-api.php';

// Create Tomprint logs table if it doesn't exist
createTomprintLogsTable($pdo);

header('Content-Type: application/json');
if (TOMPRINT_API_URL === '' || !function_exists('curl_init')) {
    echo json_encode(['success' => false, 'message' => 'Fingerprint device sync is not set up. Add the device server address in HR Settings, or use "Import fingerprint log" instead.']);
    exit;
}

$tomprint = new TomprintAPI($pdo);
$today = date('Y-m-d');
$processed = $tomprint->getAttendanceLogs($today, $today);
if ($processed === false) {
    echo json_encode(['success' => false, 'message' => 'Could not read today\'s log from the fingerprint device server. Check the address and key in HR Settings.']);
    exit;
}
activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Fingerprint sync', 'hr/mark-attendance-auto.php', "records=$processed");
echo json_encode(['success' => true, 'message' => "Synced $processed fingerprint record(s) for today.", 'processed' => $processed]);

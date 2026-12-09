<?php
/*
 * Records one view when a video is opened on lms/videos.php: bumps
 * videos.views and logs the view in lms_video_stats (the LMS dashboard
 * chart counts those rows per day).
 */
require_once '../settings.php';
header('Content-Type: application/json');

$videoId = filter_input(INPUT_POST, 'video_id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$videoId) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE videos SET views = COALESCE(views, 0) + 1 WHERE id = ?');
    $stmt->execute([$videoId]);
    if ($stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Video not found.']);
        exit;
    }
    $log = $pdo->prepare('INSERT INTO lms_video_stats (video_id, user_id, watched_duration) VALUES (?, ?, 0)');
    $log->execute([$videoId, (int) ($_SESSION['user_id'] ?? 0)]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log('update_video_stats: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not record the view.']);
}

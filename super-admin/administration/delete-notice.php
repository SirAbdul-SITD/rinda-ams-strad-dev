<?php
// Administration > Notice Board: delete a notice (JSON).
require_once '../settings.php';
header('Content-Type: application/json');

$id = (int) ($_POST['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0 || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}
try {
    // A notice made from a calendar event: the event stays, but is no longer a notice.
    try {
        $pdo->prepare('UPDATE academic_calendar SET is_notice = 0 WHERE id = (SELECT event_id FROM notices WHERE id = ?)')->execute([$id]);
    } catch (PDOException $e) { // a database without those columns has no such link: the notice is still deleted
        error_log('delete-notice.php calendar: ' . $e->getMessage());
    }
    $stmt = $pdo->prepare('DELETE FROM notices WHERE id = ?');
    $stmt->execute([$id]);
    require_once __DIR__ . '/../../includes/notice-reads.php';
    notice_reads_forget($pdo, $id);
    require_once __DIR__ . '/../../includes/notices.php';
    notice_drop($pdo, 'school_notice', 'notice' . $id); // nobody is sent to a notice that is gone
    echo json_encode($stmt->rowCount()
        ? ['success' => true, 'message' => 'Notice deleted.']
        : ['success' => false, 'message' => 'Notice not found.']);
} catch (PDOException $e) {
    error_log('delete-notice.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not delete the notice.']);
}

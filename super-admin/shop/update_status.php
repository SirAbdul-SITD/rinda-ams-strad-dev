<?php
// Shop > Orders > Change status.
require_once '../settings.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo 'Invalid request method';
    exit;
}
$orderId = (int) ($_POST['order_id'] ?? 0);
$status = (string) ($_POST['status'] ?? '');
if ($orderId <= 0 || !in_array($status, ['Processing', 'Completed'], true)) {
    http_response_code(422);
    echo 'Choose a valid status.';
    exit;
}
try {
    $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->execute([$status, $orderId]);
    echo 'Status updated successfully';
} catch (PDOException $e) {
    error_log('shop update_status: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error occurred while updating status';
}

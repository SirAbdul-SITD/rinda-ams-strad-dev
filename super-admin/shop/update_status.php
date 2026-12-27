<?php
// Shop > Orders > Change status.
require_once '../settings.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo 'Invalid request method';
    exit;
}
if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    echo 'Your session expired. Reload the page and try again.';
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
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $st->execute([$orderId]);
    $order = $st->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        http_response_code(404);
        echo 'Order not found.';
        exit;
    }
    $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->execute([$status, $orderId]);
    if ($order['status'] !== $status) { // the order confirmation promises the parent this news
        require_once __DIR__ . '/order-notify.php';
        shop_order_notify($pdo, $order, $SCH, 'Order ' . $order['order_ref'] . ': ' . $status,
            $status === 'Completed' ? 'Your order ' . $order['order_ref'] . ' is completed.' : 'Your order ' . $order['order_ref'] . ' is being processed.');
    }
    echo 'Status updated successfully';
} catch (PDOException $e) {
    error_log('shop update_status: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error occurred while updating status';
}

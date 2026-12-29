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
if ($orderId <= 0 || !in_array($status, ['Processing', 'Completed', 'Cancelled'], true)) {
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
    require_once __DIR__ . '/../../includes/shop-stock.php';
    // What the person saw on the page: the parent or somebody else may have changed the order since.
    $seen = is_string($_POST['seen'] ?? null) ? $_POST['seen'] : null;
    $done = shop_set_status($pdo, $orderId, $status, 'school', static fn(array $o): string => $seen === null || $seen === (string) $o['status'] ? ''
        : 'Nothing was changed: this order is now "' . $o['status'] . '". It was changed a moment ago. Load the page again.');
    if ($done['old'] !== $status) { // the order confirmation promises the parent this news
        require_once __DIR__ . '/order-notify.php';
        shop_order_notify($pdo, $order, $SCH, 'Order ' . $order['order_ref'] . ': ' . $status,
            'Your order ' . $order['order_ref'] . (['Completed' => ' is completed.', 'Cancelled' => ' was cancelled. Contact the school if you have already paid.'][$status] ?? ' is being processed.'));
    }
    echo trim('Status updated successfully. ' . $done['note']);
} catch (PDOException $e) {
    error_log('shop update_status: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error occurred while updating status';
} catch (RuntimeException $e) {
    http_response_code(422);
    echo $e->getMessage();
}

<?php
// Shop > Orders > Send Receipt: sends the parent the items and total of a completed order (JSON).
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/order-notify.php';
header('Content-Type: application/json');

try {
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $st->execute([(int) ($_POST['order_id'] ?? 0)]);
    $order = $st->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }
    if ($order['status'] !== 'Completed') {
        echo json_encode(['success' => false, 'message' => 'Mark the order as Completed first, then send the receipt.']);
        exit;
    }
    require_once __DIR__ . '/../../includes/shop-orders.php';
    if (shop_payment_unpaid($order['payment'])) { // a receipt says that the money was received
        echo json_encode(['success' => false, 'message' => 'This order is not paid yet. Mark it as paid first, then send the receipt.']);
        exit;
    }
    $told = shop_order_notify($pdo, $order, $SCH, 'Receipt for order ' . $order['order_ref'],
        'Your order ' . $order['order_ref'] . ' is completed. Total: ₦' . number_format((float) $order['total'], 2) . '.', true);
    echo json_encode($told['email']
        ? ['success' => true, 'message' => 'Receipt sent to ' . $order['email'] . '.']
        : ['success' => $told['bell'], 'message' => $told['bell'] ? 'The receipt could not be emailed. The parent was told on their portal instead.' : 'The receipt could not be sent.']);
} catch (PDOException $e) {
    error_log('shop send-receipt: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'The receipt could not be sent. Please try again.']);
}

<?php
// Shop > Orders > Mark as paid / Change payment: how an order was paid, or that it is not paid yet.
require_once '../settings.php';
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();
require_once __DIR__ . '/../../includes/shop-orders.php';
header('Content-Type: application/json; charset=utf-8');

$say = function (bool $ok, string $message, int $status = 200): void {
    http_response_code($status);
    echo json_encode(['success' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
};
$payment = is_string($_POST['payment'] ?? null) ? $_POST['payment'] : '';
try {
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $st->execute([(int) ($_POST['order_id'] ?? 0)]);
    $order = $st->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        $say(false, 'Order not found.', 404);
    }
    if ($payment === (string) $order['payment']) {
        $say(true, 'Nothing was changed.');
    }
    // A parent may have cancelled the order while this page was open.
    $seen = $_POST['seen_status'] ?? null;
    if (is_string($seen) && $seen !== (string) $order['status']) {
        $say(false, 'Nothing was changed: this order is now "' . $order['status'] . '". It was changed a moment ago. Load the page again.', 409);
    }
    if (!in_array($payment, array_merge([SHOP_NOT_PAID], SHOP_PAID_BY), true)) {
        $say(false, 'Choose how the order was paid.', 422);
    }
    if (!shop_payment_fits($pdo, $payment)) {
        $say(false, 'This cannot be saved until the Database update has been run (Settings > Database update).', 422);
    }
    // order_date moves with every change of the row, so keep it as it is.
    $up = $pdo->prepare('UPDATE orders SET payment = ?, order_date = order_date WHERE id = ? AND payment <=> ? AND status <=> ?');
    $up->execute([$payment, (int) $order['id'], $order['payment'], $order['status']]);
    if ($up->rowCount() !== 1) { // pressed twice, or somebody else was first: the parent is told once
        $say(true, 'This order was changed a moment ago. Load the page again to see it.');
    }
    activity_log($pdo, 'super-admin', (int) $user_id, $full_name, 'Order payment changed', 'shop/orders.php', $order['order_ref'] . ': ' . $order['payment'] . ' to ' . $payment);
    if (shop_payment_unpaid($order['payment'])) { // the order confirmation promises the parent this news
        require_once __DIR__ . '/order-notify.php';
        shop_order_notify($pdo, $order, $SCH, 'Payment received for order ' . $order['order_ref'],
            'We have received your payment of ₦' . number_format((float) $order['total'], 2) . ' for order ' . $order['order_ref'] . '.');
        $say(true, 'Order ' . $order['order_ref'] . ' is marked as paid. The parent was told.');
    }
    $say(true, $payment === SHOP_NOT_PAID ? 'Order ' . $order['order_ref'] . ' is marked as not paid.' : 'The payment of order ' . $order['order_ref'] . ' was changed.');
} catch (Throwable $e) {
    error_log('shop update_payment: ' . $e->getMessage());
    $say(false, 'The payment could not be saved. Please try again.', 500);
}

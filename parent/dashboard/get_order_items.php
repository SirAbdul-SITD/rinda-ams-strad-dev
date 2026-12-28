<?php
// Orders > View Items: the items of one of this parent's own shop orders (HTML for the modal).
require_once '../settings.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$orderId = (int) ($_POST['order_id'] ?? 0);

// Only an order this parent placed.
$st = $pdo->prepare('SELECT id FROM orders WHERE id = ? AND parent_id = ? LIMIT 1');
$st->execute([$orderId, (int) $user_id]);
if ($orderId <= 0 || !$st->fetchColumn()) {
    http_response_code(404);
    echo '<p class="text-muted mb-0">This order is not available.</p>';
    exit;
}

$st = $pdo->prepare('SELECT oi.quantity, oi.price_at_purchase, p.name
    FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ? ORDER BY oi.id');
$st->execute([$orderId]);
$items = $st->fetchAll(PDO::FETCH_ASSOC);

if (!$items) {
    echo '<p class="text-muted mb-0">No items found for this order.</p>';
    exit;
}
?>
<table class="table table-sm mb-0">
  <thead><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Price</th></tr></thead>
  <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?= $h($it['name'] ?? 'Item no longer in the store') ?></td>
        <td class="text-right"><?= (int) $it['quantity'] ?></td>
        <td class="text-right">&#8358;<?= number_format((float) $it['price_at_purchase'], 2) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

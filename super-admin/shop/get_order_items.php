<?php
// Include database configuration
include_once '../settings.php';

// Check if order ID is provided
if (isset($_POST['order_id'])) {
  $orderId = (int) $_POST['order_id'];

  // Prepare and execute SQL query to fetch order items
  $stmt = $pdo->prepare("SELECT o.*, p.* FROM order_items o INNER JOIN products p ON o.product_id = p.id WHERE order_id = :order_id");
  $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
  $stmt->execute();
  
  // Fetch order items
  $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
  // Initialize total sum
  $totalSum = 0;

  // Output order items
  foreach ($orderItems as $item) {
    // price_at_purchase is the price of one
    $line = (int) $item['quantity'] * (float) $item['price_at_purchase'];
    echo '<p>' . (int) $item['quantity'] . ' x ' . htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8') . ' at ₦' . number_format((float) $item['price_at_purchase'], 2) . ' = ₦' . number_format($line, 2) . '</p>';
    $totalSum += $line;
  }

  // Output total sum
  echo '<p>Total = ₦' . number_format((float) $totalSum, 2) . '</p>';
} else {
  echo "Invalid request";
}

?>

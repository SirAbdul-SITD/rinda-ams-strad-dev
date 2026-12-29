<?php
// Signed-in parents only (settings.php redirects to the login otherwise).
require_once '../settings.php';

// Check if the form is submitted via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id']) && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {

    // Get the product ID and other data from the form
    $productId = (int) $_POST['product_id'];
    $productQuantity = max(1, (int) ($_POST['product-quantity'] ?? 1));

    // Price and name come from the products table, not the browser, so a
    // parent can't change what they pay.
    $prod = $pdo->prepare('SELECT name, price, quantity_available FROM products WHERE id = ?');
    $prod->execute([$productId]);
    $product = $prod->fetch(PDO::FETCH_ASSOC);
    if (!$product) {
        http_response_code(422);
        echo 'That item is no longer available. Please refresh the store and try again.';
        exit;
    }
    // The school sets a product's stock to 0 to stop selling it (Shop > Products).
    if ((int) $product['quantity_available'] <= 0) {
        http_response_code(422);
        echo 'Sorry, ' . $product['name'] . ' is out of stock.';
        exit;
    }
    $onlyLeft = fn(int $left) => $left > 0 ? 'Sorry, only ' . $left . ' of ' . $product['name'] . ' left. Please order ' . $left . ' or fewer.'
        : 'Sorry, ' . $product['name'] . ' is out of stock.';
    if ($productQuantity > (int) $product['quantity_available']) {
        http_response_code(422);
        echo $onlyLeft((int) $product['quantity_available']);
        exit;
    }
    $productPrice = (float) $product['price'];
    $product_name = (string) $product['name'];

    $phone = $_POST['phone'] ?? '';
    // Text from the form goes into HTML emails: escape it.
    $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $total = $productPrice * $productQuantity;
    // A sane ceiling: absurd quantities used to overflow the total column and
    // come back as a raw database error.
    if ($productQuantity > 1000 || $total > 99999999.99) {
        http_response_code(422);
        echo 'That quantity is too large. Please enter a smaller number or contact the school for bulk orders.';
        exit;
    }
    require_once __DIR__ . '/../../includes/shop-stock.php';
    $stockTracked = shop_stock_tracked($pdo);
    $ref = '#' . time();
    // Two orders in the same second would share a reference: the later one gets "-2", "-3"...
    // The named lock (freed after the order is saved, or when this request ends) keeps two requests apart.
    $pdo->query("SELECT GET_LOCK('shop_order_ref', 5)");
    $st = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE order_ref = ? OR order_ref LIKE ?');
    $st->execute([$ref, $ref . '-%']);
    if (($n = (int) $st->fetchColumn()) > 0) {
        $ref .= '-' . ($n + 1);
    }
    require_once __DIR__ . '/../../includes/shop-orders.php';
    $payment = shop_payment_new($pdo); // "Not paid" until the office marks it paid
    $totalText = number_format($total, 2);
    $status = 'Processing';

    try {
        $pdo->beginTransaction(); // the order, its item and the stock are saved together
        if (!shop_take_stock($pdo, $productId, $productQuantity)) { // someone else just bought them
            $pdo->rollBack();
            $prod->execute([$productId]);
            http_response_code(422);
            echo $onlyLeft((int) ($prod->fetch(PDO::FETCH_ASSOC)['quantity_available'] ?? 0));
            exit;
        }
        // Prepare and execute SQL statement to insert a new order
        $sql = "INSERT INTO orders (name, phone, email, total, total_amount, order_ref, parent_id, status, payment) 
                VALUES (:name, :phone, :email, :total, :total_amount, :order_ref, :parent_id, :status, :payment)";

        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':name', $full_name);
        $stmt->bindParam(':phone', $user_phone);
        $stmt->bindParam(':email', $user_email);
        $stmt->bindParam(':total', $total);
        $stmt->bindParam(':total_amount', $total);
        $stmt->bindParam(':order_ref', $ref);
        $stmt->bindParam(':parent_id', $user_id);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':payment', $payment);

        // Execute the statement
        if ($stmt->execute()) {
            // Get the last inserted ID
            $lastId = $pdo->lastInsertId();

            // Prepare and execute SQL statement to insert a new order item
            $sql = "INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase) 
                    VALUES (:order_id, :product_id, :quantity, :price_at_purchase)";

            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':order_id', $lastId);
            $stmt->bindParam(':product_id', $productId);
            $stmt->bindParam(':quantity', $productQuantity);
            $stmt->bindParam(':price_at_purchase', $productPrice);

            // Execute the statement
            if ($stmt->execute()) {
                if ($stockTracked) {
                    $pdo->prepare('UPDATE orders SET stock_taken = 1 WHERE id = ?')->execute([$lastId]);
                }
                $pdo->commit();
                $pdo->query("SELECT RELEASE_LOCK('shop_order_ref')");
                try {
                    require_once __DIR__ . '/../../includes/notices.php';
                    $waiting = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Processing'")->fetchColumn();
                    notice_owners($pdo, 'order_new', 'New shop order', [$full_name . ' ordered ' . $productQuantity . ' x ' . $product_name . ' (' . $ref . ').'
                        . ($waiting > 1 ? ' ' . $waiting . ' orders are waiting.' : ''), 'A parent placed an order in the shop.'], 'shop/orders.php', 'new');
                    shop_tell_low_stock($pdo, $productId, $productQuantity);
                } catch (Throwable $e2) {
                    error_log('parent place-order notice: ' . $e2->getMessage());
                }

                $subject = "Order Confirmation";

                // Where to pay: the school's account when it has saved one (Settings), else the ready-made sentence.
                $bankLines = !empty($SCH['bank_set'])
                    ? "<p>Please make your payment to the following account:</p>
                        <p><strong>Account Name:</strong> {$SCH['bank_account_name']}</p>
                        <p><strong>Account Number:</strong> {$SCH['bank_account_number']}</p>
                        <p><strong>Bank:</strong> {$SCH['bank_name']}</p>"
                    : '<p>Please make your payment to ' . htmlspecialchars((string) $SCH['bank_sentence'], ENT_QUOTES, 'UTF-8') . '.</p>';

                $message = "<!DOCTYPE html>
                    <html lang='en'>
                    <head>
                        <meta charset='UTF-8' />
                        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                        <style>
                        body {
                            font-family: Arial, sans-serif;
                            background-color: #f4f4f4;
                            color: #333;
                        }
                        .container {
                            background-color: #ffffff;
                            padding: 20px;
                            margin: 20px auto;
                            border-radius: 8px;
                            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
                            max-width: 600px;
                        }
                        .header {
                            text-align: center;
                            padding-bottom: 20px;
                            border-bottom: 1px solid #dddddd;
                        }
                        .content {
                            margin-top: 20px;
                        }
                        .content p {
                            line-height: 1.6;
                        }
                        .footer {
                            margin-top: 30px;
                            padding-top: 20px;
                            border-top: 1px solid #dddddd;
                            text-align: center;
                            font-size: 0.9em;
                            color: #666666;
                        }
                        </style>
                    </head>
                    <body>
                        <div class='container'>
                        <div class='header'>
                            <h2>Order Confirmation</h2>
                        </div>
                        <div class='content'>
                        <p>Dear {$e($full_name)},</p>
                             <p>Thank you for your order! We are pleased to confirm that your order has been successfully placed.</p>
                        <p><strong>Order Reference:</strong> $ref</p>
                        <p><strong>Item Name:</strong> {$e($product_name)}</p>
                        <p><strong>Item Quantity:</strong> {$e($productQuantity)}</p>
                        <p><strong>Total Amount:</strong> ₦{$totalText}</p>
                        {$bankLines}
                        <p>Once your payment is confirmed, we will process your order and notify you accordingly.</p>
                        <p>If you have any questions or need further assistance, feel free to contact us.</p>
                        </div>
                        <div class='footer'>
                            <p>Thank you for choosing {$SCH['name']},</p>
                            <p>The {$SCH['name']} Team</p>
                            <p>This is an automated message. Please do not reply to this email.</p>
                        </div>
                        </div>
                    </body>
                    </html>
                    ";

                // Additional headers
                $headers = 'From: ' . $SCH['mail_from'] . "\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";


                // Send email
                app_mail($user_email, $subject, $message, $headers);



                $subject = "New Order Notification";

                $message = "<!DOCTYPE html>
                    <html lang='en'>
                    <head>
                        <meta charset='UTF-8' />
                        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                        <style>
                        body {
                            font-family: Arial, sans-serif;
                            background-color: #f4f4f4;
                            color: #333;
                        }
                        .container {
                            background-color: #ffffff;
                            padding: 20px;
                            margin: 20px auto;
                            border-radius: 8px;
                            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
                            max-width: 600px;
                        }
                        .header {
                            text-align: center;
                            padding-bottom: 20px;
                            border-bottom: 1px solid #dddddd;
                        }
                        .content {
                            margin-top: 20px;
                        }
                        .content p {
                            line-height: 1.6;
                        }
                        .footer {
                            margin-top: 30px;
                            padding-top: 20px;
                            border-top: 1px solid #dddddd;
                            text-align: center;
                            font-size: 0.9em;
                            color: #666666;
                        }
                        </style>
                    </head>
                    <body>
                        <div class='container'>
                        <div class='header'>
                            <h2>New Order Notification</h2>
                        </div>
                        <div class='content'>
                            <p>Dear Admin,</p>
                            <p>A new order has been placed on the school store. Below are the details:</p>
                            
                            <p><strong>Order Reference:</strong> $ref</p>
                            <p><strong>Parent's Name:</strong> {$e($full_name)}</p>
                            <p><strong>Parent's Phone:</strong> {$e($user_phone)}</p>
                            <p><strong>Parent's Email:</strong> {$e($user_email ?: 'none')}</p>
                            <p><strong>Item Name:</strong> {$e($product_name)}</p>
                            <p><strong>Item Quantity:</strong> {$e($productQuantity)}</p>
                            <p><strong>Total Amount:</strong> ₦{$totalText}</p>
                            </div>
                        <div class='footer'>
                            <p>Thank you for choosing {$SCH['name']},</p>
                            <p>The {$SCH['name']} Team</p>
                            <p>This is an automated message. Please do not reply to this email.</p>
                        </div>
                        </div>
                    </body>
                    </html>
                    ";

                // Additional headers
                $headers = 'From: ' . $SCH['mail_from'] . "\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";


                // Send email
                $admin_emails = implode(', ', (array) ($SCH['notify_list'] ?? []));
                if ($admin_emails !== '') {
                    app_mail($admin_emails, $subject, $message, $headers);
                }




                // Success response
                echo 'Your order has been placed successfully. Please pay ₦' . $totalText . ' to ' . $SCH['bank_sentence'] . '.';
            } else {
                // Error response for order items
                echo 'Error occurred while placing your order items';
            }
        } else {
            // Error response for order
            echo 'Error occurred while placing your order';
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // The details go to the server log; the parent sees a plain message.
        error_log('parent place-order: ' . $e->getMessage());
        http_response_code(500);
        echo 'Your order could not be saved. Please try again.';
    }
} else {
    // Not a store form, or the page was open too long.
    http_response_code(422);
    echo 'This page is out of date. Reload it and try again.';
}

<?php
// Check if the form is submitted via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    // Include your database connection file
    require_once '../settings.php';

    // Get the product ID and other data from the form
    $productId = $_POST['product_id'];
    $productQuantity = $_POST['product-quantity'];
    $productPrice = $_POST['p-price'];

    // Assuming these variables are set somewhere in your code
    $phone = $_POST['phone'];
    $product_name = $_POST['p-name']; // Make sure to get this from the form
    $total = $productPrice * $productQuantity;
    $ref = '#' . time();
    $payment = 'Cash';
    $status = 'Processing';

    try {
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



                $subject = "Order Confirmation";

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
                        <p>Dear $full_name,</p>
                             <p>Thank you for your order! We are pleased to confirm that your order has been successfully placed.</p>
                        <p><strong>Order Reference:</strong> $ref</p>
                        <p><strong>Item Name:</strong> ₦$product_name</p>
                        <p><strong>Item Quantity:</strong> ₦$productQuantity</p>
                        <p><strong>Total Amount:</strong> ₦$total</p>
                        <p>Please make your payment to the following account:</p>
                        <p><strong>Account Name:</strong> Grithall Academy Ltd</p>
                        <p><strong>Account Number:</strong> 0003166996</p>
                        <p><strong>Bank:</strong> Jaiz Bank</p>
                        <p>Once your payment is confirmed, we will process your order and notify you accordingly.</p>
                        <p>If you have any questions or need further assistance, feel free to contact us.</p>
                        </div>
                        <div class='footer'>
                            <p>Thank you for choosing Grithal Academy,</p>
                            <p>The GHA Rinda AMS Team</p>
                            <p>This is an automated message. Please do not reply to this email.</p>
                        </div>
                        </div>
                    </body>
                    </html>
                    ";

                // Additional headers
                $headers .= 'From: Grithall Academy <noreply@grithallacademy.com.ng>' . "\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";


                // Send email
                mail($email, $subject, $message, $headers);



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
                            <p><strong>Parent's Name:</strong> $full_name</p>
                            <p><strong>Parent's Phone:</strong> $user_phone</p>
                            <p><strong>Parent's Email:</strong> $user_email</p>
                            <p><strong>Item Name:</strong> ₦$product_name</p>
                            <p><strong>Item Quantity:</strong> ₦$productQuantity</p>
                            <p><strong>Total Amount:</strong> ₦$total</p>
                            </div>
                        <div class='footer'>
                            <p>Thank you for choosing Grithal Academy,</p>
                            <p>The GHA Rinda AMS Team</p>
                            <p>This is an automated message. Please do not reply to this email.</p>
                        </div>
                        </div>
                    </body>
                    </html>
                    ";

                // Additional headers
                $headers .= 'From: Grithall Academy <noreply@grithallacademy.com.ng>' . "\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";


                // Send email
                mail($email, $subject, $message, $headers);




                // Success response
                echo 'Your order has been placed successfully. Please make the payment to Grithall Academy Ltd, Account Number: 0003166996 at Jaiz Bank.';
            } else {
                // Error response for order items
                echo 'Error occurred while placing your order items';
            }
        } else {
            // Error response for order
            echo 'Error occurred while placing your order';
        }
    } catch (PDOException $e) {
        // Handle any errors
        echo 'Database error: ' . $e->getMessage();
    }
} else {
    // If the request is not AJAX or product ID is not provided
    echo 'Invalid request';
}

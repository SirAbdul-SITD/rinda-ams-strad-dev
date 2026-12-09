<?php
require_once 'db.php';

// Function to generate random string
function generateRandomString($length = 64)
{
    return bin2hex(random_bytes($length / 2));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    $response = [];
    try {
        $email = $_POST['email'];
        $resetToken = generateRandomString();

        $query = "SELECT * FROM parents WHERE email = :email";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Insert reset token into the database
            $stmt = $pdo->prepare("INSERT INTO `password_reset` (email, token) VALUES (:email, :token)");
            $stmt->execute(['email' => $email, 'token' => $resetToken]);

            $subject = "Password Reset Request";

            $message = "<!DOCTYPE html>
                <html lang='en'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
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
                            <h1>Password Reset Request</h1>
                        </div>
                        <div class='content'>
                            <p>Dear User,</p>
                            <p>We received a request to reset your password for your account associated with this email address. If you did not make this request, please ignore this email. No changes have been made to your account.</p>
                            <p>To reset your password, please click the link below or copy and paste it into your web browser:</p>
                            <p><a href='https://parent.grithallacademy.com.ng/reset_password.php?$resetToken'>Reset Password</a></p>
                            <p>This link will expire in 24 hours. If you do not reset your password within this time frame, you will need to submit a new password reset request.</p>
                            <p>For security reasons, do not share this link with anyone. If you have any questions, please contact our support team.</p>
                        </div>
                        <div class='footer'>
                            <p>Thank you,<br>
                            The GHA Rinda AMS Team</p>
                            <p>This is an automated message. Please do not reply to this email.</p>
                        </div>
                    </div>
                </body>
                </html>";

            // Additional headers
            $headers .= 'From: Grithall Academy <noreply@grithallacademy.com.ng>' . "\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

            // Send the email
            if (mail($email, $subject, $message, $headers)) {
                $response['success'] = true;
                $response['message'] = 'Password reset link sent successfully.';
            } else {
                throw new Exception('Failed to send the password reset link. Please contact the administrator.');
            }
        } else {
            throw new Exception("We couldn't find an account associated with this email address.");
        }
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = $e->getMessage();
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

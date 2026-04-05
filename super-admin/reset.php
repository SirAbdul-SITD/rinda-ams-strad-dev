<?php
require_once 'db.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    $email = trim($_POST['email'] ?? '');
    $newPassword = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
        exit;
    }
    if (strlen($newPassword) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
        exit;
    }

    try {
      
        // Hash the new password
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        // SQL query to update the password
        $sql = "UPDATE super_admin SET password = :password WHERE email = :email";
        $stmt = $pdo->prepare($sql);

        // Execute the query with the provided email and hashed password
        $stmt->execute(['password' => $hashedPassword, 'email' => $email]);

        if ($stmt->rowCount() > 0) {

            // Query to delete the token
            $delete_sql = "DELETE FROM password_reset WHERE email = :email";
            $delete_stmt = $pdo->prepare($delete_sql);
            $delete_stmt->execute(['email' => $email]);
            
            $response['success'] = true;
            $response['message'] = 'Password updated successfully';
        } else {
            $response['success'] = false;
            $response['message'] = 'No user found with the provided email, or the new password is the same as the old one';
        }
    } catch (PDOException $e) {
        error_log('reset.php error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

?>

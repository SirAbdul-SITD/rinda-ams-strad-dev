<?php
// Start session
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log the request method and data
error_log("validate_login.php accessed - Method: " . $_SERVER['REQUEST_METHOD']);
error_log("POST data: " . print_r($_POST, true));

// Use db.php for database connection (without session checks)
require_once __DIR__ . '/db.php';

// Check if form data is submitted via POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Initialize response array
    $response = array();

    // Retrieve form data
    $email = $_POST['email'] ?? null;
    $password = $_POST['password'] ?? null;

    error_log("Email: " . $email);
    error_log("Password provided: " . ($password ? 'Yes' : 'No'));

    // Validate email and password
    if (!empty($email) && !empty($password)) {
        // Check if email exists in database
        $query = "SELECT * FROM staffs WHERE email = :email";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        error_log("User found: " . ($user ? 'Yes' : 'No'));

        // Verify password if user exists
        if ($user && password_verify($password, $user['password'])) {
            error_log("Password verified successfully");
            // Login successful
            $response['success'] = true;
            $response['message'] = 'Login successful.';
            $response['sessionId'] = session_id(); // You can generate a custom session ID if needed
            // After confirming the credentials
            $_SESSION['user_id'] = $user['id']; // Set user ID
            $_SESSION['email'] = $email; // Set email

            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['account_type'] = $user['type'];
            $_SESSION['gender'] = $user['gender'];
            $_SESSION['login_success'] = true;
            
             if (isset($_SESSION['redirect_url'])) {
            $redirect_url = $_SESSION['redirect_url'];
            unset($_SESSION['redirect_url']); // Clear the saved URL from the session
        } else {
            $redirect_url = 'academics/index.php'; // Redirect to academics index page
        }
        
       $response['redirect_url'] = $redirect_url;

        } else {
            error_log("Password verification failed");
            // Login failed
            $response['success'] = false;
            $response['message'] = 'Incorrect email or password.';
        }
    } else {
        error_log("Empty email or password");
        // Invalid or missing email/password
        $response['success'] = false;
        $response['message'] = 'Please provide both email and password.';
    }

    // Output JSON response
    header('Content-Type: application/json');
    echo json_encode($response);
} else {
    error_log("Invalid request method: " . $_SERVER['REQUEST_METHOD']);
    // If form data is not submitted via POST, return an error
    $response['success'] = false;
    $response['message'] = 'Invalid request.';
    header('Content-Type: application/json');
    echo json_encode($response);
}
?>
<?php
// Database connection for adding demo staff
require_once __DIR__ . '/db.php';

try {
    // Demo staff data (simplified)
    $demo_staff = [
        'first_name' => 'Demo',
        'last_name' => 'Teacher',
        'email' => 'demo@rindaams.com',
        'password' => 'demo123', // This will be hashed
        'gender' => 'Male',
        'type' => 'staff',f
        'status' => 1
    ];

    // Check if demo staff already exists
    $check_query = "SELECT COUNT(*) FROM staffs WHERE email = :email";
    $check_stmt = $pdo->prepare($check_query);
    $check_stmt->bindParam(':email', $demo_staff['email']);
    $check_stmt->execute();
    $exists = $check_stmt->fetchColumn();

    if ($exists > 0) {
        echo "Demo staff already exists with email: " . $demo_staff['email'] . "<br>";
        echo "Login credentials:<br>";
        echo "Email: " . $demo_staff['email'] . "<br>";
        echo "Password: " . $demo_staff['password'] . "<br>";
    } else {
        // Hash the password
        $hashed_password = password_hash($demo_staff['password'], PASSWORD_DEFAULT);

        // Insert demo staff (minimal fields)
        $insert_query = "INSERT INTO staffs (
            first_name, last_name, email, password, gender, type, status, created_at, updated_at
        ) VALUES (
            :first_name, :last_name, :email, :password, :gender, :type, :status, NOW(), NOW()
        )";

        $insert_stmt = $pdo->prepare($insert_query);
        $insert_stmt->bindParam(':first_name', $demo_staff['first_name']);
        $insert_stmt->bindParam(':last_name', $demo_staff['last_name']);
        $insert_stmt->bindParam(':email', $demo_staff['email']);
        $insert_stmt->bindParam(':password', $hashed_password);
        $insert_stmt->bindParam(':gender', $demo_staff['gender']);
        $insert_stmt->bindParam(':type', $demo_staff['type']);
        $insert_stmt->bindParam(':status', $demo_staff['status']);

        $insert_stmt->execute();

        echo "Demo staff created successfully!<br><br>";
        echo "Login credentials:<br>";
        echo "Email: " . $demo_staff['email'] . "<br>";
        echo "Password: " . $demo_staff['password'] . "<br><br>";
        echo "You can now use these credentials to login to the staff portal.";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    echo "<br><br>This might be due to missing required fields. Try the simple version.";
}
?> 
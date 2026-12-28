<?php
declare(strict_types=1);

require('../settings.php');
require_once __DIR__ . '/../csrf-check.php';
csrf_require_json();

header('Content-Type: application/json; charset=utf-8');

$response = ['success' => false, 'message' => ''];

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Accept both "number" and "phoneNumber" to avoid breaking any page
$firstName = trim((string) ($_POST['firstName'] ?? ''));
$lastName = trim((string) ($_POST['lastName'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$phone = trim((string) ($_POST['number'] ?? ($_POST['phoneNumber'] ?? '')));

$state = trim((string) ($_POST['state'] ?? ''));
$state_of_origin = trim((string) ($_POST['state_of_origin'] ?? ''));
$occupation = trim((string) ($_POST['occupation'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$city = trim((string) ($_POST['city'] ?? '')); // only used if your DB has it
$office_address = trim((string) ($_POST['office_address'] ?? ''));
$ps = trim((string) ($_POST['ps'] ?? ''));

// Optional role (if not provided, set a sane default)
$role = trim((string) ($_POST['role'] ?? 'Parent'));

// Validate required fields
$required = [
    'firstName' => $firstName,
    'lastName' => $lastName,
    'email' => $email,
    'number' => $phone,
];

foreach ($required as $field => $value) {
    if ($value === '') {
        echo json_encode([
            'success' => false,
            'message' => "Error: {$field} is required."
        ]);
        exit;
    }
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Error: Invalid email address.']);
    exit;
}

try {
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM parents WHERE email = :email");
    $stmt->execute([':email' => $email]);
    if ((int) $stmt->fetchColumn() > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Email already exists. Ask parent to sign in or reset password.'
        ]);
        exit;
    }

    // (Recommended) Also prevent duplicate phone numbers if you want
    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM parents WHERE phoneNumber = :phone");
    $stmt2->execute([':phone' => $phone]);
    if ((int) $stmt2->fetchColumn() > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Phone number already exists. Ask parent to sign in or reset password.'
        ]);
        exit;
    }

    // Default password = phone number (your original intention)
    $hashedPassword = password_hash($phone, PASSWORD_DEFAULT);


    $insertQuery = "INSERT INTO parents
        (firstName, lastName, email, phoneNumber, address, state, city, state_of_origin, occupation, role, office_address, ps, password)
        VALUES
        (:firstName, :lastName, :email, :phoneNumber, :address, :state, :city, :state_of_origin, :occupation, :role, :office_address, :ps, :password)";

    $insertStmt = $pdo->prepare($insertQuery);
    $insertStmt->execute([
        ':firstName' => $firstName,
        ':lastName' => $lastName,
        ':email' => $email,
        ':phoneNumber' => $phone,
        ':address' => $address,
        ':state' => $state,
        ':city' => $city,
        ':state_of_origin' => $state_of_origin,
        ':occupation' => $occupation,
        ':role' => $role,
        ':office_address' => $office_address,
        ':ps' => $ps,
        ':password' => $hashedPassword,
    ]);

    echo json_encode([
        'success' => true,
        'id' => (int) $pdo->lastInsertId(),
        'message' => 'Registration successful. Parent can now login with the email and phone number provided.'
    ]);
    exit;

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ]);
    exit;
}
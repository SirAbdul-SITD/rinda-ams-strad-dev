<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';

// ---- Security headers ----
header('Content-Type: application/json; charset=utf-8');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

function respond(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Invalid request.'], 405);
}

// ---- Session ----
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', $isHttps ? '1' : '0');
    session_start();
}

// ---- CSRF verification ----
$csrf = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrf) || $csrf === '' ||
    empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrf)
) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

// ---- Inputs ----
$firstName = isset($_POST['first_name']) ? trim((string) $_POST['first_name']) : '';
$lastName = isset($_POST['last_name']) ? trim((string) $_POST['last_name']) : '';
$email = isset($_POST['email']) ? mb_strtolower(trim((string) $_POST['email'])) : '';
$password = isset($_POST['password']) ? (string) $_POST['password'] : '';
$confirmPassword = isset($_POST['confirm_password']) ? (string) $_POST['confirm_password'] : '';

// ---- Validation ----
if ($firstName === '' || $lastName === '' || $email === '' || $password === '' || $confirmPassword === '') {
    respond(['success' => false, 'message' => 'Please fill in all fields.'], 400);
}

if (mb_strlen($firstName) > 100 || mb_strlen($lastName) > 100) {
    respond(['success' => false, 'message' => 'Name fields are too long.'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(['success' => false, 'message' => 'Please enter a valid email address.'], 400);
}

if (mb_strlen($email) > 255) {
    respond(['success' => false, 'message' => 'Email address is too long.'], 400);
}

if (strlen($password) < 8) {
    respond(['success' => false, 'message' => 'Password must be at least 8 characters.'], 400);
}

if (strlen($password) > 128) {
    respond(['success' => false, 'message' => 'Password is too long.'], 400);
}

if ($password !== $confirmPassword) {
    respond(['success' => false, 'message' => 'Passwords do not match.'], 400);
}

// ---- Create account ----
try {
    $pdo = create_pdo();

    // First-time setup only: refuse once any super admin exists.
    if ((int) $pdo->query("SELECT COUNT(*) FROM super_admin")->fetchColumn() > 0) {
        respond(['success' => false, 'message' => 'This school is already set up. Please sign in instead.'], 403);
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM super_admin WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        respond(['success' => false, 'message' => 'An account with this email already exists.'], 409);
    }

    // Hash the password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
        respond(['success' => false, 'message' => 'Unable to secure the password. Please try again.'], 500);
    }

    // Insert the new super admin
    $insert = $pdo->prepare(
        "INSERT INTO super_admin (first_name, last_name, email, type, password, status, create_datetime)
         VALUES (:first_name, :last_name, :email, :type, :password, 1, NOW())"
    );
    $insert->execute([
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':email' => $email,
        ':type' => 'admin',
        ':password' => $passwordHash,
    ]);

    respond([
        'success' => true,
        'message' => 'Super admin account created successfully. You can now sign in.',
        'redirect_url' => '../super-admin/login.php',
    ], 201);

} catch (Throwable $e) {
    error_log('signup/process.php error: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'An error occurred while creating the account. Please try again.'], 500);
}

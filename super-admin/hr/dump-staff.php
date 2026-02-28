<?php
declare(strict_types=1);

require('../settings.php');

header('Content-Type: application/json; charset=utf-8');

if (!function_exists('e')) {
    function e($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }
}

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (session_status() === PHP_SESSION_NONE)
    session_start();

$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

// Helpers
function post_str(string $k, int $max = 255): string
{
    $v = $_POST[$k] ?? '';
    $v = is_string($v) ? trim($v) : '';
    if (strlen($v) > $max)
        $v = substr($v, 0, $max);
    return $v;
}

function post_date(string $k): ?string
{
    $v = post_str($k, 30);
    if ($v === '')
        return null;
    // Expecting YYYY-MM-DD from <input type="date">
    $dt = DateTime::createFromFormat('Y-m-d', $v);
    if (!$dt || $dt->format('Y-m-d') !== $v)
        return null;
    return $v;
}

// Required
$designation_id = (int) ($_POST['designation_id'] ?? 0);
$first_name = post_str('first_name');
$last_name = post_str('last_name');
$gender = post_str('gender', 10);
$email = post_str('email');
$mobile_number = post_str('mobile_number', 20);

if ($designation_id <= 0)
    respond(['success' => false, 'message' => 'Please select designation.'], 422);
if ($first_name === '' || $last_name === '')
    respond(['success' => false, 'message' => 'First name and last name are required.'], 422);
if (!in_array($gender, ['Male', 'Female'], true))
    respond(['success' => false, 'message' => 'Invalid gender.'], 422);

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(['success' => false, 'message' => 'A valid email is required.'], 422);
}

if ($mobile_number === '' || !preg_match('/^\d{10,15}$/', $mobile_number)) {
    respond(['success' => false, 'message' => 'Enter a valid mobile number (digits only).'], 422);
}

// Optional
$employment_date = post_date('employment_date');
$dob = post_date('dob');

$marital_status = post_str('marital_status', 20);
if ($marital_status !== '' && !in_array($marital_status, ['Single', 'Married', 'Divorced'], true))
    $marital_status = null;

$emergency_contact = post_str('emergency_contact', 20);
$current_address = post_str('current_address', 5000);
$permanent_address = post_str('permanent_address', 5000);
$qualifications = post_str('qualifications', 5000);
$experience = post_str('experience', 5000);

$salary_raw = post_str('salary', 50);
$salary = ($salary_raw === '') ? null : (float) $salary_raw;

$contract_type = post_str('contract_type', 20);
if ($contract_type !== '' && !in_array($contract_type, ['Permanent', 'Contract'], true))
    $contract_type = null;

$bank_name = post_str('bank_name');
$account_name = post_str('account_name');
$account_number = post_str('account_number', 50);

// Uniqueness checks (recommended)
try {
    // Check designation exists (basic safety)
    $chk = $pdo->prepare("SELECT id FROM designations WHERE id = ? LIMIT 1");
    $chk->execute([$designation_id]);
    if (!$chk->fetchColumn()) {
        respond(['success' => false, 'message' => 'Selected designation not found.'], 422);
    }

    $chkEmail = $pdo->prepare("SELECT id FROM staffs WHERE email = ? LIMIT 1");
    $chkEmail->execute([$email]);
    if ($chkEmail->fetchColumn()) {
        respond(['success' => false, 'message' => 'This email already exists for another staff.'], 422);
    }

    $chkPhone = $pdo->prepare("SELECT id FROM staffs WHERE mobile_number = ? LIMIT 1");
    $chkPhone->execute([$mobile_number]);
    if ($chkPhone->fetchColumn()) {
        respond(['success' => false, 'message' => 'This mobile number already exists for another staff.'], 422);
    }

    // Generate default password from email
    $defaultPassword = strtolower(trim($email));
    $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);

    // Insert
    $sql = "INSERT INTO staffs
    (designation_id, employment_date, first_name, last_name, gender, dob, marital_status, email, password, mobile_number,
    emergency_contact, current_address, permanent_address, qualifications, experience, salary, contract_type,
    bank_name, account_name, account_number, status)
    VALUES
    (:designation_id, :employment_date, :first_name, :last_name, :gender, :dob, :marital_status, :email, :password, :mobile_number,
    :emergency_contact, :current_address, :permanent_address, :qualifications, :experience, :salary, :contract_type,
    :bank_name, :account_name, :account_number, 1)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':designation_id' => $designation_id,
        ':employment_date' => $employment_date,
        ':first_name' => $first_name,
        ':last_name' => $last_name,
        ':gender' => $gender,
        ':dob' => $dob,
        ':marital_status' => $marital_status ?: null,
        ':email' => $email,
        ':password' => $hashedPassword,   // ✅ added
        ':mobile_number' => $mobile_number,
        ':emergency_contact' => $emergency_contact ?: null,
        ':current_address' => $current_address ?: null,
        ':permanent_address' => $permanent_address ?: null,
        ':qualifications' => $qualifications ?: null,
        ':experience' => $experience ?: null,
        ':salary' => $salary,
        ':contract_type' => $contract_type ?: null,
        ':bank_name' => $bank_name ?: null,
        ':account_name' => $account_name ?: null,
        ':account_number' => $account_number ?: null,
    ]);

    respond(['success' => true, 'message' => 'Staff added successfully.'], 200);

} catch (PDOException $e) {
    respond(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
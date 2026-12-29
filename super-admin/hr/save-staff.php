<?php
/*
 * Saves a staff member from add-staff.php (AJAX, returns JSON).
 * With staff_id (sent by edit_staff.php) it updates that staff instead of adding one.
 */
declare(strict_types=1);

require('../settings.php');
require_once __DIR__ . '/../../includes/account-security.php';
require_once __DIR__ . '/../../includes/staff-files.php';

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
    // A photo and documents above the server's limit arrive as an empty form (no token, no
    // fields): say that, not "invalid session".
    require_once __DIR__ . '/../csrf-check.php';
    $limit = csrf_post_too_large();
    if ($limit !== '') {
        respond(['success' => false, 'message' => 'The photo and documents are too large to send together: this server accepts at most ' . $limit . ' at a time. Nothing was saved. Please choose smaller files (documents can also be added later from the staff page) and try again.'], 413);
    }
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

/**
 * Photo and documents from the wizard's last step, saved once the staff row exists.
 * A bad file never undoes the staff save: the problem is added to the message instead.
 */
function save_staff_files(PDO $pdo, int $staffId): string
{
    $notes = [];
    $photo = $_FILES['photo'] ?? null;
    if (is_array($photo) && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $r = staff_photo_save($pdo, $staffId, $photo);
        $notes[] = $r['ok'] ? 'Photo saved.' : 'Photo not saved: ' . $r['message'];
    }
    $ok = 0;
    $failed = [];
    foreach (staff_files_list($_FILES['documents'] ?? null) as $f) {
        $r = staff_doc_save($pdo, $staffId, $f, '', isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null);
        $r['ok'] ? $ok++ : $failed[] = $r['message'];
    }
    if ($ok) {
        $notes[] = $ok . ' document' . ($ok === 1 ? '' : 's') . ' uploaded.';
    }
    if ($failed) {
        $notes[] = 'Not uploaded: ' . implode(' ', $failed);
    }
    return $notes ? ' ' . implode(' ', $notes) : '';
}

$staff_id = (int) ($_POST['staff_id'] ?? 0);

/** Refuses the form; the page opens the step that holds $field. */
function refuse(string $field, string $message): void
{
    respond(['success' => false, 'message' => $message, 'field' => $field], 422);
}

// What the record holds now. The rules below are for what is typed now: an old record with an
// odd value (a short account number, say) can still be saved while that value stays the same.
$old = [];
if ($staff_id > 0) {
    $st = $pdo->prepare('SELECT * FROM staffs WHERE id = ?');
    $st->execute([$staff_id]);
    $old = $st->fetch(PDO::FETCH_ASSOC) ?: [];
}
$changed = fn(string $f, string $typed): bool => !$old || $typed !== trim((string) ($old[$f] ?? ''));

// Required
$designation_id = (int) ($_POST['designation_id'] ?? 0);
$first_name = post_str('first_name');
$last_name = post_str('last_name');
$gender = post_str('gender', 10);
$email = post_str('email');
$email_new = $changed('email', $email);
// Accept common phone formats (spaces, dashes, brackets, leading +) and store the digits
$mobile_number = post_str('mobile_number', 30);
$mobile_new = $changed('mobile_number', $mobile_number);
if ($mobile_new) {
    $mobile_number = preg_replace('/(?!^\+)[^\d]/', '', $mobile_number);
}

if ($designation_id <= 0)
    refuse('designation_id', 'Please select designation.');
if ($first_name === '' || $last_name === '')
    refuse($first_name === '' ? 'first_name' : 'last_name', 'First name and last name are required.');
if (!in_array($gender, ['Male', 'Female'], true))
    refuse('gender', 'Invalid gender.');

if ($email === '' || ($email_new && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    refuse('email', 'A valid email is required.');
}

if ($mobile_number === '' || ($mobile_new && !preg_match('/^\+?\d{10,15}$/D', $mobile_number))) {
    refuse('mobile_number', 'Enter a valid mobile number (10 to 15 digits).');
}

// Optional
$employment_date = post_date('employment_date');
$dob = post_date('dob');
if ($dob !== null && $dob > date('Y-m-d') && $changed('dob', $dob)) {
    refuse('dob', 'The date of birth cannot be after today.');
}

$marital_status = post_str('marital_status', 20);
if ($marital_status !== '' && !in_array($marital_status, ['Single', 'Married', 'Divorced'], true))
    $marital_status = null;

$emergency_contact = post_str('emergency_contact', 30);
if ($emergency_contact !== '' && $changed('emergency_contact', $emergency_contact)) {
    $emergency_contact = preg_replace('/(?!^\+)[^\d]/', '', $emergency_contact);
    if (!preg_match('/^\+?\d{10,15}$/D', $emergency_contact)) {
        refuse('emergency_contact', 'Enter a valid emergency contact number (10 to 15 digits), or leave it empty.');
    }
}
$current_address = post_str('current_address', 5000);
$permanent_address = post_str('permanent_address', 5000);
$qualifications = post_str('qualifications', 5000);
$experience = post_str('experience', 5000);

$salary_raw = str_replace([',', '₦', ' '], '', post_str('salary', 50));
if ($salary_raw !== '' && (!is_numeric($salary_raw) || (float) $salary_raw < 0) && $changed('salary', $salary_raw)) {
    refuse('salary', 'The salary must be a number of zero or more.');
}
if (is_numeric($salary_raw) && (float) $salary_raw > 99999999.99) {
    refuse('salary', 'This salary is too large. Please check it.');
}
$salary = ($salary_raw === '') ? null : (float) $salary_raw;

$contract_type = post_str('contract_type', 20);
if ($contract_type !== '' && !in_array($contract_type, ['Permanent', 'Contract'], true))
    $contract_type = null;

$bank_name = post_str('bank_name');
$account_name = post_str('account_name');
$account_number = post_str('account_number', 50);
if ($account_number !== '' && $changed('account_number', $account_number)) { // pay goes here
    require_once __DIR__ . '/../../includes/hr-self.php';
    $account_number = hr_account_number($account_number);
    if ($account_number === null) {
        refuse('account_number', 'An account number has 10 digits. Please check it, or leave it empty for now.');
    }
}
$status = (($_POST['status'] ?? '1') === '0') ? 0 : 1;

// Uniqueness checks (recommended)
try {
    // Check designation exists (basic safety)
    $chk = $pdo->prepare("SELECT id, department_id FROM designations WHERE id = ? LIMIT 1");
    $chk->execute([$designation_id]);
    $designation = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$designation) {
        respond(['success' => false, 'message' => 'Selected designation not found.'], 422);
    }

    if ($staff_id > 0) {
        $exists = $pdo->prepare("SELECT id FROM staffs WHERE id = ?");
        $exists->execute([$staff_id]);
        if (!$exists->fetchColumn()) {
            respond(['success' => false, 'message' => 'That staff record no longer exists.'], 404);
        }
    }

    $chkEmail = $pdo->prepare("SELECT id FROM staffs WHERE email = ? AND id <> ? LIMIT 1");
    $chkEmail->execute([$email, $staff_id]);
    if ($email_new && $chkEmail->fetchColumn()) {
        refuse('email', 'This email already exists for another staff.');
    }

    $chkPhone = $pdo->prepare("SELECT id FROM staffs WHERE mobile_number = ? AND id <> ? LIMIT 1");
    $chkPhone->execute([$mobile_number, $staff_id]);
    if ($mobile_new && $chkPhone->fetchColumn()) {
        refuse('mobile_number', 'This mobile number already exists for another staff.');
    }

    // The form picks a designation inside its department: keep the staff row's own department
    // the same, because attendance, penalties, payroll and exports filter by it.
    $dep = $pdo->prepare('SELECT id FROM departments WHERE id = ?');
    $dep->execute([(int) $designation['department_id']]);

    $values = [
        ':designation_id' => $designation_id,
        ':department_id' => $dep->fetchColumn() ?: null,
        ':employment_date' => $employment_date,
        ':first_name' => $first_name,
        ':last_name' => $last_name,
        ':gender' => $gender,
        ':dob' => $dob,
        ':marital_status' => $marital_status ?: null,
        ':email' => $email,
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
    ];

    if ($staff_id > 0) {
        $sql = "UPDATE staffs SET
            designation_id = :designation_id, department_id = :department_id, employment_date = :employment_date, first_name = :first_name,
            last_name = :last_name, gender = :gender, dob = :dob, marital_status = :marital_status, email = :email,
            mobile_number = :mobile_number, emergency_contact = :emergency_contact, current_address = :current_address,
            permanent_address = :permanent_address, qualifications = :qualifications, experience = :experience,
            salary = :salary, contract_type = :contract_type, bank_name = :bank_name, account_name = :account_name,
            account_number = :account_number, status = :status
            WHERE id = :id";
        $pdo->prepare($sql)->execute($values + [':status' => $status, ':id' => $staff_id]);
        // Nothing is taken from a disabled teacher automatically: say what needs a new teacher.
        $duties = '';
        if ($status === 0) {
            require_once __DIR__ . '/../../includes/hr.php';
            $duties = hr_staff_duties($pdo, $staff_id);
        }
        respond(['success' => true, 'message' => 'Staff details updated.'
            . ($duties !== '' ? " This account is disabled but is still: $duties. Please give these to someone else in Academics." : '')
            . save_staff_files($pdo, $staff_id)], 200);
    }

    // Insert
    $sql = "INSERT INTO staffs
    (designation_id, department_id, employment_date, first_name, last_name, gender, dob, marital_status, email, mobile_number,
     emergency_contact, current_address, permanent_address, qualifications, experience, salary, contract_type,
     bank_name, account_name, account_number, status)
    VALUES
    (:designation_id, :department_id, :employment_date, :first_name, :last_name, :gender, :dob, :marital_status, :email, :mobile_number,
     :emergency_contact, :current_address, :permanent_address, :qualifications, :experience, :salary, :contract_type,
     :bank_name, :account_name, :account_number, 1)";

    // Staff row and sign-in are saved together: if anything fails, nothing is saved,
    // so trying again does not hit "email already exists".
    acct_ensure($pdo); // may change tables, which cannot happen inside a transaction
    $pdo->beginTransaction();
    try {
        $pdo->prepare($sql)->execute($values);
        $newId = (int) $pdo->lastInsertId();
        // Sign-in: a temporary password, shown once on the staff page (emailed after saving if asked).
        $f = staff_issue_and_flash($pdo, $SCH, $newId, false, false);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    if (!empty($_POST['send_login'])) {
        try {
            $st = $pdo->prepare('SELECT id, first_name, last_name, email, admin, privilege FROM staffs WHERE id = ?');
            $st->execute([$newId]);
            $f['sent'] = staff_send_login_email($SCH, $st->fetch(PDO::FETCH_ASSOC), $f['password'], false);
        } catch (Throwable $e) {
            error_log('save-staff email: ' . $e->getMessage());
            $f['sent'] = false;
        }
        $_SESSION['staff_login_flash'] = $f;
    }

    $fileNotes = save_staff_files($pdo, $newId);
    respond(['success' => true, 'message' => 'Staff added successfully.' . ($f['sent'] === true ? ' Sign-in details emailed.' : '') . $fileNotes,
        'redirect_url' => 'staff.php?id=' . $newId . '&login=' . $f['key']], 200);

} catch (Throwable $e) {
    error_log('save-staff: ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $hint = '';
    if ($e instanceof PDOException && preg_match("/Unknown column|doesn't exist|denied/i", $e->getMessage())) {
        $hint = ' The database may need the latest update (migrations_cleanup.sql).';
    }
    respond(['success' => false, 'message' => 'Could not save staff. Nothing was saved, so you can try again.' . $hint], 500);
}
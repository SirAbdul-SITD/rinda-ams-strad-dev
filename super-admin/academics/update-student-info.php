<?php
declare(strict_types=1);

require('../settings.php');

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit();
}

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Invalid request method.'], 405);
}

// CSRF
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || $csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(['success' => false, 'message' => 'Invalid session. Please refresh and try again.'], 419);
}

// admission_no
$admission_no = $_POST['admission_no'] ?? '';
if (!is_string($admission_no) || trim($admission_no) === '') {
    respond(['success' => false, 'message' => 'Unknown Student.'], 400);
}
$admission_no = trim($admission_no);

// Allowed fields
$fields = [
    'firstName',
    'lastName',
    'phoneNumber',
    'email',
    'class_id',
    'state',
    'address',
    'likes',
    'dislikes',
    'allergies',
    'disorder',
    'health_info',
    'pickup_name1',
    'pickup_relationship1',
    'pickup_number1',
    'pickup_name2',
    'pickup_relationship2',
    'pickup_number2',
    'pickup_name3',
    'pickup_relationship3',
    'pickup_number3',
];

// Helper: normalize strings
$norm = static function ($v): string {
    if (!is_string($v))
        return '';
    $v = trim($v);
    // remove ASCII control chars
    return preg_replace('/[\x00-\x1F\x7F]/u', '', $v) ?? '';
};

// Validate required
$firstName = $norm($_POST['firstName'] ?? '');
$lastName = $norm($_POST['lastName'] ?? '');
$state = $norm($_POST['state'] ?? '');
$address = $norm($_POST['address'] ?? '');

if ($firstName === '' || $lastName === '') {
    respond(['success' => false, 'message' => 'Please enter the first name and last name.'], 422);
}

$emailIn = $norm($_POST['email'] ?? '');
if ($emailIn !== '' && !filter_var($emailIn, FILTER_VALIDATE_EMAIL)) {
    respond(['success' => false, 'message' => 'Please enter a valid email address.'], 422);
}

// Validate class_id
$class_id = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($class_id === false) {
    respond(['success' => false, 'message' => 'Invalid class selected.'], 422);
}


// Build update values with safe defaults
$updateValues = [
    ':admission_no' => $admission_no,
];

$setParts = [];
foreach ($fields as $f) {
    // Only update what the form sent, so fields it doesn't show (e.g. pickup
    // contacts) keep their saved values instead of being blanked.
    if (!array_key_exists($f, $_POST)) {
        continue;
    }
    if ($f === 'class_id') {
        $setParts[] = "class_id = :class_id";
        $updateValues[':class_id'] = $class_id;
        continue;
    }

    $val = $norm($_POST[$f] ?? '');
    // optional: limit length to prevent huge payloads
    if (mb_strlen($val) > 2000) {
        respond(['success' => false, 'message' => "Field too long: {$f}"], 422);
    }

    $setParts[] = "{$f} = :{$f}";
    $updateValues[":{$f}"] = $val;
}

try {
    // Check student exists (fast)
    $chk = $pdo->prepare("SELECT id, class_id FROM students WHERE admission_no = :admission_no LIMIT 1");
    $chk->execute([':admission_no' => $admission_no]);
    if (!($old = $chk->fetch(PDO::FETCH_ASSOC))) {
        respond(['success' => false, 'message' => 'Student not found.'], 404);
    }

    // (Optional) confirm class exists & active
    $cls = $pdo->prepare("SELECT 1 FROM classes WHERE id = :id LIMIT 1");
    $cls->execute([':id' => $class_id]);
    if (!$cls->fetchColumn()) {
        respond(['success' => false, 'message' => 'Selected class does not exist.'], 422);
    }

    $pdo->beginTransaction();

    $sql = "UPDATE students SET " . implode(', ', $setParts) . " WHERE admission_no = :admission_no LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($updateValues);

    $pdo->commit();

    if ((int) $old['class_id'] !== $class_id) {
        require_once __DIR__ . '/../../includes/parent-notify.php';
        child_notice($pdo, 'child_class', (int) $old['id'], 'Class changed', '{name} is now in {class}.', 'Your child\'s class has changed.', 'dashboard/student.php?admission_no={no}', 'class' . (int) $old['id']);
    }

    respond(['success' => true, 'message' => 'Student info updated successfully.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[update-student-info.php] ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Update failed. Please try again.'], 500);
}
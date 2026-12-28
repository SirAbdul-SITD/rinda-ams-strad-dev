<?php
// Admit New Student (admit_student.php wizard) -> JSON {success, message}.
declare(strict_types=1);

require_once '../settings.php';
require_once __DIR__ . '/admission-number.php';
require_once __DIR__ . '/../../includes/student-record.php';

header('Content-Type: application/json');

function admit_respond(bool $ok, string $message, int $code = 200, array $extra = []): void
{
    http_response_code($code);
    echo json_encode(['success' => $ok, 'message' => $message] + $extra);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admit_respond(false, 'Invalid request method.', 405);
}
if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
    admit_respond(false, 'Invalid session. Please refresh and try again.', 419);
}

$post = fn(string $k) => trim((string) ($_POST[$k] ?? ''));

// form field => students column
$fields = [
    'student_firstName' => 'firstName', 'student_lastName' => 'lastName', 'student_gender' => 'gender',
    'student_dob' => 'dob', 'student_religion' => 'religion', 'student_email' => 'email',
    'student_phoneNumber' => 'phoneNumber', 'student_bloodGroup' => 'bloodGroup',
    'student_height' => 'height', 'student_weight' => 'weight', 'student_disorder' => 'disorder',
    'student_address' => 'address', 'student_country' => 'country', 'student_state' => 'state',
    'student_city' => 'city', 'join_date' => 'join_date', 'session' => 'session',
    'class_id' => 'class_id', 'term' => 'term',
];
$required = ['student_firstName' => 'First name', 'student_lastName' => 'Last name',
    'student_gender' => 'Gender', 'student_dob' => 'Date of birth', 'class_id' => 'Class'];
foreach ($required as $k => $label) {
    if ($post($k) === '') {
        admit_respond(false, "$label is required.", 422);
    }
}
$dob = DateTimeImmutable::createFromFormat('!Y-m-d', $post('student_dob'));
if (!$dob || $dob->format('Y-m-d') !== $post('student_dob') || $dob->format('Y') < 1900 || $dob > new DateTimeImmutable('today')) {
    admit_respond(false, 'Please enter a correct date of birth. It cannot be in the future.', 422);
}
$email = $post('student_email');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    admit_respond(false, 'Please enter a valid email address.', 422);
}

foreach ($fields as $input => $column) {
    $label = STUDENT_FIELDS[$column] ?? null;
    if ($label && $column !== 'class_id' && mb_strlen($post($input)) > $label[1]) {
        admit_respond(false, "$label[0] is too long: at most $label[1] letters.", 422);
    }
}
[$phone, $wrong] = phone_tidy($post('student_phoneNumber'));
if ($wrong !== '') {
    admit_respond(false, $wrong, 422);
}
[$height, $wrongHeight] = student_measure('height', $post('student_height'));
[$weight, $wrongWeight] = student_measure('weight', $post('student_weight'));
if ($wrongHeight . $wrongWeight !== '') {
    admit_respond(false, $wrongHeight ?: $wrongWeight, 422);
}
$checked = ['student_phoneNumber' => $phone, 'student_height' => $height, 'student_weight' => $weight];

$classId = (int) $post('class_id');
$check = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE id = ? AND status = 1');
$check->execute([$classId]);
if (!$check->fetchColumn()) {
    admit_respond(false, 'Please choose a valid class.', 422);
}

$columns = [];
$values = [];
foreach ($fields as $input => $column) {
    $v = $checked[$input] ?? $post($input);
    $columns[] = "`$column`";
    $values[] = $v === '' ? null : $v;
}
$columns[] = '`init_class_id`';
$values[] = $classId;
$columns[] = '`modified_by`';
$values[] = (int) $user_id;

// Optional second class (student attends two classes).
$second = ['2ndClass_id' => $post('2ndClass_id'), '2ndSession' => $post('2ndSession'),
    '2ndTerm' => $post('2ndTerm'), '2ndJoin_date' => $post('2ndJoin_date')];
if (!empty($_POST['class']) && $second['2ndClass_id'] !== '') {
    foreach ($second as $column => $v) {
        $columns[] = "`$column`";
        $values[] = $v === '' ? null : $v;
    }
    $columns[] = '`multiClass`';
    $values[] = 1;
}

// Ask before making a second record for the same child.
if (empty($_POST['allow_duplicate']) && ($twin = student_twin($pdo, $post('student_firstName'), $post('student_lastName'), $post('student_dob')))) {
    $sameDay = student_dob_iso($twin['dob']) === $post('student_dob');
    admit_respond(false, student_twin_text($twin) . ' is already on the student list with the same name'
        . ($sameDay ? ' and date of birth' : ', and no date of birth is recorded there') . '. Admit this child as a new student?', 200,
        ['code' => 'possible_duplicate', 'twin' => (string) $twin['admission_no']]);
}

// Use the number shown on the form unless someone else has taken it meanwhile.
$admissionNo = $post('admission_no');
$columns[] = '`admission_no`';
$sql = 'INSERT INTO students (' . implode(', ', $columns) . ') VALUES ('
    . implode(', ', array_fill(0, count($columns), '?')) . ')';

for ($attempt = 0; $attempt < 3; $attempt++) {
    if ($admissionNo === '' || $attempt > 0) {
        $admissionNo = next_admission_no($pdo);
    }
    try {
        $pdo->prepare($sql)->execute(array_merge($values, [$admissionNo]));
        admit_respond(true, "Student admitted with admission number $admissionNo.", 200,
            ['admission_no' => $admissionNo, 'id' => (int) $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'admission_no')) {
            continue; // duplicate number, take the next one
        }
        error_log('[admit.php] ' . $e->getMessage());
        admit_respond(false, 'Could not admit the student. Please check the details and try again.', 500);
    }
}
admit_respond(false, 'Could not assign an admission number. Please try again.', 500);
